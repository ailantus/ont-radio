<h1>💬 Sohbet Moderasyonu</h1>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Üye</th><th>Mesaj</th><th>Tarih</th><th>Durum</th><th>İşlem</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $s): ?>
    <tr>
      <td><?= !empty($s['username']) ? '@' . e($s['username']) : '<span class="muted">?</span>' ?></td>
      <td><?= e($s['message']) ?></td>
      <td class="small"><?= tr_date((int)$s['created_at']) ?></td>
      <td><?= (int)$s['hidden'] ? '<span class="status-rejected">gizli</span>' : '<span class="status-approved">görünür</span>' ?></td>
      <td><div style="display:flex;gap:6px">
        <form method="post" action="/admin/sohbet/<?= (int)$s['id'] ?>/gizle" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= (int)$s['hidden'] ? 'Göster' : 'Gizle' ?></button></form>
        <form method="post" action="/admin/sohbet/<?= (int)$s['id'] ?>/sil" class="inline-form" onsubmit="return confirm('Silinsin mi?')"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-danger btn-sm" type="submit">Sil</button></form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (empty($rows)): ?><tr><td colspan="5" class="empty">Mesaj yok.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
