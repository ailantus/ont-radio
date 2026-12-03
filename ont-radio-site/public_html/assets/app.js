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

  function refreshListeners() {
    fetch('/api/listeners', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      var el = document.getElementById('listenerCount');
      if (el && d && typeof d.listeners !== 'undefined') el.textContent = d.listeners;
    }).catch(function () {});
  }

  // (yeniden) bağla — SPA navigasyon sonrası da çağrılır
  function ontInit() {
    var t = document.getElementById('navToggle');
    var n = document.getElementById('nav');
    if (t && n && !t.__bound) {
      t.__bound = true;
      t.addEventListener('click', function () {
        var open = n.classList.toggle('open');
        t.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }
    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
      if (input.__bound) return; input.__bound = true;
      input.addEventListener('change', function () {
        var target = document.querySelector(input.getAttribute('data-preview'));
        var file = input.files && input.files[0];
        if (target && file) { var rd = new FileReader(); rd.onload = function (e) { target.src = e.target.result; }; rd.readAsDataURL(file); }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', ontInit);
  window.ontInit = ontInit;
  refreshListeners();
  setInterval(refreshListeners, 5000);

  // HTML escape
  window.ontEsc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };
})();

/* ===== ONT RADIO: SPA navigasyon — radyo çalmayı sürdür ===== */
(function () {
  'use strict';

  function isInternalLink(a) {
    if (!a || !a.href) return false;
    if (a.target && a.target !== '_self') return false;
    if (a.hasAttribute('download')) return false;
    if (a.rel && /external|nofollow noopener/i.test(a.rel)) return false;
    var url;
    try { url = new URL(a.href, location.href); } catch (e) { return false; }
    if (url.origin !== location.origin) return false;                 // harici
    if (url.pathname.startsWith('/stream')) return false;             // ses
    if (url.pathname.startsWith('/api')) return false;                // api
    if (url.pathname.endsWith('.m3u') || url.pathname.endsWith('.pls')) return false;
    if (url.pathname.endsWith('.mp3') || url.pathname.endsWith('.wav')) return false;
    if (a.href.startsWith('mailto:') || a.href.startsWith('tel:')) return false;
    if (url.protocol !== 'http:' && url.protocol !== 'https:') return false; // vlc:// vb.
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return false; // sadece anchor
    return true;
  }

  function runScripts(scope) {
    (scope || document).querySelectorAll('script').forEach(function (old) {
      if (old.src) return; // harici scriptleri tekrar yükleme (app.js/player.js korunur)
      var s = document.createElement('script');
      s.textContent = old.textContent;
      old.parentNode.replaceChild(s, old);
    });
  }

  function applyDoc(doc, url) {
    document.title = doc.title;
    // CSRF güncelle
    var nc = doc.querySelector('meta[name="csrf"]'); var oc = document.querySelector('meta[name="csrf"]');
    if (nc && oc) oc.setAttribute('content', nc.getAttribute('content') || '');
    // main swap (audio + player-bar DOKUNULMAZ)
    var nm = doc.querySelector('main'); var om = document.querySelector('main');
    if (nm && om) { om.innerHTML = nm.innerHTML; om.className = nm.className; runScripts(om); }
    // header auth area + announcement + nav active
    var na = doc.querySelector('.auth-area'); var oa = document.querySelector('.auth-area');
    if (na && oa) oa.innerHTML = na.innerHTML;
    var nAnn = doc.querySelector('.announcement'); var oAnn = document.querySelector('.announcement');
    if (oAnn) oAnn.remove(); if (nAnn) { var hdr = document.querySelector('header.topbar'); if (hdr && hdr.parentNode) hdr.parentNode.insertBefore(nAnn.cloneNode(true), hdr.nextSibling); }
    // footer
    var nf = doc.querySelector('footer.footer'); var of = document.querySelector('footer.footer');
    if (nf && of) of.innerHTML = nf.innerHTML;
    // re-bind
    if (window.ontInit) window.ontInit();
  }

  function navigate(url, opts) {
    opts = opts || {};
    return fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) {
        if (!r.ok && r.status !== 404 && r.status !== 403) throw new Error('nav ' + r.status);
        return r.text();
      })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        applyDoc(doc, url);
        if (!opts.pop) history.pushState({}, '', url);
        window.scrollTo(0, 0);
      })
      .catch(function () { location.href = url; }); // yedek: tam yükleme
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest ? e.target.closest('a') : null;
    if (!isInternalLink(a)) return;
    e.preventDefault();
    navigate(a.href);
  });

  window.addEventListener('popstate', function () { navigate(location.href, { pop: true }); });

  // form POST'larda sesi duraklatma YOK; sadece link. (formlar tam yenileme; ses kısa kesilebilir)
  window.ontNavigate = navigate;
})();
