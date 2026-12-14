<aside class="wo-sidebar" id="workosSidebar">
  <div class="wo-sidebar-header">
    <a href="{{ url('/') }}" class="wo-brand">
      <span class="wo-brand-mark">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
          <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
          <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
          <path d="M14 17.5h7M17.5 14v7"></path>
        </svg>
      </span>
      <span class="wo-brand-text">WorkOS</span>
    </a>
    <button type="button" class="wo-sidebar-toggle" onclick="toggleSidebarCollapse()" title="Toggle sidebar" aria-label="Toggle sidebar">
      <i class="bi bi-layout-sidebar-inset"></i>
    </button>
  </div>

  <nav class="wo-sidebar-nav" aria-label="Primary Navigation">
    <div class="wo-nav-group-label">Workspace</div>
    <a href="{{ url('/') }}" class="wo-nav-link {{ $currentPath === '/' ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Dashboard">
      <i class="bi bi-grid-1x2"></i>
      <span class="wo-nav-label">Dashboard</span>
    </a>
    <a href="{{ url('/tasks') }}?assignee=me" class="wo-nav-link {{ $currentPath === '/tasks' && ($currentQuery['assignee'] ?? null) === 'me' ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="My Tasks">
      <i class="bi bi-check2-circle"></i>
      <span class="wo-nav-label">My Tasks</span>
    </a>
    <a href="{{ url('/calendar') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/calendar') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="My Calendar">
      <i class="bi bi-calendar3"></i>
      <span class="wo-nav-label">My Calendar</span>
    </a>
    <a href="{{ url('/notes') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/notes') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="My Notes">
      <i class="bi bi-journal-text"></i>
      <span class="wo-nav-label">My Notes</span>
    </a>
    <a href="{{ url('/messages') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/messages') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Messages">
      <i class="bi bi-chat-dots"></i>
      <span class="wo-nav-label">Messages</span>
      @if($unreadMessagesCount > 0)
        <span class="wo-nav-badge">{{ $unreadMessagesCount }}</span>
      @endif
    </a>

    <div class="wo-nav-group-label">Work Management</div>
    <a href="{{ url('/projects') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/projects') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Projects">
      <i class="bi bi-folder2-open"></i>
      <span class="wo-nav-label">Projects</span>
    </a>
    <a href="{{ url('/tasks') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/tasks') && ($currentQuery['assignee'] ?? null) !== 'me' ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Tasks">
      <i class="bi bi-list-task"></i>
      <span class="wo-nav-label">Tasks</span>
    </a>
    <a href="{{ url('/kanban') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/kanban') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Kanban Boards">
      <i class="bi bi-kanban"></i>
      <span class="wo-nav-label">Kanban Boards</span>
    </a>
    <a href="{{ url('/milestones') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/milestones') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Milestones">
      <i class="bi bi-flag"></i>
      <span class="wo-nav-label">Milestones</span>
    </a>
    <a href="{{ url('/files') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/files') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="File Manager">
      <i class="bi bi-hdd-stack"></i>
      <span class="wo-nav-label">File Manager</span>
    </a>

    <div class="wo-nav-group-label">People Management</div>
    <a href="{{ url('/employees') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/employees') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Employees">
      <i class="bi bi-people"></i>
      <span class="wo-nav-label">Employees</span>
    </a>
    <a href="{{ url('/departments') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/departments') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Departments & Teams">
      <i class="bi bi-diagram-3"></i>
      <span class="wo-nav-label">Departments &amp; Teams</span>
    </a>
    <a href="{{ url('/attendance') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/attendance') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Attendance">
      <i class="bi bi-clock-history"></i>
      <span class="wo-nav-label">Attendance</span>
    </a>
    <a href="{{ url('/time-tracking') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/time-tracking') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Time Tracking">
      <i class="bi bi-stopwatch"></i>
      <span class="wo-nav-label">Time Tracking</span>
    </a>
    <a href="{{ url('/timeline') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/timeline') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Employee Timeline">
      <i class="bi bi-activity"></i>
      <span class="wo-nav-label">Employee Timeline</span>
    </a>

    <div class="wo-nav-group-label">Performance</div>
    <a href="{{ url('/kpis') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/kpis') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="KPI Management">
      <i class="bi bi-bullseye"></i>
      <span class="wo-nav-label">KPI Management</span>
    </a>
    <a href="{{ url('/reviews') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/reviews') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Performance Reviews">
      <i class="bi bi-award"></i>
      <span class="wo-nav-label">Performance Reviews</span>
    </a>
    <a href="{{ url('/reports') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/reports') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Reports & Analytics">
      <i class="bi bi-bar-chart-line"></i>
      <span class="wo-nav-label">Reports &amp; Analytics</span>
    </a>

    @php($canAdmin = $authUser && $authUser->can('users.view'))
    @if($canAdmin || ($authUser && $authUser->can('roles.view')) || $isAdmin)
      <div class="wo-nav-group-label">Administration</div>
      @if($authUser && $authUser->can('users.view'))
        <a href="{{ url('/admin/users') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/admin/users') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="User Management">
          <i class="bi bi-person-gear"></i>
          <span class="wo-nav-label">User Management</span>
        </a>
      @endif
      @if($authUser && ($authUser->can('roles.view') || $authUser->can('permissions.view')))
        <a href="{{ url('/admin/roles') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/admin/roles') || str_starts_with($currentPath, '/admin/permissions') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Roles & Permissions">
          <i class="bi bi-shield-lock"></i>
          <span class="wo-nav-label">Roles &amp; Permissions</span>
        </a>
      @endif
      @if($isAdmin)
        <a href="{{ url('/admin/settings') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/admin/settings') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Organization Settings">
          <i class="bi bi-sliders"></i>
          <span class="wo-nav-label">Organization Settings</span>
        </a>
        <a href="{{ url('/admin/activity-logs') }}" class="wo-nav-link {{ str_starts_with($currentPath, '/admin/activity-logs') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Activity Logs">
          <i class="bi bi-terminal"></i>
          <span class="wo-nav-label">Activity Logs</span>
        </a>
      @endif
    @endif
  </nav>

  <div class="wo-sidebar-footer">
    <span class="wo-avatar wo-avatar-sm" style="background-color: {{ $currentUser['color'] ?? '#6366F1' }}">{{ $currentUser['initials'] ?? 'U' }}</span>
    <div class="wo-sidebar-footer-text text-truncate">
      <div class="text-white fw-medium text-truncate">{{ $orgSettings['companyName'] ?? 'WorkOS' }}</div>
      <div style="font-size: 11px;">{{ $currentUser['role'] ?? 'Employee' }} Workspace</div>
    </div>
  </div>
</aside>
