<?php
$stationName = Settings::get('station_name', 'ONT RADIO');
$tagline = Settings::get('tagline', '');
$accent = Settings::get('accent_color', '#e11d48');
$user = Auth::user();
$announcement = Settings::get('announcement', '');
$csrf = Auth::csrf();
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? $stationName) ?> · <?= e($stationName) ?></title>
<meta name="description" content="<?= e(Settings::get('description', '')) ?>">
<meta name="csrf" content="<?= e($csrf) ?>">
<meta name="theme-color" content="<?= e($accent) ?>">
<link rel="icon" href="<?= e(asset('assets/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('assets/style.css')) ?>">
<style>:root{--accent:<?= e($accent) ?>}</style>
</head>
<body>
<div class="app">
<header class="topbar">
  <a class="brand" href="/">
    <span class="brand-mark" aria-hidden="true">📻</span>
    <span class="brand-name"><?= e($stationName) ?></span>
  </a>
  <button class="nav-toggle" id="navToggle" aria-label="Menü" aria-expanded="false">☰</button>
  <nav class="nav" id="nav">
    <a href="/" class="<?= ($view ?? '') === 'home' ? 'active' : '' ?>">Ana Sayfa</a>
    <a href="/radyo">Radyo</a>
    <a href="/top">En Çok Dinlenenler</a>
    <a href="/program">Program</a>
    <a href="/haberler">Haberler</a>
    <a href="/istek">Şarkı İsteği</a>
    <a href="/sohbet">Sohbet</a>
    <a href="/calma-listeleri">Çalma Listeleri</a>
    <a href="/hakkinda">Hakkında</a>
  </nav>
  <div class="auth-area">
    <span class="listener-badge" id="listenerBadge" title="Şu an dinleyen">🎧 <span id="listenerCount">–</span></span>
    <?php if ($user): ?>
      <a class="btn btn-ghost" href="/panel">Panel</a>
      <?php if (Auth::isAdmin() || Auth::isDj()): ?><a class="btn btn-ghost" href="/admin">Yönetim</a><?php endif; ?>
      <form method="post" action="/cikis" class="inline-form">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <button class="btn btn-ghost" type="submit">Çıkış</button>
      </form>
    <?php else: ?>
      <a class="btn btn-ghost" href="/giris">Giriş</a>
      <a class="btn btn-primary" href="/kayit">Üye Ol</a>
      <a class="btn btn-ghost" href="/giris?next=<?= u('/admin') ?>" title="Yönetici girişi">🔐 Admin Girişi</a>
    <?php endif; ?>
  </div>
</header>

<?php if ($announcement !== ''): ?>
<div class="announcement">📣 <?= e($announcement) ?></div>
<?php endif; ?>

<?= render_flashes() ?>

<main class="content">
<?= $content ?>
</main>

<footer class="footer">
  <div><?= e(Settings::get('footer_text', $stationName)) ?> · <?= e($tagline) ?></div>
  <div class="muted small">
    <a href="/hakkinda">Hakkında</a> ·
    <a href="/api">API</a> ·
    <?php if (Settings::get('contact_email') !== ''): ?><a href="mailto:<?= e(Settings::get('contact_email')) ?>">İletişim</a> ·<?php endif; ?>
    Orijinal proje: ONT RADIO
  </div>
</footer>
</div>

<!-- Kalıcı radyo oynatıcı -->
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
    <?php endif; ?>
    <?php if (Auth::isDj()): ?>
    <button class="pb pb-main" id="btnPlay" title="Çal/Duraklat" aria-label="Çal/Duraklat">▶</button>
    <?php endif; ?>
    <?php if (Auth::isDj()): ?>
    <button class="pb" id="btnNext" title="Sonraki" aria-label="Sonraki">⏭</button>
    <?php endif; ?>
    <div class="player-time"><span id="timeCur">0:00</span> / <span id="timeDur">0:00</span></div>
    <?php if (Settings::bool('vote_to_skip') && Auth::check()): ?>
    <button class="pb" id="btnVoteSkip" title="Bu şarkıyı atla oyla" aria-label="Oyla atla">⏭🗳</button>
    <?php endif; ?>
    <?php if (Auth::check()): ?>
    <button class="pb" id="btnLike" title="Favorile" aria-label="Favorile">♡</button>
    <?php endif; ?>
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
