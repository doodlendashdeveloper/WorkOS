@php
  $navIs = function (string $path, ?string $assignee = null) use ($currentPath, $currentQuery) {
      if ($currentPath !== $path) return false;
      if ($assignee !== null) return ($currentQuery['assignee'] ?? null) === $assignee;
      return true;
  };
  $navStarts = fn (string $prefix) => str_starts_with($currentPath, $prefix);

  // Collapsible group: open + highlighted when any child is active
  $groupActive = fn (array $paths) => collect($paths)->contains(
      fn ($p) => str_contains($p, '*') ? $navStarts(rtrim($p, '*')) : ($p === '/tasks?assignee=me' ? $navIs('/tasks', 'me') : $navStarts($p))
  );

  $empProfile = $authUser?->employeeProfile;
  $profileImage = $empProfile?->profile_image;
  $profileName = $currentUser['name'] ?? $empProfile?->name ?? $authUser?->name ?? 'User';
  $profileRole = $currentUser['role'] ?? 'Employee';
@endphp

<div class="sidebar">
  <div class="sidebar-logo">
    <a href="{{ url('/') }}" class="logo d-flex align-items-center gap-2 text-decoration-none" style="color: var(--wo-text);">
      <span class="wo-brand-mark" style="width:34px;height:34px;border-radius:9px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 17.5h7M17.5 14v7"/></svg>
      </span>
      <span class="fw-bold fs-5 sidebar-brand-text" style="letter-spacing:-0.02em;">WorkOS</span>
    </a>
    <a href="{{ url('/') }}" class="logo-small text-decoration-none" title="WorkOS" style="color: var(--wo-text);">
      <span class="wo-brand-mark d-inline-flex" style="width:34px;height:34px;border-radius:9px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 17.5h7M17.5 14v7"/></svg>
      </span>
    </a>
    <button type="button" id="toggle_btn" class="border-0 bg-transparent p-0" title="Toggle sidebar" aria-label="Toggle sidebar">
      <i class="ti ti-chevrons-left"></i>
    </button>
    <button type="button" class="sidebar-close border-0 bg-transparent p-0 d-lg-none" title="Close menu" aria-label="Close menu">
      <i class="ti ti-x"></i>
    </button>
  </div>

  {{-- Sidebar search --}}
  <div class="sidebar-search px-3 pt-3 pb-1">
    <div class="wo-side-search position-relative">
      <i class="ti ti-search position-absolute"></i>
      <input type="text" id="sidebarMenuSearch" class="form-control form-control-sm" placeholder="Search menu…" autocomplete="off">
    </div>
  </div>

  <div class="sidebar-inner">
    <div data-simplebar>
      <div class="sidebar-menu">
        <ul id="sidebarNavList">
          <li class="menu-title"><span>Main Menu</span></li>
          <li class="{{ $navIs('/') ? 'active' : '' }}">
            <a href="{{ url('/') }}" class="{{ $navIs('/') ? 'active' : '' }}">
              <i class="ti ti-layout-dashboard"></i><span>Dashboard</span>
            </a>
          </li>

          <li class="menu-title"><span>Workspace</span></li>

          @php($projectsActive = $navStarts('/projects') || $navStarts('/milestones'))
          <li class="submenu">
            <a href="#" class="{{ $projectsActive ? 'active subdrop' : '' }}">
              <i class="ti ti-briefcase"></i><span>Projects</span><span class="menu-arrow"></span>
            </a>
            <ul>
              <li class="{{ $navStarts('/projects') && !$navIs('/projects/board') ? 'active' : '' }}">
                <a href="{{ url('/projects') }}" class="{{ $navStarts('/projects') && !$navIs('/projects/board') ? 'active' : '' }}">
                  <span>All Projects</span>
                </a>
              </li>
              <li class="{{ $navIs('/projects/board') ? 'active' : '' }}">
                <a href="{{ url('/projects/board') }}" class="{{ $navIs('/projects/board') ? 'active' : '' }}">
                  <span>Project Board</span>
                </a>
              </li>
              <li class="{{ $navStarts('/milestones') ? 'active' : '' }}">
                <a href="{{ url('/milestones') }}" class="{{ $navStarts('/milestones') ? 'active' : '' }}">
                  <span>Milestones</span>
                </a>
              </li>
            </ul>
          </li>

          @php($tasksActive = $navStarts('/tasks') || $navStarts('/kanban'))
          <li class="submenu">
            <a href="#" class="{{ $tasksActive ? 'active subdrop' : '' }}">
              <i class="ti ti-list-check"></i><span>Tasks</span><span class="menu-arrow"></span>
            </a>
            <ul>
              <li class="{{ $navIs('/tasks', 'me') ? 'active' : '' }}">
                <a href="{{ url('/tasks') }}?assignee=me" class="{{ $navIs('/tasks', 'me') ? 'active' : '' }}">
                  <span>My Tasks</span>
                </a>
              </li>
              <li class="{{ $navStarts('/tasks') && ($currentQuery['assignee'] ?? null) !== 'me' ? 'active' : '' }}">
                <a href="{{ url('/tasks') }}" class="{{ $navStarts('/tasks') && ($currentQuery['assignee'] ?? null) !== 'me' ? 'active' : '' }}">
                  <span>All Tasks</span>
                </a>
              </li>
              <li class="{{ $navStarts('/kanban') ? 'active' : '' }}">
                <a href="{{ url('/kanban') }}" class="{{ $navStarts('/kanban') ? 'active' : '' }}">
                  <span>Task Board</span>
                </a>
              </li>
            </ul>
          </li>

          <li class="{{ $navStarts('/calendar') ? 'active' : '' }}">
            <a href="{{ url('/calendar') }}" class="{{ $navStarts('/calendar') ? 'active' : '' }}">
              <i class="ti ti-calendar"></i><span>Calendar</span>
            </a>
          </li>
          <li class="{{ $navStarts('/time-tracking') ? 'active' : '' }}">
            <a href="{{ url('/time-tracking') }}" class="{{ $navStarts('/time-tracking') ? 'active' : '' }}">
              <i class="ti ti-stopwatch"></i><span>Time Tracking</span>
            </a>
          </li>
          <li class="{{ $navStarts('/notes') ? 'active' : '' }}">
            <a href="{{ url('/notes') }}" class="{{ $navStarts('/notes') ? 'active' : '' }}">
              <i class="ti ti-notes"></i><span>Notes</span>
            </a>
          </li>
          <li class="{{ $navStarts('/messages') ? 'active' : '' }}">
            <a href="{{ url('/messages') }}" class="{{ $navStarts('/messages') ? 'active' : '' }}">
              <i class="ti ti-messages"></i><span>Messages</span>
              <span class="count {{ $unreadMessagesCount > 0 ? '' : 'd-none' }}" id="sidebarUnreadMessagesCount">{{ $unreadMessagesCount > 9 ? '9+' : $unreadMessagesCount }}</span>
            </a>
          </li>
          <li class="{{ $navStarts('/calls') ? 'active' : '' }}">
            <a href="{{ route('calls.history') }}" class="{{ $navStarts('/calls') ? 'active' : '' }}">
              <i class="ti ti-phone-call"></i><span>Call History</span>
            </a>
          </li>
          <li class="{{ $navStarts('/files') ? 'active' : '' }}">
            <a href="{{ url('/files') }}" class="{{ $navStarts('/files') ? 'active' : '' }}">
              <i class="ti ti-folders"></i><span>File Manager</span>
            </a>
          </li>

          <li class="menu-title"><span>People Management</span></li>
          <li class="{{ $navStarts('/employees') ? 'active' : '' }}">
            <a href="{{ url('/employees') }}" class="{{ $navStarts('/employees') ? 'active' : '' }}">
              <i class="ti ti-users"></i><span>Employees</span>
            </a>
          </li>
          <li class="{{ $navStarts('/departments') ? 'active' : '' }}">
            <a href="{{ url('/departments') }}" class="{{ $navStarts('/departments') ? 'active' : '' }}">
              <i class="ti ti-building-community"></i><span>Departments &amp; Teams</span>
            </a>
          </li>
          <li class="{{ $navStarts('/attendance') ? 'active' : '' }}">
            <a href="{{ url('/attendance') }}" class="{{ $navStarts('/attendance') ? 'active' : '' }}">
              <i class="ti ti-clock"></i><span>Attendance</span>
            </a>
          </li>
          <li class="{{ $navStarts('/timeline') ? 'active' : '' }}">
            <a href="{{ url('/timeline') }}" class="{{ $navStarts('/timeline') ? 'active' : '' }}">
              <i class="ti ti-timeline"></i><span>Employee Timeline</span>
            </a>
          </li>

          <li class="menu-title"><span>Performance</span></li>
          <li class="{{ $navStarts('/kpis') ? 'active' : '' }}">
            <a href="{{ url('/kpis') }}" class="{{ $navStarts('/kpis') ? 'active' : '' }}">
              <i class="ti ti-target"></i><span>KPI Management</span>
            </a>
          </li>
          <li class="{{ $navStarts('/reviews') ? 'active' : '' }}">
            <a href="{{ url('/reviews') }}" class="{{ $navStarts('/reviews') ? 'active' : '' }}">
              <i class="ti ti-award"></i><span>Performance Reviews</span>
            </a>
          </li>
          <li class="{{ $navStarts('/reports') ? 'active' : '' }}">
            <a href="{{ url('/reports') }}" class="{{ $navStarts('/reports') ? 'active' : '' }}">
              <i class="ti ti-report-analytics"></i><span>Reports &amp; Analytics</span>
            </a>
          </li>
          <li class="{{ $navStarts('/analytics') ? 'active' : '' }}">
            <a href="{{ url('/analytics') }}" class="{{ $navStarts('/analytics') ? 'active' : '' }}">
              <i class="ti ti-chart-dots"></i><span>Analytics</span>
            </a>
          </li>

          @php($canAdmin = $authUser && $authUser->can('users.view'))
          @if($canAdmin || ($authUser && $authUser->can('roles.view')) || $isAdmin)
            <li class="menu-title"><span>Administration</span></li>
            @if($authUser && $authUser->can('users.view'))
              <li class="{{ $navStarts('/admin/users') ? 'active' : '' }}">
                <a href="{{ url('/admin/users') }}" class="{{ $navStarts('/admin/users') ? 'active' : '' }}">
                  <i class="ti ti-user-cog"></i><span>User Management</span>
                </a>
              </li>
            @endif
            @if($authUser && ($authUser->can('roles.view') || $authUser->can('permissions.view')))
              <li class="{{ $navStarts('/admin/roles') || $navStarts('/admin/permissions') ? 'active' : '' }}">
                <a href="{{ url('/admin/roles') }}" class="{{ $navStarts('/admin/roles') || $navStarts('/admin/permissions') ? 'active' : '' }}">
                  <i class="ti ti-shield-lock"></i><span>Roles &amp; Permissions</span>
                </a>
              </li>
            @endif
            @if($isAdmin)
              <li class="{{ $navStarts('/admin/settings') ? 'active' : '' }}">
                <a href="{{ url('/admin/settings') }}" class="{{ $navStarts('/admin/settings') ? 'active' : '' }}">
                  <i class="ti ti-settings"></i><span>Organization Settings</span>
                </a>
              </li>
              <li class="{{ $navStarts('/admin/activity-logs') ? 'active' : '' }}">
                <a href="{{ url('/admin/activity-logs') }}" class="{{ $navStarts('/admin/activity-logs') ? 'active' : '' }}">
                  <i class="ti ti-terminal-2"></i><span>Activity Logs</span>
                </a>
              </li>
            @endif
          @endif

          <li class="menu-title" id="sidebarNoResults" style="display:none;"><span>No matching menu</span></li>
        </ul>
      </div>
    </div>
  </div>

  {{-- Sidebar footer: user profile --}}
  <div class="sidebar-footer">
    <div class="dropdown dropup wo-side-profile">
      <a href="#" class="d-flex align-items-center gap-2 text-decoration-none wo-side-profile-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        @if($profileImage)
          <img src="{{ asset('storage/' . $profileImage) }}" class="wo-side-avatar rounded-circle" alt="{{ $profileName }}">
        @else
          <span class="wo-side-avatar rounded-circle d-inline-flex align-items-center justify-content-center fw-semibold">{{ strtoupper(substr($profileName, 0, 1)) }}</span>
        @endif
        <span class="wo-side-profile-meta">
          <span class="d-block fw-semibold text-truncate" style="font-size:.82rem;">{{ $profileName }}</span>
          <span class="d-block text-truncate" style="font-size:.72rem; opacity:.65;">{{ $profileRole }}</span>
        </span>
        <i class="ti ti-chevron-up ms-auto" style="font-size:.85rem; opacity:.6;"></i>
      </a>
      <ul class="dropdown-menu wo-side-profile-menu">
        <li><a class="dropdown-item" href="{{ route('settings.profile') }}"><i class="ti ti-user me-2"></i>My Profile</a></li>
        <li><a class="dropdown-item" href="{{ route('settings.security') }}"><i class="ti ti-shield-lock me-2"></i>Security Settings</a></li>
        @if($isAdmin)
          <li><a class="dropdown-item" href="{{ url('/admin/settings') }}"><i class="ti ti-settings me-2"></i>Organization Settings</a></li>
        @endif
        <li><hr class="dropdown-divider"></li>
        <li>
          <form method="POST" action="{{ route('logout') }}" data-logout-form>
            @csrf
            <button type="submit" class="dropdown-item text-danger"><i class="ti ti-logout me-2"></i>Sign Out</button>
          </form>
        </li>
      </ul>
    </div>
  </div>
</div>

<script>
(function () {
  var input = document.getElementById('sidebarMenuSearch');
  var list = document.getElementById('sidebarNavList');
  var empty = document.getElementById('sidebarNoResults');
  if (!input || !list) return;

  input.addEventListener('input', function () {
    var q = this.value.trim().toLowerCase();
    var anyVisible = false;

    list.querySelectorAll('li').forEach(function (li) {
      if (li.classList.contains('menu-title')) return;
      var text = li.textContent.toLowerCase();
      var match = q === '' || text.indexOf(q) !== -1;
      li.style.display = match ? '' : 'none';
      if (match) anyVisible = true;
    });

    // Submenu parents: show if any child matches; expand them while searching
    list.querySelectorAll('li.submenu').forEach(function (parent) {
      var childMatch = parent.querySelectorAll('ul li').length &&
        Array.prototype.some.call(parent.querySelectorAll('ul li'), function (c) { return c.style.display !== 'none'; });
      var parentText = parent.querySelector(':scope > a span').textContent.toLowerCase();
      var selfMatch = q !== '' && parentText.indexOf(q) !== -1;
      parent.style.display = (childMatch || selfMatch) ? '' : 'none';
      if (q !== '') {
        parent.classList.toggle('subdrop', childMatch || selfMatch);
        var sub = parent.querySelector('ul');
        if (sub) sub.style.display = (childMatch || selfMatch) ? 'block' : 'none';
      }
      if (childMatch || selfMatch) anyVisible = true;
    });

    // Hide empty section titles
    list.querySelectorAll('li.menu-title').forEach(function (t) {
      var next = t.nextElementSibling, visible = false;
      while (next && !next.classList.contains('menu-title')) {
        if (next.style.display !== 'none') { visible = true; break; }
        next = next.nextElementSibling;
      }
      t.style.display = (q !== '' && !visible) ? 'none' : '';
    });

    if (empty) empty.style.display = (q !== '' && !anyVisible) ? '' : 'none';
    if (q === '') {
      // Restore natural submenu state
      list.querySelectorAll('li.submenu').forEach(function (p) {
        var sub = p.querySelector('ul');
        if (sub && !p.querySelector(':scope > a')?.classList.contains('subdrop')) sub.style.display = 'none';
      });
    }
  });

  // Close mobile sidebar after navigating
  document.querySelectorAll('#sidebarNavList a').forEach(function (a) {
    a.addEventListener('click', function () {
      if (a.parentElement.classList.contains('submenu') || !a.getAttribute('href') || a.getAttribute('href') === '#') return;

      var wrapper = document.querySelector('.main-wrapper');
      if (wrapper && wrapper.classList.contains('slide-nav')) {
        wrapper.classList.remove('slide-nav');
        var overlay = document.querySelector('.sidebar-overlay');
        if (overlay) overlay.classList.remove('opened');
        document.documentElement.classList.remove('menu-opened');
      }
    });
  });
})();
</script>
