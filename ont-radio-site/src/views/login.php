<div class="card" style="max-width:440px;margin:50px auto">
  <h1>🔑 Giriş Yap</h1>
  <form method="post" action="/giris">
    <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label>E-posta veya kullanıcı adı</label>
    <input type="text" name="login" required autofocus autocomplete="username">
    <label>Şifre</label>
    <input type="password" name="password" required autocomplete="current-password">
    <button class="btn btn-primary btn-block" type="submit" style="margin-top:16px">Giriş Yap</button>
  </form>
  <p class="muted small center" style="margin-top:14px">Hesabın yok mu? <a href="/kayit">Üye ol</a></p>
</div>
