<div class="card" style="max-width:460px;margin:50px auto">
  <h1>📝 Üye Ol</h1>
  <?php if (!$open): ?>
    <div class="flash flash-warn">Yeni üyelikler şu anda kapalı.</div>
  <?php else: ?>
  <form method="post" action="/kayit">
    <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
    <div class="form-grid">
      <div><label>E-posta</label><input type="email" name="email" required autocomplete="email"></div>
      <div><label>Kullanıcı adı</label><input type="text" name="username" required minlength="3" maxlength="24" autocomplete="username" pattern="[a-zA-Z0-9_.\-]+"><div class="help">3-24 karakter; harf, rakam, . _ -</div></div>
    </div>
    <label>Görünen ad <span class="muted small">(opsiyonel)</span></label>
    <input type="text" name="display_name" maxlength="80">
    <label>Şifre</label>
    <input type="password" name="password" required minlength="8" autocomplete="new-password">
    <label>Şifre (tekrar)</label>
    <input type="password" name="password2" required minlength="8" autocomplete="new-password">
    <button class="btn btn-primary btn-block" type="submit" style="margin-top:16px">Üye Ol</button>
  </form>
  <p class="muted small center" style="margin-top:14px">Zaten üye misin? <a href="/giris">Giriş yap</a></p>
  <?php endif; ?>
</div>
