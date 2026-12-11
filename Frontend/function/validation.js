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
      form.classList.add('was-validated');

      const firstInvalid = form.querySelector(':invalid');
      firstInvalid?.focus();
      firstInvalid?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }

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
