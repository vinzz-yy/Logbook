/* Dashboard KPIs and Chart.js analytics */
(function () {
  'use strict';

  const config = window.DMW_DASHBOARD || {};
  const pageGeneration = window.DMW?.pageGeneration ?? 0;
  const charts = window.__dmwDashboardCharts || (window.__dmwDashboardCharts = {});
  const palette = {
    blue: '#0038A8',
    blueSoft: 'rgba(0, 56, 168, 0.12)',
    gold: '#FFCC00',
    goldSoft: 'rgba(255, 204, 0, 0.2)',
    red: '#CE1126',
    green: '#15803D',
    slate: '#64748B',
    grid: '#EEF2F6',
  };

  function makeChart(id, configObject) {
    const canvas = document.getElementById(id);
    if (!canvas || !window.Chart) return;

    charts[id]?.destroy();
    delete charts[id];
    charts[id] = new Chart(canvas, configObject);
  }

  function destroyCharts() {
    Object.values(charts).forEach(function (chart) {
      chart?.destroy();
    });
    Object.keys(charts).forEach(function (id) {
      delete charts[id];
    });
  }

  function render(data) {
    destroyCharts();

    Object.entries(data.kpis).forEach(function ([key, value]) {
      document.querySelectorAll('[data-kpi="' + key + '"]').forEach(function (el) {
        el.textContent = Number(value).toLocaleString();
      });
    });

    const rangeLabel = document.querySelector('[data-range-label]');
    if (rangeLabel) {
      rangeLabel.textContent = data.range.start_label + ' to ' + data.range.end_label;
    }

    const chartsData = data.charts;

    makeChart('dailyChart', {
      type: 'line',
      data: {
        labels: chartsData.daily.map((row) => row.label),
        datasets: [{
          label: 'Records',
          data: chartsData.daily.map((row) => row.value),
          borderColor: palette.blue,
          backgroundColor: palette.blueSoft,
          fill: true,
          tension: 0.35,
          pointRadius: 2.5,
          pointBackgroundColor: palette.blue,
          borderWidth: 2,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: palette.grid } },
          x: { ticks: { font: { size: 10 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 12 }, grid: { display: false } },
        },
      },
    });

    makeChart('monthlyChart', {
      type: 'bar',
      data: {
        labels: chartsData.monthly.map((row) => row.label),
        datasets: [{
          label: 'Records',
          data: chartsData.monthly.map((row) => row.value),
          backgroundColor: palette.blue,
          borderRadius: 4,
          maxBarThickness: 28,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: palette.grid } },
          x: { ticks: { font: { size: 10 }, maxRotation: 45, minRotation: 0 }, grid: { display: false } },
        },
      },
    });

    makeChart('weeklyChart', {
      type: 'bar',
      data: {
        labels: chartsData.weekly.map((row) => row.label),
        datasets: [{
          label: 'Records',
          data: chartsData.weekly.map((row) => row.value),
          backgroundColor: palette.gold,
          borderRadius: 4,
          maxBarThickness: 26,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: palette.grid } },
          x: { ticks: { font: { size: 10 }, maxRotation: 0 }, grid: { display: false } },
        },
      },
    });
  }

  async function refresh(period, from, to) {
    const region = document.getElementById('dashboardRegion');
    region?.classList.add('dash-loading');

    const params = new URLSearchParams({ period: period });
    if (period === 'custom' && from) params.set('from', from);
    if (period === 'custom' && to) params.set('to', to);

    try {
      const data = await window.DMW.fetchJSON(config.endpoint + '?' + params.toString());
      render(data);
      const url = new URL(window.location.href);
      url.searchParams.set('period', period);
      if (period === 'custom') {
        if (from) url.searchParams.set('from', from);
        if (to) url.searchParams.set('to', to);
      } else {
        url.searchParams.delete('from');
        url.searchParams.delete('to');
      }
      window.history.replaceState({}, '', url);
    } catch (error) {
      window.DMW.toast?.('Unable to refresh dashboard data. Please try again.', 'error');
    } finally {
      region?.classList.remove('dash-loading');
    }
  }

  function init() {
    if (!config.initial) return;

    render(config.initial);

    let period = config.period || 'month';

    document.querySelectorAll('[data-period]').forEach(function (button) {
      if (button.dataset.bound === '1') return;
      button.dataset.bound = '1';
      button.addEventListener('click', function () {
        document.querySelectorAll('[data-period]').forEach((el) => el.classList.remove('active'));
        button.classList.add('active');
        period = button.dataset.period;

        const custom = document.getElementById('customRange');
        if (custom) {
          custom.classList.toggle('d-none', period !== 'custom');
        }

        if (period !== 'custom') {
          refresh(period);
        }
      });
    });

    const applyRange = document.getElementById('applyRange');
    if (applyRange && applyRange.dataset.bound !== '1') {
      applyRange.dataset.bound = '1';
      applyRange.addEventListener('click', function () {
        const from = document.getElementById('rangeFrom')?.value;
        const to = document.getElementById('rangeTo')?.value;
        if (!from || !to) {
          window.DMW.toast?.('Select both a start and end date.', 'warning');
          return;
        }
        refresh('custom', from, to);
      });
    }
  }

  function onPageLoaded() {
    if ((window.DMW?.pageGeneration ?? 0) !== pageGeneration) return;
    init();
  }

  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('dmw:page-loaded', onPageLoaded);
})();
