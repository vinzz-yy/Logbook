/* Reports filters */
(function () {
  'use strict';

  const pageGeneration = window.DMW?.pageGeneration ?? 0;

  function init() {
    const filterForm = document.getElementById('reportFilters');
    if (!filterForm || filterForm.dataset.bound === '1') return;

    filterForm.dataset.bound = '1';
    const type = filterForm.querySelector('#type');
    const start = filterForm.querySelector('#reportStart');
    const end = filterForm.querySelector('#reportEnd');

    function todayValue() {
      const now = new Date();
      return [
        now.getFullYear(),
        String(now.getMonth() + 1).padStart(2, '0'),
        String(now.getDate()).padStart(2, '0'),
      ].join('-');
    }

    function syncDateState() {
      if (!start || !end || !type) return;
      const allRecords = type.value === 'all';
      start.disabled = allRecords;
      end.disabled = allRecords;
    }

    start?.addEventListener('change', function () {
      if (end && start.value) end.min = start.value;
    });

    const initialAll = type?.value === 'all';
    const initialStart = start?.value;
    const initialEnd = end?.value;
    let previousType = type?.value;

    type?.addEventListener('change', function () {
      if (start && end && ['daily', 'weekly', 'monthly', 'yearly'].includes(type.value)) {
        const stillAllBounds = initialAll && start.value === initialStart && end.value === initialEnd;

        if (previousType === 'all' || stillAllBounds || !start.value || !end.value) {
          start.value = todayValue();
          end.value = start.value;
        } else {
          end.value = start.value;
        }
        end.min = start.value;
      }

      previousType = type.value;
      syncDateState();
    });
    syncDateState();

    filterForm.querySelectorAll('[data-auto-submit]').forEach(function (select) {
      select.addEventListener('change', function () {
        if (select.id === 'type' && select.value === 'custom') return;
        if (filterForm.dataset.submitting === '1') return;
        filterForm.dataset.submitting = '1';
        filterForm.requestSubmit();
      });
    });

    filterForm.addEventListener('submit', function (event) {
      if (!window.DMW?.navigate) return;
      event.preventDefault();
      const url = new URL(filterForm.action, window.location.origin);
      url.search = new URLSearchParams(new FormData(filterForm)).toString();
      window.DMW.navigate(url.toString());
    });
  }

  function onPageLoaded() {
    if ((window.DMW?.pageGeneration ?? 0) !== pageGeneration) return;
    init();
  }

  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('dmw:page-loaded', onPageLoaded);
})();
