<?php
// ONT RADIO SITE — yapılandırma örneği.
// Kopyala: cp config.example.php config.php   (config.php sürüm kontrolüne EKLEME!)
// Tüm değerler ortam değişkenleriyle de ezilebilir (getenv).
return [
    // --- Veritabanı -------------------------------------------------------
    // driver: 'mysql' (InfinityFree üretim)  veya  'sqlite' (yerel geliştirme)
    'db' => [
        'driver'   => getenv('ONT_DB_DRIVER') ?: 'sqlite',
        'host'     => getenv('ONT_DB_HOST') ?: 'sqlXXX.infinityfree.com',
        'name'     => getenv('ONT_DB_NAME') ?: 'if0_XXXXXXXX_ontradio',
        'user'     => getenv('ONT_DB_USER') ?: 'if0_XXXXXXXX',
        'pass'     => getenv('ONT_DB_PASS') ?: '',
        'charset'  => 'utf8mb4',
        // sqlite sürücüsü için dosya yolu:
        'sqlite_path' => __DIR__ . '/data/ont-radio.sqlite',
    ],

    // --- Site -------------------------------------------------------------
    'site' => [
        'name'      => getenv('ONT_SITE_NAME') ?: 'ONT RADIO',
        'base_url'  => rtrim(getenv('ONT_BASE_URL') ?: '', '/'), // örn https://ont-radio.rf.gd ; boş=otomatik
        'secret'    => getenv('ONT_SECRET') ?: 'CHANGE-ME-ONT-RADIO-SECRET',
        'debug'     => (bool) (getenv('ONT_DEBUG') ?: false),
        // 'https' => true, // zorunlu https çerezi (üretimde aç)
    ],

    // --- Yönetici (ilk kurulum) ------------------------------------------
    'admin' => [
        'email'    => getenv('ONT_ADMIN_EMAIL') ?: 'admin@example.com',
        'username' => getenv('ONT_ADMIN_USERNAME') ?: 'admin',
        // Boş bırakılırsa ilk çalıştırmada rastgele üretilir ve data/admin-password.txt dosyasına yazılır.
        'password' => getenv('ONT_ADMIN_PASSWORD') ?: '',
    ],

    // --- Telegram (orijinal ONT RADIO kaynağı) ---------------------------
    'telegram' => [
        'bot_token' => getenv('TELEGRAM_BOT_TOKEN') ?: getenv('BOT_TOKEN') ?: '',
        'api_url'   => getenv('TELEGRAM_API_URL') ?: 'https://api.telegram.org',
        // Bazı ağlarda api.telegram.org DNS çözülmez; sabit IP (orijinal kodda da vardı):
        'api_ip'    => getenv('TELEGRAM_API_IP') ?: '',
        // Boş bırakılırsa dahili radio/playlist.json kaynağı kullanılır.
        // Örn: https://raw.githubusercontent.com/ailantus/ont-radio/heads/main/radio/playlist.json
        'playlist_url' => getenv('RADIO_PLAYLIST_URL') ?: '',
    ],

    // --- Harici canlı yayın (opsiyonel) ----------------------------------
    // Icecast/SHOUTcast vb. bir akış adresi; doluysa oynatıcı bunu kullanır.
    'stream_url' => getenv('ONT_STREAM_URL') ?: '',

    // --- Üstel kota -------------------------------------------------------
    'uploads' => [
        'audio_max_bytes' => 50 * 1024 * 1024,  // 50 MB
        'image_max_bytes' => 5 * 1024 * 1024,   // 5 MB
    ],
];
