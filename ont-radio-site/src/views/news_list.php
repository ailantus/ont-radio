<h1>📰 Haberler</h1>
<?php if (empty($news)): ?><div class="empty">Henüz haber yok.</div><?php endif; ?>
<?php foreach ($news as $n): ?>
  <article class="card">
    <h2 style="margin:0 0 6px"><a href="/haberler/<?= e($n['slug']) ?>"><?= e($n['title']) ?></a></h2>
    <div class="muted small"><?= tr_date((int)$n['created_at']) ?><?= !empty($n['author_name']) ? ' · ' . e($n['author_name']) : '' ?></div>
    <p class="muted" style="margin:10px 0 0"><?= e(mb_strimwidth(strip_tags($n['body']), 0, 180, '…')) ?></p>
  </article>
<?php endforeach; ?>
