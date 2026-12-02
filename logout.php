<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
// logout.php — 登出並銷毀 Session
require __DIR__ . '/lib/auth.php';
auth_logout();
header('Location: index.php');
exit;
