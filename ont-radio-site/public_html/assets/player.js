/* ONT RADIO SITE — ortak senkron radyo oynatıcı */
(function () {
  'use strict';

  var audio = document.getElementById('audio');
  if (!audio) return;

  var elTitle = document.getElementById('playerTitle');
  var elArtist = document.getElementById('playerArtist');
  var elCover = document.getElementById('playerCover');
  var elCur = document.getElementById('timeCur');
  var elDur = document.getElementById('timeDur');
  var btnPlay = document.getElementById('btnPlay');
  var btnPrev = document.getElementById('btnPrev');
  var btnNext = document.getElementById('btnNext');
  var btnLike = document.getElementById('btnLike');
  var btnVoteSkip = document.getElementById('btnVoteSkip');
  var btnMute = document.getElementById('btnMute');
  var volume = document.getElementById('volume');

  var state = null;             // sunucu durumu
  var currentTrackId = null;
  var currentStreamUrl = null;
  var serverOffset = 0;         // sunucu saat farkı
  var userPaused = false;       // kullanıcı duraklattı (yerel)
  var heartbeatTimer = null;
  var pollTimer = null;
  var playPromise = null;
  var lastSeekAt = 0;
  var pendingSeek = null;
  var lastResumeAt = 0;
  var isLoggedIn = !!document.querySelector('meta[name="csrf"]') && !!document.querySelector('.auth-area a[href="/panel"]');

  // localStorage tercihleri
  var savedVol = parseInt(localStorage.getItem('ont_volume') || '80', 10);
  if (volume && !isNaN(savedVol)) { volume.value = savedVol; audio.volume = savedVol / 100; }
  else audio.volume = 0.8;

  function fmt(s) {
    s = Math.max(0, Math.floor(s || 0));
    var m = Math.floor(s / 60), sec = s % 60;
    var h = Math.floor(m / 60);
    if (h > 0) { m = m % 60; return h + ':' + (m < 10 ? '0' : '') + m + ':' + (sec < 10 ? '0' : '') + sec; }
    return m + ':' + (sec < 10 ? '0' : '') + sec;
  }

  function serverNow() { return (Date.now() / 1000) + serverOffset; }

  function effectivePosition(st) {
    if (!st) return 0;
    var pos = st.position || 0;
    if (st.playing && !userPaused) {
      pos += Math.max(0, serverNow() - (st.updated_at || serverNow()));
    }
    return pos;
  }

  function findTrack(st, id) {
    if (!st || !st.tracks) return null;
    for (var i = 0; i < st.tracks.length; i++) if (st.tracks[i].id === id) return st.tracks[i];
    return st.current || null;
  }

  function applyState(st) {
    if (!st) return;
    if (st.server_time) serverOffset = st.server_time - (Date.now() / 1000);
    state = st;

    var track = st.current || findTrack(st, st.track_id);
    if (!track) {
      elTitle.textContent = 'Yayında parça yok';
      elArtist.textContent = '';
      return;
    }

    if (elTitle) elTitle.textContent = track.title || 'Parça';
    if (elArtist) elArtist.textContent = track.artist || '';
    if (elCover) elCover.src = track.cover || '/assets/cover-default.svg';

    var streamUrl = track.stream_url || ('/stream?id=' + track.id);
    var trackChanged = track.id !== currentTrackId || streamUrl !== currentStreamUrl;

    if (trackChanged) {
      currentTrackId = track.id;
      currentStreamUrl = streamUrl;
      pendingSeek = effectivePosition(st);
      audio.src = streamUrl + (streamUrl.indexOf('?') >= 0 ? '&' : '?') + '_ts=' + Date.now();
      audio.load();
      updateLikeButton(false);
    }

    var dur = (track.duration && track.duration > 0) ? track.duration : (isFinite(audio.duration) ? audio.duration : 0);
    elDur.textContent = fmt(dur);

    // konum senkronu: yalnızca büyük sapmada ve hazırsa seek (takılmayı önle)
    var target = effectivePosition(st);
    if (dur > 0 && target >= dur) target = dur - 0.05;
    if (!userPaused && !trackChanged && audio.readyState >= 2 && isFinite(audio.duration)) {
      var drift = audio.currentTime - target;
      var nowMs = Date.now();
      if (Math.abs(drift) > 8 && nowMs - lastSeekAt > 10000) {
        lastSeekAt = nowMs;
        try { audio.currentTime = Math.max(0, target); } catch (e) {}
      }
    }

    // çal/duraklat senkronu
    if (st.playing && !userPaused) {
      ensurePlay();
      if (btnPlay) btnPlay.textContent = '⏸';
    } else {
      if (!audio.paused && !userPaused) audio.pause();
      if (btnPlay) btnPlay.textContent = '▶';
    }
  }

  function ensurePlay() {
    if (!audio.paused || playPromise) return;
    try {
      var p = audio.play();
      if (p && p.catch) { playPromise = p; p.catch(function () {}).finally(function () { playPromise = null; }); }
    } catch (e) {}
  }

  // parça değişince hedef konum metadata gelince bir kez uygula
  audio.addEventListener('loadedmetadata', function () {
    if (pendingSeek !== null) {
      try { audio.currentTime = Math.max(0, pendingSeek); } catch (e) {}
      pendingSeek = null; lastSeekAt = Date.now();
    }
  });

  function updateLikeButton(liked) {
    if (!btnLike) return;
    btnLike.classList.toggle('active-like', !!liked);
    btnLike.textContent = liked ? '♥' : '♡';
  }

  function poll() {
    fetch('/api/state', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (st) {
      applyState(st);
    }).catch(function () {});
  }

  function heartbeat() {
    var body = JSON.stringify({ playing: !audio.paused });
    fetch('/api/listen', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf() }, body: body }).catch(function () {});
  }

  function csrf() {
    var m = document.querySelector('meta[name="csrf"]');
    return m ? m.getAttribute('content') : '';
  }

  // ---- Olaylar ----
  if (btnPlay) btnPlay.addEventListener('click', function () {
    if (audio.paused) {
      userPaused = false;
      ensurePlay();
      if (btnPlay) btnPlay.textContent = '⏸';
    } else {
      userPaused = true;
      audio.pause();
      btnPlay.textContent = '▶';
    }
  });

  // kullanıcı sesi keserse yerel duraklat say (radyo senkronunu bozmadan)
  audio.addEventListener('play', function () { if (btnPlay) btnPlay.textContent = '⏸'; });
  audio.addEventListener('pause', function () {
    if (!userPaused && state && state.playing && Date.now() - lastResumeAt > 1000) {
      lastResumeAt = Date.now(); ensurePlay();
    }
  });
  // ilk kullanıcı hareketinde (tarayıcı kısıtı) çalmaya başla ve sürdür
  function kickPlay() { if (state && state.playing && !userPaused) ensurePlay(); }
  ['click','touchstart','keydown','mousedown','pointerdown'].forEach(function (ev) {
    document.addEventListener(ev, kickPlay, { passive: true });
  });
  audio.addEventListener('stalled', kickPlay);
  audio.addEventListener('waiting', kickPlay);
  audio.addEventListener('timeupdate', function () { elCur.textContent = fmt(audio.currentTime); });
  audio.addEventListener('durationchange', function () { if (isFinite(audio.duration)) elDur.textContent = fmt(audio.duration); });
  audio.addEventListener('ended', function () { /* sunucu senkronu yönetir; kısa bekle sonra poll */ setTimeout(poll, 300); });

  if (volume) {
    volume.addEventListener('input', function () {
      audio.volume = volume.value / 100;
      localStorage.setItem('ont_volume', volume.value);
    });
  }
  if (btnMute) {
    btnMute.addEventListener('click', function () {
      audio.muted = !audio.muted;
      btnMute.textContent = audio.muted ? '🔇' : '🔊';
    });
  }

  function control(action, extra) {
    var body = Object.assign({ action: action }, extra || {});
    fetch('/api/control', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf() }, body: JSON.stringify(body) })
      .then(function (r) { return r.json(); }).then(function (d) { if (d && d.state) applyState(Object.assign({ tracks: state ? state.tracks : [] }, d.state, { current: findTrack(state, d.state.track_id) })); setTimeout(poll, 200); })
      .catch(function () {});
  }

  if (btnPrev) btnPrev.addEventListener('click', function () { control('prev'); });
  if (btnNext) btnNext.addEventListener('click', function () { control('next'); });

  if (btnVoteSkip) btnVoteSkip.addEventListener('click', function () {
    var body = JSON.stringify({ track_id: currentTrackId });
    fetch('/api/vote-skip', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf() }, body: body })
      .then(function (r) { return r.json(); }).then(function (d) { if (d && d.skipped) setTimeout(poll, 200); }).catch(function () {});
  });

  if (btnLike) btnLike.addEventListener('click', function () {
    if (!currentTrackId) return;
    var liked = btnLike.classList.contains('active-like');
    fetch('/api/like', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf() }, body: JSON.stringify({ track_id: currentTrackId, like: !liked }) })
      .then(function (r) { return r.json(); }).then(function (d) { if (d && d.ok) updateLikeButton(!liked); }).catch(function () {});
  });

  // ---- başlat ----
  poll();
  pollTimer = setInterval(poll, 3000);
  heartbeat();
  heartbeatTimer = setInterval(heartbeat, 10000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
})();
