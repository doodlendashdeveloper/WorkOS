<div class="wo-page-preloader" id="woPagePreloader" role="status" aria-live="polite" aria-label="Loading page">
  <span class="wo-page-preloader-spinner" aria-hidden="true"></span>
</div>
<script>
(() => {
  const preloader = document.getElementById('woPagePreloader');
  if (!preloader) return;

  const hidePreloader = () => {
    preloader.classList.add('is-hidden');
    preloader.setAttribute('aria-hidden', 'true');
  };
  const showPreloader = () => {
    preloader.classList.remove('is-hidden');
    preloader.removeAttribute('aria-hidden');
  };
  const showSubmitSpinner = (form, submitter) => {
    const button = submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement
      ? submitter
      : form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
    if (!(button instanceof HTMLButtonElement || button instanceof HTMLInputElement) || button.disabled || button.dataset.woLoading === '1') return;

    button.dataset.woLoading = '1';
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');

    const spinner = document.createElement('span');
    spinner.className = `spinner-border spinner-border-sm ${button instanceof HTMLInputElement ? 'ms-2' : 'me-2'}`;
    spinner.setAttribute('aria-hidden', 'true');
    if (button instanceof HTMLButtonElement) button.prepend(spinner);
    else button.insertAdjacentElement('afterend', spinner);
  };

  if (document.readyState === 'complete') hidePreloader();
  else window.addEventListener('load', hidePreloader, { once: true });
  window.addEventListener('pageshow', hidePreloader);

  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest?.('a[href]');
    if (!link || link.target || link.hasAttribute('download') || link.hasAttribute('data-bs-toggle') || link.getAttribute('href')?.startsWith('#')) return;

    let destination;
    try { destination = new URL(link.href, window.location.href); } catch { return; }
    if (destination.origin !== window.location.origin || destination.href === window.location.href) return;
    queueMicrotask(() => {
      if (!event.defaultPrevented) showPreloader();
    });
  });

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.method.toLowerCase() === 'get' || (form.target && form.target !== '_self')) return;
    let destination;
    try { destination = new URL(form.action, window.location.href); } catch { return; }
    if (destination.origin !== window.location.origin) return;
    queueMicrotask(() => {
      if (event.defaultPrevented) return;
      showSubmitSpinner(form, event.submitter);
    });
  });
})();
</script>
