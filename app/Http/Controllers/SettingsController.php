<?php

namespace App\Http\Controllers;

use App\Models\User\NotificationPreference;
use App\Models\User\SecurityLog;
use App\Services\Settings\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    /* ---------------- Profile ---------------- */

    public function profile()
    {
        return view('settings.profile', ['tab' => 'profile']);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $employee = $user->employeeProfile;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'country' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        $emailChanged = $user->email !== $data['email'];

        DB::transaction(function () use ($user, $employee, $data, $emailChanged, $request) {
            if ($emailChanged) {
                $user->email = $data['email'];
                $user->email_verified_at = null;
                $user->save();
                $user->sendEmailVerificationNotification();
            }

            if ($employee) {
                if ($request->boolean('remove_photo') && $employee->profile_image) {
                    Storage::disk('public')->delete($employee->profile_image);
                    $employee->profile_image = null;
                }
                if ($request->hasFile('photo')) {
                    if ($employee->profile_image) {
                        Storage::disk('public')->delete($employee->profile_image);
                    }
                    $employee->profile_image = $request->file('photo')->store('profile-photos', 'public');
                }
                if (($data['phone'] ?? null) !== $employee->phone) {
                    $employee->phone_verified_at = null; // phone change requires re-verification
                }
                $employee->fill(collect($data)->only(['phone', 'address', 'country', 'state', 'city', 'postal_code'])->all());
                $employee->save();
            }

            if ($user->name !== $data['name']) {
                $user->name = $data['name'];
                $user->save();
            }
        });

        SecurityLog::record('profile.updated', 'Profile information updated', ['email_changed' => $emailChanged]);

        return back()->with('success', $emailChanged
            ? 'Profile updated. A verification link was sent to your new email address.'
            : 'Profile updated successfully.');
    }

    /* ---------------- Security ---------------- */

    public function security()
    {
        $user = auth()->user();
        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'ip' => $s->ip_address,
                'agent' => $this->parseAgent($s->user_agent),
                'last_active' => \Carbon\Carbon::createFromTimestamp($s->last_activity)->diffForHumans(),
                'is_current' => $s->id === session()->getId(),
            ]);

        return view('settings.security', [
            'tab' => 'security',
            'sessions' => $sessions,
            'logs' => $user->securityLogs()->limit(15)->get(),
            'twoFactorSecret' => session('two_factor_setup_secret'),
            'twoFactorUri' => session('two_factor_setup_uri'),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->password = $data['password'];
        $user->save();

        Auth::logoutOtherDevices($data['current_password']);
        SecurityLog::record('password.changed', 'Password changed');

        return back()->with('success', 'Password changed successfully. Other sessions were signed out.');
    }

    public function startTwoFactor(Request $request)
    {
        $user = $request->user();
        $secret = TotpService::generateSecret();

        $user->two_factor_secret = encrypt($secret);
        $user->two_factor_confirmed_at = null;
        $user->save();

        $email = $user->employeeProfile?->email ?? $user->email;
        session([
            'two_factor_setup_secret' => $secret,
            'two_factor_setup_uri' => TotpService::provisioningUri($secret, $user->email),
        ]);

        return back()->with('success', 'Scan the setup key with your authenticator app, then enter the 6-digit code to enable.');
    }

    public function confirmTwoFactor(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $user = $request->user();

        if (!$user->two_factor_secret) {
            return back()->withErrors(['code' => 'Start setup first.']);
        }

        $secret = decrypt($user->two_factor_secret);
        if (!TotpService::verify($secret, $request->code)) {
            return back()->withErrors(['code' => 'Invalid code. Check your authenticator app and try again.']);
        }

        $codes = collect(range(1, 8))->map(fn () => strtoupper(bin2hex(random_bytes(5))));
        $user->two_factor_confirmed_at = now();
        $user->two_factor_recovery_codes = encrypt($codes->implode(','));
        $user->save();
        session()->forget(['two_factor_setup_secret', 'two_factor_setup_uri']);

        SecurityLog::record('2fa.enabled', 'Two-factor authentication enabled');

        return back()->with('success', 'Two-factor authentication enabled. Save your recovery codes: ' . $codes->implode(' '));
    }

    public function disableTwoFactor(Request $request)
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
        ]);
        $user = $request->user();

        if (!Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password is incorrect.']);
        }
        if (!$user->two_factor_secret || !TotpService::verify(decrypt($user->two_factor_secret), $data['code'])) {
            return back()->withErrors(['code' => 'Invalid authentication code.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        SecurityLog::record('2fa.disabled', 'Two-factor authentication disabled');

        return back()->with('success', 'Two-factor authentication disabled.');
    }

    public function regenerateRecoveryCodes(Request $request)
    {
        $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return back()->withErrors(['password' => 'Password is incorrect.']);
        }
        if (!$user->twoFactorEnabled() || !$user->two_factor_secret) {
            return back()->withErrors(['password' => '2FA is not enabled.']);
        }

        $codes = collect(range(1, 8))->map(fn () => strtoupper(bin2hex(random_bytes(5))));
        $user->two_factor_recovery_codes = encrypt($codes->implode(','));
        $user->save();

        return back()->with('success', 'New recovery codes: ' . $codes->implode(' '));
    }

    public function revokeSession(Request $request, string $sessionId)
    {
        $user = $request->user();
        if ($sessionId === session()->getId()) {
            return back()->withErrors(['session' => 'You cannot revoke your current session.']);
        }
        $deleted = DB::table('sessions')->where('id', $sessionId)->where('user_id', $user->id)->delete();
        if ($deleted) SecurityLog::record('session.revoked', 'A session was signed out');

        return back()->with('success', $deleted ? 'Session revoked.' : 'Session not found.');
    }

    public function revokeOtherSessions(Request $request)
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();

        if (!Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password is incorrect.']);
        }

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', session()->getId())
            ->delete();

        SecurityLog::record('session.revoked_all', 'All other sessions were signed out');

        return back()->with('success', 'All other sessions have been signed out.');
    }

    public function deactivate(Request $request)
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
            'confirm' => ['required', 'accepted'],
        ]);
        $user = $request->user();

        if (!Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password is incorrect.']);
        }

        $user->is_active = false;
        $user->save();
        SecurityLog::record('account.deactivated', 'Account deactivated by user');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Your account has been deactivated. Contact an administrator to reactivate.');
    }

    /* ---------------- Notifications ---------------- */

    private const CHANNELS = ['email', 'desktop', 'push', 'sms', 'in_app'];

    private const EVENTS = [
        'task.assigned' => 'Task Assigned',
        'task.updated' => 'Task Updated',
        'task.completed' => 'Task Completed',
        'task.due_soon' => 'Task Deadline Reminder',
        'project.assigned' => 'Project Assigned',
        'project.status_changed' => 'Project Status Changed',
        'project.due_soon' => 'Project Deadline Reminder',
        'chat.mentioned' => 'Mentioned in Chat',
        'chat.message' => 'New Chat Message',
        'file.shared' => 'File Shared',
        'note.assigned' => 'Note Assigned',
        'leave.updated' => 'Leave Request Updated',
        'attendance.reminder' => 'Attendance Reminder',
        'security.alert' => 'Account Security Alert',
    ];

    public function notifications()
    {
        $user = auth()->user();
        $prefs = $user->notificationPreferences()->get()->keyBy(fn ($p) => ($p->event_key ?? '*') . '|' . $p->channel);

        $channels = collect(self::CHANNELS)->mapWithKeys(fn ($c) => [
            $c => $prefs->get('*|' . $c)?->is_enabled ?? ($c === 'in_app'),
        ]);

        $events = collect(self::EVENTS)->mapWithKeys(fn ($label, $key) => [
            $key => collect(self::CHANNELS)->mapWithKeys(fn ($c) => [
                $c => $user->notificationPrefEnabled($key, $c, $channels[$c] ?? false),
            ]),
        ]);

        return view('settings.notifications', [
            'tab' => 'notifications',
            'channels' => $channels,
            'events' => $events,
            'smsAvailable' => false, // no SMS gateway configured
            'pushAvailable' => false, // no web-push infrastructure configured
        ]);
    }

    public function updateNotifications(Request $request)
    {
        $user = $request->user();
        $input = $request->input('prefs', []);

        DB::transaction(function () use ($user, $input) {
            foreach (self::CHANNELS as $channel) {
                // Global channel switch (event_key = null)
                if (array_key_exists("global_{$channel}", $input)) {
                    NotificationPreference::updateOrCreate(
                        ['user_id' => $user->id, 'event_key' => null, 'channel' => $channel],
                        ['is_enabled' => (bool) $input["global_{$channel}"]]
                    );
                }
            }
            foreach (self::EVENTS as $eventKey => $label) {
                foreach (self::CHANNELS as $channel) {
                    $field = "{$eventKey}.{$channel}";
                    if (array_key_exists($field, $input)) {
                        NotificationPreference::updateOrCreate(
                            ['user_id' => $user->id, 'event_key' => $eventKey, 'channel' => $channel],
                            ['is_enabled' => (bool) $input[$field]]
                        );
                    }
                }
            }
        });

        SecurityLog::record('notifications.updated', 'Notification preferences updated');

        return back()->with('success', 'Notification preferences saved.');
    }

    private function parseAgent(?string $agent): string
    {
        $agent = (string) $agent;
        $browser = 'Browser';
        if (preg_match('/(Edg|Edge|Chrome|Firefox|Safari|OPR)\/[\d.]+/', $agent, $m)) {
            $browser = $m[1];
        }
        $os = 'Unknown OS';
        if (str_contains($agent, 'Windows')) $os = 'Windows';
        elseif (str_contains($agent, 'Mac OS')) $os = 'macOS';
        elseif (str_contains($agent, 'Android')) $os = 'Android';
        elseif (str_contains($agent, 'iPhone') || str_contains($agent, 'iPad')) $os = 'iOS';
        elseif (str_contains($agent, 'Linux')) $os = 'Linux';

        return "$browser · $os";
    }
}
