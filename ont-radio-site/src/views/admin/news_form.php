<h1><?= $item ? '📰 Haberi Düzenle' : '📰 Yeni Haber' ?></h1>
<form method="post" action="<?= $item ? '/admin/haberler/' . (int)$item['id'] . '/duzenle' : '/admin/haberler/yeni' ?>">
  <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
  <div class="card">
    <label>Başlık</label><input type="text" name="title" maxlength="255" value="<?= e($item['title'] ?? '') ?>" required>
    <label>Slug <span class="muted small">(boş=otomatik)</span></label><input type="text" name="slug" value="<?= e($item['slug'] ?? '') ?>">
    <label>İçerik</label><textarea name="body" style="min-height:220px"><?= e($item['body'] ?? '') ?></textarea>
    <div class="checkbox"><label style="margin:0"><input type="checkbox" name="published" <?= !isset($item['published']) || (int)$item['published'] ? 'checked' : '' ?>> Yayında</label></div>
    <button class="btn btn-primary" type="submit" style="margin-top:12px">Kaydet</button>
  </div>
</form>
