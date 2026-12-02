<h1>📰 Haberler</h1>
<p><a class="btn btn-primary" href="/admin/haberler/yeni">+ Yeni Haber</a></p>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Başlık</th><th>Yazar</th><th>Yorum</th><th>Durum</th><th>Tarih</th><th>İşlem</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $n): ?>
    <tr>
      <td><a href="/haberler/<?= e($n['slug']) ?>"><?= e($n['title']) ?></a></td>
      <td class="small"><?= e($n['display_name'] ?? '') ?></td>
      <td><?= (int)$n['comment_count'] ?></td>
      <td><?= (int)$n['published'] ? '<span class="status-approved">yayında</span>' : '<span class="muted">taslak</span>' ?></td>
      <td class="small"><?= tr_date((int)$n['created_at']) ?></td>
      <td><div style="display:flex;gap:6px">
        <a class="btn btn-ghost btn-sm" href="/admin/haberler/<?= (int)$n['id'] ?>/duzenle">Düzenle</a>
        <form method="post" action="/admin/haberler/<?= (int)$n['id'] ?>/sil" class="inline-form" onsubmit="return confirm('Haber silinsin mi?')"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-danger btn-sm" type="submit">Sil</button></form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (empty($rows)): ?><tr><td colspan="6" class="empty">Haber yok.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
