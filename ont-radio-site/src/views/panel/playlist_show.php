<h1>🎵 <?= e($pl['name']) ?></h1>

<div class="card">
  <form method="post" action="/panel/calma-listeleri/<?= (int)$pl['id'] ?>/duzenle" class="form-grid" style="align-items:end">
    <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
    <div><label>Ad</label><input type="text" name="name" value="<?= e($pl['name']) ?>" maxlength="120" required></div>
    <div><label>Açıklama</label><input type="text" name="description" value="<?= e($pl['description'] ?? '') ?>" maxlength="300"></div>
    <div class="checkbox"><label style="margin:0"><input type="checkbox" name="is_public" <?= (int)$pl['is_public'] ? 'checked' : '' ?>> Herkese açık</label></div>
    <div><button class="btn" type="submit">Kaydet</button></div>
  </form>
  <form method="post" action="/panel/calma-listeleri/<?= (int)$pl['id'] ?>/sil" class="inline-form" data-confirm="Listeyi silmek istediğine emin misin?" onsubmit="return confirm('Listeyi silmek istediğine emin misin?')">
    <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
    <button class="btn btn-danger btn-sm" type="submit">Listeyi Sil</button>
  </form>
</div>

<div class="card">
  <h2>Parça Ekle</h2>
  <form method="post" action="/panel/calma-listeleri/<?= (int)$pl['id'] ?>/parca" class="form-grid" style="align-items:end">
    <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
    <div><label>Parça</label><select name="track_id"><?php foreach ($allTracks as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['artist']) ?> — <?= e($t['title']) ?></option><?php endforeach; ?></select></div>
    <div><button class="btn btn-primary" type="submit">Ekle</button></div>
  </form>
</div>

<div class="card">
  <h2>Parçalar</h2>
  <ul class="track-list">
    <?php foreach ($tracks as $i => $t): ?>
      <li class="track-item">
        <span class="idx"><?= $i+1 ?></span>
        <img class="track-cover" src="<?= e(Radio::coverUrl($t)) ?>" alt="">
        <div class="track-main"><div class="track-title"><?= e($t['title']) ?></div><div class="track-artist"><?= e($t['artist']) ?></div></div>
        <div class="track-actions">
          <form method="post" action="/panel/calma-listeleri/<?= (int)$pl['id'] ?>/parca-sil" class="inline-form">
            <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><input type="hidden" name="track_id" value="<?= (int)$t['id'] ?>">
            <button class="btn btn-ghost btn-sm" type="submit">Çıkar</button>
          </form>
        </div>
      </li>
    <?php endforeach; ?>
    <?php if (empty($tracks)): ?><li class="empty">Liste boş.</li><?php endif; ?>
  </ul>
</div>
