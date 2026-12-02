<?php
$user = Auth::user();
$stationName = Settings::get('station_name', 'ONT RADIO');
$accent = Settings::get('accent_color', '#e11d48');
$csrf = Auth::csrf();
$isAdmin = Auth::isAdmin();
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Yönetim') ?> · <?= e($stationName) ?></title>
<meta name="csrf" content="<?= e($csrf) ?>">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/style.css">
<style>:root{--accent:<?= e($accent) ?>}</style>
</head>
<body>
<div class="app">
<header class="topbar">
  <a class="brand" href="/admin"><span class="brand-mark">📻</span><span class="brand-name"><?= e($stationName) ?> Yönetim</span></a>
  <nav class="nav"><a href="/">Siteye dön</a><a href="/panel">Üye Paneli</a></nav>
  <div class="auth-area"><span class="muted">@<?= e($user['username'] ?? '') ?> <span class="role-chip"><?= e($user['role'] ?? '') ?></span></span></div>
</header>

<div class="panel-shell">
  <aside class="sidebar">
    <nav class="sidebar-nav">
      <div class="nav-group">Radyo</div>
      <a href="/admin/radyo">🎚️ Radyo Kontrolü</a>
      <?php if ($isAdmin): ?>
      <a href="/admin/parcalar">🎵 Parçalar</a>
      <a href="/admin/istekler">📋 Şarkı İstekleri</a>
      <div class="nav-group">Site</div>
      <a href="/admin/haberler">📰 Haberler</a>
      <a href="/admin/program">🗓️ Program</a>
      <a href="/admin/sohbet">💬 Sohbet Moderasyonu</a>
      <a href="/admin/uyeler">👥 Üyeler</a>
      <a href="/admin/istatistik">📈 İstatistikler</a>
      <a href="/admin/ayarlar">⚙️ Site Ayarları</a>
      <div class="nav-group">Hesap</div>
      <a href="/panel">Üye Paneli</a>
      <?php endif; ?>
    </nav>
  </aside>
  <main class="panel-main">
    <?= render_flashes() ?>
    <?= $content ?>
  </main>
</div>
<footer class="footer">Yönetim · <?= e($stationName) ?></footer>
</div>
<script src="/assets/app.js" defer></script>
<script src="/assets/admin.js" defer></script>
</body>
</html>
