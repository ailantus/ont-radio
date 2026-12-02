<h1>⚙️ Yönetim Paneli</h1>
<div class="grid grid-4" style="margin:16px 0">
  <div class="stat"><div class="num"><?= fmt_number($stats['listeners']) ?></div><div class="label">Dinleyen</div></div>
  <div class="stat"><div class="num"><?= fmt_number($stats['users']) ?></div><div class="label">Üye</div></div>
  <div class="stat"><div class="num"><?= fmt_number($stats['tracks']) ?>/<?= fmt_number($stats['tracksTotal']) ?></div><div class="label">Aktif parça</div></div>
  <div class="stat"><div class="num"><?= fmt_number($stats['plays']) ?></div><div class="label">Toplam dinleme</div></div>
</div>
<div class="grid grid-4" style="margin-bottom:16px">
  <div class="stat"><div class="num"><?= fmt_number($stats['shouts']) ?></div><div class="label">Sohbet</div></div>
  <div class="stat"><div class="num"><?= fmt_number($stats['requestsPending']) ?></div><div class="label">Bekleyen istek</div></div>
  <div class="stat"><div class="num"><?= fmt_number($stats['news']) ?></div><div class="label">Haber</div></div>
  <div class="stat"><div class="num"><?= fmt_number($stats['tracks']) ?></div><div class="label">Parça</div></div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2>🎚️ Hızlı</h2>
    <div class="grid">
      <a class="btn" href="/admin/radyo">Radyo kontrolü</a>
      <a class="btn" href="/admin/parcalar/yeni">Yeni parça</a>
      <a class="btn" href="/admin/istekler">İstek kuyruğu</a>
      <a class="btn" href="/admin/haberler/yeni">Yeni haber</a>
      <a class="btn" href="/admin/ayarlar">Site ayarları</a>
    </div>
  </div>
  <div class="card">
    <h2>👥 Son Üyeler</h2>
    <?php foreach ($recentUsers as $u): ?><div style="padding:6px 0;border-bottom:1px solid var(--line)"><a href="/uye/<?= e($u['username']) ?>">@<?= e($u['username']) ?></a> <span class="role-chip"><?= e($u['role']) ?></span> <span class="muted small"><?= tr_date((int)$u['created_at']) ?></span></div><?php endforeach; ?>
  </div>
</div>
<?php if (!empty($recentShouts)): ?>
<div class="card"><h2>💬 Son Sohbet</h2>
  <?php foreach ($recentShouts as $s): ?><div style="padding:6px 0;border-bottom:1px solid var(--line)"><strong><?= e($s['display_name'] ?: ($s['username'] ?? '?')) ?></strong> <span class="muted"><?= e($s['message']) ?></span></div><?php endforeach; ?>
</div><?php endif; ?>
