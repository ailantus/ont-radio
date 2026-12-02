<h1>🗓️ Program</h1>

<div class="card">
  <h2>Program Ekle</h2>
  <form method="post" action="/admin/program" class="form-grid" style="align-items:end">
    <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
    <div><label>Gün</label><select name="day"><?php foreach (['Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi','Pazar'] as $i=>$d): ?><option value="<?= $i ?>"><?= $d ?></option><?php endforeach; ?></select></div>
    <div><label>Başlangıç</label><input type="time" name="start_time" value="00:00"></div>
    <div><label>Bitiş</label><input type="time" name="end_time" value="00:00"></div>
    <div><label>Başlık</label><input type="text" name="title" required maxlength="255"></div>
    <div><label>Sunucu</label><select name="host_id"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>"><?= e($u['display_name'] ?: $u['username']) ?></option><?php endforeach; ?></select></div>
    <div style="grid-column:1/-1"><label>Açıklama</label><input type="text" name="description" maxlength="500"></div>
    <div class="checkbox"><label style="margin:0"><input type="checkbox" name="active" checked> Aktif</label></div>
    <div><button class="btn btn-primary" type="submit">Ekle</button></div>
  </form>
</div>

<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Gün</th><th>Saat</th><th>Başlık</th><th>Sunucu</th><th>Durum</th><th>İşlem</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $s): ?>
    <tr>
      <td><?= tr_day_name((int)$s['day']) ?></td>
      <td><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?></td>
      <td><?= e($s['title']) ?><?= !empty($s['description']) ? '<div class="muted small">' . e($s['description']) . '</div>' : '' ?></td>
      <td><?= e($s['display_name'] ?? $s['username'] ?? '—') ?></td>
      <td><?= (int)$s['active'] ? '<span class="status-approved">aktif</span>' : '<span class="muted">kapalı</span>' ?></td>
      <td><div style="display:flex;gap:6px">
        <form method="post" action="/admin/program/<?= (int)$s['id'] ?>/ac-kapa" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= (int)$s['active'] ? 'Kapat' : 'Aç' ?></button></form>
        <form method="post" action="/admin/program/<?= (int)$s['id'] ?>/sil" class="inline-form" onsubmit="return confirm('Silinsin mi?')"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-danger btn-sm" type="submit">Sil</button></form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (empty($rows)): ?><tr><td colspan="6" class="empty">Program yok.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
