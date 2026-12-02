<h1>🎵 <?= e($pl['name']) ?></h1>
<p class="muted"><?= (int)count($tracks) ?> parça<?= !empty($pl['username']) ? ' · @' . e($pl['username']) : '' ?><?= !empty($pl['description']) ? ' · ' . e($pl['description']) : '' ?></p>

<div class="card">
  <ul class="track-list">
    <?php foreach ($tracks as $i => $t): ?>
      <li class="track-item">
        <span class="idx"><?= $i+1 ?></span>
        <img class="track-cover" src="<?= e(Radio::coverUrl($t)) ?>" alt="">
        <div class="track-main"><div class="track-title"><?= e($t['title']) ?></div><div class="track-artist"><?= e($t['artist']) ?></div></div>
        <div class="track-meta"><?= $t['duration'] ? fmt_duration((int)$t['duration']) : '' ?></div>
      </li>
    <?php endforeach; ?>
    <?php if (empty($tracks)): ?><li class="empty">Liste boş.</li><?php endif; ?>
  </ul>
</div>
