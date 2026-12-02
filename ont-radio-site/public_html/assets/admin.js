/* ONT RADIO SITE — yönetim yardımcıları */
(function () {
  'use strict';

  // Radyo kontrol butonları (data-action)
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-control]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var action = btn.getAttribute('data-control');
        var extra = {};
        if (action === 'select') extra.track_id = parseInt(btn.getAttribute('data-track-id') || '0', 10);
        if (action === 'seek') extra.position = parseFloat(btn.getAttribute('data-position') || '0');
        var m = document.querySelector('meta[name="csrf"]');
        fetch('/api/control', {
          method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': m ? m.getAttribute('content') : '' },
          body: JSON.stringify(Object.assign({ action: action }, extra))
        }).then(function (r) { return r.json(); }).then(function () { location.reload(); }).catch(function () {});
      });
    });

    // onay diyalogları
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (!confirm(form.getAttribute('data-confirm'))) e.preventDefault();
      });
    });
  });
})();
