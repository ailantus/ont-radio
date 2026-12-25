<?php
$user = Auth::user();
$unread = $user ? Notify::unreadCount((int) $user['id']) : 0;
$stationName = Settings::get('station_name', 'ONT RADIO');
$accent = Settings::get('accent_color', '#e11d48');
$csrf = Auth::csrf();
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Panel') ?> · <?= e($stationName) ?></title>
<meta name="csrf" content="<?= e($csrf) ?>">
<link rel="icon" href="<?= e(asset('assets/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('assets/style.css')) ?>">
<style>:root{--accent:<?= e($accent) ?>}</style>
</head>
<body>
<div class="app">
<header class="topbar">
  <a class="brand" href="/"><span class="brand-mark">📻</span><span class="brand-name"><?= e($stationName) ?></span></a>
  <nav class="nav">
    <a href="/">Ana Sayfa</a><a href="/radyo">Radyo</a>
  </nav>
  <div class="auth-area">
    <span class="muted">@<?= e($user['username'] ?? '') ?></span>
    <form method="post" action="/cikis" class="inline-form"><input type="hidden" name="_csrf" value="<?= e($csrf) ?>"><button class="btn btn-ghost" type="submit">Çıkış</button></form>
  </div>
</header>

<div class="panel-shell">
  <aside class="sidebar">
    <div class="sidebar-user">
      <img class="avatar" src="<?= e(ont_avatar_url($user['avatar_path'] ?? null)) ?>" alt="">
      <div><div class="sidebar-name"><?= e($user['display_name'] ?: $user['username']) ?></div><div class="muted small">@<?= e($user['username']) ?></div></div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-group">Üyelik</div>
      <a href="/panel">📊 Kontrol Paneli</a>
      <a href="/panel/profil">👤 Profilim</a>
      <a href="/panel/sifre">🔑 Şifre</a>
      <a href="/panel/favoriler">♡ Favorilerim</a>
      <a href="/panel/calma-listeleri">🎵 Çalma Listelerim</a>
      <a href="/panel/istekler">🎤 Şarkı İsteklerim</a>
      <a href="/panel/gecmis">🕘 Dinleme Geçmişim</a>
      <a href="/panel/sohbet">💬 Sohbet Mesajlarım</a>
      <a href="/panel/bildirimler">🔔 Bildirimler <?php if ($unread): ?><span class="badge"><?= $unread ?></span><?php endif; ?></a>
      <?php if (Auth::isDj() || Auth::isAdmin()): ?>
      <div class="nav-group">Radyo</div>
      <a href="/admin/radyo">🎚️ Radyo Kontrolü</a>
      <a href="/admin/istekler">📋 İstek Kuyruğu</a>
      <?php endif; ?>
      <?php if (Auth::isAdmin()): ?>
      <div class="nav-group">Yönetim</div>
      <a href="/admin">⚙️ Yönetim Paneli</a>
      <?php endif; ?>
    </nav>
  </aside>
  <main class="panel-main">
    <?= render_flashes() ?>
    <?= $content ?>
  </main>
</div>
<footer class="footer"><?= e(Settings::get('footer_text', $stationName)) ?></footer>
</div>

<!-- Kalıcı radyo oynatıcı (üye paneli) -->
<section class="player-bar" id="playerBar" aria-label="Radyo oynatıcı">
  <div class="player-now">
    <img class="player-cover" id="playerCover" src="/assets/cover-default.svg" alt="">
    <div class="player-meta">
      <div class="player-title" id="playerTitle">Yükleniyor…</div>
      <div class="player-artist" id="playerArtist"><?= e($stationName) ?></div>
    </div>
  </div>
  <div class="player-controls">
    <?php if (Auth::isDj()): ?>
    <button class="pb" id="btnPrev" title="Önceki" aria-label="Önceki">⏮</button>
    <button class="pb pb-main" id="btnPlay" title="Çal/Duraklat" aria-label="Çal/Duraklat">▶</button>
    <button class="pb" id="btnNext" title="Sonraki" aria-label="Sonraki">⏭</button>
    <?php endif; ?>
    <div class="player-time"><span id="timeCur">0:00</span> / <span id="timeDur">0:00</span></div>
  </div>
  <div class="player-right">
    <input type="range" id="volume" min="0" max="100" value="80" aria-label="Ses">
    <button class="pb" id="btnMute" title="Sessiz" aria-label="Sessiz">🔊</button>
  </div>
  <audio id="audio" preload="none"></audio>
</section>
<script src="<?= e(asset('assets/app.js')) ?>" defer></script>
<script src="<?= e(asset('assets/player.js')) ?>" defer></script>
</body>
</html>
