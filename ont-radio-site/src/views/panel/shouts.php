<h1>💬 Sohbet Mesajlarım</h1>
<div class="card">
  <ul class="track-list">
    <?php foreach ($rows as $s): ?>
      <li class="track-item"><div class="track-main"><div><?= e($s['message']) ?></div><div class="muted small"><?= tr_date((int)$s['created_at']) ?><?= (int)$s['hidden'] ? ' · <span class="status-rejected">gizlendi</span>' : '' ?></div></div></li>
    <?php endforeach; ?>
    <?php if (empty($rows)): ?><li class="empty">Mesajın yok. <a href="/sohbet">Sohbete katıl →</a></li><?php endif; ?>
  </ul>
</div>
