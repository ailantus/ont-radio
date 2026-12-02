<h1>📻 Radyo</h1>
<p class="muted">Yayın tüm dinleyicilerle senkron ilerler. Kontrollerle birlikte dinleyin.</p>

<div class="card">
  <div class="np">
    <img class="np-cover" id="radioCover" src="<?= e(Radio::coverUrl($state['track_id'] ? (Radio::track((int)$state['track_id']) ?: ['cover'=>null]) : [])) ?>" alt="">
    <div>
      <div class="np-title" id="radioTitle">Yükleniyor…</div>
      <div class="np-artist" id="radioArtist"></div>
      <div class="muted small" id="radioMeta"></div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:16px">
  <h2>📡 Yayın Linki</h2>
  <p class="muted small">Tek bir paylaşılabilir yayın adresi. VLC, Winamp, telefon uygulamaları veya herhangi bir oynatıcıda açın.</p>
  <div class="form-grid" style="align-items:end">
    <div><label>Doğrudan akış</label><input type="text" readonly value="<?= e(base_url()) ?>/stream-radio" onclick="this.select()"></div>
    <div><label>M3U (VLC vb.)</label><input type="text" readonly value="<?= e(base_url()) ?>/stream-radio.m3u" onclick="this.select()"></div>
    <div><label>PLS</label><input type="text" readonly value="<?= e(base_url()) ?>/stream-radio.pls" onclick="this.select()"></div>
  </div>
  <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">
    <a class="btn btn-primary" href="<?= e(base_url()) ?>/stream-radio">▶ Stream'i aç</a>
    <a class="btn" href="<?= e(base_url()) ?>/stream-radio.m3u" download="ont-radio.m3u">⬇ M3U indir</a>
    <a class="btn" href="<?= e(base_url()) ?>/stream-radio.pls" download="ont-radio.pls">⬇ PLS indir</a>
  </div>
  <p class="muted small" style="margin-top:8px">Tarayıcıda ses için ▶ Oynat'a basın. (Bu bağlantı şu an çalan parçayı verir; kesintisiz Icecast yayını için <em>Site Ayarları → Harici canlı akış URL</em> kullanın.)</p>
</div>
