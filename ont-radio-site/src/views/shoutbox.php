<h1>💬 Sohbet</h1>
<p class="muted">Canlı shoutbox. Üyeler mesaj gönderebilir.</p>

<div class="card">
  <ul class="shouts" id="shoutList" style="max-height:none">
    <?php foreach ($shouts as $s): ?>
      <li class="shout" data-id="<?= (int)$s['id'] ?>">
        <img class="avatar avatar-sm" src="<?= e(ont_avatar_url($s['avatar_path'] ?? null)) ?>" alt="">
        <div class="shout-msg">
          <strong><?= !empty($s['username']) ? '<a href="/uye/' . e($s['username']) . '">' . e($s['display_name'] ?: $s['username']) . '</a>' : e($s['display_name'] ?: 'Ziyaretçi') ?></strong>
          <span class="shout-meta"> · <?= tr_date((int)$s['created_at']) ?><?php if (($s['role'] ?? '') === 'admin'): ?> <span class="role-chip">admin</span><?php endif; ?><?php if (($s['role'] ?? '') === 'dj'): ?> <span class="role-chip">DJ</span><?php endif; ?></span>
          <div><?= e($s['message']) ?></div>
        </div>
      </li>
    <?php endforeach; ?>
    <?php if (empty($shouts)): ?><li class="empty" id="emptyShout">Henüz mesaj yok.</li><?php endif; ?>
  </ul>

  <?php if (!$enabled): ?><div class="flash flash-warn">Sohbet şu anda kapalı.</div>
  <?php elseif (Auth::check()): ?>
    <form class="shout-form" id="shoutForm" onsubmit="return false">
      <input type="text" id="shoutInput" maxlength="<?= Settings::int('shout_max_len',200) ?>" placeholder="Mesajınız…" autocomplete="off">
      <button class="btn btn-primary" id="shoutSend" type="submit">Gönder</button>
    </form>
    <div class="muted small" style="margin-top:6px">Mesajlar otomatik yenilenir. Saygılı olun.</div>
  <?php else: ?>
    <p class="muted" style="margin-top:12px">Mesaj göndermek için <a href="/giris">giriş yapın</a>.</p>
  <?php endif; ?>
</div>

<script>
(function () {
  var list = document.getElementById('shoutList');
  var form = document.getElementById('shoutForm');
  var input = document.getElementById('shoutInput');
  var send = document.getElementById('shoutSend');
  var lastId = <?= !empty($shouts) ? (int)end($shouts)['id'] : 0 ?>;
  var m = document.querySelector('meta[name="csrf"]');
  var csrf = m ? m.getAttribute('content') : '';
  var esc = function (s) { if (window.ontEsc) return window.ontEsc(s); return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

  function appendShout(s) {
    if (s.id <= lastId) return;
    lastId = s.id;
    var empty = document.getElementById('emptyShout'); if (empty) empty.remove();
    var li = document.createElement('li'); li.className = 'shout'; li.setAttribute('data-id', s.id);
    var avatar = (s.avatar_path ? ('/uploads/images/' + s.avatar_path) : '/assets/avatar-default.svg');
    var name = s.display_name || s.username || 'Ziyaretçi';
    var nameHtml = s.username ? ('<a href="/uye/' + esc(s.username) + '">' + esc(name) + '</a>') : esc(name);
    li.innerHTML = '<img class="avatar avatar-sm" src="' + esc(avatar) + '" alt="">' +
      '<div class="shout-msg"><strong>' + nameHtml + '</strong><div>' + esc(s.message) + '</div></div>';
    list.appendChild(li); list.scrollTop = list.scrollHeight;
  }

  // canlı yenileme (polling; SSE'siz InfinityFree uyumlu)
  setInterval(function () {
    fetch('/api/shoutbox?since=' + lastId, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (d && d.shouts) d.shouts.forEach(appendShout);
    }).catch(function () {});
  }, 3000);

  if (form) form.addEventListener('submit', function () {
    var msg = input.value.trim(); if (!msg) return;
    send.disabled = true;
    fetch('/api/shoutbox', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify({ message: msg }) })
      .then(function (r) { return r.json(); }).then(function (d) {
        if (d.ok) { input.value = ''; appendShout(d.shout); }
        else { alert(d.error || 'Hata'); }
      }).catch(function () {}).finally(function () { send.disabled = false; });
  });
})();
</script>
