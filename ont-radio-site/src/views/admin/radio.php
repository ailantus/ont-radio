<h1>🎚️ Radyo Kontrolü</h1>
<?php $cur = !empty($state['track_id']) ? Radio::track((int)$state['track_id']) : null; ?>

<div class="card">
  <h2>Durum</h2>
  <div class="np">
    <img class="np-cover" src="<?= e($cur ? Radio::coverUrl($cur) : '/assets/cover-default.svg') ?>" alt="">
    <div>
      <div class="np-title"><?= e($cur['title'] ?? '—') ?></div>
      <div class="np-artist"><?= e($cur['artist'] ?? '') ?></div>
      <div class="muted small"><?= $state['playing'] ? '🎵 Yayında' : '⏸ Duraklatıldı' ?> · konum <?= fmt_duration((int)($state['position'] ?? 0)) ?><?= $cur && $cur['duration'] ? ' / ' . fmt_duration((int)$cur['duration']) : '' ?> · dinleyen <?= fmt_number(Radio::listenerCount()) ?></div>
    </div>
  </div>
  <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap">
    <button class="btn btn-primary" data-control="toggle">⏯ Oynat/Duraklat</button>
    <button class="btn" data-control="prev">⏮ Önceki</button>
    <button class="btn" data-control="next">⏭ Sonraki</button>
    <button class="btn" data-control="play">▶ Çal</button>
    <button class="btn" data-control="pause">⏸ Duraklat</button>
    <button class="btn" data-control="shuffle">🔀 Karıştır</button>
    <button class="btn" data-control="seek" data-position="0">⏮ Başa sar</button>
  </div>
  <p class="muted small" style="margin-top:8px">Kontroller tüm dinleyicilerin senkron yayınını etkiler.</p>
</div>

<div class="card">
  <h2>Parçalar</h2>
  <p class="muted small">Bir parçaya tıklayarak yayında çal.</p>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>#</th><th>Parça</th><th>Sanatçı</th><th>Süre</th><th>Dinleme</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($tracks as $t): ?>
        <tr><td><?= (int)$t['id'] ?></td><td><?= e($t['title']) ?></td><td><?= e($t['artist']) ?></td><td><?= $t['duration'] ? fmt_duration((int)$t['duration']) : '—' ?></td><td><?= fmt_number((int)$t['plays']) ?></td><td><button class="btn btn-sm btn-primary" data-control="select" data-track-id="<?= (int)$t['id'] ?>">Çal</button></td></tr>
      <?php endforeach; ?>
      <?php if (empty($tracks)): ?><tr><td colspan="6" class="empty">Parça yok.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
