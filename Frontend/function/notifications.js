/* Toast notifications */
(function () {
  'use strict';

  const DMW = window.DMW || {};

  DMW.toast = function (message, type = 'success') {
    if (window.DMW_NOTIFICATIONS === false) return;

    let stack = document.querySelector('.flash-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'flash-stack';
      document.body.appendChild(stack);
    }

    const icons = {
      success: 'bi-check-circle-fill',
      error: 'bi-x-circle-fill',
      danger: 'bi-x-circle-fill',
      warning: 'bi-exclamation-triangle-fill',
      info: 'bi-info-circle-fill',
    };

    const flash = document.createElement('div');
    flash.className = 'flash ' + type;
    flash.setAttribute('role', 'status');
    flash.innerHTML =
      '<i class="bi ' + (icons[type] || icons.info) + '"></i>' +
      '<div class="flash-body"></div>' +
      '<button type="button" class="btn-close" aria-label="Close"></button>';
    flash.querySelector('.flash-body').textContent = message;
    flash.querySelector('.btn-close').addEventListener('click', () => flash.remove());
    stack.appendChild(flash);

    window.setTimeout(() => {
      flash.style.transition = 'opacity .25s';
      flash.style.opacity = '0';
      window.setTimeout(() => flash.remove(), 260);
    }, 5000);
  };

  window.DMW = DMW;
})();
