<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// lib/site-settings.php — 站點文案與公告設定（每個分頁獨立一份，無資料庫）
// v9：設定檔改存 data/sections_data/<分頁>/settings.json，各分頁互不影響。
// 未建立 settings.json 時，全部沿用 config.php 的預設值；建立後以 settings.json 為準。
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/sections.php';

/** 可於「站點設定」頁編輯的文案鍵 */
function site_settings_keys(): array {
    return [
        'site_name',      // 站點名稱（SITE_NAME）
        'site_subtitle',  // 副標題（SITE_SUBTITLE）
        'site_tag',       // 頁面標籤（例：Shadowrocket 專屬）
        'card_type',      // 卡片類型標籤預設（於「編輯卡片」逐張調整；此處僅保留舊資料相容）
        'mitm_label',     // MITM 標籤預設（於「編輯卡片」逐張調整；此處僅保留舊資料相容）
        'install_label',  // 匯入按鈕上的軟件名稱（例：Shadowrocket）
        'repo_label',     // 首頁統計卡的倉庫標題（例：Shadowrocket 專屬倉庫）
        'html_suffix',    // 瀏覽器標題後綴（例：Shadowrocket 規則倉庫）
        'site_icon',      // 站點圖案：外部 URL，或上傳後由 site-icon.php 輸出
        'picker_md',      // v11.9：分頁層已停用（前端無輸出點，入口頁文案改讀 data/picker.json）；保留鍵只為相容舊 settings.json
        'picker_eyebrow', // 首頁分頁畫面的小標籤文字（例：第一步 · 選擇你的軟件）
        'picker_icon',    // 首頁分頁畫面的小標籤圖示（emoji 或 Font Awesome class）
        'footer_note',    // 頁尾說明文字（支援基本 Markdown，可在站點設定編輯）
        'switch_prev_label',   // v11.4：後台「⇄ 切換分頁」下拉：返回上一頁的文字（後面自動加（分頁 id））
        'switch_home_label',   // v11.4：後台「⇄ 切換分頁」下拉：返回首頁的文字
        'switch_repick_label', // v11.4：後台「⇄ 切換分頁」下拉：重新選擇分頁的文字
    ];
}

/** 預設公告類型：內建提示橫幅與聲明區塊，可再新增自訂類型 */
function site_default_announcement_types(): array {
    return [
        [
            'id'    => 'notice',       // 固定 id，舊公告資料相容
            'label' => '提示橫幅',
            'icon'  => '',             // 留空時沿用原本的 ⚠️ 文字提示
            'color' => '#fbbf24',
            'style' => 'banner',       // banner = 黃色提示橫幅；glass = 玻璃卡片
        ],
        [
            'id'    => 'disclaimer',
            'label' => '聲明區塊',
            'icon'  => '⚠️',
            'color' => '#fbbf24', // v8 固定色，不提供更改
            'style' => 'glass',
        ],
    ];
}

/** 預設底部 Dock 項目：全部規則／搜尋／新增（新增僅管理員可見） */
function site_default_dock_items(): array {
    return [
        ['icon' => '🏠', 'label' => '全部規則', 'action' => 'home',   'href' => '',                     'admin_only' => false],
        ['icon' => '🔍', 'label' => '搜尋',     'action' => 'search', 'href' => '',                     'admin_only' => false],
        ['icon' => '＋', 'label' => '新增',     'action' => 'link',   'href' => 'edit.php?id=new-rule', 'admin_only' => true],
    ];
}

/** 六位十六進位色碼淨化；不合法時改用預設色 */
function site_normalize_color(string $color, string $fallback = '#fbbf24'): string {
    $color = trim($color);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtolower($color) : $fallback;
}

/** 把 #rrggbb 轉成 rgba()，供不支援 CSS color-mix() 的瀏覽器顯示標籤底色 */
function site_color_rgba(string $color, float $alpha = 0.15): string {
    $color = site_normalize_color($color, '#000000');
    $r = hexdec(substr($color, 1, 2));
    $g = hexdec(substr($color, 3, 2));
    $b = hexdec(substr($color, 5, 2));
    $alpha = max(0.0, min(1.0, $alpha));
    return 'rgba(' . $r . ',' . $g . ',' . $b . ',' . rtrim(rtrim(number_format($alpha, 3, '.', ''), '0'), '.') . ')';
}

/** 圖示輸出：支援 Font Awesome class（例：fa-solid fa-bullhorn）或一般文字／emoji */
function site_icon_html(string $icon): string {
    $icon = trim($icon);
    if ($icon === '') return '';
    // Font Awesome：允許 fa-solid / fa-regular / fa-brands 加一個或多個 fa-* class
    if (preg_match('/^fa-(solid|regular|brands)(\s+fa-[a-z0-9-]+)+$/i', $icon)) {
        return '<i class="' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '" aria-hidden="true"></i>';
    }
    if (preg_match('/^fa-[a-z0-9-]+$/i', $icon)) {
        return '<i class="fa-solid ' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '" aria-hidden="true"></i>';
    }
    return htmlspecialchars($icon, ENT_QUOTES, 'UTF-8');
}

/** 預設獨立維護聲明（v6 還原為首頁玻璃卡片） */
function site_default_disclaimer_announcement(?string $sectionLabel = null): array {
    $label = $sectionLabel !== null && trim($sectionLabel) !== '' ? trim($sectionLabel) : 'Shadowrocket';
    return [
        'type'  => 'disclaimer',
        'title' => '獨立維護聲明：',
        'text'  => '本站為個人維護的 ' . $label . ' 規則倉庫，規則來自公開倉庫的整合适配，僅供學習與個人使用；請遵守當地網絡法規，禁止用於商業用途或在境內平台公開傳播。',
    ];
}

/** 預設公告：頂部提示橫幅與獨立維護聲明 */
function site_default_announcements(?string $sectionLabel = null): array {
    $label = $sectionLabel !== null && trim($sectionLabel) !== '' ? trim($sectionLabel) : 'Shadowrocket';
    return [
        [
            'type'  => 'notice',
            'title' => '',
            'text'  => '⚠️ 帶「自訂參數」的規則需配合對應版本的 ' . $label . ' 使用；匯入前請確認已信任相關憑證。',
        ],
        site_default_disclaimer_announcement($label),
    ];
}

/** 首頁「選擇你的軟件」預設文案（基本 Markdown；管理員可在站點設定改成自己想要的內容） */
function site_picker_md_default(): string {
    return "# 請選擇查看的分頁\n"
        . "- 選擇後才會顯示該軟件的卡片內容；隨時可以按「⇄ 重新選擇分頁」回到此頁重揀。\n";
}

/** 站點設定預設值；傳入分頁名稱時，預設文案會依該分頁名稱產生（例如 Surge） */
function site_settings_defaults(?string $sectionLabel = null): array {
    $label = $sectionLabel !== null && trim($sectionLabel) !== '' ? trim($sectionLabel) : 'Shadowrocket';
    // 第一個分頁沿用 config.php 的 SITE_NAME 等常數，其他分頁用名稱自動產生常用文案
    $isPrimary = ($label === 'Shadowrocket');
    return [
        'site_name'     => SITE_NAME, // 站點名稱各分頁共用，可在各分頁的站點設定自行修改
        'site_subtitle' => $isPrimary ? SITE_SUBTITLE : ($label . ' 專屬規則合集 · 一鍵安裝 · 檔案本地同步'),
        'site_tag'      => $isPrimary ? SITE_TAG : ($label . ' 專屬'),
        'card_type'     => $label . ' 規則',
        'mitm_label'    => 'MITM',
        'install_label' => $label,
        'repo_label'    => $label . ' 專屬倉庫',
        'html_suffix'   => $label . ' 規則倉庫',
        'site_icon'     => '',
        'picker_md'     => site_picker_md_default(),
        'picker_eyebrow' => '第一步 · 選擇你的軟件',
        'picker_icon'    => 'fa-solid fa-layer-group',
        'footer_note'    => '規則僅供學習與個人使用；本站採純檔案儲存，無資料庫。',
        // v11.4：切換分頁下拉的三條固定連結文字（可在站點設定自訂；返回上一頁後面自動補（分頁 id））
        'switch_prev_label'   => '← 返回上一頁',
        'switch_home_label'   => '← 返回首頁（選擇分頁）',
        'switch_repick_label' => '⇄ 重新選擇分頁…',
        'announcements' => site_default_announcements($label),
        'announcement_types' => site_default_announcement_types(),
        'dock_items'    => site_default_dock_items(),
    ];
}

/** 設定檔：目前分頁專屬（data/sections_data/<分頁>/settings.json） */
function site_settings_file(): string {
    return section_settings_file(section_scope_id());
}

/** 目前分頁的顯示名稱（預設文案用） */
function site_current_section_label(): string {
    $active = section_find(section_scope_id());
    return $active ? $active['label'] : 'Shadowrocket';
}

/** 淨化公告清單：允許 notice / disclaimer 與自訂類型 id，空白內容自動剔除 */
function site_clean_announcements($list): array {
    $clean = [];
    if (!is_array($list)) return $clean;
    foreach ($list as $item) {
        if (!is_array($item)) continue;
        $type = strtolower((string)($item['type'] ?? 'notice'));
        $type = preg_replace('/[^a-z0-9_\-]/', '', $type);
        if ($type === '') $type = 'notice';
        $title = trim((string)($item['title'] ?? ''));
        $text = trim((string)($item['text'] ?? ''));
        if ($text === '') continue;
        $clean[] = ['type' => $type, 'title' => $title, 'text' => $text];
    }
    return $clean;
}

/** 淨化公告類型清單：保留內建與自訂類型，id 唯一、顏色合法、樣式只接受 banner / glass */
function site_clean_announcement_types($list): array {
    $clean = [];
    $ids = [];
    if (is_array($list)) {
        foreach ($list as $item) {
            if (!is_array($item)) continue;
            $id = strtolower((string)($item['id'] ?? ''));
            $id = preg_replace('/[^a-z0-9_\-]/', '', $id);
            $label = trim((string)($item['label'] ?? ''));
            if ($id === '' || $label === '' || in_array($id, $ids, true)) continue;
            $style = (string)($item['style'] ?? 'glass');
            $color = site_normalize_color((string)($item['color'] ?? ''));
            // v8：聲明區塊不提供更改顏色，固定沿用 v6 的黃色
            if ($id === 'disclaimer') $color = '#fbbf24';
            $clean[] = [
                'id'    => $id,
                'label' => $label,
                'icon'  => trim((string)($item['icon'] ?? '')),
                'color' => $color,
                'style' => ($style === 'banner') ? 'banner' : 'glass',
            ];
            $ids[] = $id;
        }
    }
    // 全部刪光或資料損毀時回到內建兩種類型，避免公告無法顯示
    return $clean ?: site_default_announcement_types();
}

/** 淨化 Dock 項目：action 只接受 home / search / link，空白標籤自動剔除 */
function site_clean_dock_items($list): array {
    $clean = [];
    if (!is_array($list)) return $clean;
    foreach ($list as $item) {
        if (!is_array($item)) continue;
        $label = trim((string)($item['label'] ?? ''));
        if ($label === '') continue;
        $action = (string)($item['action'] ?? 'link');
        if (!in_array($action, ['home', 'search', 'link'], true)) $action = 'link';
        $clean[] = [
            'icon'       => trim((string)($item['icon'] ?? '')),
            'label'      => $label,
            'action'     => $action,
            'href'       => trim((string)($item['href'] ?? '')),
            'admin_only' => !empty($item['admin_only']),
        ];
    }
    return $clean;
}

/** 讀取站點設定（settings.json 不存在或損毀時回傳預設值） */
function site_settings_load(): array {
    $settings = site_settings_defaults(site_current_section_label());
    $file = site_settings_file();
    if (is_file($file)) {
        $json = json_decode((string)file_get_contents($file), true);
        if (is_array($json)) {
            foreach (site_settings_keys() as $key) {
                if (isset($json[$key]) && is_string($json[$key])) {
                    $settings[$key] = trim($json[$key]);
                }
            }
            if (isset($json['announcements']) && is_array($json['announcements'])) {
                $settings['announcements'] = site_clean_announcements($json['announcements']);
                // v8：若舊 v7 設定曾寫入 show_disclaimer，而聲明已被 v7 過濾掉，
                // 這裡把 v6 的預設 disclaimer 補回，實現「還原玻璃聲明區塊」。
                if (array_key_exists('show_disclaimer', $json)) {
                    $hasDisclaimer = false;
                    foreach ($settings['announcements'] as $a) {
                        if (($a['type'] ?? '') === 'disclaimer') { $hasDisclaimer = true; break; }
                    }
                    if (!$hasDisclaimer) {
                        $settings['announcements'][] = site_default_disclaimer_announcement(site_current_section_label());
                    }
                }
            }
            if (isset($json['announcement_types']) && is_array($json['announcement_types'])) {
                $settings['announcement_types'] = site_clean_announcement_types($json['announcement_types']);
            }
            if (isset($json['dock_items']) && is_array($json['dock_items'])) {
                $settings['dock_items'] = site_clean_dock_items($json['dock_items']);
            }
        }
    }
    // v9.8：公告類型全站統一（data/announcement-types.json），唔再跟個別分頁 settings.json 走
    if (function_exists('announcement_types_global_load')) {
        $settings['announcement_types'] = announcement_types_global_load();
    }
    return $settings;
}

/** 寫入完整設定檔（0600 權限） */
function site_settings_write(array $settings): bool {
    $file = site_settings_file();
    if (!is_dir(dirname($file))) {
        @mkdir(dirname($file), 0700, true);
    }
    $json = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $ok = file_put_contents(site_settings_file(), $json, LOCK_EX);
    if ($ok !== false) {
        @chmod(site_settings_file(), 0600);
    }
    return $ok !== false;
}

/** 只更新文案欄位，公告與其他既有設定原樣保留 */
function site_settings_save(array $values): bool {
    $settings = site_settings_load();
    foreach (site_settings_keys() as $key) {
        if (array_key_exists($key, $values)) {
            $settings[$key] = trim((string)$values[$key]);
        }
    }
    // 站點名稱不允許空白，避免整站標題變成空字串
    if ($settings['site_name'] === '') {
        $settings['site_name'] = SITE_NAME;
    }
    return site_settings_write($settings);
}

/** 儲存公告清單 */
function site_announcements_save(array $list): bool {
    $settings = site_settings_load();
    $settings['announcements'] = site_clean_announcements($list);
    return site_settings_write($settings);
}

/** 公告類型全域檔（v9.8：全站統一，選擇頁與所有分頁共用同一份） */
function announcement_types_global_file(): string {
    return DATA_ROOT . '/announcement-types.json';
}

/** 讀取全站公告類型：第一次使用時由舊資料（第一分頁／舊版 settings.json）種入 */
function announcement_types_global_load(): array {
    $file = announcement_types_global_file();
    if (is_file($file)) {
        $json = json_decode((string)@file_get_contents($file), true);
        if (is_array($json)) {
            if (isset($json['types']) && is_array($json['types'])) {
                return site_clean_announcement_types($json['types']);
            }
            if (isset($json[0])) {
                return site_clean_announcement_types($json);
            }
        }
    }

    // 未建立時：優先用第一個分頁 settings.json 內的公告類型，其次舊版 data/settings.json，最後預設
    $seed = [];
    $firstSettings = DATA_ROOT . '/sections_data/shadowrocket/settings.json';
    if (is_file($firstSettings)) {
        $j = json_decode((string)@file_get_contents($firstSettings), true);
        if (is_array($j) && isset($j['announcement_types']) && is_array($j['announcement_types'])) {
            $seed = $j['announcement_types'];
        }
    }
    if (!$seed && is_file(DATA_ROOT . '/settings.json')) {
        $j = json_decode((string)@file_get_contents(DATA_ROOT . '/settings.json'), true);
        if (is_array($j) && isset($j['announcement_types']) && is_array($j['announcement_types'])) {
            $seed = $j['announcement_types'];
        }
    }
    $types = site_clean_announcement_types($seed ?: site_default_announcement_types());
    announcement_types_global_save($types);
    return $types;
}

/** 儲存全站公告類型（原子寫入，沿用版本號格式） */
function announcement_types_global_save(array $types): bool {
    $clean = site_clean_announcement_types($types);
    $payload = ['version' => 1, 'updated_at' => date('c'), 'types' => $clean];
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) return false;
    $tmp = announcement_types_global_file() . '.tmp';
    if (@file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    return @rename($tmp, announcement_types_global_file());
}

/** 讀取公告類型清單（全站統一；仍保留函式名以免舊程式碼出錯） */
function site_announcement_types_load(): array {
    return announcement_types_global_load();
}

/** 儲存公告類型清單（寫入全站檔，同時同步目前分頁設定，保持舊資料一致） */
function site_announcement_types_save(array $types): bool {
    $clean = site_clean_announcement_types($types);
    $ok = announcement_types_global_save($clean);
    // 同步寫回目前分頁的 settings.json（只為資料完整性，讀取時一律以全域檔為準）
    $settings = site_settings_load();
    $settings['announcement_types'] = $clean;
    site_settings_write($settings);
    return $ok;
}

/** 讀取底部 Dock 項目 */
function site_dock_items_load(): array {
    return site_settings_load()['dock_items'];
}

/** 儲存底部 Dock 項目 */
function site_dock_items_save(array $items): bool {
    $settings = site_settings_load();
    $settings['dock_items'] = site_clean_dock_items($items);
    return site_settings_write($settings);
}
