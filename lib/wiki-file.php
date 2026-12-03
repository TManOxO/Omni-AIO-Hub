<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// lib/wiki-file.php — 仿 DokuWiki 純文字檔案儲存（無資料庫）
// v9：改為「按分頁（軟件）」獨立儲存，每個分頁的卡片與分類放在自己的資料夾，互不影響。
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/sections.php';

/** 目前分頁的卡片資料夾（data/sections_data/<分頁>/pages） */
function wiki_pages_dir(): string {
    return section_pages_dir(section_scope_id());
}

/** 淨化頁面 id：只保留小寫英文、數字、減號、底線，避免路徑穿越 */
function wiki_sanitize_id(string $id): string {
    $id = strtolower(trim($id));
    $id = preg_replace('/[^a-z0-9_\-]/', '_', $id);
    return $id;
}

function wiki_page_path(string $pageId): string {
    return wiki_pages_dir() . '/' . wiki_sanitize_id($pageId) . '.txt';
}

/**
 * 解析單一規則檔：
 * 開頭為 @鍵: 值 的 metadata，第一行 --- 之後為規則本體。
 * 回傳 ['meta' => [...], 'body' => '...']
 */
function wiki_parse_page(string $raw): array {
    $meta = [
        'name'     => '',
        'author'   => SITE_AUTHOR,
        'version'  => '',
        'category' => '',                  // v9.6：新卡片預設不帶任何分類（需要時在編輯頁自行勾選）
        'categories' => [],                // 多分類（由多條 @category: 行累積）
        'cardtype' => '',                  // 卡片類型標籤（留空沿用站點設定）
        'cardtype_color' => '',            // 卡片類型標籤顏色（#rrggbb）
        'mitmlabel' => '',                 // MITM 標籤（留空沿用站點設定）
        'mitmlabel_color' => '',           // MITM 標籤顏色（#rrggbb）
        'icon'     => '',
        'date'     => '',
        'time'     => '',                  // v10.4：卡片時間（HH:MM），只用於排序，卡片不顯示
        'url'      => '',
        'install'  => '',
        'repo'     => '',   // 每條規則專屬的回饋／GitHub 倉庫網址，留空則沿用 config.php 的 SITE_REPO
        'mitm'     => 'no',
        'hosts'    => '',
        'desc'     => '',
    ];
    $body = '';
    $lines = preg_split('/\r\n|\r|\n/', $raw);
    $metaDone = false;
    $bodyLines = [];
    $categories = [];
    $categorySeen = false;

    foreach ($lines as $line) {
        if (!$metaDone && preg_match('/^@([a-zA-Z_]+)\s*:\s*(.*)$/', $line, $m)) {
            $key = strtolower($m[1]);
            $val = trim($m[2]);
            if ($key === 'category') {
                // 支援多條 @category: 行；第一條同時作為向後相容的 category
                if ($val !== '') {
                    $categories[] = $val;
                    if (!$categorySeen) {
                        $meta['category'] = $val;
                        $categorySeen = true;
                    }
                }
                continue;
            }
            if (array_key_exists($key, $meta)) {
                $meta[$key] = $val;
            }
            continue;
        }
        if (trim($line) === '---') {
            $metaDone = true;
            continue;
        }
        $bodyLines[] = $line;
    }

    $meta['categories'] = $categories ?: [$meta['category']];
    $body = trim(implode("\n", $bodyLines));
    if ($meta['date'] === '') {
        $meta['date'] = date('Y-m-d');
    }
    return ['meta' => $meta, 'body' => $body];
}

/** 統計規則本體條數：非空行、排除 # 開頭註解行 */
function wiki_count_rules(string $body): int {
    $count = 0;
    foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
        $t = trim($line);
        if ($t === '') continue;
        if (substr($t, 0, 1) === '#') continue;
        $count++;
    }
    return $count;
}

/** 讀取並解析指定分頁的所有規則頁（按日期新到舊） */
function wiki_list_pages_in(string $sectionId): array {
    $files = glob(section_pages_dir($sectionId) . '/*.txt') ?: [];
    $list = [];
    foreach ($files as $f) {
        $id = basename($f, '.txt');
        $raw = file_get_contents($f);
        $parsed = wiki_parse_page($raw);
        $parsed['id'] = $id;
        $parsed['raw'] = $raw;
        $parsed['ruleCount'] = wiki_count_rules($parsed['body']);
        $parsed['mtime'] = (int)@filemtime($f); // v9.8：時間排序用（建立／最後更新時間）
        $list[] = $parsed;
    }
    // v9.6：排序規則
    // 1) 管理員手動拖曳過（order.json 有記錄）→ 依記錄順序
    // 2) 未拖曳過 → 以卡片日期新到舊（最新卡片放第一），同日再按名稱自然排序
    $order = wiki_load_order($sectionId);
    if ($order) {
        $pos = array_flip($order);
        usort($list, function ($a, $b) use ($pos) {
            $pa = $pos[$a['id']] ?? PHP_INT_MAX;
            $pb = $pos[$b['id']] ?? PHP_INT_MAX;
            if ($pa === $pb) return strcmp($b['meta']['date'], $a['meta']['date']);
            return $pa <=> $pb;
        });
    } else {
        usort($list, function ($a, $b) {
            $cmp = strcmp($b['meta']['date'], $a['meta']['date']);
            if ($cmp !== 0) return $cmp;
            return strnatcasecmp((string)$a['meta']['name'], (string)$b['meta']['name']);
        });
    }
    return $list;
}

/** 卡片排列記錄檔：data/sections_data/<分頁>/order.json（陣列，內容為卡片 id） */
function wiki_order_file(string $sectionId): string {
    return section_data_root($sectionId) . '/order.json';
}

/** 讀取某分頁的卡片順序；沒有檔案或損毀時回傳空陣列 */
function wiki_load_order(string $sectionId): array {
    $file = wiki_order_file($sectionId);
    if (!is_file($file)) return [];
    $json = json_decode((string)file_get_contents($file), true);
    if (!is_array($json)) return [];
    return array_values(array_filter(array_map(function ($v) {
        return trim((string)$v);
    }, $json), function ($v) { return $v !== ''; }));
}

/** 儲存卡片順序（只保留仍存在的卡片 id） */
function wiki_save_order(string $sectionId, array $ids): bool {
    $dir = section_data_root($sectionId);
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $clean = [];
    foreach ($ids as $id) {
        $id = trim((string)$id);
        if ($id === '' || !preg_match('/^[a-z0-9\-]+$/i', $id)) continue;
        if (in_array($id, $clean, true)) continue;
        $clean[] = $id;
    }
    $ok = file_put_contents(wiki_order_file($sectionId), json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    if ($ok !== false) @chmod(wiki_order_file($sectionId), 0600);
    return $ok !== false;
}

/** 讀取目前分頁的所有規則頁 */
function wiki_list_pages(): array {
    return wiki_list_pages_in(section_scope_id());
}

/** 讀取單一規則原始文字 */
function wiki_read_raw(string $pageId): string {
    $path = wiki_page_path($pageId);
    if (!file_exists($path)) return '';
    return file_get_contents($path);
}

/** 儲存規則檔（0600 權限） */
function wiki_save_page(string $pageId, string $content): bool {
    $path = wiki_page_path($pageId);
    if (!is_dir(dirname($path))) @mkdir(dirname($path), 0700, true);
    $ok = file_put_contents($path, $content);
    if ($ok !== false) {
        chmod($path, 0600);
    }
    return $ok !== false;
}

/** 刪除規則頁 */
function wiki_delete_page(string $pageId): bool {
    $path = wiki_page_path($pageId);
    if (file_exists($path)) {
        return unlink($path);
    }
    return false;
}

/** 組合 metadata + 本體為儲存用文字 */
function wiki_compose_page(array $meta, string $body): string {
    $keys = ['name', 'author', 'version', 'category', 'cardtype', 'cardtype_color', 'mitmlabel', 'mitmlabel_color', 'icon', 'date', 'time', 'url', 'install', 'repo', 'mitm', 'hosts', 'desc'];
    $out = [];
    foreach ($keys as $k) {
        if ($k === 'category') {
            // 每個分類一行 @category:，兼容舊版單分類檔案
            $cats = $meta['categories'] ?? [];
            if (!is_array($cats) || !$cats) {
                $cats = ($meta['category'] ?? '') !== '' ? [$meta['category']] : [];
            }
            $seen = [];
            foreach ($cats as $cat) {
                $cat = trim((string)$cat);
                if ($cat === '' || in_array($cat, $seen, true)) continue;
                $out[] = '@category: ' . $cat;
                $seen[] = $cat;
            }
            continue;
        }
        if (isset($meta[$k]) && $meta[$k] !== '') {
            $out[] = '@' . $k . ': ' . $meta[$k];
        }
    }
    $out[] = '---';
    $out[] = trim($body);
    return implode("\n", $out) . "\n";
}

/** 列出所有分類（含數量），供篩選按鈕使用；一張卡片可屬多個分類 */
function wiki_category_counts(array $pages): array {
    $counts = [];
    foreach ($pages as $p) {
        $cats = $p['meta']['categories'] ?? [];
        if (!is_array($cats) || !$cats) {
            $cats = [$p['meta']['category'] ?: ''];
        }
        $cats = array_values(array_unique(array_filter(array_map('trim', $cats), fn($c) => $c !== '')));
        if (!$cats) continue; // v9.6：沒有分類的卡片不建立分類按鈕，只出現在「全部」
        foreach ($cats as $cat) {
            $counts[$cat] = ($counts[$cat] ?? 0) + 1;
        }
    }
    arsort($counts);
    return $counts;
}

/* ---------------- 分類管理（data/sections_data/<分頁>/categories.json，無資料庫） ---------------- */

/** 預設分類：依目前分頁名稱產生（例如 Surge 分頁預設為「Surge 規則」） */
function wiki_default_categories(): array {
    $label = 'Shadowrocket';
    $active = section_find(section_scope_id());
    if ($active) $label = $active['label'];
    return [$label . ' 規則', '去廣告', '功能增強', 'DNS 隱私', '解鎖會員', '腳本改寫', '影音', '定時任務'];
}

function wiki_category_file(): string {
    return section_categories_file(section_scope_id());
}

/** 讀取自訂分類清單；檔案不存在或損毀時回傳預設清單 */
function wiki_load_categories(): array {
    $file = wiki_category_file();
    if (file_exists($file)) {
        $json = file_get_contents($file);
        $arr = json_decode($json, true);
        if (is_array($arr)) {
            $arr = array_values(array_map('strval', $arr));
            $arr = array_unique(array_filter($arr, fn($s) => trim($s) !== ''));
            return array_values($arr);
        }
    }
    return wiki_default_categories();
}

/** 寫入分類清單 */
function wiki_save_categories(array $categories): bool {
    $categories = array_values(array_unique(array_filter(array_map('strval', $categories), fn($s) => trim($s) !== '')));
    $json = json_encode($categories, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $ok = file_put_contents(wiki_category_file(), $json);
    if ($ok !== false) {
        chmod(wiki_category_file(), 0600);
    }
    return $ok !== false;
}

/* ---------------- 分類顏色（data/sections_data/<分頁>/category-colors.json） ---------------- */

function wiki_category_colors_file(): string {
    return section_category_colors_file(section_scope_id());
}

/** 正規化 #rrggbb；不合法回傳空字串 */
function wiki_normalize_category_color(string $color): string {
    $color = trim($color);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtolower($color) : '';
}

/** 讀取分類顏色對照表：分類名稱 => #rrggbb */
function wiki_category_colors_load(): array {
    $file = wiki_category_colors_file();
    if (!is_file($file)) return [];
    $arr = json_decode((string)file_get_contents($file), true);
    if (!is_array($arr)) return [];
    $colors = [];
    foreach ($arr as $name => $color) {
        $name = trim((string)$name);
        if ($name === '' || !is_string($color)) continue;
        $clean = wiki_normalize_category_color($color);
        if ($clean !== '') $colors[$name] = $clean;
    }
    return $colors;
}

/** 寫入分類顏色對照表 */
function wiki_category_colors_save(array $colors): bool {
    $clean = [];
    foreach ($colors as $name => $color) {
        $name = trim((string)$name);
        if ($name === '') continue;
        $c = wiki_normalize_category_color((string)$color);
        if ($c !== '') $clean[$name] = $c;
    }
    $colorFile = wiki_category_colors_file();
    if (!is_dir(dirname($colorFile))) @mkdir(dirname($colorFile), 0700, true);
    $json = json_encode((object)$clean, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $ok = file_put_contents($colorFile, $json, LOCK_EX);
    if ($ok !== false) @chmod(wiki_category_colors_file(), 0600);
    return $ok !== false;
}

/** 取得分類顏色；未設定回傳空字串 */
function wiki_category_color_get(string $name): string {
    $colors = wiki_category_colors_load();
    return $colors[$name] ?? '';
}

/** 設定分類顏色；傳入空字串代表移除 */
function wiki_category_color_set(string $name, string $color): bool {
    $name = trim($name);
    if ($name === '') return false;
    $colors = wiki_category_colors_load();
    if (trim($color) === '') {
        unset($colors[$name]);
    } else {
        $clean = wiki_normalize_category_color($color);
        if ($clean === '') return false;
        $colors[$name] = $clean;
    }
    return wiki_category_colors_save($colors);
}

/** 刪除分類時同步移除顏色 */
function wiki_category_color_delete(string $name): bool {
    $colors = wiki_category_colors_load();
    if (!array_key_exists($name, $colors)) return true;
    unset($colors[$name]);
    return wiki_category_colors_save($colors);
}

/** 分類重新命名時同步搬移顏色 */
function wiki_category_color_rename(string $old, string $new): bool {
    $colors = wiki_category_colors_load();
    if (!array_key_exists($old, $colors)) return true;
    $colors[$new] = $colors[$old];
    unset($colors[$old]);
    return wiki_category_colors_save($colors);
}

/** 新增分類（名稱重複時不重複加入），回傳最終清單 */
function wiki_add_category(string $name): array {
    $name = trim($name);
    if ($name === '') return wiki_load_categories();
    $list = wiki_load_categories();
    if (!in_array($name, $list, true)) {
        $list[] = $name;
        wiki_save_categories($list);
    }
    return $list;
}

/** 刪除分類（只從清單移除，不影響已歸類於該分類的規則） */
function wiki_remove_category(string $name): array {
    $list = wiki_load_categories();
    $list = array_values(array_filter($list, fn($c) => $c !== $name));
    wiki_save_categories($list);
    wiki_category_color_delete($name);
    return $list;
}

/** 拖曳排序：依傳入順序重寫分類清單，未出現於順序中的分類自動補在最後（避免遺失） */
function wiki_reorder_categories(array $order): array {
    $current = wiki_load_categories();
    $clean = [];
    foreach ($order as $name) {
        $name = trim((string)$name);
        if ($name === '') continue;
        if (in_array($name, $current, true) && !in_array($name, $clean, true)) {
            $clean[] = $name;
        }
    }
    foreach ($current as $name) {
        if (!in_array($name, $clean, true)) $clean[] = $name;
    }
    wiki_save_categories($clean);
    return $clean;
}

/**
 * 重新命名分類：
 * 1) 更新分類清單（保留原本排序位置）
 * 2) 逐檔改寫規則 metadata 中的 @category 行（只動這一行，其餘內容、註解與換行原樣保留）
 * 回傳 ['ok' => bool, 'updated' => int, 'message' => string]
 */
function wiki_rename_category(string $old, string $new): array {
    $old = trim($old);
    $new = trim($new);
    if ($old === '' || $new === '') {
        return ['ok' => false, 'updated' => 0, 'message' => '分類名稱不可為空。'];
    }
    if ($old === $new) {
        return ['ok' => false, 'updated' => 0, 'message' => '新名稱與原名相同，無需變更。'];
    }

    $list = wiki_load_categories();
    if (in_array($new, $list, true)) {
        return ['ok' => false, 'updated' => 0, 'message' => '分類「' . $new . '」已存在，請改用其他名稱。'];
    }

    // 1) 更新清單：沿用原位置，原本不存在則附加到最後
    $idx = array_search($old, $list, true);
    if ($idx !== false) {
        $list[$idx] = $new;
    } else {
        $list[] = $new;
    }
    wiki_save_categories($list);
    // 顏色設定跟著分類名稱一起搬移
    wiki_category_color_rename($old, $new);

    // 2) 改寫所有規則檔的 @category 行（僅 metadata 區塊，遇第一條 --- 即停止）
    $updated = 0;
    foreach (glob(wiki_pages_dir() . '/*.txt') ?: [] as $file) {
        $raw = file_get_contents($file);
        if ($raw === false || $raw === '') continue;

        // 偵測原檔換行風格，避免整檔被改寫成不同格式
        $eol = (strpos($raw, "\r\n") !== false) ? "\r\n" : "\n";
        $lines = explode($eol, $raw);
        $metaDone = false;
        $changed = false;

        foreach ($lines as $i => $line) {
            if (!$metaDone && trim($line) === '---') {
                $metaDone = true;
                continue;
            }
            if (!$metaDone && preg_match('/^@category\s*:/i', $line)) {
                $cur = trim(preg_replace('/^@category\s*:\s*/i', '', $line));
                if ($cur === $old) {
                    $lines[$i] = preg_replace('/^(@category\s*:\s*).*$/i', '${1}' . $new, $line);
                    $changed = true;
                }
            }
        }

        if ($changed) {
            if (file_put_contents($file, implode($eol, $lines)) !== false) {
                $updated++;
            }
        }
    }

    return ['ok' => true, 'updated' => $updated, 'message' => '已將分類「' . $old . '」更名為「' . $new . '」，同步更新 ' . $updated . ' 條規則。'];
}
