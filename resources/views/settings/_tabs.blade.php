@php($settingsTabs = ['profile' => 'Profile', 'security' => 'Security', 'notifications' => 'Notifications'])
<div class="wo-settings-tabs d-flex gap-1 mb-4" style="border-bottom:1px solid var(--border-color,#eef1f6);">
  @foreach($settingsTabs as $key => $label)
    <a href="{{ route('settings.' . $key) }}"
       class="px-3 py-2 text-decoration-none {{ ($tab ?? '') === $key ? 'fw-semibold' : '' }}"
       style="font-size:.85rem; color: {{ ($tab ?? '') === $key ? 'var(--primary,#E41F07)' : 'var(--body-text,#6b7280)' }}; border-bottom: 2px solid {{ ($tab ?? '') === $key ? 'var(--primary,#E41F07)' : 'transparent' }};">
      {{ $label }}
    </a>
  @endforeach
</div>
