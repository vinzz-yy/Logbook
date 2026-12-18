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

  function initWorkerClassification() {
    const boxes = document.querySelectorAll('input[name="worker_types[]"]');
    if (!boxes.length) return;

    const form = boxes[0].closest('form');
    if (!form || form.dataset.workerTypesBound === '1') return;
    form.dataset.workerTypesBound = '1';

    const updateValidity = function () {
      const selected = Array.from(boxes).some(function (box) { return box.checked; });
      boxes.forEach(function (box) {
        box.setCustomValidity(selected ? '' : 'Select at least one worker classification (Land-based or Sea-based).');
      });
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
    const barangayList = document.getElementById('barangayOptions');

    if (municipality && barangayList && municipality.dataset.barangayBound !== '1') {
      municipality.dataset.barangayBound = '1';
      const mapping = window.DMW_BARANGAYS || {};
      const lookup = {};

      Object.keys(mapping).forEach(function (key) {
        lookup[key.trim().toLowerCase()] = Array.isArray(mapping[key]) ? mapping[key] : [];
      });

      const refreshBarangays = function (clearInvalid) {
        const values = lookup[municipality.value.trim().toLowerCase()] || [];
        barangayList.replaceChildren();

        values.forEach(function (value) {
          const option = document.createElement('option');
          option.value = value;
          barangayList.appendChild(option);
        });

        if (clearInvalid && barangay && barangay.value) {
          const current = barangay.value.trim().toLowerCase();
          const stillValid = values.some(function (value) {
            return value.trim().toLowerCase() === current;
          });
          if (!stillValid) barangay.value = '';
        }
      };

      municipality.addEventListener('input', function () {
        refreshBarangays(false);
      });
      municipality.addEventListener('change', function () {
        refreshBarangays(true);
      });
      refreshBarangays(false);
    }
  }

  function initClientPage() {
    initKioskCountdown();
    initVisitDetails();
    initWorkerClassification();
  }

  document.addEventListener('DOMContentLoaded', initClientPage);
  document.addEventListener('dmw:page-loaded', initClientPage);
})();
