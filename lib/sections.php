<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// lib/sections.php — 軟件分頁（多軟件／多租戶）設定：data/sections.json
//
// 設計原則：
// 1. 每個分頁（例如 Shadowrocket、Surge）都有獨立資料夾，卡片、分類、站點設定互不影響。
// 2. 分頁 id（slug）一旦建立就固定，改名只換 label，所以改名不會搬動任何資料。
// 3. 舊版（v8）的單一資料結構在第一次載入時「複製」到第一個分頁，原檔保留不刪。
require_once __DIR__ . '/../config.php';

/** 預設分頁：Shadowrocket（與舊版資料對應） */
function section_default_list(): array {
    return [
        ['id' => 'shadowrocket', 'label' => 'Shadowrocket', 'color' => '#0a84ff'],
    ];
}

/** 分頁清單檔案 */
function sections_file(): string {
    return DATA_ROOT . '/sections.json';
}

/** 舊資料遷移標記檔（只執行一次） */
function sections_migrated_flag(): string {
    return DATA_ROOT . '/.sections-migrated';
}

/** 淨化顯示名稱：去控制字元、頭尾空白、最長 40 字 */
function section_clean_label(string $label): string {
    $label = trim((string)preg_replace('/[\x00-\x1F\x7F]/u', '', $label));
    if ($label === '') return '';
    if (preg_match_all('/./us', $label, $chars) && count($chars[0]) > 40) {
        $label = implode('', array_slice($chars[0], 0, 40));
    }
    return $label;
}

/** 淨化 #rrggbb；不合法時用預設色 */
function section_normalize_color(string $color, string $fallback = '#0a84ff'): string {
    $color = trim($color);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtolower($color) : $fallback;
}

/**
 * 由名稱產生分頁 id（英文、數字、減號）：
 * 純中文名稱無法轉成英文時，改用 sec- + 短雜湊，保證可作為資料夾名稱。
 */
function section_slugify(string $label): string {
    $ascii = strtolower($label);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $ascii);
    $slug = trim((string)$slug, '-');
    if ($slug === '') {
        $slug = 'sec-' . substr(md5($label), 0, 8);
    }
    return substr($slug, 0, 40);
}

/** 淨化分頁清單：id 唯一、名稱不空白、顏色合法；最多 60 個分頁 */
function sections_clean($list): array {
    $clean = [];
    $ids = [];
    if (!is_array($list)) return $clean;
    foreach ($list as $item) {
        if (!is_array($item)) continue;
        $label = section_clean_label((string)($item['label'] ?? ''));
        if ($label === '') continue;
        $id = strtolower(trim((string)($item['id'] ?? '')));
        $id = preg_replace('/[^a-z0-9_\-]/', '', $id);
        if ($id === '') $id = section_slugify($label);
        // id 撞名時自動加序號，避免兩個分頁指向同一資料夾
        $base = $id;
        $n = 2;
        while (in_array($id, $ids, true)) {
            $id = $base . '-' . $n;
            $n++;
        }
        $color = section_normalize_color((string)($item['color'] ?? ''), '#0a84ff');
        $clean[] = ['id' => $id, 'label' => $label, 'color' => $color];
        $ids[] = $id;
        if (count($clean) >= 60) break;
    }
    return $clean;
}

/** 寫入分頁清單（0600）；寫入後立即清除快取，同一請求內再讀可拿到最新內容 */
function sections_save(array $list): bool {
    if (!is_dir(DATA_ROOT)) @mkdir(DATA_ROOT, 0700, true);
    $json = json_encode(array_values(sections_clean($list)), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $ok = file_put_contents(sections_file(), $json, LOCK_EX);
    if ($ok !== false) @chmod(sections_file(), 0600);
    sections_cache_flush();
    return $ok !== false;
}

/** 讀取分頁清單（第一次讀取時建立預設分頁並遷移舊資料） */
function sections_load(): array {
    if (isset($GLOBALS['__sections_cache']) && is_array($GLOBALS['__sections_cache'])) {
        return $GLOBALS['__sections_cache'];
    }

    $file = sections_file();
    if (!is_file($file)) {
        $default = section_default_list();
        sections_save($default);
        // 舊版單一資料夾 → 第一個分頁（只複製、不刪原檔）
        section_migrate_legacy($default);
    }

    $json = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
    $list = sections_clean($json);
    if (!$list) {
        // 檔案損毀或全部被刪：回到預設，避免整個網站打不開
        $list = section_default_list();
        sections_save($list);
    }
    // v9.4：預設分頁（Shadowrocket）完全沒有卡片時，補上兩個範例卡片做參考
    sections_ensure_default_examples($list);

    $GLOBALS['__sections_cache'] = $list;
    return $list;
}

/** 清除記憶體快取（新增／刪除／改名後重新讀取） */
function sections_cache_flush(): void {
    unset($GLOBALS['__sections_cache']);
}

/** 以 id 找分頁資料；找不到回傳 null */
function section_find(string $id): ?array {
    $id = strtolower(trim($id));
    if ($id === '') return null;
    foreach (sections_load() as $s) {
        if ($s['id'] === $id) return $s;
    }
    return null;
}

/** 依名稱找分頁（不分大小寫） */
function section_find_by_label(string $label): ?array {
    $label = section_clean_label($label);
    if ($label === '') return null;
    $key = function_exists('mb_strtolower') ? mb_strtolower($label, 'UTF-8') : strtolower($label);
    foreach (sections_load() as $s) {
        $itemKey = function_exists('mb_strtolower') ? mb_strtolower($s['label'], 'UTF-8') : strtolower($s['label']);
        if ($itemKey === $key) return $s;
    }
    return null;
}

/** 新增分頁：回傳 added / exists / invalid / failed 與新清單 */
function sections_add(string $label, string $color = ''): array {
    $label = section_clean_label($label);
    if ($label === '') return ['result' => 'invalid', 'sections' => sections_load()];
    if (section_find_by_label($label)) return ['result' => 'exists', 'sections' => sections_load()];

    $list = sections_load();
    $list[] = [
        'id'    => section_slugify($label),
        'label' => $label,
        'color' => section_normalize_color($color, '#0a84ff'),
    ];
    $list = sections_clean($list); // 自動處理 id 撞名
    $ok = sections_save($list);
    if ($ok) {
        // v9.2：新分頁自動建立一張「卡片範本」，訪客一入頁就有起點
        $created = section_find_by_label($label);
        if ($created) section_seed_template_card((string)$created['id'], (string)$created['label']);
    }
    return ['result' => $ok ? 'added' : 'failed', 'sections' => sections_load()];
}

/** 新增分頁後自動放入「卡片範本」（讓新分頁即時有起點；檔案可自由刪改，刪掉不會影響分頁按鈕）
 *  v9.3：改用 lib/card-templates.php 的兩個範本（dns-leak-guard ／ example-ad-mitm），
 *        每個新分頁會得到兩張範本卡片，一張不需 MITM、一張示範 MITM 解密。 */
function section_seed_template_card(string $id, string $label): void {
    require_once __DIR__ . '/card-templates.php';
    $dir = section_pages_dir($id);
    if (!is_dir($dir)) return;

    foreach (card_templates() as $key => $tpl) {
        $file = $dir . '/' . $tpl['file'];
        if (is_file($file)) continue; // 已有檔案就不覆蓋，避免蓋掉你手動放入的內容
        // @category 依分頁名調整，令新分頁的分類一眼看得出屬於哪個軟件
        $text = card_template_text($key, ['category' => $label . ' 規則'], date('Y-m-d'));
        @file_put_contents($file, $text, LOCK_EX);
    }
}

/** v9.4：預設 Shadowrocket 分頁若完全沒有卡片，自動放入兩個範例卡片（讓首頁一打開就有參考）
 *  已有正式卡片時不會硬塞，避免污染既有內容；需要時可在「新增卡片」選範本建立。 */
function sections_ensure_default_examples(array $list): void {
    if (!$list) return;
    $target = null;
    foreach ($list as $s) {
        if (($s['id'] ?? '') === 'shadowrocket') { $target = $s; break; }
    }
    if ($target === null) $target = $list[0];
    $dir = section_pages_dir((string)$target['id']);
    if (!is_dir($dir)) return;
    if (count(glob($dir . '/*.txt') ?: []) > 0) return;
    section_seed_template_card((string)$target['id'], (string)$target['label']);
}

/** 重新命名分頁（只改 label，id 不變 → 資料不會搬動）；回傳 ok / message / sections */
function sections_rename(string $id, string $label): array {
    $id = strtolower(trim($id));
    $label = section_clean_label($label);
    if ($id === '' || $label === '') {
        return ['ok' => false, 'message' => '分頁名稱不可為空。', 'sections' => sections_load()];
    }
    $list = sections_load();
    $found = false;
    foreach ($list as $i => $s) {
        if ($s['id'] === $id) { $found = true; $list[$i]['label'] = $label; break; }
    }
    if (!$found) return ['ok' => false, 'message' => '找不到這個分頁。', 'sections' => $list];

    foreach ($list as $s) {
        if ($s['id'] !== $id && (function_exists('mb_strtolower') ? mb_strtolower($s['label'], 'UTF-8') : strtolower($s['label'])) === (function_exists('mb_strtolower') ? mb_strtolower($label, 'UTF-8') : strtolower($label))) {
            return ['ok' => false, 'message' => '已有同名分頁，請改用其他名稱。', 'sections' => $list];
        }
    }

    $ok = sections_save($list);
    return [
        'ok' => $ok,
        'message' => $ok ? '已將分頁更名為「' . $label . '」。' : '寫入失敗，請確認 data/ 目錄權限。',
        'sections' => $list,
    ];
}

/** 刪除分頁（只移除分頁按鈕，不刪資料夾，避免誤刪已寫入的規則） */
function sections_delete(string $id): array {
    $id = strtolower(trim($id));
    $list = sections_load();
    $remain = [];
    $found = false;
    foreach ($list as $s) {
        if ($s['id'] === $id) { $found = true; continue; }
        $remain[] = $s;
    }
    if (!$found) return ['ok' => false, 'message' => '找不到這個分頁。', 'sections' => $list];
    if (!$remain) return ['ok' => false, 'message' => '至少要保留一個分頁。', 'sections' => $list];

    $ok = sections_save($remain);
    return [
        'ok' => $ok,
        'message' => $ok ? '已刪除分頁「' . $id . '」（只移除首頁按鈕，data/sections_data/' . $id . '/ 內的卡片仍保留，可手動還原）。' : '寫入失敗，請確認 data/ 目錄權限。',
        'sections' => $remain,
    ];
}

/** 設定分頁顏色 */
function sections_color_set(string $id, string $color): array {
    $id = strtolower(trim($id));
    $list = sections_load();
    $found = false;
    foreach ($list as $i => $s) {
        if ($s['id'] === $id) {
            $list[$i]['color'] = section_normalize_color($color);
            $found = true;
            break;
        }
    }
    if (!$found) return ['ok' => false, 'message' => '找不到這個分頁。', 'sections' => $list];
    $ok = sections_save($list);
    return ['ok' => $ok, 'message' => $ok ? '已更新分頁顏色。' : '寫入失敗，請確認 data/ 目錄權限。', 'sections' => $list];
}

/** 拖曳排序：依傳入順序重排，未出現的補在最後（避免遺失） */
function sections_reorder(array $order): array {
    $current = sections_load();
    $clean = [];
    foreach ($order as $id) {
        $id = strtolower(trim((string)$id));
        $s = section_find($id);
        if ($s && !in_array($id, array_column($clean, 'id'), true)) $clean[] = $s;
    }
    foreach ($current as $s) {
        if (!in_array($s['id'], array_column($clean, 'id'), true)) $clean[] = $s;
    }
    $ok = sections_save($clean);
    return ['ok' => $ok, 'sections' => $clean];
}

/* ---------------- 目前分頁（訪客選擇 / 管理員切換） ---------------- */

/** 記住訪客選擇用的 Cookie 名稱 */
function section_cookie_name(): string {
    return 'srh_section';
}

/** 合法分頁 id 過濾：只回傳存在的分頁 id */
function section_valid_id($id): string {
    $id = strtolower(trim((string)$id));
    if ($id === '') return '';
    return section_find($id) ? $id : '';
}

/**
 * 記憶有效時間（秒）：記住上次揀嘅分頁，超過就自動忘記並回到「選擇分頁」畫面。
 * v9.8：由「永久記住」改為 1 小時（3600 秒）。
 */
function section_memory_ttl(): int {
    return 3600;
}

/** 記錄時間戳用的 Cookie 名稱（與分頁 id 分開存，方便判斷是否過期） */
function section_memory_cookie_name(): string {
    return 'srh_section_at';
}

/**
 * 取得目前分頁：GET ?section= > Session／Cookie（只在 1 小時記憶期內有效）。
 * 都沒有回傳空字串（首頁會顯示「選擇軟件」畫面）。
 */
function section_requested_id(): string {
    if (isset($_GET['section'])) {
        $id = section_valid_id($_GET['section']);
        if ($id !== '') return $id;
    }

    // v9.8：Session 記憶（帶時間戳，超過 1 小時視為過期）
    if (isset($_SESSION['section'])) {
        $ts = (int)($_SESSION['section_at'] ?? 0);
        if ($ts > 0 && (time() - $ts) <= section_memory_ttl()) {
            $id = section_valid_id($_SESSION['section']);
            if ($id !== '') return $id;
        } else {
            unset($_SESSION['section'], $_SESSION['section_at']);
        }
    }

    // v9.8：Cookie 記憶（帶時間戳；瀏覽器本身亦會在 1 小時後刪除）
    if (isset($_COOKIE[section_cookie_name()])) {
        $ts = (int)($_COOKIE[section_memory_cookie_name()] ?? 0);
        if ($ts > 0 && (time() - $ts) <= section_memory_ttl()) {
            $id = section_valid_id($_COOKIE[section_cookie_name()]);
            if ($id !== '') return $id;
        }
    }
    return '';
}

/** 目前分頁的記憶是否仍然有效（給首頁決定要唔要顯示「繼續上次分頁」用） */
function section_memory_active_id(): string {
    return section_requested_id();
}

/** 記住目前分頁（Session ＋ Cookie，記憶 1 小時；過期自動回到選擇分頁畫面） */
function section_set_active(string $id): void {
    $id = section_valid_id($id);
    if ($id === '') return;
    $ttl = section_memory_ttl();
    $_SESSION['section'] = $id;
    $_SESSION['section_at'] = time();
    $_COOKIE[section_cookie_name()] = $id;          // 同一請求內再讀也一致
    $_COOKIE[section_memory_cookie_name()] = time();
    if (!headers_sent()) {
        setcookie(section_cookie_name(), $id, [
            'expires'  => time() + $ttl,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        setcookie(section_memory_cookie_name(), (string)time(), [
            'expires'  => time() + $ttl,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

/** 清除目前分頁（回首頁重新選擇） */
function section_clear_active(): void {
    unset($_SESSION['section'], $_SESSION['section_at']);
    // 同步清掉 $_COOKIE，否則同一請求仍會用舊 Cookie 值判定「已選分頁」
    unset($_COOKIE[section_cookie_name()], $_COOKIE[section_memory_cookie_name()]);
    if (!headers_sent()) {
        setcookie(section_memory_cookie_name(), '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        setcookie(section_cookie_name(), '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

/** 目前分頁（可能為 null，代表訪客尚未選擇） */
function section_active(): ?array {
    $id = section_requested_id();
    if ($id === '') return null;
    return section_find($id);
}

/** 管理頁／資料層使用的分頁 id：目前分頁，沒有就退回第一個（永遠不會是空字串） */
function section_scope_id(): string {
    $id = section_requested_id();
    if ($id !== '') return $id;
    $list = sections_load();
    return $list[0]['id'] ?? 'shadowrocket';
}

/** 管理員進入後台時：若尚未選分頁，自動選第一個並記住 */
function section_admin_active(): array {
    $active = section_active();
    if ($active) {
        // 由 ?section= 進入時順便記住，之後的後台頁面（新增／編輯卡片、分類管理）才會跟著同一分頁
        section_set_active($active['id']);
        return $active;
    }
    $list = sections_load();
    $first = $list[0] ?? ['id' => 'shadowrocket', 'label' => 'Shadowrocket', 'color' => '#0a84ff'];
    section_set_active($first['id']);
    return $first;
}

/**
 * v9.8：分頁切換下拉選單（「⇄ 切換分頁」改做 <select>，列出全部軟件分頁，
 * 選擇後即跳到該分頁的首頁卡片頁；最後一項回「選擇分頁」畫面）。
 * 用範例：<?= section_switch_select($section) ?>
 */
function section_switch_select(?array $current = null, string $class = 'section-switch-select'): string {
    $list = sections_load();
    $curId = $current['id'] ?? '';
    $cls = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');
    // onchange 用單引號包 JS，PHP 這邊用雙引號陣列元素避免轉義混亂
    $js = "var v=this.value;location.href=v?('index.php?section='+encodeURIComponent(v)):'index.php?pick=1';";
    $html  = '<select class="' . $cls . '" aria-label="切換軟件分頁" onchange="' . htmlspecialchars($js, ENT_QUOTES, 'UTF-8') . '">';
    foreach ($list as $s) {
        $id    = htmlspecialchars($s['id'], ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars($s['label'], ENT_QUOTES, 'UTF-8');
        $sel   = ($s['id'] === $curId) ? ' selected' : '';
        $html .= '<option value="' . $id . '"' . $sel . '>⇄ ' . $label . '</option>';
    }
    $html .= '<option value="">⇄ 重新選擇分頁…</option>';
    $html .= '</select>';
    return $html;
}

/**
 * v11.4：讀取「⇄ 切換分頁」下拉三條連結的自訂文字。
 * 直接讀目前分頁的 settings.json（唔靠 site-settings，避免循環載入）；
 * 未設定或空白時用預設值，確保任何情況下都有文字。
 */
function section_switch_labels(?array $current = null): array {
    $defaults = [
        'prev'   => '← 返回上一頁',
        'home'   => '← 返回首頁（選擇分頁）',
        'repick' => '⇄ 重新選擇分頁…',
    ];
    if (!$current || empty($current['id'])) return $defaults;
    $dir = DATA_ROOT . '/sections_data/' . section_slugify_data_id($current['id']);
    $file = $dir . '/settings.json';
    if (!is_file($file)) return $defaults;
    $json = json_decode((string)@file_get_contents($file), true);
    if (!is_array($json)) return $defaults;
    foreach (['switch_prev_label' => 'prev', 'switch_home_label' => 'home', 'switch_repick_label' => 'repick'] as $key => $slot) {
        if (isset($json[$key]) && is_string($json[$key])) {
            $v = trim($json[$key]);
            if ($v !== '') $defaults[$slot] = $v;
        }
    }
    return $defaults;
}

/**
 * v9.9：美化版「⇄ 切換分頁」下拉（用 <details>，唔靠原生 select，外觀同 v9.7 按鈕一致）。
 * 選單列出全部分頁（顏色圓點＋卡片數），最後一項回「選擇分頁」畫面。
 */
function section_switch_menu(?array $current = null): string {
    $list = sections_load();
    $curId = $current['id'] ?? '';
    $html  = '<details class="section-switch-menu">';
    $html .= '<summary class="section-switch" aria-label="切換軟件分頁"><span class="switch-icon" aria-hidden="true">⇄</span>切換分頁<span class="switch-caret" aria-hidden="true">▾</span></summary>';
    $html .= '<div class="section-switch-list" role="menu">';
    foreach ($list as $sec) {
        $id    = htmlspecialchars($sec['id'], ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars($sec['label'], ENT_QUOTES, 'UTF-8');
        $color = htmlspecialchars($sec['color'], ENT_QUOTES, 'UTF-8');
        $active = ($sec['id'] === $curId) ? ' active' : '';
        $count = function_exists('wiki_list_pages_in') ? count(wiki_list_pages_in($sec['id'])) : 0;
        $html .= '<a class="section-switch-item' . $active . '" role="menuitem" href="index.php?section=' . $id . '">'
               . '<span class="ss-dot" style="background:' . $color . '"></span>'
               . '<span class="ss-label">' . $label . '</span>'
               . '<span class="ss-count">' . (int)$count . '</span></a>';
    }
    // v10.9：返回上一頁、返回首頁收進下拉選單，樣式與「⇄ 重新選擇分頁…」一致（is-muted）
    // v11.4：三條連結文字改為可在「站點設定」自訂；返回上一頁後面自動補（分頁 id），括號內容不可改
    $labels = section_switch_labels($current);
    $html .= '<div class="ss-divider"></div>';
    if ($current) {
        $curId = htmlspecialchars($current['id'], ENT_QUOTES, 'UTF-8');
        $prevText = htmlspecialchars($labels['prev'], ENT_QUOTES, 'UTF-8') . '（' . $curId . '）';
        $html .= '<a class="section-switch-item is-muted" role="menuitem" href="index.php?section=' . $curId . '">' . $prevText . '</a>';
    }
    $html .= '<a class="section-switch-item is-muted" role="menuitem" href="index.php?pick=1">' . htmlspecialchars($labels['home'], ENT_QUOTES, 'UTF-8') . '</a>';
    $html .= '<a class="section-switch-item is-muted" role="menuitem" href="index.php?pick=1">' . htmlspecialchars($labels['repick'], ENT_QUOTES, 'UTF-8') . '</a>';
    $html .= '</div>';
    $html .= '</details>';
    return $html;
}

/* ---------------- 各分頁的資料夾與檔案路徑 ---------------- */

/** 分頁資料根目錄（不存在時建立） */
function section_data_root(string $id): string {
    $id = section_slugify_data_id($id);
    $dir = DATA_ROOT . '/sections_data/' . $id;
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    return $dir;
}

/** 分頁 id 只保留安全字元，避免路徑穿越 */
function section_slugify_data_id(string $id): string {
    $id = strtolower(trim($id));
    $id = preg_replace('/[^a-z0-9_\-]/', '', $id);
    return $id !== '' ? $id : 'shadowrocket';
}

/** 卡片（規則）資料夾：data/sections_data/<分頁>/pages */
function section_pages_dir(string $id): string {
    $dir = section_data_root($id) . '/pages';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    return $dir;
}

/** 分類清單檔：data/sections_data/<分頁>/categories.json */
function section_categories_file(string $id): string {
    return section_data_root($id) . '/categories.json';
}

/** 分類顏色檔：data/sections_data/<分頁>/category-colors.json */
function section_category_colors_file(string $id): string {
    return section_data_root($id) . '/category-colors.json';
}

/** 站點設定檔：data/sections_data/<分頁>/settings.json */
function section_settings_file(string $id): string {
    return section_data_root($id) . '/settings.json';
}

/**
 * 舊版資料遷移（只做一次）：
 * 舊版把卡片放在 data/pages/*.txt、分類在 data/categories.json、設定在 data/settings.json。
 * 這裡「複製」到第一個分頁的資料夾，原檔一律保留不動，確保升級不會弄丟資料。
 */
function section_migrate_legacy(array $sections): void {
    $flag = sections_migrated_flag();
    if (file_exists($flag)) return;

    $first = $sections[0] ?? ['id' => 'shadowrocket'];
    $id = $first['id'];

    // 1) 卡片：舊版 data/pages/*.txt → data/sections_data/<分頁>/pages/
    $pagesDest = section_pages_dir($id);
    foreach (glob(DATA_ROOT . '/pages/*.txt') ?: [] as $file) {
        $dest = $pagesDest . '/' . basename($file);
        if (!file_exists($dest)) @copy($file, $dest);
    }

    // 2) 分類清單與顏色
    $catSrc = DATA_ROOT . '/categories.json';
    $catDst = section_categories_file($id);
    if (is_file($catSrc) && !file_exists($catDst)) @copy($catSrc, $catDst);

    $colorSrc = DATA_ROOT . '/category-colors.json';
    $colorDst = section_category_colors_file($id);
    if (is_file($colorSrc) && !file_exists($colorDst)) @copy($colorSrc, $colorDst);

    // 3) 站點設定（含公告、公告類型、Dock）
    $setSrc = DATA_ROOT . '/settings.json';
    $setDst = section_settings_file($id);
    if (is_file($setSrc) && !file_exists($setDst)) @copy($setSrc, $setDst);

    // 4) 快速套用軟件名稱清單：舊名單轉成分頁（若使用者早已自行新增多個名稱）
    $presetSrc = DATA_ROOT . '/presets.json';
    if (is_file($presetSrc)) {
        $presets = json_decode((string)file_get_contents($presetSrc), true);
        if (is_array($presets) && count($presets) > 1) {
            $merged = $sections;
            foreach ($presets as $name) {
                $name = section_clean_label((string)$name);
                if ($name === '') continue;
                if (section_find_by_label($name)) continue;
                $merged[] = ['id' => section_slugify($name), 'label' => $name, 'color' => '#0a84ff'];
            }
            $merged = sections_clean($merged);
            if (count($merged) > count($sections)) {
                $sections = $merged;
                sections_save($sections);
            }
        }
    }

    @file_put_contents($flag, date('c') . " migrated to section: " . $id . "\n");
}
