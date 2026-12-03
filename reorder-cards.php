<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// reorder-cards.php — 儲存某個分頁的卡片排列順序（需登入；只寫 data/sections_data/<分頁>/order.json）
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/wiki-file.php';
require_once __DIR__ . '/lib/sections.php';

header('Content-Type: application/json; charset=UTF-8');
auth_require_login();

// 只接受 JSON 或表單 POST；其他方法一律拒絕
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => '只接受 POST。'], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode((string)$raw, true);
if (!is_array($payload)) $payload = $_POST;

$sectionId = section_valid_id((string)($payload['section'] ?? ''));
if ($sectionId === '' || !section_find($sectionId)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => '分頁不存在。'], JSON_UNESCAPED_UNICODE);
    exit;
}

$ids = $payload['ids'] ?? [];
if (!is_array($ids)) $ids = [];
$ok = wiki_save_order($sectionId, $ids);
echo json_encode(['ok' => (bool)$ok, 'section' => $sectionId, 'count' => count($ids)], JSON_UNESCAPED_UNICODE);
