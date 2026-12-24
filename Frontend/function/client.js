/* Personal logbook helpers */
(function () {
  'use strict';

  if (window.__dmwClientReady) return;
  window.__dmwClientReady = true;

  // Print buttons are handled by delegation so the behaviour survives
  // dynamically refreshed public pages.
  document.addEventListener('click', function (event) {
    if (event.target.closest('[data-print]')) {
      window.print();
    }
  });

  function initKioskCountdown() {
    const counterEl = document.getElementById('kioskCountdown');
    if (!counterEl || !counterEl.dataset.seconds || counterEl.dataset.started === '1') return;

    counterEl.dataset.started = '1';
    let remaining = parseInt(counterEl.dataset.seconds, 10) || 30;
    const label = document.getElementById('kioskSeconds');
    const tick = window.setInterval(function () {
      remaining--;
      if (label) label.textContent = remaining;
      if (remaining <= 0) {
        window.clearInterval(tick);
        window.location.href = '/register?kiosk=1';
      }
    }, 1000);
  }

  function initTextCapitalization() {
    const form = document.querySelector('form[data-capitalize-text]');
    if (!form || form.dataset.capitalizationBound === '1') return;
    form.dataset.capitalizationBound = '1';

    const fields = Array.from(form.querySelectorAll('input[type="text"]'))
      .filter(function (field) { return !field.readOnly && !field.disabled; });

    const formatText = function (value) {
      return String(value || '')
        .toLowerCase()
        .replace(/(^|[\s'’\-])(\p{L})/gu, function (_, prefix, letter) {
          return prefix + letter.toUpperCase();
        });
    };

    const formatField = function (field) {
      const formatted = formatText(field.value);
      if (formatted === field.value) return;

      const start = field.selectionStart;
      const end = field.selectionEnd;
      field.value = formatted;

      if (document.activeElement === field && typeof field.setSelectionRange === 'function') {
        const length = formatted.length;
        field.setSelectionRange(Math.min(start ?? length, length), Math.min(end ?? length, length));
      }
    };

    fields.forEach(function (field) {
      formatField(field);
      field.addEventListener('input', function (event) {
        if (event.isComposing) return;
        formatField(field);
      });
      field.addEventListener('compositionend', function () {
        formatField(field);
      });
      field.addEventListener('blur', function () {
        formatField(field);
      });
    });
  }

  function initWorkerClassification() {
    const boxes = Array.from(document.querySelectorAll('input[name="worker_types[]"]'));
    if (!boxes.length) return;

    const form = boxes[0].closest('form');
    if (!form || form.dataset.workerTypesBound === '1') return;
    form.dataset.workerTypesBound = '1';

    const wrapper = document.getElementById('workerClassification');
    const toggle = document.getElementById('workerDropdownToggle');
    const summary = document.getElementById('workerDropdownLabel');
    const placeholder = 'Select classification';

    const labelFor = function (box) {
      return box.closest('label')?.querySelector('span')?.textContent.trim() || box.value;
    };

    const updateValidity = function () {
      const selected = boxes.filter(function (box) { return box.checked; });
      const message = selected.length
        ? ''
        : 'Select at least one worker classification (Land-based or Sea-based).';

      boxes.forEach(function (box) {
        box.setCustomValidity(message);
      });

      if (summary) {
        summary.textContent = selected.length
          ? selected.map(labelFor).join(', ')
          : placeholder;
      }

      toggle?.classList.toggle('is-placeholder', selected.length === 0);
      wrapper?.classList.toggle('is-invalid', selected.length === 0);
    };

    boxes.forEach(function (box) {
      box.addEventListener('change', updateValidity);
    });
    updateValidity();
  }

  function initVisitDetails() {
    const purpose = document.getElementById('visit_purpose_id');
    const otherWrap = document.getElementById('otherPurposeWrap');
    const otherInput = document.getElementById('other_purpose');

    if (purpose && otherWrap && otherInput && purpose.dataset.bound !== '1') {
      purpose.dataset.bound = '1';

      const toggleOther = function () {
        const option = purpose.options[purpose.selectedIndex];
        const isOther = option?.dataset.purposeName === 'Other';
        otherWrap.hidden = !isOther;
        otherInput.required = isOther;
      };

      purpose.addEventListener('change', toggleOther);
      toggleOther();
    }

    const municipality = document.getElementById('visit_municipality');
    const barangay = document.getElementById('visit_barangay');

    if (municipality && barangay && municipality.dataset.barangayBound !== '1') {
      municipality.dataset.barangayBound = '1';
      const mapping = window.DMW_BARANGAYS || {};
      const lookup = {};

      Object.keys(mapping).forEach(function (key) {
        lookup[key.trim().toLowerCase()] = Array.isArray(mapping[key]) ? mapping[key] : [];
      });

      const normalize = function (value) {
        return String(value || '').trim().toLowerCase();
      };

      const renderBarangays = function (selected, preserveUnknown) {
        const values = lookup[normalize(municipality.value)] || [];
        const rawCurrent = String(selected || '').trim();
        const current = normalize(rawCurrent);
        let matched = false;

        barangay.replaceChildren();

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = values.length ? 'Select barangay' : 'Select municipality first';
        barangay.appendChild(placeholder);

        values.forEach(function (value) {
          const option = document.createElement('option');
          option.value = value;
          option.textContent = value;
          if (current && normalize(value) === current) {
            option.selected = true;
            matched = true;
          }
          barangay.appendChild(option);
        });

        if (current && !matched && preserveUnknown) {
          const fallback = document.createElement('option');
          fallback.value = rawCurrent;
          fallback.textContent = rawCurrent;
          fallback.selected = true;
          barangay.appendChild(fallback);
          matched = true;
        }

        if (!matched) {
          barangay.value = '';
        }
      };

      renderBarangays(barangay.value, true);
      municipality.addEventListener('change', function () {
        renderBarangays('', false);
      });
    }
  }

  function initClientPage() {
    initKioskCountdown();
    initTextCapitalization();
    initVisitDetails();
    initWorkerClassification();
  }

  document.addEventListener('DOMContentLoaded', initClientPage);
  document.addEventListener('dmw:page-loaded', initClientPage);
})();
