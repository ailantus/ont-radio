<h1>🎤 Şarkı İsteği</h1>
<p class="muted">Radyoda duymak istediğin parçayı iste. Üyeler şarkı isteyebilir; yönetici onaylayınca sıraya alınır.</p>

<?php if (!$enabled): ?><div class="flash flash-warn">Şarkı istekleri şu anda kapalı.</div><?php endif; ?>

<div class="grid grid-2">
  <div class="card">
    <h2>İstek Gönder</h2>
    <?php if (Auth::check()): ?>
      <form id="requestForm" method="post" action="/istek" onsubmit="return submitRequest(event)">
        <label>Kütüphaneden parça seç <span class="muted small">(opsiyonel)</span></label>
        <select name="track_id" id="reqTrack">
          <option value="">— veya aşağıya yaz —</option>
          <?php foreach ($tracks as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['artist']) ?> — <?= e($t['title']) ?></option><?php endforeach; ?>
        </select>
        <div class="form-grid">
          <div><label>Parça adı</label><input name="title" id="reqTitle" maxlength="255" placeholder="Şarkı adı"></div>
          <div><label>Sanatçı</label><input name="artist" id="reqArtist" maxlength="255" placeholder="Sanatçı"></div>
        </div>
        <label>Not <span class="muted small">(opsiyonel)</span></label>
        <textarea name="message" id="reqMessage" maxlength="1000" placeholder="Mesajınız…"></textarea>
        <button class="btn btn-primary" type="submit" style="margin-top:10px" <?= $enabled ? '' : 'disabled' ?>>İstek Gönder</button>
      </form>
      <div id="reqResult"></div>
    <?php else: ?>
      <p>Şarkı istemek için <a href="/giris">giriş yapın</a> veya <a href="/kayit">üye olun</a>.</p>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Son İstekler</h2>
    <ul class="track-list">
      <?php foreach ($queue as $q): ?>
        <li class="track-item">
          <div class="track-main">
            <div class="track-title"><?= e($q['track_title'] ?: $q['title']) ?></div>
            <div class="track-artist"><?= e($q['track_artist'] ?: $q['artist']) ?><?= !empty($q['username']) ? ' · isteyen: @' . e($q['username']) : '' ?></div>
          </div>
          <div class="track-meta"><span class="status-<?= e($q['status']) ?>"><?= e(status_label($q['status'])) ?></span></div>
        </li>
      <?php endforeach; ?>
      <?php if (empty($queue)): ?><li class="empty">Henüz istek yok.</li><?php endif; ?>
    </ul>
  </div>
</div>

<script>
function submitRequest(ev) {
  ev.preventDefault();
  var form = ev.target;
  var out = document.getElementById('reqResult');
  var payload = {
    track_id: form.track_id.value ? parseInt(form.track_id.value, 10) : 0,
    title: form.title.value.trim(),
    artist: form.artist.value.trim(),
    message: form.message.value.trim()
  };
  var m = document.querySelector('meta[name="csrf"]');
  fetch('/api/request', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': m ? m.getAttribute('content') : '' }, body: JSON.stringify(payload) })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      if (d.ok) { out.innerHTML = '<div class="flash flash-ok" style="margin-top:10px">İsteğiniz gönderildi! Yönetici onayını bekliyor.</div>'; form.reset(); }
      else { out.innerHTML = '<div class="flash flash-err" style="margin-top:10px">' + (window.ontEsc ? window.ontEsc(d.error || 'Hata') : (d.error || 'Hata')) + '</div>'; }
    }).catch(function () { out.innerHTML = '<div class="flash flash-err">Hata</div>'; });
  return false;
}
</script>
<?php
function status_label(string $s): string {
    return match ($s) { 'pending' => 'bekliyor', 'approved' => 'onaylandı', 'rejected' => 'reddedildi', 'played' => 'çalındı', default => $s };
}
