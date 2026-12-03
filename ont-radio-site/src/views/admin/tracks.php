<h1>🎵 Parçalar</h1>
<p><a class="btn btn-primary" href="/admin/parcalar/yeni">+ Yeni Parça</a></p>

<div class="card">
  <form method="get" action="/admin/parcalar" class="form-grid" style="align-items:end">
    <div><label>Ara</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Başlık veya sanatçı"></div>
    <div><button class="btn" type="submit">Ara</button></div>
  </form>
</div>


<div class="card" style="border-color:var(--accent)">
  <h2>📺 YouTube Linki Ekle</h2>
  <p class="muted small">YouTube <strong>watch/youtu.be/shorts/embed</strong> linki veya 11 karakterlik video ID. Radyoda ses olarak çalınır.</p>
  <form method="post" action="/admin/parcalar/yeni" class="form-grid" style="align-items:end">
    <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
    <input type="hidden" name="source" value="youtube">
    <input type="hidden" name="enabled" value="1">
    <div><label>YouTube linki</label><input type="text" name="source_id" placeholder="https://www.youtube.com/watch?v=… veya https://youtu.be/…" required></div>
    <div><label>Başlık</label><input type="text" name="title" placeholder="Parça adı"></div>
    <div><label>Sanatçı</label><input type="text" name="artist" placeholder="Sanatçı"></div>
    <div><button class="btn btn-primary" type="submit">➕ Ekle &amp; Radyoya Ekle</button></div>
  </form>
  <p class="muted small" style="margin-top:8px">⚠️ Ses çıkarma sunucuda: <code>yt-dlp</code> kuruluysa kullanılır; paylaşımlı PHP hosting'de (örn. InfinityFree) <code>exec</code> kapalıysa halka açık <strong>Piped/Invidious API</strong> denenir; çözülemezse sessizlik. <strong>Kesin için orijinal ONT RADIO akışı:</strong> YouTube’u <code>@radyoalse_bot</code>'a gönderin → GitHub <code>telegram-live.yml</code> <code>yt-dlp</code> ile Telegram'a indirir → <code>radio/playlist.json</code> <code>file_id</code> → <strong>İçe Aktar</strong>. veya doğrudan <strong>ses URL</strong>/<strong>dosya</strong> kullanın.</p>
</div>

<div class="card">
  <h2>İçe Aktar</h2>
  <p class="muted small">Orijinal ONT RADIO <code>playlist.json</code> formatı. Dahili kopya varsa URL/JSON boş bırakılabilir. <code>telegram.playlist_url</code> ayarlıysa oradan çeker.</p>
  <form method="post" action="/admin/parcalar/ice-aktar">
    <input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>">
    <div class="form-grid">
      <div><label>playlist.json URL</label><input type="url" name="url" placeholder="https://raw.githubusercontent.com/ailantus/ont-radio/heads/main/radio/playlist.json"></div>
    </div>
    <label>veya JSON yapıştır</label>
    <textarea name="json" placeholder='{"tracks":[{"file_id":"...","title":"...","artist":"...","duration":123}]}'></textarea>
    <button class="btn btn-primary" type="submit" style="margin-top:8px">İçe Aktar</button>
  </form>
</div>

<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>#</th><th>Parça</th><th>Sanatçı</th><th>Kaynak</th><th>Süre</th><th>Dinleme</th><th>Durum</th><th>İşlem</th></tr></thead>
    <tbody>
      <?php foreach ($tracks as $t): ?>
        <tr>
          <td><?= (int)$t['id'] ?></td>
          <td><?= e($t['title']) ?></td>
          <td><?= e($t['artist']) ?></td>
          <td><span class="chip"><?= e($t['source']) ?></span></td>
          <td><?= $t['duration'] ? fmt_duration((int)$t['duration']) : '—' ?></td>
          <td><?= fmt_number((int)$t['plays']) ?></td>
          <td><?= (int)$t['enabled'] ? '<span class="status-approved">aktif</span>' : '<span class="muted">kapalı</span>' ?></td>
          <td><div style="display:flex;gap:6px;flex-wrap:wrap">
            <a class="btn btn-ghost btn-sm" href="/admin/parcalar/<?= (int)$t['id'] ?>/duzenle">Düzenle</a>
            <form method="post" action="/admin/parcalar/<?= (int)$t['id'] ?>/ac-kapa" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= (int)$t['enabled'] ? 'Kapat' : 'Aç' ?></button></form>
            <form method="post" action="/admin/parcalar/<?= (int)$t['id'] ?>/sil" class="inline-form" onsubmit="return confirm('Parça silinsin mi?')"><input type="hidden" name="_csrf" value="<?= e(Auth::csrf()) ?>"><button class="btn btn-danger btn-sm" type="submit">Sil</button></form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($tracks)): ?><tr><td colspan="8" class="empty">Parça yok.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
