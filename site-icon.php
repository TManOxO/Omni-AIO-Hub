<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// site-icon.php — 輸出上傳的站點圖案（避免直接暴露 data 目錄）
// v9：圖案按分頁存放（data/sections_data/<分頁>/site-icon.*），用 ?s=<分頁id> 指定；
// 若該分頁沒有上傳圖案，會退回舊版 data/site-icon.* 的全站圖案。
require __DIR__ . '/config.php';
require_once __DIR__ . '/lib/sections.php';

/** 找指定資料夾內最新的一張 site-icon.* */
function site_icon_pick(string $dir): string {
    $files = glob($dir . '/site-icon.*') ?: [];
    if (!$files) return '';
    // 若因舊檔殘留出現多個，取最後修改的一個
    usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
    return $files[0];
}

$sectionId = section_valid_id($_GET['s'] ?? '');
$file = '';
if ($sectionId !== '') {
    $file = site_icon_pick(section_data_root($sectionId));
}
if ($file === '') {
    // 未指定分頁、或該分頁尚未上傳：沿用舊版全站圖案
    $file = site_icon_pick(DATA_ROOT);
}
if ($file === '') {
    http_response_code(404);
    exit;
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$types = [
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'webp' => 'image/webp',
    'gif'  => 'image/gif',
];
if (!isset($types[$ext]) || !is_file($file)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=31536000, immutable');
readfile($file);
