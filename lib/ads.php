<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// lib/ads.php — v8 AdSense／第三方廣告設定與前端輸出（無資料庫，設定存 data/ads.json）
require_once __DIR__ . '/../config.php';

/**
 * 六個廣告位置與預設值。
 * 預設只開啟首頁上方、預覽彈窗、頁尾；其餘關閉，避免出廠廣告密度過高。
 */
function ads_positions(): array {
    return [
        'home_top' => [
            'label' => '首頁上方橫幅',
            'enabled' => true,
            'format' => 'horizontal',
            'class' => 'ad-banner',
        ],
        'inline_native' => [
            'label' => '卡片之間原生廣告',
            'enabled' => false,
            'format' => 'auto',
            'class' => 'ad-inline',
        ],
        'modal' => [
            'label' => '預覽彈窗廣告',
            'enabled' => true,
            'format' => 'rectangle',
            'class' => 'ad-modal',
        ],
        'footer' => [
            'label' => '頁尾廣告',
            'enabled' => true,
            'format' => 'horizontal',
            'class' => 'ad-footer',
        ],
        'left_sidebar' => [
            'label' => '左側垂直廣告',
            'enabled' => false,
            'format' => 'vertical',
            'class' => 'ad-sidebar ad-sidebar-left',
        ],
        'right_sidebar' => [
            'label' => '右側垂直廣告',
            'enabled' => false,
            'format' => 'vertical',
            'class' => 'ad-sidebar ad-sidebar-right',
        ],
    ];
}

/** 四種運作模式 */
function ads_modes(): array {
    return [
        'adsense_single' => '固定單一 AdSense slot（預設）',
        'adsense_random' => '多個 AdSense slot 隨機輪播（A/B 測試）',
        'adsense_fallback' => 'AdSense 優先填充，失敗才顯示第三方廣告',
        'third_party' => '直接使用第三方廣告（跳過 AdSense）',
    ];
}

/** 預設廣告設定（不寫入 data/，首次儲存才產生 ads.json） */
function ads_default_settings(): array {
    $positions = [];
    foreach (ads_positions() as $id => $def) {
        $positions[$id] = [
            'enabled' => !empty($def['enabled']),
            'mode' => 'adsense_single',
            'slots' => [],
            'fallback' => '',
        ];
    }
    return [
        // 預設留空，由管理員在站點設定填自己的 publisher ID
        'publisher' => '',
        // 舊版曾把預設帳戶寫進 ads.json；未由管理員親自填寫時不顯示
        'publisher_configured' => false,
        'auto_ads' => false,
        // 站點驗證方式：script / ads_txt / meta（三選一）
        'verify_method' => 'script',
        'custom_code' => false,
        'custom_script' => '',
        'custom_ads_txt' => '',
        'custom_meta' => '',
        'output_script' => true,   // 舊版相容欄位，實際 head 輸出以 verify_method 為準
        'output_meta' => true,     // 舊版相容欄位
        'positions' => $positions,
    ];
}

function ads_settings_file(): string {
    return DATA_ROOT . '/ads.json';
}

/** 淨化 AdSense publisher ID：只接受 ca-pub- 加數字 */
function ads_normalize_publisher(string $id): string {
    $id = strtolower(trim($id));
    // 容許使用者貼上 pub-xxxx 或純數字，儲存時統一補成 ca-pub-xxxx。
    if (preg_match('/^pub-[0-9]{8,20}$/', $id)) $id = 'ca-' . $id;
    if (preg_match('/^[0-9]{8,20}$/', $id)) $id = 'ca-pub-' . $id;
    return preg_match('/^ca-pub-[0-9]{8,20}$/', $id) ? $id : trim($id);
}

function ads_publisher_valid(string $id): bool {
    return (bool)preg_match('/^ca-pub-[0-9]{8,20}$/', ads_normalize_publisher($id));
}

/** slot ID 只保留數字；多個可用逗號或換行分隔 */
function ads_parse_slots($raw): array {
    if (is_array($raw)) {
        $parts = $raw;
    } else {
        $parts = preg_split('/[\s,]+/', (string)$raw);
    }
    $slots = [];
    foreach ($parts as $part) {
        $slot = preg_replace('/[^0-9]/', '', (string)$part);
        if ($slot !== '' && strlen($slot) >= 4) $slots[] = $slot;
    }
    return array_values(array_unique($slots));
}

/** 將表單／JSON 資料正規化成固定結構 */
function ads_normalize_settings($input): array {
    $default = ads_default_settings();
    if (!is_array($input)) return $default;

    $default['publisher'] = ads_normalize_publisher((string)($input['publisher'] ?? ''));
    $default['publisher_configured'] = !empty($input['publisher_configured']);
    $default['auto_ads'] = !empty($input['auto_ads']);
    // 舊版 ads.json 沒有這兩個鍵時，預設維持開啟，避免升級後突然沒有 AdSense 驗證碼。
    // 表單會先送 hidden 0，勾選時再送 1，所以未勾選會是 false。
    $default['output_script'] = array_key_exists('output_script', $input) ? !empty($input['output_script']) : true;
    $default['output_meta'] = array_key_exists('output_meta', $input) ? !empty($input['output_meta']) : true;

// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

    // 舊版沒有 verify_method 時，依原本兩個開關推回一個預設方式，避免升級後驗證碼消失。
    $method = (string)($input['verify_method'] ?? '');
    if (!in_array($method, ['script', 'ads_txt', 'meta'], true)) {
        if (!empty($input['output_script'])) $method = 'script';
        elseif (!empty($input['output_meta'])) $method = 'meta';
        else $method = 'script';
    }
    $default['verify_method'] = $method;
    $default['custom_code'] = !empty($input['custom_code']);
    $default['custom_script'] = (string)($input['custom_script'] ?? '');
    $default['custom_ads_txt'] = (string)($input['custom_ads_txt'] ?? '');
    $default['custom_meta'] = (string)($input['custom_meta'] ?? '');

    // v9.4：文字輸入框預設顯示格式範本（含 XXXXXXXXXXXXXXXXX），若管理員沒有改成真 ID，儲存時當作空白
    foreach (['custom_script', 'custom_ads_txt', 'custom_meta'] as $customKey) {
        if (strpos($default[$customKey], 'XXXXXXXXXXXXXXXX') !== false) {
            $default[$customKey] = '';
        }
    }

    $positions = $input['positions'] ?? [];
    foreach (ads_positions() as $id => $def) {
        $p = is_array($positions) && isset($positions[$id]) && is_array($positions[$id]) ? $positions[$id] : [];
        $mode = (string)($p['mode'] ?? 'adsense_single');
        if (!array_key_exists($mode, ads_modes())) $mode = 'adsense_single';
        $default['positions'][$id] = [
            'enabled' => !empty($p['enabled']),
            'mode' => $mode,
            'slots' => ads_parse_slots($p['slots'] ?? []),
            'fallback' => trim((string)($p['fallback'] ?? '')),
        ];
    }
    return $default;
}

/** 讀取廣告設定；檔案不存在或損毀時回傳預設值 */
function ads_load(): array {
    $file = ads_settings_file();
    if (is_file($file)) {
        $json = json_decode((string)file_get_contents($file), true);
        if (is_array($json)) {
            $settings = ads_normalize_settings($json);
            // 相容舊版：若舊檔只有預設帳戶且沒有「管理員已填寫」標記，介面與 head 都視為未填。
            if (($settings['publisher'] ?? '') === 'ca-pub-8931651803944235' && empty($settings['publisher_configured'])) {
                $settings['publisher'] = '';
            }
            return $settings;
        }
    }
    return ads_default_settings();
}

/** 寫入廣告設定（0600） */
function ads_save(array $settings): bool {
    if (!is_dir(DATA_ROOT)) @mkdir(DATA_ROOT, 0700, true);
    $clean = ads_normalize_settings($settings);
    // 只有管理員這次真的送出非空 publisher，才標記為已填寫；避免舊預設值一直被當成使用者設定。
    $clean['publisher_configured'] = ($clean['publisher'] !== '');
    $json = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $ok = file_put_contents(ads_settings_file(), $json, LOCK_EX);
    if ($ok !== false) @chmod(ads_settings_file(), 0600);
    return $ok !== false;
}

/** 產生 AdSense 驗證用 script 片段（給設定頁預覽與實際 head 輸出共用） */
function ads_script_snippet(string $publisher): string {
    $publisher = trim($publisher);
    if ($publisher === '') $publisher = 'ca-pub-xxxxxxxxxxxxxxxx';
    return '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . htmlspecialchars($publisher, ENT_QUOTES, 'UTF-8') . '"' . "\n"
        . '     crossorigin="anonymous"></script>';
}

/** Ads.txt 內容；publisher 需去掉 ca-pub- 前綴 */
function ads_txt_snippet(string $publisher): string {
    $publisher = trim($publisher);
    $pub = preg_replace('/^ca-pub-/i', '', $publisher);
    if ($pub === '') $pub = 'xxxxxxxxxxxxxxxx';
    return 'google.com, pub-' . $pub . ', DIRECT, f08c47fec0942fa0';
}

/** 寫入網站根目錄 ads.txt；只在後台儲存 Ads.txt 驗證方式時呼叫 */
function ads_write_txt(string $content): bool {
    $file = dirname(DATA_ROOT) . '/ads.txt';
    $content = rtrim($content, "\r\n") . "\n";
    $ok = @file_put_contents($file, $content, LOCK_EX);
    if ($ok !== false) @chmod($file, 0644);
    return $ok !== false;
}

/** 目前選擇的站點驗證方式（三選一） */
function ads_verify_method(): string {
    $ads = ads_load();
    $method = (string)($ads['verify_method'] ?? 'script');
    return in_array($method, ['script', 'ads_txt', 'meta'], true) ? $method : 'script';
}

/** 各驗證方式的「格式範本」：未填 publisher 時，文字輸入框先顯示這個格式，管理員直接把 X 改成自己的 ID
 *  注意：這只是顯示用範本，不會被輸出到網站（儲存時含 XXXXXXXXXXXXXXXXX 的內容會被視為空白） */
function ads_verify_template(string $type): string {
    $placeholder = 'ca-pub-XXXXXXXXXXXXXXXX';
    if ($type === 'script') {
        return '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . $placeholder . '" crossorigin="anonymous"></script>';
    }
    if ($type === 'ads_txt') {
        return 'google.com, pub-XXXXXXXXXXXXXXXX, DIRECT, f08c47fec0942fa0';
    }
    if ($type === 'meta') {
        return '<meta name="google-adsense-account" content="' . $placeholder . '">';
    }
    return '';
}

/** 取得某一種驗證方式要套用的內容；自訂模式有內容時優先使用 */
function ads_verify_code(string $type): string {
    $ads = ads_load();
    $custom = !empty($ads['custom_code']);
    $publisher = (string)($ads['publisher'] ?? '');
    $publisherValid = ads_publisher_valid($publisher);

    if ($type === 'script') {
        $raw = trim((string)($ads['custom_script'] ?? ''));
        if ($custom && $raw !== '') return $raw;
        // 未填 publisher 時不產生假 ID 預覽，讓管理員自行填寫
        if (!$publisherValid) return '';
        return ads_script_snippet($publisher);
    }
    if ($type === 'ads_txt') {
        $raw = trim((string)($ads['custom_ads_txt'] ?? ''));
        if ($custom && $raw !== '') return $raw;
        if (!$publisherValid) return '';
        return ads_txt_snippet($publisher);
    }
    if ($type === 'meta') {
        $raw = trim((string)($ads['custom_meta'] ?? ''));
        if ($custom && $raw !== '') return $raw;
        if (!$publisherValid) return '';
        return ads_meta_snippet($publisher);
    }
    return '';
}

/** Google AdSense 帳戶中繼標記 */
function ads_meta_snippet(string $publisher): string {
    $publisher = trim($publisher);
    if ($publisher === '') $publisher = 'ca-pub-xxxxxxxxxxxxxxxx';
    return '<meta name="google-adsense-account" content="' . htmlspecialchars($publisher, ENT_QUOTES, 'UTF-8') . '">';
}

/** 是否輸出 AdSense script 到全站 head */
function ads_output_script(): bool {
    $ads = ads_load();
    return !empty($ads['output_script']);
}
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

/** 是否輸出 google-adsense-account meta 到全站 head */
function ads_output_meta(): bool {
    $ads = ads_load();
    return !empty($ads['output_meta']);
}

function ads_publisher(): string {
    $ads = ads_load();
    $id = (string)($ads['publisher'] ?? '');
    return ads_publisher_valid($id) ? $id : '';
}

function ads_auto_ads(): bool {
    $ads = ads_load();
    return !empty($ads['auto_ads']) && ads_publisher() !== '';
}

/** 讀取某個位置的設定（已正規化） */
function ads_position(string $id): array {
    $ads = ads_load();
    return $ads['positions'][$id] ?? [
        'enabled' => false, 'mode' => 'adsense_single', 'slots' => [], 'fallback' => '',
    ];
}

/** 某個位置是否真的會輸出廣告 */
function ads_position_active(string $id): bool {
    $pos = ads_position($id);
    if (empty($pos['enabled'])) return false;
    if ($pos['mode'] === 'third_party') return trim((string)$pos['fallback']) !== '';
    return ads_publisher() !== '' && !empty($pos['slots']);
}
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

/** 是否有任何已設定的廣告位（用來判斷即使選 meta／ads.txt，仍需載入廣告執行腳本） */
function ads_has_active_units(): bool {
    $ads = ads_load();
    if (ads_publisher() === '') return false;
    foreach ($ads['positions'] as $pos) {
        if (empty($pos['enabled'])) continue;
        if (($pos['mode'] ?? '') === 'third_party') {
            if (trim((string)($pos['fallback'] ?? '')) !== '') return true;
            continue;
        }
        if (!empty($pos['slots'])) return true;
    }
    return false;
}

/**
 * 全站 head 輸出：adsbygoogle.js 與 Auto-ads 頁面級初始化。
 * 注意：Auto-ads 仍需在 AdSense 後台啟用；此處只輸出頁面端初始化。
 */
function ads_head(): string {
    $ads = ads_load();
    $publisher = ads_publisher();
    $method = ads_verify_method();
    // 未填 publisher 時仍允許「自訂程式碼」輸出，避免原本可用的自訂 script／meta 被擋掉；
    // 非自訂內容則保持不輸出，等管理員填入自己的 publisher ID。
    $customHead = !empty($ads['custom_code']) && (
        ($method === 'script' && trim((string)($ads['custom_script'] ?? '')) !== '') ||
        ($method === 'meta' && trim((string)($ads['custom_meta'] ?? '')) !== '')
    );
    if ($publisher === '' && !$customHead) return '';

    $out = '';

    // 三選一驗證：只輸出被選中的驗證碼。若已經有廣告位／Auto-ads，
    // 仍會補上 adsbygoogle.js 作廣告放送（它同時是 AdSense 的執行腳本）。
    if ($method === 'meta') {
        $out .= ads_verify_code('meta') . "\n";
    }

    $needScript = ($method === 'script') || ads_has_active_units() || ads_auto_ads();
    if ($needScript) {
        $out .= ads_verify_code('script') . "\n";
        if (ads_auto_ads() && $publisher !== '') {
            $out .= '<script>window.adsbygoogle = window.adsbygoogle || [];window.adsbygoogle.push({google_ad_client:' . json_encode($publisher) . ',enable_page_level_ads:true});</script>' . "\n";
        }
    }
    return $out;
}

/**
 * 輸出單一廣告位置的 HTML 骨架。
 * 真正 AdSense 的 <ins> 與 push 交由 assets/ads.js 在進入視窗（或 modal 打開）後才建立，
 * 避免同一 DOM 位置重複堆放多套廣告代碼。
 */
function ads_render(string $id): string {
    if (!array_key_exists($id, ads_positions())) return '';
    if (!ads_position_active($id)) return '';

    $pos = ads_position($id);
    $def = ads_positions()[$id];
    $mode = $pos['mode'];
    $fallback = trim((string)$pos['fallback']);
    $publisher = ads_publisher();
    $slots = $pos['slots'];
    $slot = '';

    if ($mode !== 'third_party') {
        if ($publisher === '' || empty($slots)) return '';
        // 隨機模式只挑一個 slot，確保同一個 DOM 位置只出現一組廣告
        $slotIndex = 0;
        if ($mode === 'adsense_random' && count($slots) > 1) {
            try { $slotIndex = random_int(0, count($slots) - 1); } catch (Throwable $e) { $slotIndex = 0; }
        }
        $slot = $slots[$slotIndex];
    }

    $classes = 'ad-unit ' . $def['class'];
    $attrs = [
        'class' => $classes,
        'data-ad-position' => $id,
        'data-ad-mode' => $mode,
        'data-ad-client' => $publisher,
        'data-ad-slot' => $slot,
        'data-ad-format' => (string)$def['format'],
    ];
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

    $attrHtml = '';
    foreach ($attrs as $name => $value) {
        $attrHtml .= ' ' . $name . '="' . htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') . '"';
    }

    // 只有 fallback 模式才需要把第三方 HTML 放進 template，避免正常 AdSense 模式也載入第三方
    $fallbackTpl = '';
    if (($mode === 'adsense_fallback' || $mode === 'third_party') && $fallback !== '') {
        $fallbackTpl = '<template class="ad-third-party-template">' . $fallback . '</template>';
    }

    $inner = '<div class="ad-adsense" aria-hidden="true"></div>';
    if ($mode === 'third_party') {
        $inner = '<div class="ad-third-party"></div>' . $fallbackTpl;
    } elseif ($mode === 'adsense_fallback') {
        // 模式③需要第三方容器承接 fallback；容器預設隱藏，填充失敗才顯示。
        $inner .= '<div class="ad-third-party"></div>' . $fallbackTpl;
    }

    return '<div' . $attrHtml . '>'
        . '<div class="ad-label">廣告</div>'
        . '<div class="ad-frame">' . $inner . '</div>'
        . '</div>';
}
