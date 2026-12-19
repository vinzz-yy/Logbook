/* Logbook interactions */
(function () {
  'use strict';

  const DMW = window.DMW || {};
  const pageGeneration = DMW.pageGeneration ?? 0;

  function text(id, value, fallback = '—') {
    const el = document.getElementById(id);
    if (el) el.textContent = value || fallback;
  }

  function init() {
    const filterForm = document.getElementById('logbookFilters');
    if (filterForm && filterForm.dataset.ajaxBound !== '1') {
      filterForm.dataset.ajaxBound = '1';
      filterForm.addEventListener('submit', function (event) {
        if (!window.DMW?.navigate) return;
        event.preventDefault();
        const url = new URL(filterForm.action, window.location.origin);
        url.search = new URLSearchParams(new FormData(filterForm)).toString();
        window.DMW.navigate(url.toString());
      });
    }

    const entryModalEl = document.getElementById('entryModal');
    if (!entryModalEl || !window.bootstrap || entryModalEl.dataset.bound === '1') return;

    entryModalEl.dataset.bound = '1';
    const entryModal = new bootstrap.Modal(entryModalEl);
    const detailUrl = entryModalEl.dataset.detailUrl;
    const printUrl = entryModalEl.dataset.printUrl;

    async function openEntry(id) {
      try {
        const data = await DMW.fetchJSON(detailUrl.replace('__ID__', id));

        text('detailRef', data.entry.reference_number);
        text('detailReference', data.entry.reference_number);
        text('detailName', data.client.full_name);
        text('detailSex', data.client.sex);
        text('detailAge', data.client.age !== null && data.client.age !== undefined && data.client.age !== '' ? data.client.age + ' years old' : null);
        text('detailContact', data.client.contact_number);
        text('detailWorkerType', data.client.worker_type);
        text('detailDate', data.entry.visit_date);
        text('detailTime', data.entry.arrival_time);
        text('detailPurpose', data.visit?.purpose);
        text('detailLocation', data.visit?.location);
        text('detailProvince', data.visit?.province);
        text('detailMunicipality', data.visit?.municipality);
        text('detailBarangay', data.visit?.barangay);
        text('detailOffice', data.visit?.office);
        text('detailConcerns', data.visit?.concerns);

        const printLink = document.getElementById('detailPrint');
        if (printLink && printUrl) printLink.href = printUrl.replace('__ID__', encodeURIComponent(String(id)));

        entryModal.show();
      } catch (error) {
        DMW.toast?.('Unable to load the logbook record.', 'error');
      }

    }

    document.querySelectorAll('[data-view-entry]').forEach(function (button) {
      button.addEventListener('click', (event) => {
        event.preventDefault();
        openEntry(button.dataset.viewEntry);
      });
    });
  }

  function onPageLoaded() {
    if ((window.DMW?.pageGeneration ?? 0) !== pageGeneration) return;
    init();
  }

  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('dmw:page-loaded', onPageLoaded);
})();
