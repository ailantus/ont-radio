<h1>📊 Kontrol Paneli</h1>
<p class="muted">Hoş geldin, <strong><?= e($user['display_name'] ?: $user['username']) ?></strong>. (@<?= e($user['username']) ?> · <?= e($user['role']) ?>)</p>

<?php if ($unread): ?><div class="flash flash-info">🔔 <?= (int)$unread ?> okunmamış bildirimin var. <a href="/panel/bildirimler">Gör</a></div><?php endif; ?>

<div class="grid grid-4" style="margin:18px 0">
  <div class="stat"><div class="num"><?= fmt_number($stats['favorites']) ?></div><div class="label">Favori</div></div>
  <div class="stat"><div class="num"><?= fmt_number($stats['playlists']) ?></div><div class="label">Çalma listesi</div></div>
  <div class="stat"><div class="num"><?= fmt_number($stats['requests']) ?></div><div class="label">Şarkı isteği</div></div>
  <div class="stat"><div class="num"><?= fmt_duration($stats['listening']) ?></div><div class="label">Dinleme süresi</div></div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2>🔔 Son Bildirimler</h2>
    <?php if (empty($notifications)): ?><div class="empty">Bildirim yok.</div><?php endif; ?>
    <?php foreach ($notifications as $n): ?>
      <div style="padding:8px 0;border-bottom:1px solid var(--line)">
        <div><?= !empty($n['link']) ? '<a href="' . e($n['link']) . '">' . e($n['message']) . '</a>' : e($n['message']) ?></div>
        <div class="muted small"><?= tr_date((int)$n['created_at']) ?><?= !(int)$n['is_read'] ? ' · <span class="badge">yeni</span>' : '' ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <h2>⚡ Hızlı Erişim</h2>
    <div class="grid">
      <a class="btn" href="/radyo">🎧 Radyoya git</a>
      <a class="btn" href="/istek">🎤 Şarkı iste</a>
      <a class="btn" href="/panel/favoriler">♡ Favorilerim</a>
      <a class="btn" href="/panel/calma-listeleri">🎵 Çalma listelerim</a>
      <a class="btn" href="/sohbet">💬 Sohbete katıl</a>
      <a class="btn" href="/panel/profil">👤 Profili düzenle</a>
      <?php if ($isDj || $isAdmin): ?><a class="btn" href="/admin/radyo">🎚️ Radyo kontrolü</a><?php endif; ?>
      <?php if ($isAdmin): ?><a class="btn" href="/admin">⚙️ Yönetim</a><?php endif; ?>
    </div>
  </div>
</div>
