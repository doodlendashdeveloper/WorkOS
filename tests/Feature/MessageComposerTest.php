<?php

use App\Events\ConversationChanged;
use App\Models\Messaging\Conversation;
use App\Models\Messaging\ConversationMember;
use App\Models\Messaging\Message;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use App\Services\MessageService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->user = User::factory()->create(['is_active' => true]);
    $this->user->assignRole('Employee');
    $this->employee = EmployeeProfile::create([
        'user_id' => $this->user->id,
        'employee_code' => 'MSG-'.strtoupper(str()->random(10)),
        'employment_status' => 'active',
    ]);

    $this->conversation = Conversation::create([
        'type' => 'group',
        'name' => 'Composer test',
    ]);
    ConversationMember::create([
        'conversation_id' => $this->conversation->id,
        'employee_id' => $this->employee->id,
    ]);
});

it('stores formatted messages and native emoji after removing unsafe markup', function () {
    $response = $this->actingAs($this->user)->postJson('/api/messages', [
        'channelId' => $this->conversation->id,
        'text' => '<p><strong>Bold</strong> and <em>italic</em> 😀 <a href="javascript:alert(1)" onclick="alert(1)">unsafe link</a><script>alert(1)</script></p>',
    ]);

    $response->assertOk();
    $message = Message::firstOrFail();

    expect($message->body)
        ->toContain('<strong>Bold</strong>')
        ->toContain('<em>italic</em>')
        ->toContain('😀')
        ->toContain('unsafe link')
        ->not->toContain('<script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:');

    $response->assertJsonPath('message.text', $message->body);
    $this->assertModelExists($message);
});

it('renders the rich editor with the Corepine emoji picker', function () {
    $response = $this->actingAs($this->user)
        ->get('/messages?channel='.$this->conversation->id);

    $response
        ->assertOk()
        ->assertSee('id="snow-editor"', false)
        ->assertSee('wo-chat-quill-editor', false)
        ->assertSee('wo-chat-composer-editor', false)
        ->assertSee('data-quill-theme="snow"', false)
        ->assertSee('data-toolbar-label="Message formatting"', false)
        ->assertSee('dusk="emoji-picker"', false)
        ->assertSee('placeholder="Search emoji"', false)
        ->assertSee('wo-chat-emoji-picker', false)
        ->assertSee('wo-chat-picker-panel', false)
        ->assertSee('wo-chat-composer-formatting', false)
        ->assertSee('id="msgAttachment"', false);

    $previousErrorSetting = libxml_use_internal_errors(true);
    $document = new DOMDocument;
    $document->loadHTML($response->getContent());
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorSetting);

    $xpath = new DOMXPath($document);
    $composer = $xpath->query('//*[@id="composerForm"]//*[contains(concat(" ", normalize-space(@class), " "), " wo-chat-composer ")]')->item(0);
    expect($composer)->not->toBeNull();

    $editor = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " wo-chat-composer-editor ")]', $composer)->item(0);
    $footer = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " wo-chat-composer-footer ")]', $composer)->item(0);
    expect($editor)->not->toBeNull()
        ->and($footer)->not->toBeNull()
        ->and($xpath->query('./div[@id="messageFormattingToolbar"]', $footer)->length)->toBe(1)
        ->and($xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " wo-chat-composer-actions ")]', $footer)->length)->toBe(1);
});

it('rejects rich content that contains no message text', function () {
    $this->actingAs($this->user)
        ->postJson('/api/messages', [
            'channelId' => $this->conversation->id,
            'text' => '<p><br></p>',
        ])
        ->assertUnprocessable();

    $this->assertDatabaseCount('messages', 0);
});

it('sanitizes historical message bodies when they are rendered', function () {
    $messageId = DB::table('messages')->insertGetId([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->employee->id,
        'body' => 'Old <img src=x onerror=alert(1)> message <strong>bold</strong>',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $html = Message::findOrFail($messageId)->safeBody();

    expect($html)
        ->toContain('Old ')
        ->toContain('<strong>bold</strong>')
        ->not->toContain('<img')
        ->not->toContain('onerror');

    $this->actingAs($this->user)
        ->get('/messages?channel='.$this->conversation->id)
        ->assertOk()
        ->assertSee('<strong>bold</strong>', false)
        ->assertDontSee('onerror', false);

    expect(Message::findOrFail($messageId)->safeBody())->not->toContain('<img');
});

it('sanitizes formatted message edits before persisting them', function () {
    $message = Message::create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->employee->id,
        'body' => 'Original message',
    ]);

    $this->actingAs($this->user)
        ->postJson('/api/messages/'.$message->id.'/update', [
            'text' => '<blockquote><strong>Updated 😎</strong></blockquote><svg onload="alert(1)"><script>alert(1)</script></svg>',
        ])
        ->assertOk();

    expect($message->fresh()->body)
        ->toContain('<blockquote><strong>Updated 😎</strong></blockquote>')
        ->not->toContain('<svg')
        ->not->toContain('onload')
        ->not->toContain('<script');
});

it('refreshes polling state after a message is edited or deleted', function () {
    $message = Message::create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->employee->id,
        'body' => 'Original message',
    ]);
    $message->forceFill(['updated_at' => now()->subMinute()])->saveQuietly();
    $before = app(MessageService::class)->latestState($this->conversation)['latestChangedAt'];
    $currentTime = now();

    Carbon::setTestNow($currentTime->copy()->addSeconds(2));
    $this->actingAs($this->user)
        ->postJson('/api/messages/'.$message->id.'/update', ['text' => '<strong>Edited</strong>'])
        ->assertOk();
    $afterEdit = $this->actingAs($this->user)
        ->getJson('/api/messages/poll?channel='.$this->conversation->id)
        ->assertOk()
        ->json('latestChangedAt');
    $editAdvanced = Carbon::parse($afterEdit)->greaterThan(Carbon::parse($before));

    Carbon::setTestNow($currentTime->copy()->addSeconds(4));
    $this->actingAs($this->user)
        ->deleteJson('/api/messages/'.$message->id)
        ->assertOk();
    $afterDelete = $this->actingAs($this->user)
        ->getJson('/api/messages/poll?channel='.$this->conversation->id)
        ->assertOk()
        ->json('latestChangedAt');

    Carbon::setTestNow();
    expect($editAdvanced)->toBeTrue()
        ->and(Carbon::parse($afterDelete)->greaterThan(Carbon::parse($afterEdit)))->toBeTrue();
});

it('keeps the existing 5000-character message limit after formatting markup', function () {
    $this->actingAs($this->user)
        ->postJson('/api/messages', [
            'channelId' => $this->conversation->id,
            'text' => '<strong>'.str_repeat('x', 5000).'</strong>',
        ])
        ->assertOk();

    $this->actingAs($this->user)
        ->postJson('/api/messages', [
            'channelId' => $this->conversation->id,
            'text' => '<strong>'.str_repeat('x', 5001).'</strong>',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Messages may not exceed 5000 characters.');

    $this->assertDatabaseCount('messages', 1);
});

it('returns only requested conversation message updates and denies nonmembers', function () {
    $message = Message::create([
        'conversation_id' => $this->conversation->id,
        'sender_id' => $this->employee->id,
        'body' => '<p>Realtime update</p>',
    ]);

    $this->actingAs($this->user)
        ->getJson(route('api.conversations.updates', $this->conversation).'?message_ids[]='.$message->id)
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.id', 'msg-'.$message->id)
        ->assertJsonPath('items.0.kind', 'message')
        ->assertJsonPath('items.0.html', fn ($html) => str_contains($html, 'Realtime update'));

    $other = User::factory()->create(['is_active' => true]);
    $other->assignRole('Employee');
    EmployeeProfile::create([
        'user_id' => $other->id,
        'employee_code' => 'MSG-'.str()->random(10),
        'employment_status' => 'active',
    ]);

    $this->actingAs($other)
        ->getJson(route('api.conversations.updates', $this->conversation))
        ->assertForbidden();
});

it('authorizes private conversation and user websocket channels by membership', function () {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'test-reverb-key',
        'broadcasting.connections.reverb.secret' => 'test-reverb-secret',
        'broadcasting.connections.reverb.app_id' => 'test-reverb-app',
    ]);
    Broadcast::forgetDrivers();
    require base_path('routes/channels.php');

    $other = User::factory()->create(['is_active' => true]);
    $other->assignRole('Employee');
    $otherEmployee = EmployeeProfile::create([
        'user_id' => $other->id,
        'employee_code' => 'MSG-'.str()->random(10),
        'employment_status' => 'active',
    ]);

    expect($this->conversation->members()->pluck('employee_id')->all())->toBe([$this->employee->id]);
    expect($other->employeeProfile?->id)->toBe($otherEmployee->id);

    $channelHandlers = Broadcast::connection()->getChannels();
    expect(($channelHandlers['conversation.{conversation}'])($other, $this->conversation))->toBeFalse();

    $socket = ['socket_id' => '1234.5678'];
    $this->actingAs($this->user)
        ->postJson('/broadcasting/auth', [...$socket, 'channel_name' => 'private-conversation.'.$this->conversation->id])
        ->assertOk();
    $this->actingAs($other)
        ->postJson('/broadcasting/auth', [...$socket, 'channel_name' => 'private-conversation.'.$this->conversation->id])
        ->assertForbidden();
    $this->actingAs($this->user)
        ->postJson('/broadcasting/auth', [...$socket, 'channel_name' => 'private-user.'.$this->employee->id])
        ->assertOk();
    $this->actingAs($this->user)
        ->postJson('/broadcasting/auth', [...$socket, 'channel_name' => 'private-user.'.$otherEmployee->id])
        ->assertForbidden();
    auth()->logout();
    $this->postJson('/broadcasting/auth', [...$socket, 'channel_name' => 'private-conversation.'.$this->conversation->id])
        ->assertForbidden();
});

it('broadcasts chat changes to private user channels without a queue', function () {
    $other = User::factory()->create(['is_active' => true]);
    $other->assignRole('Employee');
    $otherEmployee = EmployeeProfile::create([
        'user_id' => $other->id,
        'employee_code' => 'MSG-'.str()->random(10),
        'employment_status' => 'active',
    ]);
    ConversationMember::create([
        'conversation_id' => $this->conversation->id,
        'employee_id' => $otherEmployee->id,
    ]);

    $event = new ConversationChanged($this->conversation->id, 'message.created', $this->employee->id, 123);
    $callEvent = new ConversationChanged($this->conversation->id, 'call.started', $this->employee->id, '11111111-1111-4111-8111-111111111111');

    expect($callEvent->broadcastOn())->toHaveCount(2)
        ->and($callEvent->broadcastWith()['change'])->toBe('call.started')
        ->and($event)->toBeInstanceOf(\Illuminate\Contracts\Broadcasting\ShouldBroadcastNow::class)
        ->and(collect($event->broadcastOn())->map(fn ($channel) => $channel->name)->all())
        ->toBe(['private-user.'.$this->employee->id, 'private-user.'.$otherEmployee->id])
        ->and($event->broadcastWith())->toBe([
            'conversationId' => $this->conversation->id,
            'change' => 'message.created',
            'actorEmployeeId' => $this->employee->id,
            'messageId' => 123,
            'messageIds' => [],
        ]);
});

