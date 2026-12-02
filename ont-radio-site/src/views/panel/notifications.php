<h1>🔔 Bildirimler</h1>
<form method="post" action="/panel/bildirimler/okundu" class="inline-form" style="margin-bottom:12px"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-ghost btn-sm" type="submit">Tümünü okundu işaretle</button></form>
<div class="card">
  <?php foreach ($items as $n): ?>
    <div style="padding:10px 0;border-bottom:1px solid var(--line);<?= !(int)$n['is_read'] ? '' : 'opacity:.65' ?>">
      <div><?= !empty($n['link']) ? '<a href="' . e($n['link']) . '">' . e($n['message']) . '</a>' : e($n['message']) ?> <?= !(int)$n['is_read'] ? '<span class="badge">yeni</span>' : '' ?></div>
      <div class="muted small"><?= tr_date((int)$n['created_at']) ?> · <?= e($n['type']) ?></div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($items)): ?><div class="empty">Bildirim yok.</div><?php endif; ?>
</div>
