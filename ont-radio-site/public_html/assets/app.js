/* ONT RADIO SITE — ortak JS */
(function () {
  'use strict';

  // CSRF
  function csrfToken() {
    var m = document.querySelector('meta[name="csrf"]');
    return m ? m.getAttribute('content') : '';
  }

  // küçük fetch yardımcısı
  window.ontFetch = function (url, options) {
    options = options || {};
    var headers = options.headers || {};
    headers['X-CSRF-Token'] = csrfToken();
    if (options.body && !headers['Content-Type']) headers['Content-Type'] = 'application/json';
    options.headers = headers;
    options.credentials = 'same-origin';
    return fetch(url, options).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: 'Geçersiz yanıt' }; }).then(function (data) {
        return { status: r.status, data: data };
      });
    });
  };

  // nav toggle
  document.addEventListener('DOMContentLoaded', function () {
    var t = document.getElementById('navToggle');
    var n = document.getElementById('nav');
    if (t && n) t.addEventListener('click', function () {
      var open = n.classList.toggle('open');
      t.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    // dinleyici sayısı
    function refreshListeners() {
      fetch('/api/listeners', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
        var el = document.getElementById('listenerCount');
        if (el && d && typeof d.listeners !== 'undefined') el.textContent = d.listeners;
      }).catch(function () {});
    }
    refreshListeners();
    setInterval(refreshListeners, 5000);

    // görsel onizleme
    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
      input.addEventListener('change', function () {
        var target = document.querySelector(input.getAttribute('data-preview'));
        var file = input.files && input.files[0];
        if (target && file) {
          var rd = new FileReader();
          rd.onload = function (e) { target.src = e.target.result; };
          rd.readAsDataURL(file);
        }
      });
    });
  });

  // HTML escape
  window.ontEsc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };
})();
