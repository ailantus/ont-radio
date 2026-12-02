<h1>🗓️ Program</h1>
<p class="muted">Haftalık yayın akışı. (Saat dilimi: <?= e(Settings::get('timezone','Europe/Istanbul')) ?>)</p>
<?php $today = ((int)date('N')) - 1; ?>
<div class="grid grid-2">
  <?php foreach ($byDay as $day => $items): ?>
    <div class="day card" style="<?= $day === $today ? 'border-color:var(--accent)' : '' ?>">
      <h3><?= tr_day_name($day) ?><?= $day === $today ? ' <span class="badge">bugün</span>' : '' ?></h3>
      <?php if (empty($items)): ?><div class="muted small">Program yok.</div><?php endif; ?>
      <?php foreach ($items as $s): ?>
        <div class="sched-row"><div class="sched-time"><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?></div>
          <div><strong><?= e($s['title']) ?></strong><?php if (!empty($s['host_name'])): ?><div class="muted small">🎙️ <?= e($s['host_name']) ?><?= !empty($s['host_username']) ? ' · <a href="/uye/' . e($s['host_username']) . '">@' . e($s['host_username']) . '</a>' : '' ?></div><?php endif; ?><?php if (!empty($s['description'])): ?><div class="muted small"><?= e($s['description']) ?></div><?php endif; ?></div></div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</div>
