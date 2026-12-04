<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// v11.9：入口選擇頁專用（data/picker.json）；與分頁層 settings.json 完全獨立，勿混用

/**
 * lib/picker-settings.php — 「首頁分頁選擇畫面」的獨立設定（v9.6）
 * ------------------------------------------------------------------
 * 以往分頁選擇畫面借用第一個軟件分頁的 settings.json（站名、公告、Dock 都跟住 Shadowrocket）。
 * v9.6 起改存 data/picker.json，同所有分頁完全分開：
 *   改名、改公告、改 Dock 都唔會影響任何一個分頁，反之亦然。
 * 檔案不存在時沿用 config.php 的預設值，不影響舊站升級。
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/sections.php';
require_once __DIR__ . '/site-settings.php';

/** 設定檔路徑：data/picker.json（全站一份，不隨分頁切換） */
function picker_settings_file(): string {
    return DATA_ROOT . '/picker.json';
}

/** 預設值 */
function picker_settings_defaults(): array {
    return [
        'site_name'     => SITE_NAME,
        // v11.9：首頁分頁畫面預設副標題／頁面標籤改為通用文案（唔再寫死 Shadowrocket）
        'site_subtitle' => '腳本合集 · 一鍵安裝 · 檔案本地同步',
        'site_tag'      => '主頁',
        'site_icon'     => '',
        'picker_md'     => site_picker_md_default(),
        'picker_eyebrow' => '第一步 · 選擇你的軟件',
        'picker_icon'    => 'fa-solid fa-layer-group',
        'footer_note'    => '規則僅供學習與個人使用；本站採純檔案儲存，無資料庫。',
        'announcements' => [],                        // 首頁分頁畫面專屬公告（與各分頁獨立）
        'announcement_types' => site_default_announcement_types(),
        'dock_items'    => site_default_dock_items(), // 首頁分頁畫面專屬 Dock
    ];
}

/** 讀取設定（缺檔／損毀時回到預設值，不會拋錯） */
function picker_settings_load(): array {
    $settings = picker_settings_defaults();
    $file = picker_settings_file();
    if (!is_file($file)) {
        // v9.8：即使未建立 picker.json，公告類型仍然用全站統一清單
        if (function_exists('announcement_types_global_load')) {
            $settings['announcement_types'] = announcement_types_global_load();
        }
        return $settings;
    }

    $json = json_decode((string)file_get_contents($file), true);
    if (!is_array($json)) return $settings;

    foreach (['site_name', 'site_subtitle', 'site_tag', 'site_icon', 'picker_md', 'picker_eyebrow', 'picker_icon', 'footer_note'] as $k) {
        if (array_key_exists($k, $json)) $settings[$k] = trim((string)$json[$k]);
    }
    // v11.9：舊預設文案自動換新（只當值仍然等於舊預設，唔會蓋掉管理員自己改過嘅字）
    if (($settings['site_tag'] ?? '') === 'Shadowrocket 專屬') {
        $settings['site_tag'] = '主頁';
    }
    if (($settings['site_subtitle'] ?? '') === 'Shadowrocket 專屬規則合集 · 一鍵安裝 · 檔案本地同步') {
        $settings['site_subtitle'] = '腳本合集 · 一鍵安裝 · 檔案本地同步';
    }

    // 站點名稱不允許空白，避免首頁標題變空字串
    if ($settings['site_name'] === '') $settings['site_name'] = SITE_NAME;

    if (isset($json['announcements']) && is_array($json['announcements'])) {
        $settings['announcements'] = site_clean_announcements($json['announcements']);
    }
    if (isset($json['announcement_types']) && is_array($json['announcement_types'])) {
        $settings['announcement_types'] = site_clean_announcement_types($json['announcement_types']);
    }
    if (isset($json['dock_items']) && is_array($json['dock_items'])) {
        $settings['dock_items'] = site_clean_dock_items($json['dock_items']);
    }
    // v9.8：公告類型全站統一，選擇頁與各分頁共用同一份清單
    if (function_exists('announcement_types_global_load')) {
        $settings['announcement_types'] = announcement_types_global_load();
    }
    return $settings;
}

/** v13.4：已上傳的入口頁圖案檔案路徑（冇就回傳空字串） */
function picker_icon_file(): string {
    $files = glob(DATA_ROOT . '/picker-icon.*') ?: [];
    if (!$files) return '';
    usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
    return $files[0];
}

/** v13.4：入口頁圖案實際輸出網址；site_icon 留空但已有上傳檔時，自動改用上傳檔（避免「上傳了卻顯示不到」） */
function picker_icon_url(array $settings): string {
    $icon = trim((string)($settings['site_icon'] ?? ''));
    if ($icon !== '') return $icon;
    $file = picker_icon_file();
    return $file !== '' ? 'site-icon.php?pic=1&v=' . filemtime($file) : '';
}

/** 寫入完整設定檔（0600 權限） */
function picker_settings_write(array $settings): bool {
    $file = picker_settings_file();
    if (!is_dir(dirname($file))) @mkdir(dirname($file), 0700, true);
    $json = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $ok = file_put_contents($file, $json, LOCK_EX);
    if ($ok !== false) @chmod($file, 0600);
    return $ok !== false;
}

/** 只更新文案欄位，公告與 Dock 原樣保留 */
function picker_settings_save_labels(array $values): bool {
    $settings = picker_settings_load();
    foreach (['site_name', 'site_subtitle', 'site_tag', 'site_icon', 'picker_md', 'picker_eyebrow', 'picker_icon', 'footer_note'] as $k) {
        if (array_key_exists($k, $values)) $settings[$k] = trim((string)$values[$k]);
    }
    if ($settings['site_name'] === '') $settings['site_name'] = SITE_NAME;
    // v11.9：picker_md 必須原樣保留（Markdown 開頭 # 或縮排唔可以 trim 壞結構）；未提交時保留舊值
    if (array_key_exists('picker_md', $values)) {
        $settings['picker_md'] = rtrim((string)$values['picker_md']);
    }
    return picker_settings_write($settings);
}

/** 儲存首頁分頁畫面的公告 */
function picker_announcements_save(array $list): bool {
    $settings = picker_settings_load();
    $settings['announcements'] = site_clean_announcements($list);
    return picker_settings_write($settings);
}

/** 儲存首頁分頁畫面的 Dock */
function picker_dock_save(array $items): bool {
    $settings = picker_settings_load();
    $settings['dock_items'] = site_clean_dock_items($items);
    return picker_settings_write($settings);
}
