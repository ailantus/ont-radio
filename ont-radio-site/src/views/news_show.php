<article class="card prose">
  <h1><?= e($item['title']) ?></h1>
  <div class="muted small"><?= tr_date((int)$item['created_at']) ?><?= !empty($item['author_name']) ? ' · ' . e($item['author_name']) : '' ?></div>
  <div class="news-body" style="margin-top:14px"><?= nl2br(e($item['body'])) ?></div>
</article>

<section class="card" id="yorumlar">
  <h2>💬 Yorumlar (<?= count($comments) ?>)</h2>
  <?php foreach ($comments as $c): ?>
    <div class="shout">
      <img class="avatar avatar-sm" src="<?= e(ont_avatar_url($c['avatar_path'] ?? null)) ?>" alt="">
      <div class="shout-msg"><strong><?= e($c['display_name'] ?: $c['username']) ?></strong><div class="muted small"><?= tr_date((int)$c['created_at']) ?></div><div><?= nl2br(e($c['body'])) ?></div></div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($comments)): ?><div class="empty">İlk yorumu siz yapın.</div><?php endif; ?>

  <?php if (Auth::check()): ?>
    <form method="post" action="/haberler/<?= (int)$item['id'] ?>/yorum" style="margin-top:14px">
      <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
      <input type="hidden" name="slug" value="<?= e($item['slug']) ?>">
      <label>Yorumunuz</label>
      <textarea name="body" maxlength="1000" required></textarea>
      <button class="btn btn-primary" type="submit" style="margin-top:8px">Yorum Yap</button>
    </form>
  <?php else: ?>
    <p class="muted">Yorum yapmak için <a href="/giris">giriş yapın</a>.</p>
  <?php endif; ?>
</section>
