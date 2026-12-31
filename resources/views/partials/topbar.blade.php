<header class="navbar-header">
  <div class="d-flex align-items-center gap-2 min-w-0">
    <button type="button" id="mobile_btn" class="mobile-btn btn btn-link p-0 text-dark" aria-label="Open menu">
      <i class="ti ti-menu-2" style="font-size: 22px;"></i>
    </button>
    <nav class="breadcrumb mb-0 d-none d-md-flex" aria-label="Breadcrumb" style="font-size: 0.8125rem;">
      <a class="breadcrumb-item text-muted text-decoration-none" href="{{ url('/') }}"><i class="ti ti-home"></i></a>
      @foreach($breadcrumbs ?? [] as $bc)
        @if(!empty($bc['href']))
          <a class="breadcrumb-item text-muted text-decoration-none" href="{{ $bc['href'] }}">{{ $bc['label'] }}</a>
        @elseif($loop->last)
          <span class="breadcrumb-item active" aria-current="page">{{ $bc['label'] }}</span>
        @else
          <span class="breadcrumb-item text-muted">{{ $bc['label'] }}</span>
        @endif
      @endforeach
    </nav>
  </div>

  <div class="topbar-menu page-container">
    <ul class="d-flex align-items-center gap-2 list-unstyled mb-0">
      <!-- Global Search -->
      <li class="header-item header-search">
        <div class="wo-search-box" style="width: 260px;">
          <i class="ti ti-search wo-search-icon"></i>
          <input type="text" id="globalSearchInput" class="wo-search-input" placeholder="Search..." autocomplete="off">
          <span class="wo-search-kbd">⌘K</span>
          <div id="globalSearchResults" class="wo-search-results"></div>
        </div>
      </li>

      <!-- Active Timer Widget -->
      <li class="header-item d-none d-lg-flex">
        <div class="wo-timer-chip" title="{{ $activeTimerTask ? $activeTimerTask['code'].': '.$activeTimerTask['title'] : 'Timer idle' }}">
          <span class="wo-timer-dot {{ ($activeTimer['isRunning'] ?? false) ? '' : 'paused' }}"></span>
          <a href="{{ url('/time-tracking') }}" class="text-reset text-decoration-none font-monospace" id="topbarTimerClock" data-seconds="{{ $activeTimerSeconds }}" data-running="{{ ($activeTimer['isRunning'] ?? false) ? 'true' : 'false' }}">{{ formatDuration($activeTimerSeconds) }}</a>
          @if($activeTimer['isRunning'] ?? false)
            <button type="button" class="btn btn-link p-0 text-muted" onclick="workosTimerAction('pause')" title="Pause timer"><i class="ti ti-player-pause"></i></button>
          @else
            <button type="button" class="btn btn-link p-0 text-primary" onclick="workosTimerAction('start')" title="Resume timer"><i class="ti ti-player-play"></i></button>
          @endif
          @if($activeTimerSeconds > 0)
            <button type="button" class="btn btn-link p-0 text-danger" onclick="workosTimerAction('stop')" title="Stop &amp; log time"><i class="ti ti-player-stop"></i></button>
          @endif
        </div>
      </li>

      <!-- Quick Create -->
      <li class="header-item dropdown">
        <button type="button" class="topbar-link bg-primary border-0 text-white d-inline-flex align-items-center gap-1" data-bs-toggle="dropdown" aria-expanded="false" style="width:auto;padding:8px 14px;border-radius:6px;">
          <i class="ti ti-plus"></i><span class="d-none d-sm-inline">New</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size: 0.8125rem; min-width: 200px;">
          @can('create', \App\Models\Tasks\Task::class)
            <li><a class="dropdown-item py-2" href="#" data-bs-toggle="modal" data-bs-target="#quickTaskModal"><i class="ti ti-checkbox me-2 text-primary"></i>New Task</a></li>
          @endcan
          @can('create', \App\Models\Projects\Project::class)
            <li><a class="dropdown-item py-2" href="#" data-bs-toggle="modal" data-bs-target="#quickProjectModal"><i class="ti ti-briefcase me-2 text-primary"></i>New Project</a></li>
          @endcan
          <li><a class="dropdown-item py-2" href="{{ url('/notes') }}"><i class="ti ti-notes me-2 text-primary"></i>New Note</a></li>
          <li><a class="dropdown-item py-2" href="{{ url('/calendar') }}"><i class="ti ti-calendar-plus me-2 text-primary"></i>Schedule Event</a></li>
          <li><a class="dropdown-item py-2" href="{{ url('/time-tracking') }}"><i class="ti ti-stopwatch me-2 text-primary"></i>Log Time</a></li>
        </ul>
      </li>

      <!-- Messages shortcut -->
      <li class="header-item">
        <a href="{{ url('/messages') }}" class="topbar-link position-relative" title="Internal Messages">
          <i class="ti ti-messages"></i>
          <span class="notification-badge {{ $unreadMessagesCount > 0 ? '' : 'd-none' }}" id="topbarUnreadMessagesIndicator"></span>
        </a>
      </li>

      <!-- Notifications -->
      <li class="header-item dropdown">
        <button type="button" class="topbar-link position-relative bg-transparent border" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
          <i class="ti ti-bell"></i>
          @if($unreadNotificationsCount > 0)<span class="notification-badge"></span>@endif
        </button>
        <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width: 320px;">
          <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
            <span class="fw-semibold small">Notifications</span>
            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 12px;" onclick="markNotificationsRead()">Mark all read</button>
          </div>
          <div class="notification-body overflow-auto">
            @forelse($notifications as $n)
              <a href="{{ $n['href'] ?? '#' }}" class="dropdown-item px-3 py-2 border-bottom text-wrap">
                <div class="d-flex align-items-center justify-content-between gap-2">
                  <span class="fw-medium small">{{ $n['title'] ?? '' }}</span>
                  @if(!($n['read'] ?? true))<span class="wo-badge wo-badge-primary wo-notif-unread-badge">New</span>@endif
                </div>
                <div class="text-muted" style="font-size: 12px;">{{ $n['detail'] ?? '' }} · {{ $n['time'] ?? '' }}</div>
              </a>
            @empty
              <div class="text-center text-muted small py-4">No notifications</div>
            @endforelse
          </div>
        </div>
      </li>

      <!-- Theme Toggle -->
      <li class="header-item">
        <button type="button" class="topbar-link bg-transparent border" onclick="toggleWorkosTheme()" title="Toggle light/dark theme" aria-label="Toggle theme">
          <i id="themeToggleIcon" class="ti ti-moon"></i>
        </button>
      </li>

      <!-- User Profile -->
      <li class="header-item nav-user dropdown">
        <button type="button" class="btn btn-link p-0 text-decoration-none d-flex align-items-center gap-2 border-0 bg-transparent" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="wo-avatar" style="background-color: {{ $currentUser['color'] ?? '#E41F07' }}">{{ $currentUser['initials'] ?? 'U' }}</span>
          <span class="d-none d-xl-block text-start">
            <span class="d-block fw-semibold" style="font-size: 0.78rem; line-height: 1.2; color: var(--wo-text);">{{ $currentUser['name'] ?? '' }}</span>
            <span class="d-block text-muted" style="font-size: 0.68rem; line-height: 1.2;">{{ $currentUser['role'] ?? 'Employee' }}</span>
          </span>
          <i class="ti ti-chevron-down text-muted d-none d-xl-inline" style="font-size: 11px;"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width: 230px; font-size: 0.8125rem;">
          <div class="px-3 py-2 border-bottom">
            <div class="fw-semibold">{{ $authUser?->name ?? $currentUser['name'] ?? '' }}</div>
            <div class="text-muted small">{{ $authUser?->roles->first()?->name ?? $currentUser['role'] ?? 'Employee' }}</div>
          </div>
          <a class="dropdown-item py-2" href="{{ $authUser?->employeeProfile ? url('/employees/'.$authUser->employeeProfile->id) : url('/employees') }}"><i class="ti ti-user me-2"></i>My Profile</a>
          <a class="dropdown-item py-2" href="{{ url('/attendance') }}"><i class="ti ti-clock me-2"></i>Attendance</a>
          @if($isAdmin)
            <a class="dropdown-item py-2" href="{{ url('/admin/settings') }}"><i class="ti ti-settings me-2"></i>Organization Settings</a>
          @endif
          @if(session()->has('impersonation_original_id'))
            <form method="POST" action="{{ route('impersonate.leave') }}">
              @csrf
              <button type="submit" class="dropdown-item py-2 text-warning"><i class="ti ti-user-off me-2"></i>Exit impersonation</button>
            </form>
          @endif
          <div class="dropdown-divider"></div>
          <form method="POST" action="{{ route('logout') }}" data-logout-form>
            @csrf
            <button type="submit" class="dropdown-item py-2 text-danger"><i class="ti ti-logout me-2"></i>Sign out</button>
          </form>
        </div>
      </li>
    </ul>
  </div>
</header>
