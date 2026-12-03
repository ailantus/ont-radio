# ONT RADIO — Kesintisiz yayın (Icecast + VLC)

InfinityFree paylaşımlı PHP + anti-bot, **VLC için kesintisiz sonsuz akış koşmaz.** 
VLC/“stream linki” için **kendi Icecast** kullanın ve siteye `stream_url` ile bağlayın.

## Hızlı kurulum
```bash
# 1) Icecast
podman run -d --name icecast -p 8000:8000 icecast/icecast
#    ya da: apt install icecast2 ; (icecast.yml'deki source-password'ü ayarla)

# 2) Müzik klasörü + ffmpeg ile besleme
MUSIC_DIR=./music SOURCE_PASS=source-hunter2 bash streaming/feed.sh
```
Hazır akış: `http://<sunucunuz>:8000/ont.mp3` (kesintisiz). Public erişim için **TLS reverse proxy** + güçlü parolalar.

## ONT RADIO siteye bağla
Admin → **Site Ayarları → Harici canlı akış URL’si**:
```
https://stream.example.com/ont.mp3
```
veya `/htdocs/config.php` `'stream_url' => 'https://stream.example.com/ont.mp3'`, veya `ONT_STREAM_URL`.

**Sonuç:** `https://ont-radio.rf.gd/stream-radio` → **302** → Icecast; `…/stream-radio.m3u` aynı; **VLC → Ctrl+N → adres.** 

`stream_url` boş/geçersiz → kendi senkron `/stream?id=…` motoru. Kendine-302 döngüsü engellidir.
