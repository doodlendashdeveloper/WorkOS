<header class="wo-topbar">
  <div class="d-flex align-items-center gap-3 min-w-0">
    <button type="button" class="wo-icon-btn d-lg-none" onclick="toggleSidebarCollapse()" aria-label="Open menu">
      <i class="bi bi-list"></i>
    </button>
    <nav class="wo-breadcrumb text-truncate" aria-label="Breadcrumb">
      <a href="{{ url('/') }}" class="d-none d-sm-inline"><i class="bi bi-house-door"></i></a>
      @foreach($breadcrumbs ?? [] as $bc)
        <span class="text-muted {{ $loop->first ? 'd-none d-sm-inline' : '' }}">/</span>
        @if(!empty($bc['href']))
          <a href="{{ $bc['href'] }}" class="text-truncate">{{ $bc['label'] }}</a>
        @else
          <span class="{{ $loop->last ? 'active' : '' }} text-truncate">{{ $bc['label'] }}</span>
        @endif
      @endforeach
    </nav>
  </div>

  <div class="d-flex align-items-center gap-2">
    <!-- Global Search -->
    <div class="wo-search-box">
      <i class="bi bi-search wo-search-icon"></i>
      <input type="text" id="globalSearchInput" class="wo-search-input" placeholder="Search projects, tasks, people..." autocomplete="off">
      <span class="wo-search-kbd">⌘K</span>
      <div id="globalSearchResults" class="wo-search-results"></div>
    </div>

    <!-- Active Timer Widget -->
    <div class="wo-timer-chip d-none d-md-inline-flex" title="{{ $activeTimerTask ? $activeTimerTask['code'].': '.$activeTimerTask['title'] : 'Timer idle' }}">
      <span class="wo-timer-dot {{ ($activeTimer['isRunning'] ?? false) ? '' : 'paused' }}"></span>
      <a href="{{ url('/time-tracking') }}" class="text-reset text-decoration-none font-monospace" id="topbarTimerClock" data-seconds="{{ $activeTimerSeconds }}" data-running="{{ ($activeTimer['isRunning'] ?? false) ? 'true' : 'false' }}">{{ formatDuration($activeTimerSeconds) }}</a>
      @if($activeTimer['isRunning'] ?? false)
        <button type="button" class="btn btn-link p-0 text-muted" onclick="workosTimerAction('pause')" title="Pause timer"><i class="bi bi-pause-fill"></i></button>
      @else
        <button type="button" class="btn btn-link p-0 text-primary" onclick="workosTimerAction('start')" title="Resume timer"><i class="bi bi-play-fill"></i></button>
      @endif
      @if($activeTimerSeconds > 0)
        <button type="button" class="btn btn-link p-0 text-danger" onclick="workosTimerAction('stop')" title="Stop &amp; log time"><i class="bi bi-stop-fill"></i></button>
      @endif
    </div>

    <!-- Quick Create -->
    <div class="dropdown">
      <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-plus-lg"></i>
        <span class="d-none d-sm-inline">New</span>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size: 0.8125rem; min-width: 190px;">
        <li><a class="dropdown-item py-2" href="#" data-bs-toggle="modal" data-bs-target="#quickTaskModal"><i class="bi bi-check2-square me-2 text-primary"></i>New Task</a></li>
        <li><a class="dropdown-item py-2" href="#" data-bs-toggle="modal" data-bs-target="#quickProjectModal"><i class="bi bi-folder-plus me-2 text-primary"></i>New Project</a></li>
        <li><a class="dropdown-item py-2" href="{{ url('/notes') }}"><i class="bi bi-journal-plus me-2 text-primary"></i>New Note</a></li>
        <li><a class="dropdown-item py-2" href="{{ url('/calendar') }}"><i class="bi bi-calendar-plus me-2 text-primary"></i>Schedule Event</a></li>
        <li><a class="dropdown-item py-2" href="{{ url('/time-tracking') }}"><i class="bi bi-stopwatch me-2 text-primary"></i>Log Time</a></li>
      </ul>
    </div>

    <!-- Messages shortcut -->
    <a href="{{ url('/messages') }}" class="wo-icon-btn" title="Internal Messages">
      <i class="bi bi-chat-left-text"></i>
      @if($unreadMessagesCount > 0)
        <span class="wo-notif-dot"></span>
      @endif
    </a>

    <!-- Notifications -->
    <div class="dropdown">
      <button type="button" class="wo-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
        <i class="bi bi-bell"></i>
        @if($unreadNotificationsCount > 0)
          <span class="wo-notif-dot"></span>
        @endif
      </button>
      <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width: 310px;">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom" style="border-color: var(--wo-border) !important;">
          <span class="fw-semibold small">Notifications</span>
          <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 12px;" onclick="markNotificationsRead()">Mark all read</button>
        </div>
        @foreach($notifications as $n)
          <a href="{{ $n['href'] ?? '#' }}" class="dropdown-item px-3 py-2 border-bottom text-wrap" style="border-color: var(--wo-border) !important;">
            <div class="d-flex align-items-center justify-content-between gap-2">
              <span class="fw-medium small">{{ $n['title'] ?? '' }}</span>
              @if(!($n['read'] ?? true))<span class="wo-badge wo-badge-primary wo-notif-unread-badge">New</span>@endif
            </div>
            <div class="text-muted" style="font-size: 12px;">{{ $n['detail'] ?? '' }} · {{ $n['time'] ?? '' }}</div>
          </a>
        @endforeach
      </div>
    </div>

    <!-- Theme Toggle -->
    <button type="button" class="wo-icon-btn" onclick="toggleWorkosTheme()" title="Toggle light/dark theme" aria-label="Toggle theme">
      <i id="themeToggleIcon" class="bi bi-moon"></i>
    </button>

    <!-- User Profile & Role Switcher -->
    <div class="dropdown">
      <button type="button" class="btn btn-link p-0 text-decoration-none d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="wo-avatar" style="background-color: {{ $currentUser['color'] ?? '#6366F1' }}">{{ $currentUser['initials'] ?? 'U' }}</span>
        <div class="d-none d-xl-block text-start">
          <div class="fw-semibold" style="font-size: 0.78rem; color: var(--wo-text); line-height: 1.2;">{{ $currentUser['name'] ?? '' }}</div>
          <div class="text-muted" style="font-size: 0.68rem; line-height: 1.2;">{{ $currentUser['role'] ?? 'Employee' }}</div>
        </div>
        <i class="bi bi-chevron-down text-muted d-none d-xl-inline" style="font-size: 11px;"></i>
      </button>
      <div class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width: 230px; font-size: 0.8125rem;">
        <div class="px-3 py-2 border-bottom" style="border-color: var(--wo-border) !important;">
          <div class="fw-semibold">{{ $currentUser['name'] ?? '' }}</div>
          <div class="text-muted small">{{ $currentUser['designation'] ?? '' }}</div>
        </div>
        <a class="dropdown-item py-2" href="{{ url('/employees/'.($currentUser['id'] ?? '')) }}"><i class="bi bi-person me-2"></i>My Profile</a>
        <a class="dropdown-item py-2" href="{{ url('/attendance') }}"><i class="bi bi-clock me-2"></i>Attendance</a>
        @if($isAdmin)
          <a class="dropdown-item py-2" href="{{ url('/admin/settings') }}"><i class="bi bi-gear me-2"></i>Organization Settings</a>
        @endif
        <div class="dropdown-divider"></div>
        <div class="px-3 py-1 text-muted" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em;">Preview Role (RBAC)</div>
        @foreach(['Admin', 'Manager', 'Employee'] as $r)
          <form action="{{ url('/switch-role') }}" method="POST" class="d-inline">
            @csrf
            <input type="hidden" name="role" value="{{ $r }}">
            <button type="submit" class="dropdown-item d-flex align-items-center justify-content-between py-1.5">
              <span>{{ $r }}</span>
              @if(($currentUser['role'] ?? null) === $r)<i class="bi bi-check2 text-primary"></i>@endif
            </button>
          </form>
        @endforeach
      </div>
    </div>
  </div>
</header>
