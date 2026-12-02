<section class="hero">
  <h1>📻 <?= e(Settings::get('station_name', 'ONT RADIO')) ?></h1>
  <p><?= e(Settings::get('tagline', 'Senin müziğin, senin radyon')) ?></p>
  <p class="muted small" style="margin-top:8px"><?= e(Settings::get('description', '')) ?></p>
  <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">
    <a class="btn btn-primary" href="/radyo">🎧 Şimdi Dinle</a>
    <?php if (!Auth::check()): ?><a class="btn" href="/kayit">Üye Ol</a><?php endif; ?>
    <?php if (Auth::check()): ?><a class="btn" href="/istek">🎤 Şarkı İste</a><a class="btn" href="/panel">Kontrol Panelim</a><?php endif; ?>
  </div>
</section>

<div class="grid grid-4" style="margin-bottom:22px">
  <div class="stat"><div class="num"><?= fmt_number($listeners) ?></div><div class="label">Şu an dinleyen</div></div>
  <div class="stat"><div class="num"><?= fmt_number($tracksCount) ?></div><div class="label">Parça</div></div>
  <div class="stat"><div class="num"><?= fmt_number($membersCount) ?></div><div class="label">Üye</div></div>
  <div class="stat"><div class="num"><?= fmt_number($totalPlays) ?></div><div class="label">Toplam dinleme</div></div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2>🔴 Şu An Çalan</h2>
    <?php if ($current): ?>
      <div class="np">
        <img class="np-cover" src="<?= e(Radio::coverUrl($current)) ?>" alt="">
        <div>
          <div class="np-title"><?= e($current['title']) ?></div>
          <div class="np-artist"><?= e($current['artist']) ?></div>
          <div class="muted small" style="margin-top:6px"><?= $state['playing'] ? '🎵 Yayında' : '⏸ Duraklatıldı' ?> · <?= fmt_number((int)$current['plays']) ?> dinleme</div>
        </div>
      </div>
    <?php else: ?><div class="empty">Henüz parça eklenmemiş.</div><?php endif; ?>
    <p style="margin-top:14px"><a class="btn btn-primary" href="/radyo">Radyo sayfasına git →</a></p>
  </div>

  <div class="card">
    <h2>💬 Sohbet</h2>
    <ul class="shouts">
      <?php foreach ($shouts as $s): ?>
        <li class="shout">
          <img class="avatar avatar-sm" src="<?= e(ont_avatar_url($s['avatar_path'] ?? null)) ?>" alt="">
          <div class="shout-msg"><strong><?= e($s['display_name'] ?: ($s['username'] ?? 'Ziyaretçi')) ?></strong> <span class="muted"><?= e($s['message']) ?></span></div>
        </li>
      <?php endforeach; ?>
      <?php if (empty($shouts)): ?><li class="empty">Henüz mesaj yok.</li><?php endif; ?>
    </ul>
    <p style="margin-top:10px"><a class="btn btn-ghost btn-sm" href="/sohbet">Sohbete katıl →</a></p>
  </div>
</div>

<div class="card" style="margin-top:16px">
  <h2>🏆 Bu Hafta En Çok Dinlenenler</h2>
  <ol class="track-list" style="counter-reset:item">
    <?php foreach ($top as $t): ?>
      <li class="track-item">
        <span class="idx">#<?= (int)$t['id'] ?></span>
        <img class="track-cover" src="<?= e($t['cover']) ?>" alt="">
        <div class="track-main"><div class="track-title"><?= e($t['title']) ?></div><div class="track-artist"><?= e($t['artist']) ?></div></div>
        <div class="track-meta"><?= fmt_number((int)$t['recent_plays']) ?> bu hafta · ♥ <?= fmt_number((int)$t['likes']) ?></div>
      </li>
    <?php endforeach; ?>
    <?php if (empty($top)): ?><li class="empty">Henüz dinleme verisi yok.</li><?php endif; ?>
  </ol>
</div>

<div class="grid grid-2" style="margin-top:16px">
  <div class="card">
    <h2>🗓️ Bugün Program</h2>
    <?php if (!empty($schedules)): foreach ($schedules as $s): ?>
      <div class="sched-row"><div class="sched-time"><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?></div><div><strong><?= e($s['title']) ?></strong><?= !empty($s['host_name']) ? ' <span class="muted">· ' . e($s['host_name']) . '</span>' : '' ?></div></div>
    <?php endforeach; else: ?><div class="empty">Bugün program yok.</div><?php endif; ?>
    <p style="margin-top:10px"><a class="btn btn-ghost btn-sm" href="/program">Tüm program →</a></p>
  </div>
  <div class="card">
    <h2>📰 Haberler</h2>
    <?php if (!empty($news)): foreach ($news as $n): ?>
      <div style="margin-bottom:12px"><a href="/haberler/<?= e($n['slug']) ?>"><strong><?= e($n['title']) ?></strong></a><div class="muted small"><?= tr_date((int)$n['created_at']) ?></div></div>
    <?php endforeach; else: ?><div class="empty">Henüz haber yok.</div><?php endif; ?>
    <p><a class="btn btn-ghost btn-sm" href="/haberler">Tüm haberler →</a></p>
  </div>
</div>
