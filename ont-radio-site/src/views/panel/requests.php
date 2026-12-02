<h1>🎤 Şarkı İsteklerim</h1>
<p class="muted"><a class="btn btn-primary" href="/istek">Yeni istek gönder →</a></p>
<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Parça</th><th>Sanatçı</th><th>Not</th><th>Durum</th><th>Tarih</th></tr></thead>
    <tbody>
      <?php foreach ($items as $r): ?>
        <tr><td><?= e($r['track_title'] ?: $r['title']) ?></td><td><?= e($r['track_artist'] ?: $r['artist']) ?></td><td class="muted small"><?= e($r['message'] ?? '') ?></td><td><span class="status-<?= e($r['status']) ?>"><?= e(match($r['status']){'pending'=>'bekliyor','approved'=>'onaylandı','rejected'=>'reddedildi','played'=>'çalındı',default=>$r['status']}) ?></span><?= !empty($r['admin_note']) ? '<div class="muted small">' . e($r['admin_note']) . '</div>' : '' ?></td><td class="muted small"><?= tr_date((int)$r['created_at']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (empty($items)): ?><tr><td colspan="5" class="empty">İstek yok.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
