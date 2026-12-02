<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// lib/presets.php — 「快速套用軟件名稱」按鈕清單
// v9：軟件名稱清單與首頁分頁按鈕合併為同一份資料（data/sections.json），
// 保留原本函式名稱，讓舊程式碼呼叫時仍然可用；實際寫入一律經 sections.php。
require_once __DIR__ . '/sections.php';

/** 預設按鈕清單（＝目前分頁名稱清單） */
function site_presets_default(): array {
    return array_values(array_map(fn($s) => $s['label'], sections_load()));
}

/** 清單檔案路徑（實際資料在 data/sections.json） */
function site_presets_file(): string {
    return sections_file();
}

/** 淨化名稱（交由分頁清單統一處理） */
function site_presets_clean($list): array {
    if (!is_array($list)) return [];
    $clean = [];
    foreach ($list as $name) {
        $name = section_clean_label((string)$name);
        if ($name !== '') $clean[] = $name;
    }
    return $clean;
}

/** 讀取清單 */
function site_presets_load(): array {
    return site_presets_default();
}

/** 寫入清單（逐一補進不存在的分頁；保留相容用） */
function site_presets_save(array $presets): bool {
    foreach ($presets as $name) {
        site_presets_add((string)$name);
    }
    return true;
}

/** 新增名稱；回傳 added / exists / invalid / failed */
function site_presets_add(string $name): string {
    $result = sections_add($name);
    return (string)$result['result'];
}
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

/** 刪除名稱；成功回傳 true */
function site_presets_delete(string $name): bool {
    $section = section_find_by_label($name);
    if (!$section) return false;
    $result = sections_delete($section['id']);
    return (bool)$result['ok'];
}
