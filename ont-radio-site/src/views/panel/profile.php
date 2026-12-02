<h1>👤 Profilim</h1>
<form method="post" action="/panel/profil" enctype="multipart/form-data">
  <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
  <div class="card" style="display:flex;gap:18px;align-items:center;flex-wrap:wrap;margin-bottom:16px">
    <img class="avatar" style="width:72px;height:72px" id="avatarPreview" src="<?= e(ont_avatar_url($user['avatar_path'] ?? null)) ?>" alt="">
    <div>
      <label style="margin-top:0">Profil fotoğrafı</label>
      <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#avatarPreview">
      <div class="help">JPG, PNG, WEBP veya GIF · en fazla 5 MB</div>
    </div>
  </div>
  <div class="card">
    <div class="form-grid">
      <div><label>Görünen ad</label><input type="text" name="display_name" maxlength="80" value="<?= e($user['display_name']) ?>" required></div>
      <div><label>E-posta</label><input type="email" name="email" value="<?= e($user['email']) ?>" required></div>
    </div>
    <div class="muted small">Kullanıcı adı: <strong>@<?= e($user['username']) ?></strong> (değiştirilemez)</div>
    <label>Bio</label>
    <textarea name="bio" maxlength="1000"><?= e($user['bio'] ?? '') ?></textarea>
    <button class="btn btn-primary" type="submit" style="margin-top:14px">Kaydet</button>
  </div>
</form>
