(function () {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const appUrl = document.querySelector('meta[name="app-url"]')?.getAttribute('content') || '';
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

    // Task assignees use Select2 for compact, tag-style multi-selection.
    if (window.jQuery && window.jQuery.fn.select2) {
      window.jQuery('.task-assignee-select').each(function () {
        const $select = window.jQuery(this);
        if ($select.hasClass('select2-hidden-accessible')) return;

        const $modal = $select.closest('.modal');
        $select.select2({
          closeOnSelect: false,
          allowClear: true,
          placeholder: $select.data('placeholder') || 'Select assignees',
          width: '100%',
          dropdownParent: $modal.length ? $modal : undefined,
        });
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
            const res = await fetch(`${appUrl}/api/search?q=${encodeURIComponent(q)}`);
            const data = await res.json();
            if (!data.results.length) {
              searchResults.innerHTML = '<div class="p-3 text-muted small">No matching records found.</div>';
            } else {
              searchResults.innerHTML = data.results
                .map(
                  (r) => `
                  <a href="${r.href}" class="d-flex align-items-center gap-2 px-3 py-2 border-bottom text-decoration-none" style="color: var(--wo-text); border-color: var(--wo-border) !important;">
                    <i class="ti ${r.icon}"></i>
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
    const res = await fetch(`${appUrl}/api/timer/${action}`, {
      method: 'POST',
      headers: apiHeaders,
      body: JSON.stringify({ taskId, description })
    });
    if (res.ok) window.location.reload();
  };

  // 6. Mark notifications read
  window.markNotificationsRead = async function () {
    await fetch(`${appUrl}/api/notifications/read-all`, { method: 'POST', headers: apiHeaders });
    document.querySelectorAll('.wo-notif-dot, .wo-notif-unread-badge').forEach((el) => el.remove());
  };

  // 7. SweetAlert2 toasts + confirmations (submission feedback = toast, destructive actions = swal)
  window.woToast = function (message, type) {
    type = type || 'success';
    if (!window.Swal) {
      if (type === 'error') window.alert(message);
      return;
    }
    window.Swal.fire({
      icon: type === 'error' ? 'error' : type === 'warning' ? 'warning' : 'success',
      title: message,
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3500,
      timerProgressBar: true,
    });
  };

  window.woConfirm = function (opts) {
    opts = opts || {};
    if (!window.Swal) return Promise.resolve(window.confirm(opts.text || opts.title || 'Are you sure?'));
    return window.Swal.fire({
      icon: opts.icon || 'warning',
      title: opts.title || 'Are you sure?',
      text: opts.text || '',
      showCancelButton: true,
      confirmButtonText: opts.confirmText || 'Yes, proceed',
      cancelButtonText: 'Cancel',
      confirmButtonColor: '#E41F07',
      reverseButtons: true,
    }).then((r) => r.isConfirmed);
  };

  function showFormSubmitLoading(form, submitter) {
    const button = submitter instanceof HTMLButtonElement
      ? submitter
      : form.querySelector('button[type="submit"], button:not([type])');
    if (!(button instanceof HTMLButtonElement) || button.disabled || button.dataset.woLoading === '1') return;

    button.dataset.woLoading = '1';
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');

    const spinner = document.createElement('span');
    spinner.className = 'spinner-border spinner-border-sm me-2';
    spinner.setAttribute('aria-hidden', 'true');
    button.prepend(spinner);
  }

  document.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-logout-form]')) return;
    if (form.dataset.logoutPending === '1') {
      event.preventDefault();
      return;
    }

    event.preventDefault();
    form.dataset.logoutPending = '1';
    showFormSubmitLoading(form, event.submitter);
    if (window.Swal) {
      window.Swal.fire({
        title: 'Logging out…',
        text: 'Please don’t close this window while we sign you out.',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: () => window.Swal.showLoading(),
      });
    }

    window.setTimeout(() => HTMLFormElement.prototype.submit.call(form), 300);
  });

  // Intercept any <form data-confirm="..."> submission with a SweetAlert confirm.
  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset || !form.dataset.confirm) return;
    if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }
    e.preventDefault();
    window.woConfirm({
      title: 'Please confirm',
      text: form.dataset.confirm,
      confirmText: form.dataset.confirmBtn || 'Yes, proceed',
    }).then((ok) => {
      if (ok) { form.dataset.confirmed = '1'; form.requestSubmit(); }
    });
  });

  // Flash messages -> toasts
  if (window.WORKOS_FLASH) {
    ['success', 'error', 'warning', 'info'].forEach((k) => {
      if (window.WORKOS_FLASH[k]) window.woToast(window.WORKOS_FLASH[k], k === 'error' ? 'error' : k === 'warning' ? 'warning' : 'success');
    });
  }
})();
