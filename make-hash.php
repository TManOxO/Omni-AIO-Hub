<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
// make-hash.php — 產生 bcrypt 密碼雜湊並寫入 data/passhash.txt
// 用法：瀏覽器打開 make-hash.php?pwd=你的密碼
// 已存在時拒絕覆寫；更換密碼請先用檔案管理員刪除 data/passhash.txt 再重跑本檔。
require __DIR__ . '/config.php';
header('Content-Type: text/html; charset=utf-8');

$pwd = $_GET['pwd'] ?? '';

if ($pwd === '') {
    echo '<h2>密碼雜湊產生器</h2>';
    echo '<p>用法：<code>make-hash.php?pwd=你的密碼</code></p>';
    exit;
}

if (file_exists(PASSHASH_FILE) && trim(file_get_contents(PASSHASH_FILE)) !== '') {
    echo '<h3>拒絕覆寫密碼檔案</h3>';
    echo '<p>passhash.txt 已經存在。如需更換密碼，請用 NAS／伺服器檔案管理員刪除 <code>data/passhash.txt</code>，再重新呼叫本頁。</p>';
    exit;
}

$hash = password_hash($pwd, PASSWORD_DEFAULT);
file_put_contents(PASSHASH_FILE, $hash);
chmod(PASSHASH_FILE, 0600);

echo '<h2>密碼 bcrypt 雜湊已寫入 data/passhash.txt</h2>';
echo '<pre>' . htmlspecialchars($hash) . '</pre>';
echo '<p>現在可以前往 <a href="login.php">登入頁</a> 登入；編輯器網頁不提供改密碼介面。</p>';
