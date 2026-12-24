/* Client-side validation and submit protection */
(function () {
  'use strict';

  const CONTACT_MAX_DIGITS = 11;
  const CONTACT_INVALID_MESSAGE = 'The contact number is invalid. It must not exceed 11 digits.';

  function normalizeContactDigits(value) {
    let digits = String(value || '').replace(/\D+/g, '');

    if (digits.indexOf('63') === 0) {
      digits = '0' + digits.slice(2);
    }

    return digits;
  }

  function syncContactValidity(form) {
    const contact = form?.querySelector('#contact_number');
    if (!contact) return false;

    const tooLong = normalizeContactDigits(contact.value).length > CONTACT_MAX_DIGITS;
    contact.setCustomValidity(tooLong ? CONTACT_INVALID_MESSAGE : '');

    return tooLong;
  }

  function showValidationModal(message) {
    const modalEl = document.getElementById('validationModal');
    if (!modalEl) return;

    const messageEl = modalEl.querySelector('#validationModalMessage');
    if (messageEl) messageEl.textContent = message;

    if (window.bootstrap && bootstrap.Modal) {
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  }

  document.addEventListener('submit', function (event) {
    // The confirmation dialog handles the first submit. It re-submits the
    // form after the user confirms, so skip this pass.
    if (event.defaultPrevented) return;

    const form = event.target.closest('form.needs-validation');
    if (!form) return;

    const contactTooLong = syncContactValidity(form);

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

      if (contactTooLong) {
        showValidationModal(CONTACT_INVALID_MESSAGE);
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

    const form = field?.closest('form.needs-validation');
    if (form && form.querySelector('#contact_number')) {
      syncContactValidity(form);
    }
  });
})();
