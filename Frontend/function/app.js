/* Core UI behaviour and smooth module navigation */
(function () {
  'use strict';

  const DMW = window.DMW || {};
  DMW.csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  DMW.pageGeneration = DMW.pageGeneration || 0;

  DMW.fetchJSON = async function (url, options = {}) {
    const response = await fetch(url, {
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
        ...(options.body ? { 'Content-Type': 'application/json' } : {}),
        ...(options.headers || {}),
      },
      credentials: 'same-origin',
      ...options,
    });

    if (!response.ok) {
      throw new Error('Request failed (' + response.status + ')');
    }

    return response.json();
  };

  DMW.escape = function (value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
  };

  /* ---------------------------------------------------------------------
   * Global delegated interactions
   * ------------------------------------------------------------------ */

  document.addEventListener('click', function (event) {
    const sidebarToggle = event.target.closest('[data-sidebar-toggle]');
    if (sidebarToggle) {
      document.getElementById('appSidebar')?.classList.toggle('show');
      document.getElementById('sidebarBackdrop')?.classList.toggle('show');
      return;
    }

    const passwordToggle = event.target.closest('[data-toggle-password]');
    if (passwordToggle) {
      const target = document.getElementById(passwordToggle.dataset.togglePassword);
      if (!target) return;
      const showing = target.type === 'text';
      target.type = showing ? 'password' : 'text';
      passwordToggle.innerHTML = showing ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
      passwordToggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    }
  });

  document.getElementById('sidebarBackdrop')?.addEventListener('click', function () {
    document.getElementById('appSidebar')?.classList.remove('show');
    this.classList.remove('show');
  });

  /* Sticky action cells need a temporary higher stacking context while their
     dropdown is open, otherwise later rows can paint over the menu. */
  document.addEventListener('show.bs.dropdown', function (event) {
    event.target.closest('td')?.classList.add('dropdown-open');
  });
  document.addEventListener('hidden.bs.dropdown', function (event) {
    event.target.closest('td')?.classList.remove('dropdown-open');
  });

  /* ---------------------------------------------------------------------
   * Confirmation dialog
   * ------------------------------------------------------------------ */

  let confirmModal = null;
  let formToConfirm = null;

  function initConfirmModal() {
    const el = document.getElementById('confirmModal');
    if (!el || !window.bootstrap || confirmModal) return;

    confirmModal = new bootstrap.Modal(el);
    const title = el.querySelector('[data-confirm-title]');
    const text = el.querySelector('[data-confirm-text]');
    const accept = el.querySelector('[data-confirm-accept]');
    const cancel = el.querySelector('.modal-footer [data-bs-dismiss="modal"]');

    document.addEventListener('submit', function (event) {
      if (event.defaultPrevented) return;

      const form = event.target.closest('form[data-confirm]');
      if (!form || form.dataset.confirmed === '1') return;

      event.preventDefault();
      formToConfirm = form;

      if (title) title.textContent = form.dataset.confirmTitle || 'Please confirm';
      if (text) text.textContent = form.dataset.confirm || 'Continue with this action?';

      if (accept) {
        accept.textContent = form.dataset.confirmAccept || 'Confirm';
        accept.className = 'btn btn-sm ' + (form.dataset.confirmTone === 'primary' ? 'btn-dmw' : 'btn-danger');
      }
      if (cancel) cancel.textContent = form.dataset.confirmCancel || 'Cancel';

      confirmModal.show();
    });

    accept?.addEventListener('click', function () {
      if (!formToConfirm) return;
      const form = formToConfirm;
      form.dataset.confirmed = '1';
      confirmModal.hide();
      form.requestSubmit();
      formToConfirm = null;
    });

    el.addEventListener('hidden.bs.modal', function () {
      formToConfirm = null;
    });
  }

  /* ---------------------------------------------------------------------
   * Page-level UI initialisation
   * ------------------------------------------------------------------ */

  function initFlashes() {
    document.querySelectorAll('.flash').forEach(function (flash) {
      if (flash.dataset.bound === '1') return;
      flash.dataset.bound = '1';

      flash.querySelector('.btn-close')?.addEventListener('click', () => flash.remove());
      window.setTimeout(() => {
        flash.style.transition = 'opacity .25s';
        flash.style.opacity = '0';
        window.setTimeout(() => flash.remove(), 260);
      }, 6500);
    });
  }

  function initTooltips() {
    if (!window.bootstrap) return;
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
      if (bootstrap.Tooltip.getInstance(el)) return;
      new bootstrap.Tooltip(el);
    });
  }

  function initActiveSidebar() {
    document.querySelector('.sidebar .nav-link.active')?.scrollIntoView({ block: 'nearest' });
  }

  DMW.initPage = function () {
    initFlashes();
    initTooltips();
    initActiveSidebar();
  };

  /* ---------------------------------------------------------------------
   * Smooth module navigation
   * ------------------------------------------------------------------ */

  let progressTimer = null;
  let navigationToken = 0;
  let navigationController = null;

  function progressStart() {
    let bar = document.getElementById('dmwProgress');
    if (!bar) {
      bar = document.createElement('div');
      bar.id = 'dmwProgress';
      document.body.appendChild(bar);
    }

    bar.style.width = '12%';
    bar.style.opacity = '1';
    window.clearTimeout(progressTimer);
    progressTimer = window.setTimeout(() => { bar.style.width = '70%'; }, 180);
  }

  function progressDone() {
    const bar = document.getElementById('dmwProgress');
    if (!bar) return;

    window.clearTimeout(progressTimer);
    bar.style.width = '100%';
    window.setTimeout(() => {
      bar.style.opacity = '0';
      window.setTimeout(() => { bar.style.width = '0'; }, 220);
    }, 140);
  }

  function shouldIntercept(link) {
    if (!document.querySelector('.app-shell')) return false;
    if (link.hasAttribute('data-no-ajax')) return false;
    if (link.hasAttribute('download')) return false;
    if (link.target && link.target !== '_self') return false;

    const rawHref = link.getAttribute('href') || '';
    if (!rawHref || rawHref.startsWith('#')) return false;

    const url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin) return false;
    if (url.pathname.startsWith('/assets/')) return false;
    if (/\/(export|print)(\/|$|\?)/i.test(url.pathname)) return false;
    if (/\.(pdf|csv|xlsx)$/i.test(url.pathname)) return false;

    return true;
  }

  function styleExists(href) {
    return Array.from(document.querySelectorAll('head link[rel="stylesheet"]'))
      .some((link) => link.getAttribute('href') === href);
  }

  async function navigate(url, push = true) {
    const token = ++navigationToken;

    // A newer navigation supersedes the one in flight.
    navigationController?.abort();
    const controller = new AbortController();
    navigationController = controller;

    progressStart();

    try {
      const response = await fetch(url, {
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'text/html,application/xhtml+xml',
        },
        credentials: 'same-origin',
        redirect: 'follow',
        signal: controller.signal,
      });

      if (token !== navigationToken) return;
      if (!response.ok) throw new Error('Navigation failed');

      const contentType = response.headers.get('content-type') || '';
      if (!contentType.includes('text/html')) {
        window.location.href = url;
        return;
      }

      if (response.redirected && new URL(response.url).pathname === '/login') {
        window.location.href = response.url;
        return;
      }

      const html = await response.text();
      if (token !== navigationToken) return;

      const doc = new DOMParser().parseFromString(html, 'text/html');
      const newMain = doc.querySelector('.main-area');
      const oldMain = document.querySelector('.main-area');

      if (!newMain || !oldMain) {
        window.location.href = url;
        return;
      }

      // Release chart and tooltip instances before replacing the content.
      if (window.Chart) {
        oldMain.querySelectorAll('canvas').forEach((canvas) => {
          Chart.getChart(canvas)?.destroy();
        });
        // Dashboard instances share this registry across navigations. Drop the
        // stale destroyed instances so a later visit does not dispose them twice.
        window.__dmwDashboardCharts = {};
      }
      if (window.bootstrap) {
        oldMain.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
          bootstrap.Tooltip.getInstance(el)?.dispose();
        });
        oldMain.querySelectorAll('.modal.show').forEach((el) => {
          bootstrap.Modal.getInstance(el)?.hide();
        });
      }

      // Load any page-specific stylesheet that the target page needs.
      doc.querySelectorAll('head link[rel="stylesheet"]').forEach((link) => {
        const href = link.getAttribute('href');
        if (href && !styleExists(href)) {
          const clone = document.createElement('link');
          clone.rel = 'stylesheet';
          clone.href = href;
          document.head.appendChild(clone);
        }
      });

      oldMain.innerHTML = newMain.innerHTML;
      document.title = doc.title;

      if (push) {
        window.history.pushState({ dmw: true }, '', url);
      }

      // Keep the persistent sidebar in sync with the new page.
      const oldSidebar = document.getElementById('appSidebar');
      const newSidebar = doc.getElementById('appSidebar');
      if (oldSidebar && newSidebar) {
        const oldLinks = Array.from(oldSidebar.querySelectorAll('.nav-link'));
        oldLinks.forEach((link) => link.classList.remove('active'));
        newSidebar.querySelectorAll('.nav-link.active').forEach((active) => {
          const href = active.getAttribute('href');
          const match = oldLinks.find((link) => link.getAttribute('href') === href);
          match?.classList.add('active');
        });
      }

      // Replace only page-level scripts. Core scripts stay loaded once.
      DMW.pageGeneration += 1;
      document.querySelectorAll('script[data-dmw-page-script="1"]').forEach((script) => script.remove());
      const pageScripts = Array.from(doc.body.querySelectorAll('script'))
        .filter((script) => !script.hasAttribute('data-dmw-core'));

      for (const script of pageScripts) {
        if (token !== navigationToken) return;

        await new Promise((resolve) => {
          const clone = document.createElement('script');
          clone.dataset.dmwPageScript = '1';
          Array.from(script.attributes).forEach((attr) => clone.setAttribute(attr.name, attr.value));

          if (script.src) {
            clone.async = false;
            clone.onload = resolve;
            clone.onerror = resolve;
            clone.src = script.src;
            document.body.appendChild(clone);
          } else {
            clone.textContent = script.textContent;
            document.body.appendChild(clone);
            resolve();
          }
        });
      }

      if (token !== navigationToken) return;

      window.scrollTo(0, 0);
      DMW.initPage();
      document.dispatchEvent(new CustomEvent('dmw:page-loaded'));
    } catch (error) {
      if (error?.name === 'AbortError') return;
      window.location.href = url;
    } finally {
      if (token === navigationToken) progressDone();
    }
  }

  document.addEventListener('click', function (event) {
    if (event.defaultPrevented || event.button !== 0) return;
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    const link = event.target.closest('a[href]');
    if (!link || !shouldIntercept(link)) return;

    const url = link.href;
    if (url === window.location.href) return;

    event.preventDefault();
    navigate(url);
  });

  window.addEventListener('popstate', function () {
    navigate(window.location.href, false);
  });

  document.addEventListener('DOMContentLoaded', function () {
    initConfirmModal();
    DMW.initPage();

    // Mark the page-level scripts so they can be replaced on the next
    // in-app navigation without touching the core scripts.
    document.querySelectorAll('body script:not([data-dmw-core])').forEach(function (script) {
      script.dataset.dmwPageScript = '1';
    });
  });

  DMW.navigate = navigate;

  window.DMW = DMW;
})();
