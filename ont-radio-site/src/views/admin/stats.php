<h1>📈 İstatistikler</h1>

<div class="card">
  <h2>Son 14 Gün</h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Tarih</th><th>Dinleme</th><th>Yeni üye</th></tr></thead>
    <tbody><?php foreach ($days as $d): ?><tr><td><?= e($d['date']) ?></td><td><?= fmt_number($d['plays']) ?></td><td><?= fmt_number($d['users']) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
  <canvas id="chart" height="120" style="margin-top:14px;width:100%"></canvas>
</div>

<div class="grid grid-2">
  <div class="card"><h2>🏆 Tüm Zamanlar</h2><ol class="track-list"><?php foreach ($top as $i=>$t): ?><li class="track-item"><span class="idx"><?= $i+1 ?></span><div class="track-main"><div class="track-title"><?= e($t['title']) ?></div><div class="track-artist"><?= e($t['artist']) ?></div></div><div class="track-meta"><?= fmt_number((int)$t['plays']) ?></div></li><?php endforeach; ?></ol></div>
  <div class="card"><h2>📅 Bu Hafta</h2><ol class="track-list"><?php foreach ($topWeek as $i=>$t): ?><li class="track-item"><span class="idx"><?= $i+1 ?></span><div class="track-main"><div class="track-title"><?= e($t['title']) ?></div><div class="track-artist"><?= e($t['artist']) ?></div></div><div class="track-meta"><?= fmt_number((int)$t['recent_plays']) ?></div></li><?php endforeach; ?></ol></div>
</div>

<div class="grid grid-2" style="margin-top:16px">
  <div class="card"><h2>👑 En Çok Dinleyenler</h2><ol class="track-list"><?php foreach ($topListeners as $i=>$u): ?><li class="track-item"><span class="idx"><?= $i+1 ?></span><div class="track-main"><div class="track-title"><?= e($u['display_name'] ?: $u['username']) ?></div><div class="track-artist">@<?= e($u['username']) ?></div></div><div class="track-meta"><?= fmt_duration((int)$u['listening_seconds']) ?></div></li><?php endforeach; ?></ol></div>
  <div class="card"><h2>🎨 Türler</h2><ol class="track-list"><?php foreach ($genres as $g): ?><li class="track-item"><div class="track-main"><div class="track-title"><?= e($g['genre']) ?></div></div><div class="track-meta"><?= (int)$g['c'] ?> parça</div></li><?php endforeach; ?></ol></div>
</div>

<script>
// basit canvas grafik (bağımlılıksız)
(function(){
  var data = <?= json_encode(array_map(fn($d)=>['x'=>$d['date'],'y'=>$d['plays']], $days), JSON_UNESCAPED_UNICODE) ?>;
  var c = document.getElementById('chart'); if(!c||!c.getContext) return; var ctx=c.getContext('2d');
  var W=c.width=c.parentElement.clientWidth, H=c.height=140; var max=Math.max(1,...data.map(function(d){return d.y;}));
  var acc=getComputedStyle(document.documentElement).getPropertyValue('--accent')||'#e11d48';
  var bw=W/data.length;
  ctx.clearRect(0,0,W,H);
  data.forEach(function(d,i){ var h=Math.round((d.y/max)*(H-20)); ctx.fillStyle=acc.trim()||'#e11d48'; ctx.fillRect(i*bw+2,H-16-h,bw-4,h); });
})();
</script>
