/* Authentication page */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('loginForm');
    if (!form) return;

    const username = form.querySelector('#username');
    username?.focus();

    form.addEventListener('submit', function () {
      const button = form.querySelector('[type="submit"]');
      if (!button) return;
      button.disabled = true;
      button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Signing in…';
    });
  });
})();
