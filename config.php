<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
// config.php — 全站設定（繁體中文介面、無資料庫、檔案儲存）
define('DATA_ROOT', __DIR__ . '/data');
define('PASSHASH_FILE', DATA_ROOT . '/passhash.txt');
define('PAGES_DIR', DATA_ROOT . '/pages');

// 閒置自動登出（秒），1800 = 30 分鐘
define('IDLE_TIMEOUT', 1800);

// 全站基本資訊（頁面標題、作者、描述）
define('SITE_NAME', 'Shadowrocket Rule-Hub');
define('SITE_SUBTITLE', 'Shadowrocket 專屬規則合集 · 一鍵安裝 · 檔案本地同步');
define('SITE_TAG', 'Shadowrocket 專屬');
define('SITE_AUTHOR', 'admin');
define('SITE_REPO', ''); // 可填你的 GitHub 倉庫網址，留空則不顯示

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}
ini_set('session.use_strict_mode', 1);

session_start();

if (!file_exists(PAGES_DIR)) {
    mkdir(PAGES_DIR, 0700, true);
}
