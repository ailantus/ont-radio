<h1>⚙️ Site Ayarları</h1>
<form method="post" action="/admin/ayarlar">
  <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
  <div class="card">
    <h2>Kimlik</h2>
    <div class="form-grid">
      <div><label>İstasyon adı</label><input type="text" name="station_name" value="<?= e($settings['station_name']) ?>"></div>
      <div><label>Slogan</label><input type="text" name="tagline" value="<?= e($settings['tagline']) ?>"></div>
      <div><label>Vurgu rengi</label><input type="color" name="accent_color" value="<?= e($settings['accent_color']) ?>"></div>
      <div><label>İletişim e-postası</label><input type="email" name="contact_email" value="<?= e($settings['contact_email']) ?>"></div>
      <div><label>Saat dilimi</label><input type="text" name="timezone" value="<?= e($settings['timezone']) ?>" placeholder="Europe/Istanbul"></div>
      <div><label>Footer metni</label><input type="text" name="footer_text" value="<?= e($settings['footer_text']) ?>"></div>
    </div>
    <label>Açıklama</label><textarea name="description"><?= e($settings['description']) ?></textarea>
    <label>Duyuru <span class="muted small">(boş=gizli)</span></label><input type="text" name="announcement" value="<?= e($settings['announcement']) ?>">
  </div>

  <div class="card">
    <h2>Yayın</h2>
    <label>Harici canlı akış URL'si <span class="muted small">(opsiyonel; Icecast/SHOUTcast. Boş=senkron ortak yayın)</span></label>
    <input type="url" name="stream_url" value="<?= e($settings['stream_url']) ?>">
  </div>

  <div class="card">
    <h2>Özellikler</h2>
    <div class="checkbox"><label style="margin:0"><input type="checkbox" name="registration_open" <?= $settings['registration_open']==='1'?'checked':'' ?>> Yeni üyelikler açık</label></div>
    <div class="checkbox"><label style="margin:0"><input type="checkbox" name="shoutbox_enabled" <?= $settings['shoutbox_enabled']==='1'?'checked':'' ?>> Sohbet açık</label></div>
    <div class="checkbox"><label style="margin:0"><input type="checkbox" name="requests_enabled" <?= $settings['requests_enabled']==='1'?'checked':'' ?>> Şarkı istekleri açık</label></div>
    <div class="checkbox"><label style="margin:0"><input type="checkbox" name="vote_to_skip" <?= $settings['vote_to_skip']==='1'?'checked':'' ?>> Oyla atla açık</label></div>
    <div class="form-grid">
      <div><label>Oyla atla için minimum oy</label><input type="number" name="vote_skip_need" min="1" value="<?= e($settings['vote_skip_need']) ?>"></div>
      <div><label>Sohbet mesaj uzunluğu</label><input type="number" name="shout_max_len" min="20" max="500" value="<?= e($settings['shout_max_len']) ?>"></div>
    </div>
  </div>
  <button class="btn btn-primary" type="submit">Kaydet</button>
</form>
