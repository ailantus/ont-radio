<h1>🔑 Şifre Değiştir</h1>
<form method="post" action="/panel/sifre" style="max-width:440px">
  <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
  <div class="card">
    <label>Mevcut şifre</label><input type="password" name="current" required autocomplete="current-password">
    <label>Yeni şifre</label><input type="password" name="new" required minlength="8" autocomplete="new-password">
    <label>Yeni şifre (tekrar)</label><input type="password" name="new2" required minlength="8" autocomplete="new-password">
    <button class="btn btn-primary" type="submit" style="margin-top:14px">Şifreyi Değiştir</button>
  </div>
</form>
