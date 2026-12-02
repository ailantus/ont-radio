<div class="card prose">
  <h1>ℹ️ <?= e(Settings::get('station_name','ONT RADIO')) ?> Hakkında</h1>
  <p><?= e(Settings::get('description','ONT RADIO, üye kullanıcıların kendi kontrol paneline sahip olduğu bir radyo sitesidir.')) ?></p>

  <h2>Nasıl çalışır?</h2>
  <ul>
    <li><strong>Ortak yayın:</strong> Radyo sunucu tarafında senkronize ilerler; tüm dinleyiciler aynı anda aynı şarkıyı aynı konumda dinler.</li>
    <li><strong>Üyelik:</strong> Ücretsiz üye olun; kendi kontrol panelinizden favorilerinizi yönetin, çalma listeleri oluşturun, şarkı isteyin, sohbet edin.</li>
    <li><strong>Şarkı isteği:</strong> Üyeler şarkı isteyebilir; yönetici onaylayınca sıraya alınır.</li>
    <li><strong>Müzik kaynağı:</strong> Parçalar orijinal ONT RADIO sistemindeki gibi Telegram'dan veya doğrudan ses adreslerinden aktarılır; bot token sunucu tarafında kalır.</li>
  </ul>

  <h2>Üye kontrol paneli</h2>
  <p>Giriş yapan üyeler <a href="/panel">kontrol paneline</a> erişir: profil, şifre, favoriler, çalma listeleri, istekler, dinleme geçmişi, bildirimler. DJ rolündeki üyeler radyo kontrolüne erişebilir; yöneticiler siteyi yönetir.</p>

  <h2>Geliştiriciler için</h2>
  <p>JSON API: <a href="/api">/api</a>, durum <a href="/api/state">/api/state</a>, parçalar <a href="/api/playlist">/api/playlist</a>, ses <code>/stream?id=…</code>. Orijinal ONT RADIO uçları (<code>state.php</code>, <code>control.php</code>, <code>playlist.php</code>, <code>stream.php</code>) korunmuştur; <code>control</code> artık DJ/yönetici + CSRF gerektirir.</p>

  <?php if (Settings::get('contact_email','') !== ''): ?><p>İletişim: <a href="mailto:<?= e(Settings::get('contact_email')) ?>"><?= e(Settings::get('contact_email')) ?></a></p><?php endif; ?>
  <p class="muted small">Bu site, orijinal <a href="https://github.com/ailantus/ont-radio" rel="noopener">ONT RADIO</a> projesinin üye + kontrol panelli sürümüdür.</p>
</div>
