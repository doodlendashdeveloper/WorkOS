(function () {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const apiHeaders = { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' };

  // 1. Theme persistence (WorkOS token + CRMS template data-bs-theme)
  const savedTheme = localStorage.getItem('workos_theme') || 'light';
  document.documentElement.setAttribute('data-theme', savedTheme);
  document.documentElement.setAttribute('data-bs-theme', savedTheme);

  window.toggleWorkosTheme = function () {
    const current = document.documentElement.getAttribute('data-theme') || 'light';
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    document.documentElement.setAttribute('data-bs-theme', next);
    localStorage.setItem('workos_theme', next);
    const icon = document.getElementById('themeToggleIcon');
    if (icon) {
      icon.className = next === 'dark' ? 'ti ti-sun' : 'ti ti-moon';
    }
  };

  // 2. Sidebar collapse persistence + mobile drawer
  if (window.innerWidth >= 992 && localStorage.getItem('workos_sidebar') === 'collapsed') {
    document.body.classList.add('sidebar-collapsed');
  }

  window.toggleSidebarCollapse = function () {
    if (window.innerWidth < 992) {
      document.body.classList.toggle('mobile-sidebar-open');
      return;
    }
    document.body.classList.toggle('sidebar-collapsed');
    localStorage.setItem(
      'workos_sidebar',
      document.body.classList.contains('sidebar-collapsed') ? 'collapsed' : 'expanded'
    );
  };

  window.closeMobileSidebar = function () {
    document.body.classList.remove('mobile-sidebar-open');
  };

  // Initialize Bootstrap tooltips for collapsed sidebar
  document.addEventListener('DOMContentLoaded', function () {
    const icon = document.getElementById('themeToggleIcon');
    if (icon) {
      icon.className = savedTheme === 'dark' ? 'ti ti-sun' : 'ti ti-moon';
    }
    document.documentElement.setAttribute('data-bs-theme', savedTheme);

    if (window.bootstrap) {
      document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        new window.bootstrap.Tooltip(el);
      });
    }

    // 3. Global search live fetch + Ctrl/Cmd+K shortcut
    const searchInput = document.getElementById('globalSearchInput');
    const searchResults = document.getElementById('globalSearchResults');
    let searchTimeout;

    document.addEventListener('keydown', (e) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        searchInput?.focus();
      }
    });

    if (searchInput && searchResults) {
      searchInput.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        const q = searchInput.value.trim();
        if (!q) {
          searchResults.classList.remove('show');
          searchResults.innerHTML = '';
          return;
        }
        searchTimeout = setTimeout(async () => {
          try {
            const res = await fetch(`/api/search?q=${encodeURIComponent(q)}`);
            const data = await res.json();
            if (!data.results.length) {
              searchResults.innerHTML = '<div class="p-3 text-muted small">No matching records found.</div>';
            } else {
              searchResults.innerHTML = data.results
                .map(
                  (r) => `
                  <a href="${r.href}" class="d-flex align-items-center gap-2 px-3 py-2 border-bottom text-decoration-none" style="color: var(--wo-text); border-color: var(--wo-border) !important;">
                    <i class="bi ${r.icon} text-primary"></i>
                    <div class="flex-grow-1 text-truncate">
                      <div class="fw-medium small text-truncate">${r.title}</div>
                      <div class="text-muted" style="font-size: 11px;">${r.type} · ${r.meta}</div>
                    </div>
                  </a>`
                )
                .join('');
            }
            searchResults.classList.add('show');
          } catch (err) {
            console.error(err);
          }
        }, 180);
      });

      document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
          searchResults.classList.remove('show');
        }
      });
    }

    // 4. Live ticking topbar timer
    const timerDisplay = document.getElementById('topbarTimerClock');
    if (timerDisplay) {
      let seconds = parseInt(timerDisplay.dataset.seconds || '0', 10);
      let running = timerDisplay.dataset.running === 'true';

      function fmt(s) {
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const sec = s % 60;
        return [h, m, sec].map((n) => String(n).padStart(2, '0')).join(':');
      }

      setInterval(() => {
        if (running) {
          seconds += 1;
          timerDisplay.textContent = fmt(seconds);
          const pageClock = document.getElementById('timePageClock');
          if (pageClock) pageClock.textContent = fmt(seconds);
        }
      }, 1000);
    }
  });

  // 5. Timer controls (topbar & time-tracking page)
  window.workosTimerAction = async function (action, taskId, description) {
    const res = await fetch(`/api/timer/${action}`, {
      method: 'POST',
      headers: apiHeaders,
      body: JSON.stringify({ taskId, description })
    });
    if (res.ok) window.location.reload();
  };

  // 6. Mark notifications read
  window.markNotificationsRead = async function () {
    await fetch('/api/notifications/read-all', { method: 'POST', headers: apiHeaders });
    document.querySelectorAll('.wo-notif-dot, .wo-notif-unread-badge').forEach((el) => el.remove());
  };
})();
