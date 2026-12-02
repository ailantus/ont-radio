<h1>🎵 Çalma Listeleri</h1>
<p class="muted">Üyelerin paylaştığı herkese açık çalma listeleri.</p>
<?php if (Auth::check()): ?><p><a class="btn btn-primary" href="/panel/calma-listeleri">Kendi listeni oluştur →</a></p><?php endif; ?>

<div class="grid grid-3">
  <?php foreach ($items as $p): ?>
    <a class="card" href="/calma-listeleri/<?= (int)$p['id'] ?>" style="display:block">
      <h3 style="margin:0 0 6px"><?= e($p['name']) ?></h3>
      <div class="muted small"><?= (int)$p['track_count'] ?> parça<?= !empty($p['username']) ? ' · @' . e($p['username']) : '' ?></div>
      <?php if (!empty($p['description'])): ?><p class="muted small"><?= e(mb_strimwidth($p['description'],0,120,'…')) ?></p><?php endif; ?>
    </a>
  <?php endforeach; ?>
  <?php if (empty($items)): ?><div class="empty">Henüz herkese açık çalma listesi yok.</div><?php endif; ?>
</div>
