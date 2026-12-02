# ONT RADIO SITE

**Orijinal [ONT RADIO](https://github.com/ailantus/ont-radio) projesinin dönüştürülmüş sürümü:** bağımsız bir **PHP 8 + MySQL** radyo sitesi. Üye kullanıcılar, **kontrol paneli**, **yönetim paneli**, ortak senkron yayın, şarkı isteği, sohbet, favoriler, çalma listeleri, haberler, program, istatistik ve **Telegram'dan beslenen orijinal müzik kaynağı**.

InfinityFree (`if0_43542200` / `ont-radio.rf.gd`) gibi **PHP + MySQL** barındırmalarda ya da klasik Apache + PHP ortamında çalışır. **Bağımlılık yok** (composer/npm gerekmez). Yerel geliştirme için **SQLite** da desteklenir.

> Neden PHP? Kaynak proje InfinityFree üzerinde PHP koşuyordu; bu sürüm aynı barındırmada çalışacak şekilde sıfırdan, güvenli, çerçevesiz yazıldı.

---

## İçindekiler

- [Özellikler](#özellikler)
- [Kaynak projeden ne korundu](#kaynak-projeden-ne-korundu)
- [Gereksinimler](#gereksinimler)
- [Yerel çalıştırma](#yerel-çalıştırma)
- [Üretim kurulumu (InfinityFree)](#üretim-kurulumu-infinityfree)
- [Yapılandırma](#yapılandırma)
- [Veritabanı](#veritabanı)
- [Üye rolleri](#üye-rolleri)
- [Radyo motoru](#radyo-motoru)
- [Telegram müzik kaynağı](#telegram-müzik-kaynağı)
- [JSON API](#json-api)
- [Güvenlik](#güvenlik)
- [FTP ile yükleme](#ftp-ile-yükleme)
- [Test](#test)
- [Klasör yapısı](#klasör-yapısı)

---

## Özellikler

### Ziyaretçi
- Ortak, senkronize **canlı radyo** oynatıcı (kalıcı alt bar, karışık sıra, sürekli döngü)
- **Şu an dinleyen** sayacı, **en çok dinlenenler** (tüm zamanlar + bu hafta), **en çok beğenilen**, sanatçılar
- **Haftalık program**, **haberler** + yorumlar, **sayfa içi sohbet (shoutbox)**
- **Çalma listeleri** (herkese açık), **genel üye profilleri**, hakkında
- Mobil uyumlu, koyu modern arayüz

### Üye (kontrol paneli `/panel`)
- Ücretsiz **kayıt / giriş** (scrypt/bcrypt hash, oturum, CSRF)
- **Profil**: görünen ad, bio, e-posta, **profil fotoğrafı** yükleme
- **Şifre değiştirme**
- **Favoriler** (♡), kendi **çalma listeleri** (oluştur/düzenle/sil, parça ekle/çıkar, herkese açık/gizli)
- **Şarkı isteği** + durum takibi, **dinleme geçmişi**, **bildirimler**, sohbet geçmişi
- **Oyla atla** (vote-to-skip), şarkı beğenme
- **DJ** rolündeki üyeler radyo kontrolüne erişebilir

### Yönetici (`/admin`)
- **Radyo kontrolü**: oynat/duraklat, önceki/sonraki, **çal**, **karıştır**, başa sar, parça seç, kuyruk
- **Parça yönetimi**: ekle/düzenle/sil, etkinleştir, kapak, **ses dosyası yükle**, **`playlist.json` içe aktar**
- **Şarkı istekleri**: onayla (sıraya al) / reddet, not, bildirim
- **Üye yönetimi**: rol (üye/DJ/admin), yasakla, şifre sıfırla, sil
- **Sohbet moderasyonu**, **haber** yönetimi + yorum moderasyonu, **program**
- **Site ayarları**: istasyon adı, slogan, renk, duyuru, kayıt açık/kapalı, harici akış URL, özellik anahtarları
- **İstatistik**: 14 günlük grafik, en çok dinlenen/beğenilen, en çok dinleyenler, türler

### Radyo motoru (orijinal semantik)
- Sunucu tarafında **kalıcı durum**, `updated_at` ile süreye göre **otomatik ilerleme**, karışık `order`, sürekli döngü
- **Ses proxy'si** `/stream?id=…` — Telegram `file_id`, doğrudan URL veya yüklenen dosya; **HTTP Range**; **bot token sunucuda kalır**
- `silence.mp3` yedeği; **harici canlı akış** (Icecast/SHOUTcast) seçeneği

---

## Kaynak projeden ne korundu

| Orijinal ONT RADIO | Bu sürüm |
|---|---|
| `radio/playlist.json` (`{tracks:[{file_id,title,artist,duration}]}`) | tohum veri + `/api/playlist`, **içe aktar** |
| `radio/site-state.json` (`playing,track_id,position,updated_at,order`) | `radio_state` tablosu + aynı alanlar |
| `state.php` (GET durum+tracks+server_time) | `/state`, `/state.php`, `/api/state`, `/api/now-playing` |
| `control.php` (`play,pause,toggle,next,prev,select,seek,sync`, karışık `order`, 500 döngü koruması, `server_time`) | `/control`, `/control.php`, `/api/control` + `shuffle`; **artık DJ/admin + CSRF** |
| `playlist.php` | `/playlist`, `/playlist.php`, `/api/playlist` |
| `stream.php` (Telegram `getFile`, MIME, Range, `Accept-Ranges`, token gizli, `TELEGRAM_API_IP`, `silence` yedek) | `/stream`, `/stream.php`, `Audio` + `Stream` + `Telegram`; + URL/dosya kaynakları |
| `TELEGRAM_BOT_TOKEN`, `RADIO_PLAYLIST_URL`, `TELEGRAM_API_IP` | aynı ortam değişkenleri (`telegram.*`) |
| InfinityFree PHP + FTP `deploy.py` | `deploy.py` (FTP_USER/FTP_PASS…), InfinityFree uyumlu |
| Türkçe, ONT RADIO markası | korunur |

Orijinalde **herkese açık `control.php`** artık **üye + DJ/admin + CSRF** ile korunur — "kontrol paneli olan üye kullanıcılar" dönüşümünün güvenlik karşılığı.

---

## Gereksinimler

- **PHP 8.1+** (8.3 önerilir) — `pdo_mysql` (üretim) veya `pdo_sqlite` (yerel), `mbstring`, `openssl`, `curl` önerilir
- **MySQL 5.7+ / MariaDB 10.4+** (üretim; InfinityFree MySQL) — yerel için SQLite
- Apache + `mod_rewrite` (`.htaccess`) ya da `public_html`'e kopyalama; `public_html/uploads`, proje kökünde `data/` **yazılabilir**
- Node **gerekmez**

---

## Yerel çalıştırma

PHP dahili sunucu + SQLite:

```bash
# 1) yapılandırma (yerel, SQLite)
cp config.example.php config.php
#    -> 'db.driver' => 'sqlite'
#    -> 'admin.password' => 'guclu-bir-sifre'   (boş bırakılırsa rastgele üretilir,
#        data/admin-password.txt dosyasına yazılır)

# 2) sunucu (router-dev.php yalnızca yerel test için; üretimde Apache kullanılır)
php -S 127.0.0.1:8000 -t public_html public_html/router-dev.php
```

Aç: `http://127.0.0.1:8000/`

- İlk çalıştırmada şema + tohum oluşur; `radio/playlist.json`'dan (orijinal ONT RADIO listesi) parçalar aktarılır.
- **Admin:** `admin@example.com` / ayarladığınız şifre (veya `data/admin-password.txt`) → `/giris`, sonra `/admin`.
- `php test/smoke.sh` eşdeğeri: `BASE=http://127.0.0.1:8000 bash test/smoke.sh`.

### Docker/Podman ile

```bash
podman run --rm -p 8000:8000 -v "$PWD":/app php:8.3-cli \
  sh -c 'docker-php-ext-install pdo_sqlite && php -S 0.0.0.0:8000 -t /app/public_html /app/public_html/router-dev.php'
```

---

## Üretim kurulumu (InfinityFree)

Hedef: **if0_43542200 (ONT RADIO)**, alan `ont-radio.rf.gd`, docroot `htdocs` (InfinityFree; klasik `public_html`).

1. **MySQL veritabanı oluştur**: InfinityFree → *MySQL Databases* → *Create Database* (örn `if0_43542200_ontradio`). Host/kullanıcı/şifre/adı not al (`sqlXXX.infinityfree.com`).
2. **`config.php` oluştur** (proje kökü = `public_html`'in üstünde; **sürüm kontrolüne ekleme**):

```php
<?php
return [
  'db' => ['driver'=>'mysql','host'=>'sqlXXX.infinityfree.com','name'=>'if0_43542200_ontradio',
           'user'=>'if0_43542200','pass'=>'...','charset'=>'utf8mb4'],
  'site' => ['name'=>'ONT RADIO','secret'=>'UZUN-RASTGELE-SIR','debug'=>false,
             'base_url'=>'https://ont-radio.rf.gd','https'=>true],
  'admin' => ['email'=>'admin@ont-radio.rf.gd','username'=>'admin','password'=>'GUCLU-SIFRE'],
  'telegram' => ['bot_token'=>'...','playlist_url'=>'','api_ip'=>''],
];
```

3. **Dosyaları yükle** (aşağıya bakın) docroot(`htdocs/`), `src/`, `radio/`, `config.php`.
4. **Yazılabilir dizinler**: `public_html/uploads/audio`, `public_html/uploads/images`, (SQLite ise `data/`). InfinityFree FTP ile dosya yazabilirsiniz.
5. **HTTPS**: InfinityFree ücretsiz SSL; `site.https=true`. 
6. İlk istekte şema + admin + tohum oluşur. `/giris` → admin; **şifrenizi değiştirin**; `data/admin-password.txt` varsa silin.

> **InfinityFree notu**: ücretsiz katman **Node.js çalıştırmaz**; bu yüzden saf PHP. Gerçek zamanlı sohbet/“dinleyen” **kısa aralıklı polling** kullanır (SSE yok); orijinal de polling yapardı. `api.telegram.org` DNS sorunu için `telegram.api_ip`. InfinityFree dosya sistemi kalıcıdır; MySQL tercih edilir.

### Karşılaştırma tablosu → bkz. “Kaynak projeden ne korundu”.

---

## Yapılandırma

`config.php` (kökte) `config.example.php`'den kopyalanır. **Ortam değişkenleri** ezer:

| Anahtar | Env | Açıklama |
|---|---|---|
| `db.driver` | `ONT_DB_DRIVER` | `mysql` \| `sqlite` |
| `db.host/name/user/pass` | `ONT_DB_HOST/NAME/USER/PASS` | MySQL bağlantı |
| `db.sqlite_path` | `ONT_DB_*` | SQLite dosya yolu |
| `site.secret` | `ONT_SECRET` | oturum/imza sırrı |
| `site.base_url` | `ONT_BASE_URL` | tam adres (örn https://ont-radio.rf.gd) |
| `site.https` | — | güvenli çerez |
| `site.debug` | `ONT_DEBUG` | hata gösterimi (üretimde kapalı) |
| `admin.email/username/password` | `ONT_ADMIN_*` | ilk admin (boş şifre→rastgele) |
| `telegram.bot_token` | `TELEGRAM_BOT_TOKEN` / `BOT_TOKEN` | Telegram Bot API token |
| `telegram.playlist_url` | `RADIO_PLAYLIST_URL` | harici `playlist.json` kaynağı |
| `telegram.api_ip` | `TELEGRAM_API_IP` | DNS baypası (orijinalde vardı) |
| `stream_url` | `ONT_STREAM_URL` | harici canlı akış (boş=ortak yayın) |

Site ayarları (`/admin/ayarlar`): istasyon adı, slogan, renk, duyuru, kayıt, sohbet, istek, oyla-atla, akış URL, saat dilimi…

---

## Veritabanı

**MySQL/MariaDB** (üretim) veya **SQLite** (yerel); portable SQL. Şema otomatik (`Schema::migrate`). Tablolar: `users`, `tracks`, `likes`, `requests`, `shouts`, `news`, `news_comments`, `schedules`, `playlists`, `playlist_tracks`, `notifications`, `play_events`, `skip_votes`, `settings`, `radio_state`, `rate_limits`, `listeners`. 

---

## Üye rolleri

- **user** (üye): kontrol paneli, favori, çalma listesi, istek, sohbet, oyla-atla
- **dj**: + **radyo kontrolü** + istek kuyruğu
- **admin**: + **yönetim paneli** (parça/üye/haber/program/ayar/istatistik, moderasyon) + DJ

---

## Radyo motoru

Durum `radio_state`: `{playing, track_id, position, updated_at, order[]}`. `Radio::normalize()` her okumada `updated_at`'a göre konumu ilerletir; süre dolan parçadan `order`'daki sonrakiye geçer (≤1000 adım koruması); `duration<=0` → otomatik ilerlemez. Karışık `order`; `shuffle`. Kontroller `Radio::control()`. Oynatım `play_events` + `tracks.plays`. Dinleyici `listeners` + heartbeat (TTL 45 sn).

---

## Telegram müzik kaynağı

Orijinal ONT RADIO ile birebir: `tracks.source='telegram'`, `source_id=file_id`. `GET /stream?id=<n|file_id>` → `getFile` → `https://api.telegram.org/file/bot<TOKEN>/<path>`, MIME, **Range**, `Content-Length`, token **sunucuda**. `TELEGRAM_BOT_TOKEN` olmadan Telegram parçaları çalınmaz (sessizlik yedeği); `source='url'` ve `source='file'` çalışır. `RADIO_PLAYLIST_URL` + `/admin/parcalar → İçe Aktar`.

*(Müzik dosyaları Telegram'da kalır; sunucu yalnızca akıtır — orijinal projenin felsefesi.)*

---

## JSON API

Herkese açık okuma CORS `*`. Yazma **giriş + CSRF** (`X-CSRF-Token`, `/api/csrf`).

```
GET  /api /api/health /api/csrf /api/me /api/stats /api/listeners
GET  /api/state /api/now-playing /api/playlist /api/site-state.json /api/track/{id}
POST /api/listen                      {playing}
GET  /api/shoutbox?since=&limit=   POST /api/shoutbox {message}
POST /api/like {track_id,like}     POST /api/vote-skip {track_id}
POST /api/request {track_id|title+artist,message}
POST /api/control {action,...}     # DJ/admin; action: play|pause|toggle|next|prev|select|seek|sync|shuffle
GET  /api/me/favorites /api/me/notifications /api/news/{id}/comments
# Orijinal uyumluluk: /state /state.php /control /control.php /playlist /playlist.php /stream /stream.php
```

`POST /api/control` orijinal `control.php` gövdesini kabul eder (`action`,`track_id`,`position`,`playing`…).

---

## Güvenlik

- Şifre **`password_hash`** (bcrypt), `password_needs_rehash`; min 8
- Oturum `httpOnly`, `SameSite=Lax`, `secure`, `session_regenerate_id`; çıkışta yok etme
- **CSRF** (oturum token + Origin/Referer kontrolü) tüm POST; 419
- **Hız sınırı** (giriş/kayıt/sohbet/istek…)
- **Açık yönlendirme koruması**, **HTML kaçışı**, **prepared statement** (karışık named/positional değil), güvenli dosya adı, **MIME/uzantı doğrulama**, boyut sınırı
- **Bot token sunucuda**; `src`/`data`/`config.php` webden kapalı (+ `.htaccess`); **CSP**, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`
- `control` artık **kimlik + rol + CSRF** gerektirir (orijinalde açıktı)
- **Sırlar** `config.php`/env; repo'ya konmaz; deploy betiği sır basmaz

---

## FTP ile yükleme

```bash
FTP_HOST=ftpupload.net FTP_PORT=21 \
FTP_USER=if0_43542200 FTP_PASS='...' \
python3 deploy.py
```

Yükler: `public_html/`→`public_html`, `src/`→`src`, `radio/`→`radio`, `config.php`. `router-dev.php`, `data`, `.gitkeep` atlanır.

---

## Test

```bash
BASE=http://127.0.0.1:8000 bash test/smoke.sh
```

51 senaryo (sayfalar, API, üyelik, CSRF, shoutbox, istek→onay, streaming yedek, admin rol, kontrol yetkisi). Hem SQLite hem MySQL/MariaDB üzerinde geçer.

---

## Klasör yapısı

```
ont-radio-site/
├── config.example.php          # şablon (config.php kopyası; kopya gitignore'da)
├── config.php                  # yerel/üretim yapılandırma (sır; gitignore)
├── deploy.py                   # FTP yükleme
├── radio/playlist.json         # orijinal ONT RADIO tohum listesi
├── data/                       # sqlite + oluşan admin şifresi (gitignore)
├── src/                        # uygulama (webden kapalı)
│   ├── bootstrap.php  Config.php Db.php Schema.php Auth.php RateLimit.php Settings.php
│   ├── Radio.php  Audio.php  Stream.php  Telegram.php  View.php Router.php Notify.php helpers.php
│   ├── Pages.php  routes.php routes_pages.php routes_api.php
│   └── views/ (layout, panel_layout, admin_layout, …)
├── public_html/                # docroot
│   ├── index.php  .htaccess  silence.mp3  router-dev.php(geçici)
│   ├── assets/ (style.css app.js player.js admin.js …svg)
│   └── uploads/ (images, audio; gitignore)
└── test/smoke.sh
```

---

## Lisans / köken

Orijinal ONT RADIO (MIT benzeri; bkz. kaynak repo). Bu dönüştürme aynı ruhu korur; ONT RADIO markası ve kaynak atıfı korunur.
