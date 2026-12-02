<div class="card" style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">
  <img class="avatar" style="width:84px;height:84px" src="<?= e(ont_avatar_url($user['avatar_path'] ?? null)) ?>" alt="">
  <div style="flex:1;min-width:200px">
    <h1 style="margin:0"><?= e($user['display_name'] ?: $user['username']) ?></h1>
    <div class="muted">@<?= e($user['username']) ?> <span class="role-chip"><?= e($user['role']) ?></span></div>
    <div class="muted small">Üye: <?= tr_date((int)$user['created_at']) ?> · <?= fmt_duration((int)$user['listening_seconds']) ?> dinledi · <?= fmt_number($shouts) ?> mesaj</div>
  </div>
</div>
<?php if (!empty($user['bio'])): ?><div class="card prose"><?= nl2br(e($user['bio'])) ?></div><?php endif; ?>

<div class="card">
  <h2>🎵 Herkese Açık Çalma Listeleri</h2>
  <ul class="track-list">
    <?php foreach ($playlists as $p): ?>
      <li class="track-item"><div class="track-main"><a class="track-title" href="/calma-listeleri/<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a><div class="track-artist"><?= (int)$p['track_count'] ?> parça</div></div></li>
    <?php endforeach; ?>
    <?php if (empty($playlists)): ?><li class="empty">Herkese açık liste yok.</li><?php endif; ?>
  </ul>
</div>
