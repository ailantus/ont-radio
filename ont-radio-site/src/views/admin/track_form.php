<h1><?= $track ? '🎵 Parçayı Düzenle' : '🎵 Yeni Parça' ?></h1>
<?php $t = $track ?? []; $isEdit = !empty($track); ?>
<form method="post" action="<?= $isEdit ? '/admin/parcalar/' . (int)$t['id'] . '/duzenle' : '/admin/parcalar/yeni' ?>" enctype="multipart/form-data">
  <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
  <div class="card">
    <label>Kaynak</label>
    <select name="source" id="srcSelect">
      <option value="telegram" <?= ($t['source'] ?? 'telegram') === 'telegram' ? 'selected' : '' ?>>Telegram file_id</option>
      <option value="url" <?= ($t['source'] ?? '') === 'url' ? 'selected' : '' ?>>Doğrudan ses URL'si</option>
      <option value="file" <?= ($t['source'] ?? '') === 'file' ? 'selected' : '' ?>>Sunucuya yüklenmiş dosya</option>
        <option value="youtube" <?= ($t['source'] ?? '') === 'youtube' ? 'selected' : '' ?>>📺 YouTube</option>
    </select>
    <label>Kaynak kimliği <span class="muted small">(Telegram file_id, mp3 URL'si veya dosya adı)</span></label>
    <input type="text" name="source_id" value="<?= e($t['source_id'] ?? '') ?>" <?= ($t['source'] ?? 'telegram') === 'file' ? '' : 'required' ?>>
    <label>Ses dosyası yükle <span class="muted small">(mp3, m4a, aac, ogg, opus, wav, flac, webm · en fazla 50 MB — kaynak "Sunucuya yüklenmiş dosya" yapar)</span></label>
    <input type="file" name="audio" accept="audio/*">

    <div class="form-grid">
      <div><label>Başlık</label><input type="text" name="title" maxlength="255" value="<?= e($t['title'] ?? '') ?>" required></div>
      <div><label>Sanatçı</label><input type="text" name="artist" maxlength="255" value="<?= e($t['artist'] ?? '') ?>" required></div>
      <div><label>Albüm</label><input type="text" name="album" maxlength="255" value="<?= e($t['album'] ?? '') ?>"></div>
      <div><label>Tür</label><input type="text" name="genre" maxlength="80" value="<?= e($t['genre'] ?? '') ?>" placeholder="Pop, Rock, Türkçe…"></div>
      <div><label>Süre (saniye)</label><input type="number" name="duration" min="0" step="0.1" value="<?= e((string)($t['duration'] ?? 0)) ?>"></div>
      <div><label>Kapak URL'si</label><input type="url" name="cover_url" value="<?= e($t['cover_url'] ?? '') ?>"></div>
    </div>
    <label>Kapak görseli yükle <span class="muted small">(JPG/PNG/WEBP/GIF · 5 MB)</span></label>
    <input type="file" name="cover" accept="image/*">
    <?php if (!empty($t['cover_path'])): ?><div class="checkbox"><label style="margin:0"><input type="checkbox" name="remove_cover"> Kapağı kaldır</label></div><?php endif; ?>
    <div class="checkbox"><label style="margin:0"><input type="checkbox" name="enabled" <?= !isset($t['enabled']) || (int)$t['enabled'] ? 'checked' : '' ?>> Aktif (yayında)</label></div>
    <button class="btn btn-primary" type="submit" style="margin-top:14px"><?= $isEdit ? 'Kaydet' : 'Ekle' ?></button>
  </div>
</form>
