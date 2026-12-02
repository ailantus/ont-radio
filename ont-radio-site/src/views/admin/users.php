<h1>👥 Üyeler</h1>
<div class="card">
  <form method="get" action="/admin/uyeler" class="form-grid" style="align-items:end">
    <div><label>Ara</label><input type="text" name="q" value="<?= e($q) ?>"></div><div><button class="btn" type="submit">Ara</button></div>
  </form>
</div>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>#</th><th>Üye</th><th>E-posta</th><th>Rol</th><th>Durum</th><th>Dinleme</th><th>Kayıt</th><th>İşlem</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><?= (int)$u['id'] ?></td>
      <td><a href="/uye/<?= e($u['username']) ?>">@<?= e($u['username']) ?></a><div class="muted small"><?= e($u['display_name']) ?></div></td>
      <td class="small"><?= e($u['email']) ?></td>
      <td>
        <form method="post" action="/admin/uyeler/<?= (int)$u['id'] ?>/rol" class="inline-form">
          <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
          <select name="role" onchange="this.form.submit()">
            <option value="user" <?= $u['role']==='user'?'selected':'' ?>>üye</option>
            <option value="dj" <?= $u['role']==='dj'?'selected':'' ?>>DJ</option>
            <option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>admin</option>
          </select>
        </form>
      </td>
      <td><?= (int)$u['banned'] ? '<span class="status-rejected">yasaklı</span>' : '<span class="status-approved">aktif</span>' ?></td>
      <td class="small"><?= fmt_duration((int)$u['listening_seconds']) ?></td>
      <td class="small"><?= tr_date((int)$u['created_at']) ?></td>
      <td><div style="display:flex;gap:6px;flex-wrap:wrap">
        <form method="post" action="/admin/uyeler/<?= (int)$u['id'] ?>/yasakla" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= (int)$u['banned'] ? 'Yasağı kaldır' : 'Yasakla' ?></button></form>
        <form method="post" action="/admin/uyeler/<?= (int)$u['id'] ?>/sifre" class="inline-form" onsubmit="var p=prompt('Yeni şifre (en az 8 karakter):'); if(!p){return false;} var i=document.createElement('input');i.type='hidden';i.name='password';i.value=p;this.appendChild(i); return true;"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-ghost btn-sm" type="submit">Şifre sıfırla</button></form>
        <form method="post" action="/admin/uyeler/<?= (int)$u['id'] ?>/sil" class="inline-form" onsubmit="return confirm('Üye silinsin mi?')"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-danger btn-sm" type="submit">Sil</button></form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (empty($users)): ?><tr><td colspan="8" class="empty">Üye yok.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
