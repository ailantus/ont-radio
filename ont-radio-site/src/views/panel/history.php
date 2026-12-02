<h1>🕘 Dinleme Geçmişim</h1>
<p class="muted">Toplam dinleme süren: <strong><?= fmt_duration((int) Db::value('SELECT `listening_seconds` FROM `users` WHERE `id`=?', [Auth::id()], 0)) ?></strong></p>
<div class="card">
  <ul class="track-list">
    <?php foreach ($rows as $r): ?>
      <li class="track-item"><img class="track-cover" src="<?= e(Radio::coverUrl($r)) ?>" alt=""><div class="track-main"><div class="track-title"><?= e($r['title']) ?></div><div class="track-artist"><?= e($r['artist']) ?></div></div><div class="track-meta"><?= tr_date((int)$r['created_at']) ?></div></li>
    <?php endforeach; ?>
    <?php if (empty($rows)): ?><li class="empty">Henüz dinleme kaydın yok.</li><?php endif; ?>
  </ul>
</div>
