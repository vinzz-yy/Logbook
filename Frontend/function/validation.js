/* Client-side validation and submit protection */
(function () {
  'use strict';

  document.addEventListener('submit', function (event) {
    // The confirmation dialog handles the first submit. It re-submits the
    // form after the user confirms, so skip this pass.
    if (event.defaultPrevented) return;

    const form = event.target.closest('form.needs-validation');
    if (!form) return;

    if (!form.checkValidity()) {
      event.preventDefault();
      event.stopPropagation();
      delete form.dataset.confirmed;
      form.classList.add('was-validated');

      const firstInvalid = form.querySelector(':invalid');
      if (firstInvalid) {
        const dropdown = firstInvalid.closest('.dropdown');
        const hiddenInDropdown = dropdown && firstInvalid.getClientRects().length === 0;
        const focusTarget = hiddenInDropdown
          ? dropdown.querySelector('[data-bs-toggle="dropdown"]')
          : firstInvalid;
        const scrollTarget = hiddenInDropdown ? dropdown : firstInvalid;

        focusTarget?.focus();
        scrollTarget?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
      return;
    }

    // The confirmation dialog will re-submit the form. Do not disable the
    // button before the user accepts, or it remains disabled after Cancel.
    if (form.matches('form[data-confirm]') && form.dataset.confirmed !== '1') return;

    const submitter = form.querySelector('[type="submit"]:not([formnovalidate])');
    if (submitter) {
      submitter.disabled = true;
      submitter.dataset.originalHtml = submitter.innerHTML;
      submitter.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Please wait…';
      window.setTimeout(function () {
        submitter.disabled = false;
        submitter.innerHTML = submitter.dataset.originalHtml;
      }, 12000);
    }
  });

  document.addEventListener('input', function (event) {
    const field = event.target.closest('input, select, textarea');
    if (field?.classList.contains('is-invalid')) {
      field.classList.remove('is-invalid');
    }
  });
})();
