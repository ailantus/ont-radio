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

