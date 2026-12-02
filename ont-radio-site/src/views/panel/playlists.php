<h1>🎵 Çalma Listelerim</h1>

<div class="card">
  <h2>Yeni Liste</h2>
  <form method="post" action="/panel/calma-listeleri" class="form-grid" style="align-items:end">
    <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
    <div><label>Ad</label><input type="text" name="name" maxlength="120" required></div>
    <div><label>Açıklama</label><input type="text" name="description" maxlength="300"></div>
    <div class="checkbox"><label style="margin:0"><input type="checkbox" name="is_public"> Herkese açık</label></div>
    <div><button class="btn btn-primary" type="submit">Oluştur</button></div>
  </form>
</div>

<div class="card">
  <h2>Listelerim</h2>
  <ul class="track-list">
    <?php foreach ($items as $p): ?>
      <li class="track-item">
        <div class="track-main"><a class="track-title" href="/panel/calma-listeleri/<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a><div class="track-artist"><?= (int)$p['track_count'] ?> parça · <?= (int)$p['is_public'] ? 'herkese açık' : 'gizli' ?></div></div>
        <div class="track-actions">
          <?php if ((int)$p['is_public']): ?><a class="btn btn-ghost btn-sm" href="/calma-listeleri/<?= (int)$p['id'] ?>">Paylaşılan</a><?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
    <?php if (empty($items)): ?><li class="empty">Henüz liste yok.</li><?php endif; ?>
  </ul>
</div>
