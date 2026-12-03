<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// login.php — 登入表單
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/site-settings.php';
require __DIR__ . '/lib/ads.php';
$site = site_settings_load();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? '';
    if (auth_verify_password($pw)) {
        auth_set_session_fingerprint();
        header('Location: index.php');
        exit;
    } else {
        $error = '密碼錯誤，請再試一次。';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>登入 · <?= htmlspecialchars($site['site_name']) ?></title>
<link rel="stylesheet" href="assets/style.css?v=11.4">
<?= ads_head() ?>
</head>
<body>
<!--
該專案由 TManOxO 及 AI 建立而成
作者 Github: @TManOxO
專案倉庫：TManOxO/Omni‑AIO‑Hub
本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
-->

<div class="ambient-mesh"><div class="aurora-orb orb-1"></div><div class="aurora-orb orb-2"></div><div class="aurora-orb orb-3"></div></div>
<div class="cyber-grid"></div>

<main class="login-wrap">
  <div class="ios-glass login-card">
    <div class="login-logo">🛡️</div>
    <h1><?= htmlspecialchars($site['site_name']) ?></h1>
    <p class="muted">管理後台登入</p>
    <?php if ($error): ?><p class="login-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post" class="login-form">
      <label>密碼</label>
      <input type="password" name="password" autocomplete="off" autofocus>
      <button type="submit" class="btn-primary ios-btn">登入</button>
    </form>
    <a class="muted login-back" href="index.php">← 返回首頁</a>
  </div>
</main>
</body>
</html>
