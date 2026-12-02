<h1>📋 Şarkı İstekleri</h1>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Parça</th><th>Sanatçı</th><th>İsteyen</th><th>Not</th><th>Durum</th><th>Tarih</th><th>İşlem</th></tr></thead>
  <tbody>
  <?php foreach ($items as $r): ?>
    <tr>
      <td><?= e($r['track_title'] ?: $r['title']) ?></td>
      <td><?= e($r['track_artist'] ?: $r['artist']) ?></td>
      <td><?= !empty($r['username']) ? '@' . e($r['username']) : '<span class="muted">?</span>' ?></td>
      <td class="muted small"><?= e($r['message'] ?? '') ?></td>
      <td><span class="status-<?= e($r['status']) ?>"><?= e($r['status']) ?></span><?= !empty($r['admin_note']) ? '<div class="muted small">' . e($r['admin_note']) . '</div>' : '' ?></td>
      <td class="small"><?= tr_date((int)$r['created_at']) ?></td>
      <td><?php if ($r['status'] === 'pending'): ?><div style="display:flex;gap:6px">
        <form method="post" action="/admin/istekler/<?= (int)$r['id'] ?>/onayla" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-primary btn-sm" type="submit">Onayla &amp; sıraya al</button></form>
        <form method="post" action="/admin/istekler/<?= (int)$r['id'] ?>/reddet" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-ghost btn-sm" type="submit">Reddet</button></form>
      </div><?php else: ?><span class="muted small">—</span><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (empty($items)): ?><tr><td colspan="7" class="empty">İstek yok.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
