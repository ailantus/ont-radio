<h1>🏆 En Çok Dinlenenler</h1>

<div class="grid grid-2">
  <div class="card">
    <h2>Tüm Zamanlar</h2>
    <ol class="track-list">
      <?php foreach ($topPlays as $i => $t): ?>
        <li class="track-item"><span class="idx"><?= $i+1 ?></span><img class="track-cover" src="<?= e($t['cover']) ?>" alt=""><div class="track-main"><div class="track-title"><?= e($t['title']) ?></div><div class="track-artist"><?= e($t['artist']) ?></div></div><div class="track-meta"><?= fmt_number((int)$t['plays']) ?> dinleme</div></li>
      <?php endforeach; ?>
      <?php if (empty($topPlays)): ?><li class="empty">Veri yok.</li><?php endif; ?>
    </ol>
  </div>
  <div class="card">
    <h2>Bu Hafta</h2>
    <ol class="track-list">
      <?php foreach ($topWeek as $i => $t): ?>
        <li class="track-item"><span class="idx"><?= $i+1 ?></span><img class="track-cover" src="<?= e($t['cover']) ?>" alt=""><div class="track-main"><div class="track-title"><?= e($t['title']) ?></div><div class="track-artist"><?= e($t['artist']) ?></div></div><div class="track-meta"><?= fmt_number((int)$t['recent_plays']) ?></div></li>
      <?php endforeach; ?>
      <?php if (empty($topWeek)): ?><li class="empty">Bu hafta veri yok.</li><?php endif; ?>
    </ol>
  </div>
</div>

<div class="grid grid-2" style="margin-top:16px">
  <div class="card">
    <h2>♡ En Çok Beğenilen</h2>
    <ol class="track-list">
      <?php foreach ($topLiked as $i => $t): ?>
        <li class="track-item"><span class="idx"><?= $i+1 ?></span><img class="track-cover" src="<?= e($t['cover']) ?>" alt=""><div class="track-main"><div class="track-title"><?= e($t['title']) ?></div><div class="track-artist"><?= e($t['artist']) ?></div></div><div class="track-meta">♥ <?= fmt_number((int)$t['like_count']) ?></div></li>
      <?php endforeach; ?>
      <?php if (empty($topLiked)): ?><li class="empty">Veri yok.</li><?php endif; ?>
    </ol>
  </div>
  <div class="card">
    <h2>🎤 Sanatçılar</h2>
    <ol class="track-list">
      <?php foreach ($artists as $i => $a): ?>
        <li class="track-item"><span class="idx"><?= $i+1 ?></span><div class="track-main"><div class="track-title"><?= e($a['artist']) ?></div><div class="track-artist"><?= fmt_number((int)$a['c']) ?> parça</div></div><div class="track-meta"><?= fmt_number((int)$a['plays']) ?> dinleme</div></li>
      <?php endforeach; ?>
      <?php if (empty($artists)): ?><li class="empty">Veri yok.</li><?php endif; ?>
    </ol>
  </div>
</div>
