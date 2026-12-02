<h1>♡ Favorilerim</h1>
<div class="card">
  <ul class="track-list">
    <?php foreach ($tracks as $t): ?>
      <li class="track-item">
        <img class="track-cover" src="<?= e(Radio::coverUrl($t)) ?>" alt="">
        <div class="track-main"><div class="track-title"><?= e($t['title']) ?></div><div class="track-artist"><?= e($t['artist']) ?></div></div>
        <div class="track-meta"><?= $t['duration'] ? fmt_duration((int)$t['duration']) : '' ?></div>
      </li>
    <?php endforeach; ?>
    <?php if (empty($tracks)): ?><li class="empty">Henüz favori yok. Oynatıcıdaki ♡ ile favorile.</li><?php endif; ?>
  </ul>
</div>
