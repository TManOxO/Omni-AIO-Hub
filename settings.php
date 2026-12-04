<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// settings.php — 站點文案與公告設定（需登入，無資料庫，存 data/settings.json）
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/site-settings.php';
require_once __DIR__ . '/lib/markdown.php'; // v9.4：首頁分頁文案（基本 Markdown）預覽
require_once __DIR__ . '/lib/picker-settings.php'; // v9.6：首頁分頁畫面的獨立設定（data/picker.json）
require __DIR__ . '/lib/presets.php';
require __DIR__ . '/lib/wiki-file.php'; // v9.10：分頁下拉要數各分頁卡片數
require __DIR__ . '/lib/ads.php';
require_once __DIR__ . '/lib/sections.php';
auth_require_login();

// v9：站點設定以「目前分頁」為單位，各分頁各自一份 settings.json
if (isset($_POST['section'])) {
    $postedSection = section_valid_id($_POST['section']);
    if ($postedSection !== '') section_set_active($postedSection);
}
$section = section_admin_active();

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** 公告／Dock 管理摘要：壓成單行並限制字數，避免長文撐壞列表 */
function settings_excerpt(string $text, int $limit = 64): string {
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    // 不用 mb_substr／substr 直接截斷，避免沒有 mbstring 時把中文切成亂碼
    if (preg_match_all('/./us', $text, $chars) && count($chars[0]) > $limit) {
        return implode('', array_slice($chars[0], 0, $limit)) . '…';
    }
    return $text;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_section') {
        // 新增分頁（＝首頁給訪客揀的軟件按鈕）；只寫 data/sections.json，不動站點文案
        $result = sections_add((string)($_POST['section_label'] ?? ''), (string)($_POST['section_color'] ?? ''));
        if ($result['result'] === 'added') {
            $_SESSION['settings_flash'] = '已新增分頁按鈕（資料夾會在第一次儲存卡片時自動建立）。';
        } elseif ($result['result'] === 'exists') {
            $_SESSION['settings_flash'] = '此分頁名稱已存在。';
        } elseif ($result['result'] === 'invalid') {
            $_SESSION['settings_flash'] = '分頁名稱不可為空，最長 40 字。';
        } else {
            $_SESSION['settings_flash'] = '新增失敗，請確認 data/ 目錄具備寫入權限。';
        }
        header('Location: settings.php?section=' . urlencode($section['id']));
        exit;
    } elseif ($action === 'rename_section') {
        // 重新命名分頁：只改顯示名稱，資料夾 id 不變，所以卡片內容不會搬動
        $res = sections_rename((string)($_POST['section_id'] ?? ''), (string)($_POST['section_label'] ?? ''));
        $_SESSION['settings_flash'] = $res['message'];
        header('Location: settings.php?section=' . urlencode($section['id']));
        exit;
    } elseif ($action === 'delete_section') {
        // 刪除分頁：只移除按鈕，資料夾保留（避免誤刪整批卡片）
        $res = sections_delete((string)($_POST['section_id'] ?? ''));
        $_SESSION['settings_flash'] = $res['message'];
        if (!$res['ok']) {
            header('Location: settings.php?section=' . urlencode($section['id']));
            exit;
        }
        // 若刪掉的是目前分頁，切回第一個分頁
        $first = $res['sections'][0]['id'] ?? '';
        if ($first !== '') section_set_active($first);
        header('Location: settings.php?section=' . urlencode($first));
        exit;
    } elseif ($action === 'color_section') {
        // 分頁按鈕顏色（首頁／後台同步顯示）
        $res = sections_color_set((string)($_POST['section_id'] ?? ''), (string)($_POST['section_color'] ?? ''));
        $_SESSION['settings_flash'] = $res['message'];
        header('Location: settings.php?section=' . urlencode($section['id']));
        exit;
    } elseif ($action === 'reorder_sections') {
        // 拖曳排序：AJAX 提交 JSON 陣列，回傳 JSON（不重新整理頁面）
        $order = json_decode((string)($_POST['order'] ?? '[]'), true);
        if (!is_array($order)) $order = [];
        $res = sections_reorder($order);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => (bool)$res['ok'], 'sections' => $res['sections']], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ($action === 'save_labels') {
        // 儲存各項站點文案（公告由下方獨立處理，不會被覆蓋）
        $values = [];
        foreach (site_settings_keys() as $key) {
            if (isset($_POST[$key])) $values[$key] = (string)$_POST[$key];
        }
        // 站點圖案上傳：只接受常見點陣圖，存到 data/，再由 site-icon.php 對外輸出
        $uploadError = '';
        if (isset($_FILES['site_icon_file']) && is_array($_FILES['site_icon_file'])) {
            $file = $_FILES['site_icon_file'];
            $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($err !== UPLOAD_ERR_NO_FILE) {
                if ($err !== UPLOAD_ERR_OK) {
                    $uploadError = '圖片上傳失敗（錯誤代碼 ' . $err . '）。';
                } elseif ((int)($file['size'] ?? 0) > 1048576) {
                    $uploadError = '站點圖案不可大於 1 MB。';
                } else {
                    $info = @getimagesize((string)($file['tmp_name'] ?? ''));
                    $mime = is_array($info) ? (string)($info['mime'] ?? '') : '';
                    $extMap = [
                        'image/png'  => 'png',
                        'image/jpeg' => 'jpg',
                        'image/webp' => 'webp',
                        'image/gif'  => 'gif',
                    ];
                    if (!isset($extMap[$mime])) {
                        $uploadError = '只支援 PNG、JPG、WebP、GIF 圖片。';
                    } else {
                        $ext = $extMap[$mime];
                        // v9：站點圖案按分頁分開存放，換 Surge 的圖不會蓋掉 Shadowrocket 的圖
                        $iconDir = section_data_root($section['id']);
                        $target = $iconDir . '/site-icon.' . $ext;
                        if (!@move_uploaded_file((string)$file['tmp_name'], $target)) {
                            $uploadError = '圖片寫入失敗，請確認 data/ 目錄具備寫入權限。';
                        } else {
                            @chmod($target, 0600);
                            // 搬入成功後才清掉同分頁其他副檔名的舊圖，避免上傳失敗時把原圖刪掉
                            foreach (glob($iconDir . '/site-icon.*') ?: [] as $oldFile) {
                                if ($oldFile !== $target) @unlink($oldFile);
                            }
                            // 加時間戳避免瀏覽器快取舊圖
                            $values['site_icon'] = 'site-icon.php?s=' . $section['id'] . '&v=' . time();
                        }
                    }
                }
            }
        }

        if (trim($values['site_name'] ?? '') === '') {
            $_SESSION['settings_flash'] = '站點名稱不可為空。';
        } elseif (site_settings_save($values)) {
            $_SESSION['settings_flash'] = $uploadError !== '' ? $uploadError : '站點文案已儲存。';
        } else {
            $_SESSION['settings_flash'] = '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
    } elseif ($action === 'add_announcement') {
        $types = site_announcement_types_load();
        $typeIds = array_column($types, 'id');
        $type = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string)($_POST['type'] ?? 'notice')));
        if (!in_array($type, $typeIds, true)) $type = $types[0]['id'] ?? 'notice';
        $list = site_settings_load()['announcements'];
        $text = trim((string)($_POST['text'] ?? ''));
        if ($text === '') {
            $_SESSION['settings_flash'] = '公告內容不可為空。';
        } else {
            $list[] = [
                'type'  => $type,
                'title' => trim((string)($_POST['title'] ?? '')),
                'text'  => $text,
            ];
            $_SESSION['settings_flash'] = site_announcements_save($list) ? '已新增公告。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
    } elseif ($action === 'save_announcement') {
        $types = site_announcement_types_load();
        $typeIds = array_column($types, 'id');
        $type = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string)($_POST['type'] ?? 'notice')));
        if (!in_array($type, $typeIds, true)) $type = $types[0]['id'] ?? 'notice';
        $index = (int)($_POST['index'] ?? -1);
        $list = site_settings_load()['announcements'];
        $text = trim((string)($_POST['text'] ?? ''));
        if (!isset($list[$index])) {
            $_SESSION['settings_flash'] = '找不到要修改的公告。';
        } elseif ($text === '') {
            $_SESSION['settings_flash'] = '公告內容不可為空。';
        } else {
            $list[$index] = [
                'type'  => $type,
                'title' => trim((string)($_POST['title'] ?? '')),
                'text'  => $text,
            ];
            $_SESSION['settings_flash'] = site_announcements_save($list) ? '已更新公告。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
    } elseif ($action === 'delete_announcement') {
        $index = (int)($_POST['index'] ?? -1);
        $list = site_settings_load()['announcements'];
        if (isset($list[$index])) {
            array_splice($list, $index, 1);
            $_SESSION['settings_flash'] = site_announcements_save($list) ? '已刪除公告。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        } else {
            $_SESSION['settings_flash'] = '找不到要刪除的公告。';
        }
    } elseif ($action === 'reorder_announcements') {
        // 拖曳排序：AJAX 回傳 JSON，不重新導向
        $order = json_decode((string)($_POST['order'] ?? '[]'), true);
        $list = site_settings_load()['announcements'];
        $new = [];
        if (is_array($order)) {
            foreach ($order as $i) {
                $i = (int)$i;
                if (isset($list[$i])) {
                    $new[] = $list[$i];
                    unset($list[$i]);
                }
            }
        }
        foreach ($list as $item) $new[] = $item;
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => site_announcements_save($new)], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ($action === 'reorder_dock_items') {
        // Dock 拖曳排序：AJAX 回傳 JSON，不重新導向
        $order = json_decode((string)($_POST['order'] ?? '[]'), true);
        $items = site_dock_items_load();
        $new = [];
        if (is_array($order)) {
            foreach ($order as $i) {
                $i = (int)$i;
                if (isset($items[$i])) {
                    $new[] = $items[$i];
                    unset($items[$i]);
                }
            }
        }
        foreach ($items as $item) $new[] = $item;
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => site_dock_items_save($new)], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ($action === 'add_announcement_type') {
        $label = trim((string)($_POST['label'] ?? ''));
        if ($label === '') {
            $_SESSION['settings_flash'] = '類型名稱不可為空。';
        } else {
            $types = site_announcement_types_load();
            $ids = array_column($types, 'id');
            do {
                $id = 't_' . bin2hex(random_bytes(4));
            } while (in_array($id, $ids, true));
            $types[] = [
                'id'    => $id,
                'label' => $label,
                'icon'  => trim((string)($_POST['icon'] ?? '')),
                'color' => site_normalize_color((string)($_POST['color'] ?? '')),
                'style' => ((string)($_POST['style'] ?? 'glass')) === 'banner' ? 'banner' : 'glass',
            ];
            $_SESSION['settings_flash'] = site_announcement_types_save($types) ? '已新增公告類型。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
    } elseif ($action === 'save_announcement_type') {
        $id = strtolower((string)($_POST['id'] ?? ''));
        $label = trim((string)($_POST['label'] ?? ''));
        $types = site_announcement_types_load();
        if ($label === '') {
            $_SESSION['settings_flash'] = '類型名稱不可為空。';
        } else {
            $found = false;
            foreach ($types as $i => $t) {
                if ($t['id'] !== $id) continue;
                $color = site_normalize_color((string)($_POST['color'] ?? ''));
                // v8：聲明區塊固定顏色，不接受表單送出的新色
                if ($t['id'] === 'disclaimer') $color = '#fbbf24';
                $types[$i] = [
                    'id'    => $t['id'],
                    'label' => $label,
                    'icon'  => trim((string)($_POST['icon'] ?? '')),
                    'color' => $color,
                    'style' => ((string)($_POST['style'] ?? 'glass')) === 'banner' ? 'banner' : 'glass',
                ];
                $found = true;
                break;
            }
            $_SESSION['settings_flash'] = $found
                ? (site_announcement_types_save($types) ? '已更新公告類型。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。')
                : '找不到要修改的公告類型。';
        }
    } elseif ($action === 'delete_announcement_type') {
        $id = strtolower((string)($_POST['id'] ?? ''));
        $types = site_announcement_types_load();
        $list = site_settings_load()['announcements'];
        $used = 0;
        foreach ($list as $a) {
            if (($a['type'] ?? '') === $id) $used++;
        }
        if (count($types) <= 1) {
            $_SESSION['settings_flash'] = '至少需保留一種公告類型。';
        } elseif ($used > 0) {
            $_SESSION['settings_flash'] = '此類型仍有 ' . $used . ' 則公告使用中，請先改用其他類型再刪除。';
        } else {
            $types = array_values(array_filter($types, fn($t) => $t['id'] !== $id));
            $_SESSION['settings_flash'] = site_announcement_types_save($types) ? '已刪除公告類型。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
    } elseif ($action === 'add_dock_item') {
        $label = trim((string)($_POST['label'] ?? ''));
        if ($label === '') {
            $_SESSION['settings_flash'] = 'Dock 項目名稱不可為空。';
        } else {
            $items = site_dock_items_load();
            $items[] = [
                'icon'       => trim((string)($_POST['icon'] ?? '')),
                'label'      => $label,
                'action'     => (string)($_POST['dock_action'] ?? 'link'),
                'href'       => trim((string)($_POST['href'] ?? '')),
                'admin_only' => !empty($_POST['admin_only']),
            ];
            $_SESSION['settings_flash'] = site_dock_items_save($items) ? '已新增 Dock 項目。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
    } elseif ($action === 'save_dock_item') {
        $index = (int)($_POST['index'] ?? -1);
        $label = trim((string)($_POST['label'] ?? ''));
        $items = site_dock_items_load();
        if (!isset($items[$index])) {
            $_SESSION['settings_flash'] = '找不到要修改的 Dock 項目。';
        } elseif ($label === '') {
            $_SESSION['settings_flash'] = 'Dock 項目名稱不可為空。';
        } else {
            $items[$index] = [
                'icon'       => trim((string)($_POST['icon'] ?? '')),
                'label'      => $label,
                'action'     => (string)($_POST['dock_action'] ?? 'link'),
                'href'       => trim((string)($_POST['href'] ?? '')),
                'admin_only' => !empty($_POST['admin_only']),
            ];
            $_SESSION['settings_flash'] = site_dock_items_save($items) ? '已更新 Dock 項目。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
    } elseif ($action === 'save_picker_labels') {
        // v9.6：首頁分頁畫面專屬文案（與任何軟件分頁完全獨立）
        $values = [];
        // v11.9：picker_md（入口頁標題文案）回復正常儲存；呢個係入口頁有效欄位，唔好再移除
        foreach (['site_name', 'site_subtitle', 'site_tag', 'site_icon', 'picker_md', 'picker_eyebrow', 'picker_icon', 'footer_note'] as $k) {
            if (isset($_POST[$k])) $values[$k] = (string)$_POST[$k];
        }
        // v11.9：入口頁圖案支援上傳圖片（存 data/picker-icon.*，由 site-icon.php?pic=1 輸出），亦可直接填網址
        $pickerUploadError = '';
        if (isset($_FILES['picker_icon_file']) && is_array($_FILES['picker_icon_file'])) {
            $file = $_FILES['picker_icon_file'];
            $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($err !== UPLOAD_ERR_NO_FILE) {
                if ($err !== UPLOAD_ERR_OK) {
                    $pickerUploadError = '圖片上傳失敗（錯誤代碼 ' . $err . '）。';
                } elseif ((int)($file['size'] ?? 0) > 1048576) {
                    $pickerUploadError = '首頁分頁圖案不可大於 1 MB。';
                } else {
                    $info = @getimagesize((string)($file['tmp_name'] ?? ''));
                    $mime = is_array($info) ? (string)($info['mime'] ?? '') : '';
                    $extMap = [
                        'image/png'  => 'png',
                        'image/jpeg' => 'jpg',
                        'image/webp' => 'webp',
                        'image/gif'  => 'gif',
                    ];
                    if (!isset($extMap[$mime])) {
                        $pickerUploadError = '只支援 PNG、JPG、WebP、GIF 圖片。';
                    } else {
                        $ext = $extMap[$mime];
                        $target = DATA_ROOT . '/picker-icon.' . $ext;
                        if (!@move_uploaded_file((string)$file['tmp_name'], $target)) {
                            $pickerUploadError = '圖片寫入失敗，請確認 data/ 目錄具備寫入權限。';
                        } else {
                            @chmod($target, 0600);
                            // 成功寫入先清走其他副檔名舊圖；再加時間戳避免瀏覽器快取
                            foreach (glob(DATA_ROOT . '/picker-icon.*') ?: [] as $oldFile) {
                                if ($oldFile !== $target) @unlink($oldFile);
                            }
                            $values['site_icon'] = 'site-icon.php?pic=1&v=' . time();
                        }
                    }
                }
            }
        }
        if (trim((string)($values['site_name'] ?? '')) === '') {
            $_SESSION['settings_flash'] = '首頁分頁畫面的站點名稱不可為空。';
        } else {
            $sysMsg = picker_settings_save_labels($values) ? '已儲存首頁分頁畫面設定。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
            $_SESSION['settings_flash'] = $pickerUploadError !== '' ? $pickerUploadError : $sysMsg;
        }
        header('Location: settings.php#picker-panel');
        exit;
    } elseif ($action === 'save_picker_ann') {
        $index = (int)($_POST['index'] ?? -1);
        $list = picker_settings_load()['announcements'];
        $text = trim((string)($_POST['text'] ?? ''));
        $type = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string)($_POST['type'] ?? 'notice')));
        if (!isset($list[$index])) {
            $_SESSION['settings_flash'] = '找不到要修改的公告（首頁分頁畫面）。';
        } elseif ($text === '') {
            $_SESSION['settings_flash'] = '公告內容不可為空。';
        } else {
            $list[$index] = ['type' => $type, 'title' => trim((string)($_POST['title'] ?? '')), 'text' => $text];
            $_SESSION['settings_flash'] = picker_announcements_save($list) ? '已更新首頁分頁畫面公告。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
        header('Location: settings.php#picker-panel');
        exit;
    } elseif ($action === 'add_picker_ann') {
        $list = picker_settings_load()['announcements'];
        $text = trim((string)($_POST['text'] ?? ''));
        if ($text === '') {
            $_SESSION['settings_flash'] = '公告內容不可為空。';
        } else {
            $list[] = [
                'type'  => preg_replace('/[^a-z0-9_\-]/', '', strtolower((string)($_POST['type'] ?? 'notice'))),
                'title' => trim((string)($_POST['title'] ?? '')),
                'text'  => $text,
            ];
            $_SESSION['settings_flash'] = picker_announcements_save($list) ? '已新增首頁分頁畫面公告。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
        header('Location: settings.php#picker-panel');
        exit;
    } elseif ($action === 'delete_picker_ann') {
        $index = (int)($_POST['index'] ?? -1);
        $list = picker_settings_load()['announcements'];
        if (isset($list[$index])) {
            array_splice($list, $index, 1);
            $_SESSION['settings_flash'] = picker_announcements_save($list) ? '已刪除首頁分頁畫面公告。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        } else {
            $_SESSION['settings_flash'] = '找不到要刪除的公告。';
        }
        header('Location: settings.php#picker-panel');
        exit;
    } elseif ($action === 'save_picker_dock') {
        $index = (int)($_POST['index'] ?? -1);
        $items = picker_settings_load()['dock_items'];
        $label = trim((string)($_POST['label'] ?? ''));
        if (!isset($items[$index])) {
            $_SESSION['settings_flash'] = '找不到要修改的 Dock 項目（首頁分頁畫面）。';
        } elseif ($label === '') {
            $_SESSION['settings_flash'] = 'Dock 項目名稱不可為空。';
        } else {
            $items[$index] = [
                'icon'       => trim((string)($_POST['icon'] ?? '')),
                'label'      => $label,
                'action'     => (string)($_POST['dock_action'] ?? 'link'),
                'href'       => trim((string)($_POST['href'] ?? '')),
                'admin_only' => !empty($_POST['admin_only']),
            ];
            $_SESSION['settings_flash'] = picker_dock_save($items) ? '已更新首頁分頁畫面 Dock。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
        header('Location: settings.php#picker-panel');
        exit;
    } elseif ($action === 'add_picker_dock') {
        $items = picker_settings_load()['dock_items'];
        $label = trim((string)($_POST['label'] ?? ''));
        if ($label === '') {
            $_SESSION['settings_flash'] = 'Dock 項目名稱不可為空。';
        } else {
            $items[] = [
                'icon'       => trim((string)($_POST['icon'] ?? '')),
                'label'      => $label,
                'action'     => (string)($_POST['dock_action'] ?? 'link'),
                'href'       => trim((string)($_POST['href'] ?? '')),
                'admin_only' => !empty($_POST['admin_only']),
            ];
            $_SESSION['settings_flash'] = picker_dock_save($items) ? '已新增首頁分頁畫面 Dock 項目。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        }
        header('Location: settings.php#picker-panel');
        exit;
    } elseif ($action === 'delete_picker_dock') {
        $index = (int)($_POST['index'] ?? -1);
        $items = picker_settings_load()['dock_items'];
        if (isset($items[$index])) {
            array_splice($items, $index, 1);
            $_SESSION['settings_flash'] = picker_dock_save($items) ? '已刪除首頁分頁畫面 Dock 項目。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        } else {
            $_SESSION['settings_flash'] = '找不到要刪除的 Dock 項目。';
        }
        header('Location: settings.php#picker-panel');
        exit;
    } elseif ($action === 'save_ads') {
        $input = $_POST['ads'] ?? [];
        $publisher = trim((string)($input['publisher'] ?? ''));
        $saved = ads_save(is_array($input) ? $input : []);
        if (!$saved) {
            $_SESSION['settings_flash'] = '廣告設定儲存失敗，請確認 data/ 目錄具備寫入權限。';
        } else {
            $savedAds = ads_load();
            $txtError = '';
            $txtUpdated = false;
            if (($savedAds['verify_method'] ?? '') === 'ads_txt') {
                $customMode = !empty($savedAds['custom_code']);
                $customTxt = trim((string)($savedAds['custom_ads_txt'] ?? ''));
                if ($customMode && $customTxt === '') {
                    $txtError = '已選擇 Ads.txt，但自訂內容為空，未寫入 ads.txt。';
                } elseif (!$customMode && ads_publisher() === '') {
                    $txtError = '已選擇 Ads.txt，但 publisher ID 無效，未寫入 ads.txt。';
                } elseif (!ads_write_txt(ads_verify_code('ads_txt'))) {
                    $txtError = 'ads.txt 寫入失敗，請確認網站根目錄具備寫入權限。';
                } else {
                    $txtUpdated = true;
                }
            }
            if ($txtError !== '') {
                $_SESSION['settings_flash'] = '廣告設定已儲存，但' . $txtError;
            } elseif ($publisher !== '' && !ads_publisher_valid($publisher)) {
                $_SESSION['settings_flash'] = '廣告設定已儲存，但 publisher ID 格式不正確；請使用 ca-pub-xxxxxxxxxxxxxxxx。';
            } elseif ($txtUpdated) {
                $_SESSION['settings_flash'] = '廣告設定已儲存，已自動更新網站根目錄 ads.txt。';
            } else {
                $_SESSION['settings_flash'] = '廣告設定已儲存。';
            }
        }
    } elseif ($action === 'delete_dock_item') {
        $index = (int)($_POST['index'] ?? -1);
        $items = site_dock_items_load();
        if (isset($items[$index])) {
            array_splice($items, $index, 1);
            $_SESSION['settings_flash'] = site_dock_items_save($items) ? '已刪除 Dock 項目。' : '儲存失敗，請確認 data/ 目錄具備寫入權限。';
        } else {
            $_SESSION['settings_flash'] = '找不到要刪除的 Dock 項目。';
        }
    }

    // 處理完一律重新導向，避免重新整理時重複提交
    header('Location: settings.php');
    exit;
}

$site = site_settings_load();
$announcements = $site['announcements'];
$announcementTypes = $site['announcement_types'];
$dockItems = $site['dock_items'];

// v9.6：首頁分頁畫面（data/picker.json）獨立設定
$pickerSite = picker_settings_load();
$pickerIconPreview = picker_icon_url($pickerSite); // v13.4：預覽與首頁用同一套偵測（有上傳檔就自動顯示）
$pickerAnn = $pickerSite['announcements'];
$pickerTypes = $pickerSite['announcement_types'];
$pickerDock = $pickerSite['dock_items'];

$ads = ads_load();
$adPositions = ads_positions();
$adModes = ads_modes();
$flash = $_SESSION['settings_flash'] ?? '';
unset($_SESSION['settings_flash']);

// 公告類型使用次數（刪除類型前檢查）
$typeUsage = [];
$announcementTypeMap = [];
foreach ($announcementTypes as $t) {
    $announcementTypeMap[$t['id']] = $t;
}
foreach ($announcements as $a) {
    $typeUsage[$a['type'] ?? 'notice'] = ($typeUsage[$a['type'] ?? 'notice'] ?? 0) + 1;
}

// Dock 動作的中文說明，管理列表摘要用
$dockActionLabels = [
    'home' => '回到全部規則',
    'search' => '聚焦搜尋',
    'link' => '開啟連結',
];

// 快速套用軟件名稱按鈕（只填入欄位，仍需按「儲存設定」才生效）
$presets = site_presets_load();
// 分頁清單（首頁分頁按鈕管理用）
$sections = sections_load();
?>
<!DOCTYPE html>
<html lang="zh-TW" class="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>站點設定 · <?= e($site['site_name']) ?></title>
<link rel="stylesheet" href="assets/style.css?v=13.4">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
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

<div class="edit-wrap">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
    <h1 style="margin:0;font-size:20px;">站點設定</h1>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <span class="section-badge" style="--sec-color:<?= e($section['color']) ?>;">目前分頁：<?= e($section['label']) ?></span>
      <!-- v10.4：分類管理 → 切換分頁下拉（返回上一頁／返回首頁收在選單內）→ 登出固定最右 -->
      <a class="btn-ghost ios-btn" href="category-manage.php?section=<?= e($section['id']) ?>">🏷 分類管理</a>
      <?= section_switch_menu($section) ?>
      <a class="btn-ghost ios-btn" href="logout.php">登出</a>
    </div>
  </div>

  <?php if ($flash !== ''): ?>
    <div class="notice" style="margin-bottom:16px;"><?= e($flash) ?></div>
  <?php endif; ?>

  <!-- v9 分頁管理：新增／改名／刪除／顏色／拖曳排序
       每個列的操作都放在獨立 form，避免和外層「儲存文案」表單互相嵌套 -->
  <form id="section-add-form" method="post" class="preset-aux-form">
    <input type="hidden" name="action" value="add_section">
    <input type="hidden" name="section" value="<?= e($section['id']) ?>">
  </form>
  <?php foreach ($sections as $sectionIndex => $secItem): ?>
    <form id="section-rename-<?= (int)$sectionIndex ?>" method="post" class="preset-aux-form">
      <input type="hidden" name="action" value="rename_section">
      <input type="hidden" name="section_id" value="<?= e($secItem['id']) ?>">
      <input type="hidden" name="section" value="<?= e($section['id']) ?>">
    </form>
    <form id="section-color-<?= (int)$sectionIndex ?>" method="post" class="preset-aux-form">
      <input type="hidden" name="action" value="color_section">
      <input type="hidden" name="section_id" value="<?= e($secItem['id']) ?>">
      <input type="hidden" name="section" value="<?= e($section['id']) ?>">
    </form>
    <form id="section-del-<?= (int)$sectionIndex ?>" method="post" class="preset-aux-form">
      <input type="hidden" name="action" value="delete_section">
      <input type="hidden" name="section_id" value="<?= e($secItem['id']) ?>">
    </form>
  <?php endforeach; ?>

  <div class="edit-card ios-glass">
    <div class="cat-manage-head">
      <label style="display:block;font-size:12px;color:var(--text-muted);">軟件分頁按鈕（首頁給訪客揀的軟件，共 <?= count($sections) ?> 個）</label>
      <span class="cat-order-status" id="section-order-status">拖曳 ⠿ 可調整首頁顯示順序，放開後自動儲存</span>
    </div>

    <div class="section-manage-list" id="section-manage-list">
      <?php foreach ($sections as $sectionIndex => $secItem): ?>
        <div class="cat-manage-row section-manage-row" data-section="<?= e($secItem['id']) ?>">
          <div class="cat-manage-main">
            <span class="drag-handle" title="按住拖曳調整首頁分頁順序" aria-label="拖曳排序">⠿</span>
            <span class="cat-dot" style="background:<?= e($secItem['color']) ?>;width:12px;height:12px;"></span>
            <input class="cat-rename-input" name="section_label" form="section-rename-<?= (int)$sectionIndex ?>" value="<?= e($secItem['label']) ?>" aria-label="分頁名稱" maxlength="40" required>
            <span class="section-slug"><?= e($secItem['id']) ?></span>
            <a class="section-switch section-switch-sm" href="settings.php?section=<?= e($secItem['id']) ?>" title="切換到此分頁編輯站點設定"><span class="switch-icon" aria-hidden="true">⇄</span>切換</a>
            <button type="submit" form="section-rename-<?= (int)$sectionIndex ?>" class="btn-ghost ios-btn">✏️ 重新命名</button>
          </div>
          <div class="cat-color-form">
            <input type="color" name="section_color" form="section-color-<?= (int)$sectionIndex ?>" value="<?= e($secItem['color']) ?>" aria-label="分頁顏色" title="分頁顏色">
            <button type="submit" form="section-color-<?= (int)$sectionIndex ?>" class="btn-ghost ios-btn">🎨 儲存顏色</button>
          </div>
          <button type="submit" form="section-del-<?= (int)$sectionIndex ?>" class="btn-danger ios-btn" onclick="return confirm('確定要刪除分頁「<?= e($secItem['label']) ?>」嗎？\n只會移除首頁按鈕，data/sections_data/ 內的卡片檔案仍會保留。');">🗑 刪除</button>
        </div>
      <?php endforeach; ?>
    </div>

    <form method="post" class="section-add-row" style="margin-top:12px;">
      <input type="hidden" name="action" value="add_section">
      <input type="hidden" name="section" value="<?= e($section['id']) ?>">
      <div class="edit-field" style="flex:1;min-width:180px;margin:0;">
        <label>新增分頁名稱</label>
        <input name="section_label" placeholder="例：Surge、Stash、Karing…" maxlength="40" required>
      </div>
      <div class="edit-field" style="flex:0 0 110px;margin:0;">
        <label>按鈕顏色</label>
        <input type="color" name="section_color" value="#0a84ff" style="height:42px;padding:4px;">
      </div>
      <button type="submit" class="btn-primary ios-btn" style="margin-top:18px;">＋ 新增分頁</button>
    </form>
    <p class="muted" style="font-size:12px;margin:10px 0 0;">分頁資料存於 <code>data/sections.json</code>；每個分頁的卡片、分類、站點設定分別放在 <code>data/sections_data/&lt;分頁&gt;/</code>，互不影響。</p>
  </div>

  <!-- v11.9：首頁分頁選擇畫面設定（存 data/picker.json），只影響「未揀分頁」嘅入口頁；與下面分頁文案完全分開 -->
  <!-- v9.6：首頁分頁選擇畫面（data/picker.json）獨立設定：站名、文案、公告、Dock 都唔跟任何軟件分頁 -->
  <div class="edit-card ios-glass" id="picker-panel">
    <div class="settings-card-head">
      <div>
        <span class="settings-card-title">首頁分頁選擇畫面設定</span>
        <!-- v11.9：此面板＝未揀分頁時嘅入口頁（data/picker.json），改呢度唔會影響任何分頁 -->
        <p class="settings-help">訪客未揀軟件前見到的畫面；站名、公告、Dock 全部獨立儲存於 <code>data/picker.json</code>，改呢度唔會影響任何分頁，反之亦然。</p>
      </div>
    </div>

    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="save_picker_labels">
      <div class="edit-grid">
        <div class="edit-field">
          <label>站點名稱（首頁分頁畫面）</label>
          <input name="site_name" value="<?= e($pickerSite['site_name']) ?>" required>
        </div>
        <div class="edit-field">
          <label>副標題</label>
          <input name="site_subtitle" value="<?= e($pickerSite['site_subtitle']) ?>">
        </div>
        <div class="edit-field">
          <label>頁面標籤（右上 pill）</label>
          <input name="site_tag" value="<?= e($pickerSite['site_tag']) ?>">
        </div>
        <!-- v12.9：入口頁圖案版面與「站點及首頁分頁設定」的站點圖案完全一致（左預覽＋圖示 URL＋上傳圖片）；
             差別只在儲存位置：入口頁存 data/picker-icon.*，由 site-icon.php?pic=1 輸出
             v13.4：預覽改用 picker_icon_url()，手動清空 URL 但仍有上傳檔時，預覽與首頁都會自動顯示該圖 -->
        <div class="edit-field" style="grid-column:1/-1;">
          <label>站點圖案（圖示 URL，或上傳圖片）</label>
          <div class="site-icon-editor">
            <div class="site-icon-preview" aria-hidden="true">
              <?php if ($pickerIconPreview !== ''): ?>
                <img class="brand-logo" src="<?= e($pickerIconPreview) ?>" alt="" onerror="this.outerHTML='&lt;div class=&quot;card-icon-fallback&quot;&gt;🛡️&lt;/div&gt;'">
              <?php else: ?>
                <div class="card-icon-fallback">🛡️</div>
              <?php endif; ?>
            </div>
            <div class="site-icon-fields">
              <input name="site_icon" value="<?= e($pickerSite['site_icon']) ?>" placeholder="https://example.com/logo.png，或留空使用預設盾牌">
              <div class="site-icon-upload-row">
                <input type="file" name="picker_icon_file" accept="image/png,image/jpeg,image/webp,image/gif">
                <span class="muted">上傳 PNG / JPG / WebP / GIF，1 MB 以內；上傳後自動覆蓋舊圖。</span>
              </div>
              <p class="muted" style="font-size:12px;margin:6px 0 0;">上傳圖片會存到 <code>data/picker-icon.*</code>，由 <code>site-icon.php?pic=1</code> 輸出，不直接暴露 data 目錄。清空 URL 後按儲存，會自動沿用已上傳的圖片；要完全回到預設盾牌，請先刪除 <code>data/picker-icon.*</code> 再儲存。</p>
            </div>
          </div>
        </div>
        <div class="edit-field">
          <label>小標籤文字（例：第一步 · 選擇你的軟件）</label>
          <input name="picker_eyebrow" value="<?= e($pickerSite['picker_eyebrow']) ?>" placeholder="第一步 · 選擇你的軟件">
        </div>
        <div class="edit-field">
          <label>小標籤圖示（emoji 或 Font Awesome class）</label>
          <input name="picker_icon" value="<?= e($pickerSite['picker_icon']) ?>" placeholder="🧩 或 fa-solid fa-layer-group">
        </div>
        <div class="edit-field" style="grid-column:1/-1;">
          <label>標題文案（基本 Markdown：<code>#</code> 標題、<code>-</code> 清單、<code>**粗體**</code>、<code>`code`</code>、<code>[文字](網址)</code>）</label>
          <textarea name="picker_md" rows="5" spellcheck="false"><?= e($pickerSite['picker_md']) ?></textarea>
          <div class="md-preview">
            <span class="md-preview-label">預覽</span>
            <div class="picker-md"><?= md_basic_render($pickerSite['picker_md']) ?></div>
          </div>
        </div>
        <div class="edit-field" style="grid-column:1/-1;">
          <label>首頁分頁畫面頁尾說明（支援基本 Markdown）</label>
          <textarea name="footer_note" rows="2" spellcheck="false"><?= e($pickerSite['footer_note']) ?></textarea>
        </div>
      </div>
      <div class="edit-actions"><button type="submit" class="btn-primary ios-btn">💾 儲存首頁分頁畫面設定</button></div>
    </form>

    <!-- 首頁分頁畫面公告（獨立） -->
    <div class="settings-card-head" style="margin-top:18px;">
      <div>
        <span class="settings-card-title">首頁分頁畫面公告</span>
        <p class="settings-help">共 <?= count($pickerAnn) ?> 則，只會出現在分頁選擇畫面；內容支援基本 Markdown（可換行）。</p>
      </div>
    </div>
    <?php if (empty($pickerAnn)): ?><p class="settings-empty">目前沒有公告。</p><?php endif; ?>
    <?php foreach ($pickerAnn as $pi => $pa): ?>
      <details class="ann-edit-item">
        <summary class="ann-summary">
          <span class="ann-order-no"><?= $pi + 1 ?></span>
          <span class="ann-snippet"><?= e(settings_excerpt(($pa['title'] !== '' ? $pa['title'] . ' · ' : '') . $pa['text'])) ?></span>
          <span class="ann-edit-cue">編輯 <span class="fold-chevron">▾</span></span>
        </summary>
        <div class="ann-body">
          <form method="post">
            <input type="hidden" name="action" value="save_picker_ann">
            <input type="hidden" name="index" value="<?= $pi ?>">
            <div class="edit-grid">
              <div class="edit-field">
                <label>公告類型</label>
                <select name="type">
                  <?php foreach ($pickerTypes as $pt): ?>
                    <option value="<?= e($pt['id']) ?>" <?= ($pa['type'] ?? 'notice') === $pt['id'] ? 'selected' : '' ?>><?= e($pt['label']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="edit-field">
                <label>標題（可留空）</label>
                <input name="title" value="<?= e($pa['title']) ?>">
              </div>
            </div>
            <div class="edit-field" style="margin-top:12px;">
              <label>公告內容（可換行，支援基本 Markdown）</label>
              <textarea name="text" rows="3" required><?= e($pa['text']) ?></textarea>
            </div>
            <div class="edit-actions compact-actions"><button type="submit" class="btn-primary ios-btn">💾 儲存此公告</button></div>
          </form>
          <div class="ann-delete-row">
            <form method="post" onsubmit="return confirm('確定刪除此公告？');">
              <input type="hidden" name="action" value="delete_picker_ann">
              <input type="hidden" name="index" value="<?= $pi ?>">
              <button type="submit" class="btn-danger ios-btn">🗑 刪除此公告</button>
            </form>
          </div>
        </div>
      </details>
    <?php endforeach; ?>
    <details class="ann-add-fold">
      <summary><span class="type-add-plus">＋</span>新增首頁分頁畫面公告</summary>
      <div class="ann-body">
        <form method="post">
          <input type="hidden" name="action" value="add_picker_ann">
          <div class="edit-grid">
            <div class="edit-field">
              <label>公告類型</label>
              <select name="type">
                <?php foreach ($pickerTypes as $pt): ?><option value="<?= e($pt['id']) ?>"><?= e($pt['label']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="edit-field">
              <label>標題（可留空）</label>
              <input name="title">
            </div>
          </div>
          <div class="edit-field" style="margin-top:12px;">
            <label>公告內容（可換行，支援基本 Markdown）</label>
            <textarea name="text" rows="3" required></textarea>
          </div>
          <div class="edit-actions compact-actions"><button type="submit" class="btn-primary ios-btn">＋ 新增</button></div>
        </form>
      </div>
    </details>

    <!-- 首頁分頁畫面 Dock（獨立） -->
    <div class="settings-card-head" style="margin-top:18px;">
      <div>
        <span class="settings-card-title">首頁分頁畫面 Dock</span>
        <p class="settings-help">共 <?= count($pickerDock) ?> 個項目，只會出現在分頁選擇畫面底部；圖示可填 emoji 或 Font Awesome class。</p>
      </div>
    </div>
    <?php if (empty($pickerDock)): ?><p class="settings-empty">目前沒有 Dock 項目。</p><?php endif; ?>
    <?php foreach ($pickerDock as $di => $d): ?>
      <details class="dock-edit-item">
        <summary class="dock-summary">
          <span class="ann-order-no"><?= $di + 1 ?></span>
          <span class="dock-summary-icon"><?= site_icon_html((string)$d['icon']) ?></span>
          <span class="dock-summary-label"><?= e($d['label']) ?></span>
          <span class="dock-summary-meta"><?= e($dockActionLabels[$d['action']] ?? $d['action']) ?><?= !empty($d['admin_only']) ? ' · <span class="admin-pill">僅管理員</span>' : '' ?></span>
          <span class="fold-chevron">▾</span>
        </summary>
        <div class="dock-body">
          <form method="post">
            <input type="hidden" name="action" value="save_picker_dock">
            <input type="hidden" name="index" value="<?= $di ?>">
            <div class="edit-grid">
              <div class="edit-field">
                <label>圖示（emoji 或 fa class）</label>
                <input name="icon" value="<?= e($d['icon']) ?>" placeholder="🏠 或 fa-solid fa-house">
              </div>
              <div class="edit-field">
                <label>名稱</label>
                <input name="label" value="<?= e($d['label']) ?>" required>
              </div>
              <div class="edit-field">
                <label>動作</label>
                <select name="dock_action">
                  <option value="home" <?= $d['action'] === 'home' ? 'selected' : '' ?>>回到全部規則</option>
                  <option value="search" <?= $d['action'] === 'search' ? 'selected' : '' ?>>聚焦搜尋</option>
                  <option value="link" <?= $d['action'] === 'link' ? 'selected' : '' ?>>開啟連結</option>
                </select>
              </div>
              <div class="edit-field">
                <label>連結（動作選「開啟連結」時使用）</label>
                <input name="href" value="<?= e($d['href']) ?>" placeholder="index.php?section=shadowrocket">
              </div>
            </div>
            <div class="edit-field" style="margin-top:10px;">
              <label class="checkline"><input type="checkbox" name="admin_only" value="1" <?= !empty($d['admin_only']) ? 'checked' : '' ?>> <span>僅管理員可見</span></label>
            </div>
            <div class="edit-actions compact-actions"><button type="submit" class="btn-primary ios-btn">💾 儲存此項目</button></div>
          </form>
          <div class="ann-delete-row">
            <form method="post" onsubmit="return confirm('確定刪除此 Dock 項目？');">
              <input type="hidden" name="action" value="delete_picker_dock">
              <input type="hidden" name="index" value="<?= $di ?>">
              <button type="submit" class="btn-danger ios-btn">🗑 刪除此項目</button>
            </form>
          </div>
        </div>
      </details>
    <?php endforeach; ?>
    <details class="dock-add-fold">
      <summary><span class="type-add-plus">＋</span>新增首頁分頁畫面 Dock 項目</summary>
      <div class="dock-body">
        <form method="post">
          <input type="hidden" name="action" value="add_picker_dock">
          <div class="edit-grid">
            <div class="edit-field"><label>圖示（emoji 或 fa class）</label><input name="icon" placeholder="🏠 或 fa-solid fa-house"></div>
            <div class="edit-field"><label>名稱</label><input name="label" required></div>
            <div class="edit-field">
              <label>動作</label>
              <select name="dock_action">
                <option value="link">開啟連結</option>
                <option value="home">回到全部規則</option>
                <option value="search">聚焦搜尋</option>
              </select>
            </div>
            <div class="edit-field"><label>連結</label><input name="href" placeholder="index.php?section=shadowrocket"></div>
          </div>
          <div class="edit-field" style="margin-top:10px;">
            <label class="checkline"><input type="checkbox" name="admin_only" value="1"> <span>僅管理員可見</span></label>
          </div>
          <div class="edit-actions compact-actions"><button type="submit" class="btn-primary ios-btn">＋ 新增</button></div>
        </form>
      </details>
  </div>

  <!-- v11.9：分頁站點文案（每個分頁獨立，存 data/sections_data/<分頁>/settings.json），只影響「已揀分頁」之後嘅頁面 -->
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="action" value="save_labels">
    <div class="edit-card ios-glass">
      <label style="display:block;font-size:12px;color:var(--text-muted);margin-bottom:12px;">站點及首頁分頁設定（可用於 Shadowrocket、Surge 等不同軟件，不必侷限單一軟件）</label>
      <!-- v11.9：此面板＝已揀分頁後嘅文案（data/sections_data/<分頁>/settings.json），每個分頁各自一份 -->
      <div class="edit-grid">
        <div class="edit-field" style="grid-column:1/-1;">
          <label>快速套用（只會填入下列欄位，仍需按「儲存設定」才生效）</label>
          <div class="preset-row">
            <?php foreach ($sections as $secItem): ?>
              <span class="preset-chip">
                <button type="button" class="btn-ghost ios-btn preset-btn" data-preset="<?= e($secItem['label']) ?>"><?= e($secItem['label']) ?></button>
              </span>
            <?php endforeach; ?>
            <span class="muted" style="font-size:12px;align-self:center;">按鈕清單在下方「軟件分頁按鈕」管理</span>
          </div>
        </div>

        <div class="edit-field">
          <label>首頁分頁名稱（SITE_NAME）</label>
          <input name="site_name" value="<?= e($site['site_name']) ?>" required>
        </div>
        <div class="edit-field">
          <label>副標題（SITE_SUBTITLE）</label>
          <input name="site_subtitle" value="<?= e($site['site_subtitle']) ?>">
        </div>
        <div class="edit-field">
          <label>頁面標籤（例：Shadowrocket 專屬）</label>
          <input name="site_tag" value="<?= e($site['site_tag']) ?>">
        </div>
        <div class="edit-field">
          <label>瀏覽器標題後綴（例：Shadowrocket 規則倉庫）</label>
          <input name="html_suffix" value="<?= e($site['html_suffix']) ?>">
        </div>
        <div class="edit-field">
          <label>匯入按鈕上的軟件名稱（例：Shadowrocket）</label>
          <input name="install_label" value="<?= e($site['install_label']) ?>">
        </div>
        <div class="edit-field">
          <label>首頁統計卡的倉庫標題（例：Shadowrocket 專屬倉庫）</label>
          <input name="repo_label" value="<?= e($site['repo_label']) ?>">
        </div>

        <div class="edit-field" style="grid-column:1/-1;">
          <label>站點圖案（圖示 URL，或上傳圖片）</label>
          <div class="site-icon-editor">
            <div class="site-icon-preview" aria-hidden="true">
              <?php if (trim((string)$site['site_icon']) !== ''): ?>
                <img class="brand-logo" src="<?= e($site['site_icon']) ?>" alt="" onerror="this.outerHTML='&lt;div class=&quot;card-icon-fallback&quot;&gt;🛡️&lt;/div&gt;'">
              <?php else: ?>
                <div class="card-icon-fallback">🛡️</div>
              <?php endif; ?>
            </div>
            <div class="site-icon-fields">
              <input name="site_icon" value="<?= e($site['site_icon']) ?>" placeholder="https://example.com/logo.png，或留空使用預設盾牌">
              <div class="site-icon-upload-row">
                <input type="file" name="site_icon_file" accept="image/png,image/jpeg,image/webp,image/gif">
                <span class="muted">上傳 PNG / JPG / WebP / GIF，1 MB 以內；上傳後自動覆蓋舊圖。</span>
              </div>
              <p class="muted" style="font-size:12px;margin:6px 0 0;">上傳圖片會存到 <code>data/site-icon.*</code>，由 <code>site-icon.php</code> 輸出，不直接暴露 data 目錄。清空 URL 後按儲存可回到預設盾牌。</p>
            </div>
          </div>
        </div>

        <!-- v11.9：此處原本有「首頁分頁小標籤文字」與「小標籤圖示」兩個欄位，已移除。
             原因：分頁層 settings.json 的 picker_eyebrow / picker_icon 前端冇輸出點（入口選擇頁讀 data/picker.json），
             屬無效欄位；入口頁小標籤請用「首頁分頁選擇畫面設定」面板。 -->

        <!-- v11.9：此處原本有「首頁『選擇你的軟件』文案」欄位，已移除。
             原因：分頁層 settings.json 的 picker_md 前端冇任何輸出點（入口選擇頁讀的是 data/picker.json），
             屬無效欄位；入口頁文案請改用上方「首頁分頁選擇畫面設定」面板。 -->

        <!-- v9.7：頁尾說明文字可自訂（支援基本 Markdown） -->
        <div class="edit-field" style="grid-column:1/-1;">
          <label>頁尾說明文字（支援基本 Markdown，例：規則僅供學習與個人使用；本站採純檔案儲存，無資料庫）</label>
          <textarea name="footer_note" rows="2" spellcheck="false"><?= e($site['footer_note']) ?></textarea>
        </div>

        <!-- v11.4：後台「⇄ 切換分頁」下拉的三條固定連結文字可自訂（返回上一頁的（分頁 id）由系統自動加） -->
        <div class="edit-field" style="grid-column:1/-1;">
          <label>切換分頁下拉：返回上一頁文字（後面會自動加「（分頁 id）」，括號內容由系統產生、不可改）</label>
          <input name="switch_prev_label" value="<?= e($site['switch_prev_label']) ?>" placeholder="← 返回上一頁">
        </div>
        <div class="edit-field">
          <label>切換分頁下拉：返回首頁文字</label>
          <input name="switch_home_label" value="<?= e($site['switch_home_label']) ?>" placeholder="← 返回首頁（選擇分頁）">
        </div>
        <div class="edit-field">
          <label>切換分頁下拉：重新選擇分頁文字</label>
          <input name="switch_repick_label" value="<?= e($site['switch_repick_label']) ?>" placeholder="⇄ 重新選擇分頁…">
        </div>

      </div>
      <p class="muted" style="font-size:12px;margin:10px 0 0;">卡片類型標籤與 MITM 標籤已移到「編輯 卡片」逐張設定，可各自選擇顏色。</p>
      <div class="edit-actions">
        <button type="submit" class="btn-primary ios-btn">💾 儲存設定</button>
      </div>
      <p class="muted" style="font-size:12px;margin:10px 0 0;">文案儲存在 <code>data/settings.json</code>；刪除該檔即可回到 <code>config.php</code> 的預設值。</p>
    </div>
  </form>

  <!-- AdSense／第三方廣告設定（v8） -->
  <form method="post">
    <input type="hidden" name="action" value="save_ads">
    <div class="edit-card ios-glass" id="adsense-manager">
      <div class="settings-card-head">
        <div>
          <span class="settings-card-title">AdSense 廣告設定</span>
          <p class="settings-help">六個廣告位各自獨立開關；每個位置可選四種模式。預設只開啟首頁上方、預覽彈窗、頁尾。</p>
        </div>
        <span class="admin-pill">v8</span>
      </div>

      <div class="edit-grid">
        <div class="edit-field">
          <label>AdSense publisher ID（預設留空，請填自己的）</label>
          <input id="ads-publisher" name="ads[publisher]" value="<?= e($ads['publisher'] ?? '') ?>" placeholder="ca-pub-xxxxxxxxxxxxxxxx">
          <p class="muted" style="font-size:12px;margin:6px 0 0;">格式：<code>ca-pub-</code> 加數字；也可直接貼 <code>pub-</code> 或純數字，儲存時會自動補成 <code>ca-pub-</code>。留空或格式錯誤時不會輸出 AdSense 代碼。<strong>預設不填入任何帳戶，請自行填寫。</strong></p>
        </div>
        <div class="edit-field">
          <label>Auto-ads 自動廣告</label>
          <label class="checkline">
            <input type="checkbox" name="ads[auto_ads]" value="1" <?= !empty($ads['auto_ads']) ? 'checked' : '' ?>>
            <span>啟用 AdSense Auto-ads 頁面級初始化</span>
          </label>
          <p class="muted" style="font-size:12px;margin:8px 0 0;">若使用手動 slot 廣告，建議關閉 Auto-ads，避免廣告密度過高；Auto-ads 仍需在 AdSense 後台啟用。</p>
        </div>
      </div>

      <div class="ads-verify-head">
        <div>
          <span class="ads-verify-title">站點驗證方式（三選一）</span>
          <p class="muted" style="font-size:12px;margin:5px 0 0;">只會套用被勾選的一種驗證方式；每個選項下方可即時預覽。若已啟用廣告位或 Auto-ads，系統仍會載入 adsbygoogle.js 作廣告放送。</p>
        </div>
        <label class="checkline ads-custom-toggle">
          <input id="ads-custom-code" type="checkbox" name="ads[custom_code]" value="1" <?= !empty($ads['custom_code']) ? 'checked' : '' ?>>
          <span>自訂程式碼模式（可手動修改三類內容）</span>
        </label>
      </div>

      <?php $verifyMethod = ads_verify_method(); $customCode = !empty($ads['custom_code']); ?>
      <?php
      $verifyItems = [
        [
          'type' => 'script',
          'num' => '①',
          'title' => 'AdSense 程式碼片段',
          'status' => '輸出到全站 <head>',
          'href' => 'https://support.google.com/adsense/answer/9274634?hl=zh_TW',
          'link' => '進一步瞭解 AdSense 程式碼。',
          'field' => 'custom_script',
          'id' => 'ads-code-script',
          'rows' => 4,
          'placeholder' => '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-XXXXXXXXXXXXXXXX" crossorigin="anonymous"></script>',
          'note' => '勾選此項並儲存後，會把 AdSense script 輸出到全站每個頁面的 <code>&lt;head&gt;</code>。',
        ],
        [
          'type' => 'ads_txt',
          'num' => '②',
          'title' => 'Ads.txt 程式碼片段',
          'status' => '自動建立根目錄 ads.txt',
          'href' => 'https://support.google.com/adsense/answer/7532444?hl=zh_TW',
          'link' => '進一步瞭解如何建立 ads.txt 檔案。',
          'field' => 'custom_ads_txt',
          'id' => 'ads-code-ads-txt',
          'rows' => 3,
          'placeholder' => 'google.com, pub-XXXXXXXXXXXXXXXX, DIRECT, f08c47fec0942fa0',
          'note' => '勾選此項並儲存後，系統會自動在網站根目錄建立／更新 <code>ads.txt</code>，不需要手動上傳；切換到其他驗證方式不會自動刪除已建立的檔案。',
        ],
        [
          'type' => 'meta',
          'num' => '③',
          'title' => '中繼標記',
          'status' => '輸出到全站 <head>',
          'href' => 'https://support.google.com/adsense/answer/12169212#metatag?hl=zh_TW',
          'link' => '進一步瞭解如何使用 HTML <meta> 標記連結網站。',
          'field' => 'custom_meta',
          'id' => 'ads-code-meta',
          'rows' => 2,
          'placeholder' => '<meta name="google-adsense-account" content="ca-pub-XXXXXXXXXXXXXXXX">',
          'note' => '勾選此項並儲存後，會把 <code>google-adsense-account</code> meta 標籤輸出到全站每個頁面的 <code>&lt;head&gt;</code>。',
        ],
      ];
      ?>
      <div class="ads-verify-options">
        <?php foreach ($verifyItems as $item): $isSelected = $verifyMethod === $item['type']; ?>
        <details class="type-fold ads-verify-option <?= $isSelected ? 'is-selected' : '' ?>">
          <summary class="type-summary">
            <span class="ad-position-dot <?= $isSelected ? 'on' : '' ?>"></span>
            <span class="type-summary-text"><?= e($item['num'] . ' ' . $item['title']) ?></span>
            <span class="type-used" data-method-status data-status-label="<?= e($item['status']) ?>"><?= $isSelected ? '已選用' : '未選用' ?> · <?= e($item['status']) ?></span>
            <span class="fold-chevron">▾</span>
          </summary>
          <div class="type-body ads-verify-body">
            <div class="ads-select-row">
              <label class="ads-verify-select">
                <input type="radio" name="ads[verify_method]" value="<?= e($item['type']) ?>" <?= $isSelected ? 'checked' : '' ?> aria-label="使用<?= e($item['title']) ?>驗證">
                <span>使用此驗證方式</span>
              </label>
              <a class="ads-option-help" href="<?= e($item['href']) ?>" target="_blank" rel="noopener noreferrer"><?= e($item['link']) ?></a>
            </div>
            <div class="ads-snippet-head">
              <div class="ads-snippet-head-left">
                <span>預覽 / 可編輯</span>
                <span class="ads-edit-state" data-edit-state="<?= e($item['id']) ?>"><?= $customCode ? '可編輯' : '唯讀預覽' ?></span>
              </div>
              <div class="ads-snippet-actions">
                <button type="button" class="btn-ghost ios-btn btn-mini ads-edit-btn" data-edit-target="<?= e($item['id']) ?>">✏️ 開啟編輯</button>
                <button type="button" class="btn-ghost ios-btn btn-mini" data-copy-target="<?= e($item['id']) ?>">📋 一鍵複製</button>
              </div>
            </div>
            <label class="ads-textarea-label" for="<?= e($item['id']) ?>">文字輸入框</label>
            <textarea class="ads-textarea ads-code-input" id="<?= e($item['id']) ?>" data-preview-type="<?= e($item['type']) ?>" aria-label="<?= e($item['title']) ?>預覽與編輯" name="ads[<?= e($item['field']) ?>]" rows="<?= (int)$item['rows'] ?>" placeholder="<?= e($item['placeholder']) ?>" spellcheck="false" <?= $customCode ? '' : 'readonly' ?>><?= e(ads_verify_code($item['type']) !== '' ? ads_verify_code($item['type']) : ads_verify_template($item['type'])) ?></textarea>
            <p class="ads-snippet-note"><?= $item['note'] ?></p>
          </div>
        </details>
        <?php endforeach; ?>
      </div>

      <div class="ads-policy-note">
        <strong>版面與政策提醒：</strong>左右側欄使用靜態版面跟著頁面滾動，沒有 <code>position:fixed</code> 懸浮；螢幕小於 1200px 自動隱藏。預覽彈窗廣告只在開啟彈窗後載入。每個位置只會初始化一組廣告，AdSense 與第三方 fallback 不會重疊。
      </div>

      <div class="ads-position-list">
        <?php foreach ($adPositions as $id => $def):
          $p = $ads['positions'][$id] ?? ['enabled' => false, 'mode' => 'adsense_single', 'slots' => [], 'fallback' => ''];
          $modeLabel = $adModes[$p['mode']] ?? $adModes['adsense_single'];
        ?>
          <details class="type-fold">
            <summary class="type-summary">
              <span class="ad-position-dot <?= !empty($p['enabled']) ? 'on' : '' ?>"></span>
              <span class="type-summary-text"><?= e($def['label']) ?></span>
              <span class="type-used"><?= !empty($p['enabled']) ? '已啟用' : '已停用' ?> · <?= e($modeLabel) ?></span>
              <span class="fold-chevron">▾</span>
            </summary>
            <div class="type-body">
              <div class="edit-grid">
                <div class="edit-field">
                  <label class="checkline">
                    <input type="checkbox" name="ads[positions][<?= e($id) ?>][enabled]" value="1" <?= !empty($p['enabled']) ? 'checked' : '' ?>>
                    <span>啟用此廣告位置</span>
                  </label>
                </div>
                <div class="edit-field">
                  <label>運作模式</label>
                  <select name="ads[positions][<?= e($id) ?>][mode]">
                    <?php foreach ($adModes as $modeId => $modeName): ?>
                      <option value="<?= e($modeId) ?>" <?= $p['mode'] === $modeId ? 'selected' : '' ?>><?= e($modeName) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="edit-field" style="grid-column:1/-1;">
                  <label>AdSense slot ID（多個 slot 用逗號或換行分隔）</label>
                  <textarea name="ads[positions][<?= e($id) ?>][slots]" rows="2" placeholder="例：1234567890，或每行一個"><?= e(implode("\n", $p['slots'])) ?></textarea>
                  <p class="muted" style="font-size:12px;margin:6px 0 0;">固定模式取第一個；隨機模式每次只選一個 slot，不會在同一位置同時輸出多組廣告。</p>
                </div>
                <div class="edit-field" style="grid-column:1/-1;">
                  <label>第三方 fallback 廣告 HTML（模式③／④ 使用）</label>
                  <textarea name="ads[positions][<?= e($id) ?>][fallback]" rows="4" placeholder="例：&lt;a href=&quot;...&quot;&gt;&lt;img src=&quot;...&quot; alt=&quot;廣告&quot;&gt;&lt;/a&gt;"><?= e($p['fallback']) ?></textarea>
                  <p class="muted" style="font-size:12px;margin:6px 0 0;">只在「AdSense 優先填充，失敗才顯示第三方」或「直接使用第三方」模式使用；建議放靜態圖片／iframe／連結廣告，避免與 AdSense 在同一位置重疊。</p>
                </div>
              </div>
            </div>
          </details>
        <?php endforeach; ?>
      </div>

      <div class="edit-actions">
        <button type="submit" class="btn-primary ios-btn">💾 儲存廣告設定</button>
      </div>
      <p class="muted" style="font-size:12px;margin:10px 0 0;">設定存於 <code>data/ads.json</code>；AdSense 審批與實際填充由 Google 決定，本設定只負責版位與載入邏輯，不保證審批或收益。</p>
    </div>
  </form>

  <!-- 公告類型管理：折疊列表，展開後才編輯，降低版面雜亂 -->
  <div class="edit-card ios-glass" id="ann-type-manager">
    <div class="settings-card-head">
      <div>
        <span class="settings-card-title">公告類型管理</span>
        <span class="settings-help" style="font-size:11.5px;margin-left:8px;">全站統一：新增／修改後，選擇分頁畫面同所有分頁即時同步</span>
        <p class="settings-help">可新增、修改、刪除；自訂類型可用 Font Awesome 圖示與顏色，摺疊後只顯示摘要。</p>
      </div>
      <div class="settings-head-actions">
        <button type="button" class="btn-ghost ios-btn btn-mini" data-fold-all="ann-type-manager">展開全部</button>
        <span class="settings-status"></span>
      </div>
    </div>

    <?php foreach ($announcementTypes as $t):
      $used = $typeUsage[$t['id']] ?? 0;
      $canDelete = count($announcementTypes) > 1 && $used === 0;
      $isFixedDisclaimer = ($t['id'] === 'disclaimer');
    ?>
      <details class="type-fold">
        <summary class="type-summary">
          <span class="type-summary-icon" style="color:<?= e($t['color']) ?>;"><?= site_icon_html((string)$t['icon']) ?: '—' ?></span>
          <span class="type-summary-text"><?= e($t['label']) ?></span>
          <span class="type-used"><?= (int)$used ?> 則使用中</span>
          <span class="fold-chevron">▾</span>
        </summary>
        <div class="type-body">
          <div class="type-preview-row">
            <span class="preview-caption">預覽</span>
            <span class="ann-type-badge type-live-preview" data-type-preview style="--ann-color:<?= e($t['color']) ?>;color:<?= e($t['color']) ?>;background:<?= e(site_color_rgba($t['color'], 0.15)) ?>;border-color:<?= e(site_color_rgba($t['color'], 0.45)) ?>;">
              <span class="ann-type-icon" data-preview-icon><?= site_icon_html((string)$t['icon']) ?: '—' ?></span>
              <span data-preview-label><?= e($t['label']) ?></span>
            </span>
            <span class="color-code" data-preview-color><?= e($t['color']) ?></span>
          </div>
          <form method="post" data-type-form>
            <input type="hidden" name="action" value="save_announcement_type">
            <input type="hidden" name="id" value="<?= e($t['id']) ?>">
            <div class="edit-grid">
              <div class="edit-field">
                <label>類型名稱</label>
                <input name="label" value="<?= e($t['label']) ?>" required>
              </div>
              <div class="edit-field">
                <label>Font Awesome 圖示（例：fa-solid fa-bullhorn；也可填 emoji）</label>
                <input name="icon" value="<?= e($t['icon']) ?>" placeholder="fa-solid fa-bullhorn">
              </div>
              <div class="edit-field">
                <label>顏色</label>
                <?php if ($isFixedDisclaimer): ?>
                  <p class="muted" style="font-size:12px;margin:0 0 6px;">聲明區塊固定使用 <code>#fbbf24</code>，不提供更改顏色。</p>
                  <input type="hidden" name="color" value="#fbbf24">
                <?php else: ?>
                  <div class="color-row">
                    <input type="color" name="color" value="<?= e($t['color']) ?>">
                    <span class="muted" style="font-size:12px;"><?= e($t['color']) ?></span>
                  </div>
                <?php endif; ?>
              </div>
              <div class="edit-field">
                <label>顯示樣式</label>
                <select name="style">
                  <option value="banner" <?= $t['style'] === 'banner' ? 'selected' : '' ?>>提示橫幅</option>
                  <option value="glass" <?= $t['style'] === 'glass' ? 'selected' : '' ?>>玻璃卡片</option>
                </select>
              </div>
            </div>
            <div class="edit-actions compact-actions">
              <button type="submit" class="btn-primary ios-btn">💾 儲存類型</button>
            </div>
          </form>
          <div class="type-delete-row">
            <form method="post" onsubmit="return confirm('確定刪除此公告類型？');">
              <input type="hidden" name="action" value="delete_announcement_type">
              <input type="hidden" name="id" value="<?= e($t['id']) ?>">
              <button type="submit" class="btn-danger ios-btn" <?= $canDelete ? '' : 'disabled' ?> title="<?= $canDelete ? '刪除此類型' : ($used > 0 ? '仍有公告使用中' : '至少保留一種類型') ?>">🗑 刪除此類型</button>
              <?php if ($used > 0): ?><span class="muted" style="font-size:12px;margin-left:8px;">使用中：<?= $used ?> 則</span><?php endif; ?>
            </form>
          </div>
        </div>
      </details>
    <?php endforeach; ?>

    <details class="type-add-fold">
      <summary><span class="type-add-plus">＋</span>新增公告類型</summary>
      <div class="type-body">
        <div class="type-preview-row">
          <span class="preview-caption">預覽</span>
          <span class="ann-type-badge type-live-preview" data-type-preview style="--ann-color:#38bdf8;color:#38bdf8;background:rgba(56,189,248,0.15);border-color:rgba(56,189,248,0.45);">
            <span class="ann-type-icon" data-preview-icon>—</span>
            <span data-preview-label>新類型</span>
          </span>
          <span class="color-code" data-preview-color>#38bdf8</span>
        </div>
        <form method="post" data-type-form>
          <input type="hidden" name="action" value="add_announcement_type">
          <div class="edit-grid">
            <div class="edit-field">
              <label>類型名稱</label>
              <input name="label" value="新類型" placeholder="例：重要通知" required>
            </div>
            <div class="edit-field">
              <label>Font Awesome 圖示（例：fa-solid fa-bullhorn）</label>
              <input name="icon" placeholder="fa-solid fa-bullhorn">
            </div>
            <div class="edit-field">
              <label>顏色</label>
              <input type="color" name="color" value="#38bdf8">
            </div>
            <div class="edit-field">
              <label>顯示樣式</label>
              <select name="style">
                <option value="glass">玻璃卡片</option>
                <option value="banner">提示橫幅</option>
              </select>
            </div>
          </div>
          <div class="edit-actions compact-actions">
            <button type="submit" class="btn-primary ios-btn">＋ 新增類型</button>
          </div>
        </form>
      </div>
    </details>
  </div>

  <!-- 公告管理：每則公告一個折疊卡片，摘要清楚、展開才編輯 -->
  <div class="edit-card ios-glass" id="ann-manage-list">
    <div class="settings-card-head">
      <div>
        <span class="settings-card-title">公告管理</span>
        <p class="settings-help">共 <?= count($announcements) ?> 則。拖曳「⠿」可排序；點摘要展開編輯，長公告會自動壓成摘要。</p>
      </div>
      <div class="settings-head-actions">
        <button type="button" class="btn-ghost ios-btn btn-mini" data-fold-all="ann-manage-list">展開全部</button>
        <span class="settings-status" id="ann-order-status"></span>
      </div>
    </div>

    <?php if (empty($announcements)): ?>
      <p class="settings-empty">目前沒有公告。</p>
    <?php endif; ?>

    <?php foreach ($announcements as $i => $a):
      $aType = $a['type'] ?? 'notice';
      $aTypeDef = $announcementTypeMap[$aType] ?? ['label' => '提示橫幅', 'icon' => '', 'color' => '#fbbf24'];
      $aColor = $aTypeDef['color'] ?? '#fbbf24';
      $aTitle = trim((string)($a['title'] ?? ''));
      $aText = trim((string)($a['text'] ?? ''));
      $aIcon = site_icon_html((string)($aTypeDef['icon'] ?? ''));
      $aSnippet = settings_excerpt(($aTitle !== '' ? $aTitle . ' · ' : '') . $aText);
    ?>
      <details class="ann-edit-item sortable-item" data-index="<?= $i ?>">
        <summary class="ann-summary">
          <span class="ann-drag" title="上下拖曳排序">⠿</span>
          <span class="ann-order-no"><?= $i + 1 ?></span>
          <span class="ann-type-badge" style="--ann-color:<?= e($aColor) ?>;color:<?= e($aColor) ?>;background:<?= e(site_color_rgba($aColor, 0.15)) ?>;border-color:<?= e(site_color_rgba($aColor, 0.45)) ?>;">
            <?php if ($aIcon !== ''): ?><span class="ann-type-icon"><?= $aIcon ?></span><?php endif; ?>
            <span><?= e($aTypeDef['label'] ?? '提示橫幅') ?></span>
          </span>
          <span class="ann-snippet"><?= e($aSnippet) ?></span>
          <span class="ann-edit-cue">編輯 <span class="fold-chevron">▾</span></span>
        </summary>
        <div class="ann-body">
          <form method="post">
            <input type="hidden" name="action" value="save_announcement">
            <input type="hidden" name="index" value="<?= $i ?>">
            <div class="edit-grid">
              <div class="edit-field">
                <label>公告類型</label>
                <select name="type">
                  <?php foreach ($announcementTypes as $t): ?>
                    <option value="<?= e($t['id']) ?>" <?= ($a['type'] ?? 'notice') === $t['id'] ? 'selected' : '' ?>><?= e($t['label']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="edit-field">
                <label>標題（聲明用，可留空）</label>
                <input name="title" value="<?= e($a['title'] ?? '') ?>" placeholder="例：獨立維護聲明：">
              </div>
            </div>
            <div class="edit-field" style="margin-top:12px;">
              <label>公告內容（可換行，支援基本 Markdown）</label>
              <textarea name="text" rows="3" required><?= e($a['text'] ?? '') ?></textarea>
            </div>
            <div class="edit-actions compact-actions">
              <button type="submit" class="btn-primary ios-btn">💾 儲存此公告</button>
            </div>
          </form>
          <div class="ann-delete-row">
            <form method="post" onsubmit="return confirm('確定刪除此公告？此動作無法還原。');">
              <input type="hidden" name="action" value="delete_announcement">
              <input type="hidden" name="index" value="<?= $i ?>">
              <button type="submit" class="btn-danger ios-btn">🗑 刪除此公告</button>
            </form>
          </div>
        </div>
      </details>
    <?php endforeach; ?>

    <details class="ann-add-fold">
      <summary><span class="type-add-plus">＋</span>新增公告</summary>
      <div class="ann-body">
        <form method="post" class="ann-editor">
          <input type="hidden" name="action" value="add_announcement">
          <div class="edit-grid">
            <div class="edit-field">
              <label>公告類型</label>
              <select name="type">
                <?php foreach ($announcementTypes as $t): ?>
                  <option value="<?= e($t['id']) ?>"><?= e($t['label']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="edit-field">
              <label>標題（聲明用，可留空）</label>
              <input name="title" placeholder="例：獨立維護聲明：">
            </div>
          </div>
          <div class="edit-field" style="margin-top:12px;">
            <label>公告內容（可換行，支援基本 Markdown）</label>
            <textarea name="text" rows="3" placeholder="輸入要顯示在首頁的公告內容…" required></textarea>
          </div>
          <div class="edit-actions compact-actions">
            <button type="submit" class="btn-primary ios-btn">＋ 新增公告</button>
          </div>
        </form>
      </div>
    </details>
  </div>

  <!-- 底部 Dock 管理：折疊列表＋拖曳排序 -->
  <div class="edit-card ios-glass" id="dock-manage-list">
    <div class="settings-card-head">
      <div>
        <span class="settings-card-title">底部 Dock 管理</span>
        <p class="settings-help">可新增、修改、刪除 dock-item；圖示可填 emoji 或 Font Awesome class。拖曳「⠿」可排序。</p>
      </div>
      <div class="settings-head-actions">
        <button type="button" class="btn-ghost ios-btn btn-mini" data-fold-all="dock-manage-list">展開全部</button>
        <span class="settings-status" id="dock-order-status"></span>
      </div>
    </div>

    <?php foreach ($dockItems as $i => $d): ?>
      <details class="dock-edit-item sortable-item" data-index="<?= $i ?>">
        <summary class="dock-summary">
          <span class="ann-drag dock-drag" title="上下拖曳排序">⠿</span>
          <span class="dock-order-no"><?= $i + 1 ?></span>
          <span class="dock-summary-icon"><?= site_icon_html((string)$d['icon']) ?: '—' ?></span>
          <span class="dock-summary-label"><?= e($d['label']) ?></span>
          <span class="dock-summary-meta"><?= e($dockActionLabels[$d['action']] ?? $d['action']) ?><?= !empty($d['admin_only']) ? ' · <span class="admin-pill">僅管理員</span>' : '' ?></span>
          <span class="fold-chevron">▾</span>
        </summary>
        <div class="dock-body">
          <form method="post">
            <input type="hidden" name="action" value="save_dock_item">
            <input type="hidden" name="index" value="<?= $i ?>">
            <div class="edit-grid">
              <div class="edit-field">
                <label>圖示</label>
                <input name="icon" value="<?= e($d['icon']) ?>" placeholder="🏠 或 fa-solid fa-house">
              </div>
              <div class="edit-field">
                <label>名稱</label>
                <input name="label" value="<?= e($d['label']) ?>" required>
              </div>
              <div class="edit-field">
                <label>動作</label>
                <select name="dock_action">
                  <option value="home" <?= $d['action'] === 'home' ? 'selected' : '' ?>>回到全部規則</option>
                  <option value="search" <?= $d['action'] === 'search' ? 'selected' : '' ?>>聚焦搜尋框</option>
                  <option value="link" <?= $d['action'] === 'link' ? 'selected' : '' ?>>開啟連結</option>
                </select>
              </div>
              <div class="edit-field">
                <label>連結網址（動作選「開啟連結」時使用）</label>
                <input name="href" value="<?= e($d['href']) ?>" placeholder="例：edit.php?id=new-rule">
              </div>
            </div>
            <label class="cat-check" style="margin-top:10px;">
              <input type="checkbox" name="admin_only" value="1" <?= !empty($d['admin_only']) ? 'checked' : '' ?>>
              <span>僅管理員登入後顯示</span>
            </label>
            <div class="edit-actions compact-actions">
              <button type="submit" class="btn-primary ios-btn">💾 儲存此項目</button>
            </div>
          </form>
          <div class="ann-delete-row">
            <form method="post" onsubmit="return confirm('確定刪除此 Dock 項目？');">
              <input type="hidden" name="action" value="delete_dock_item">
              <input type="hidden" name="index" value="<?= $i ?>">
              <button type="submit" class="btn-danger ios-btn">🗑 刪除此項目</button>
            </form>
          </div>
        </div>
      </details>
    <?php endforeach; ?>

    <details class="dock-add-fold">
      <summary><span class="type-add-plus">＋</span>新增 Dock 項目</summary>
      <div class="dock-body">
        <form method="post" class="dock-editor">
          <input type="hidden" name="action" value="add_dock_item">
          <div class="edit-grid">
            <div class="edit-field">
              <label>圖示</label>
              <input name="icon" placeholder="⭐ 或 fa-solid fa-star">
            </div>
            <div class="edit-field">
              <label>名稱</label>
              <input name="label" placeholder="例：關於本站" required>
            </div>
            <div class="edit-field">
              <label>動作</label>
              <select name="dock_action">
                <option value="link">開啟連結</option>
                <option value="home">回到全部規則</option>
                <option value="search">聚焦搜尋框</option>
              </select>
            </div>
            <div class="edit-field">
              <label>連結網址</label>
              <input name="href" placeholder="例：https://github.com/使用者/倉庫">
            </div>
          </div>
          <label class="cat-check" style="margin-top:10px;">
            <input type="checkbox" name="admin_only" value="1">
            <span>僅管理員登入後顯示</span>
          </label>
          <div class="edit-actions compact-actions">
            <button type="submit" class="btn-primary ios-btn">＋ 新增 Dock 項目</button>
          </div>
        </form>
      </div>
    </details>
  </div>
</div>

<script src="assets/ui-common.js"></script>
<!--
該專案由 TManOxO 及 AI 建立而成
作者 Github: @TManOxO
專案倉庫：TManOxO/Omni‑AIO‑Hub
本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
-->

<script>
// 快速套用軟件名稱：只填入欄位，不會直接儲存
const SITE_PRESETS = {
  'Shadowrocket': { site_tag: 'Shadowrocket 專屬', install_label: 'Shadowrocket', repo_label: 'Shadowrocket 專屬倉庫', html_suffix: 'Shadowrocket 規則倉庫' },
  'Surge': { site_tag: 'Surge 專屬', install_label: 'Surge', repo_label: 'Surge 專屬倉庫', html_suffix: 'Surge 規則倉庫' },
  'Stash': { site_tag: 'Stash 專屬', install_label: 'Stash', repo_label: 'Stash 專屬倉庫', html_suffix: 'Stash 規則倉庫' },
  'Quantumult X': { site_tag: 'Quantumult X 專屬', install_label: 'Quantumult X', repo_label: 'Quantumult X 專屬倉庫', html_suffix: 'Quantumult X 規則倉庫' },
  'Karing': { site_tag: 'Karing 專屬', install_label: 'Karing', repo_label: 'Karing 專屬倉庫', html_suffix: 'Karing 規則倉庫' },
  'v2Box': { site_tag: 'v2Box 專屬', install_label: 'v2Box', repo_label: 'v2Box 專屬倉庫', html_suffix: 'v2Box 規則倉庫' },
  'Hiddify': { site_tag: 'Hiddify 專屬', install_label: 'Hiddify', repo_label: 'Hiddify 專屬倉庫', html_suffix: 'Hiddify 規則倉庫' },
  'Clash Mi': { site_tag: 'Clash Mi 專屬', install_label: 'Clash Mi', repo_label: 'Clash Mi 專屬倉庫', html_suffix: 'Clash Mi 規則倉庫' }
};

document.querySelectorAll('[data-preset]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    const presetName = btn.dataset.preset || '';
    // 自訂新增的軟件名稱沒有固定對照表，依名稱自動產生常用文案
    const preset = SITE_PRESETS[presetName] || {
      site_tag: presetName + ' 專屬',
      install_label: presetName,
      repo_label: presetName + ' 專屬倉庫',
      html_suffix: presetName + ' 規則倉庫'
    };
    Object.keys(preset).forEach(function (name) {
      const field = document.querySelector('input[name="' + name + '"]');
      if (field) field.value = preset[name];
    });
  });
});

// 折疊卡片「展開全部／收起全部」：一次處理該卡片內所有 details
document.querySelectorAll('[data-fold-all]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    const card = document.getElementById(btn.dataset.foldAll);
    if (!card) return;
    const details = Array.from(card.querySelectorAll('details'));
    if (!details.length) return;
    const opening = details.some(d => !d.open);
    details.forEach(d => { d.open = opening; });
    btn.textContent = opening ? '收起全部' : '展開全部';
  });
});

// 公告類型即時預覽：名稱、圖示、顏色、底色與邊框同步更新
(function () {
  function colorWithAlpha(hex, alpha) {
    if (!hex || !/^#[0-9a-fA-F]{6}$/.test(hex)) return 'transparent';
    const r = parseInt(hex.slice(1, 3), 16);
    const g = parseInt(hex.slice(3, 5), 16);
    const b = parseInt(hex.slice(5, 7), 16);
    return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
  }

  function setPreviewIcon(el, raw) {
    if (!el) return;
    const value = (raw || '').trim();
    el.textContent = '';
    if (!value) {
      el.textContent = '—';
      return;
    }
    if (/^fa-(solid|regular|brands)(\s+fa-[a-z0-9-]+)+$/i.test(value) || /^fa-[a-z0-9-]+$/i.test(value)) {
      const i = document.createElement('i');
      i.className = value.indexOf('fa-solid') === 0 || value.indexOf('fa-regular') === 0 || value.indexOf('fa-brands') === 0
        ? value
        : 'fa-solid ' + value;
      i.setAttribute('aria-hidden', 'true');
      el.appendChild(i);
      return;
    }
    el.textContent = value;
  }

  document.querySelectorAll('form[data-type-form]').forEach(function (form) {
    const scope = form.closest('details') || form.parentElement;
    const label = form.querySelector('input[name="label"]');
    const icon = form.querySelector('input[name="icon"]');
    const color = form.querySelector('input[name="color"]');
    const preview = scope && scope.querySelector('[data-type-preview]');
    const iconNode = scope && scope.querySelector('[data-preview-icon]');
    const labelNode = scope && scope.querySelector('[data-preview-label]');
    const codeNode = scope && scope.querySelector('[data-preview-color]');
    if (!label || !color || !preview) return;

    function paint() {
      const hex = color.value;
      const text = label.value.trim() || '未命名類型';
      preview.style.color = hex;
      preview.style.background = colorWithAlpha(hex, 0.15);
      preview.style.borderColor = colorWithAlpha(hex, 0.45);
      if (labelNode) labelNode.textContent = text;
      if (codeNode) codeNode.textContent = hex.toUpperCase();
      if (icon) setPreviewIcon(iconNode, icon.value);
    }

    label.addEventListener('input', paint);
    icon && icon.addEventListener('input', paint);
    color.addEventListener('input', paint);
    paint();
  });
})();

// 公告／Dock 共用拖曳排序：document-level pointer 監聽，拖出把手仍可追蹤
function setupSortable(listId, statusId, handleSelector, action) {
  const list = document.getElementById(listId);
  if (!list) return;
  const status = document.getElementById(statusId);
  let dragging = null;
  let pointerId = null;
  let startY = 0;
  let moved = false;

  function rows() {
    return Array.from(list.querySelectorAll('.sortable-item[data-index]'));
  }

  function saveOrder() {
    const order = rows().map(el => el.dataset.index);
    if (status) status.textContent = '儲存排序中…';
    fetch('settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: new URLSearchParams({ action: action, order: JSON.stringify(order) })
    }).then(r => r.json()).then(res => {
      if (res && res.ok) {
        // v9.8：直接更新 data-index，唔再重新整理頁面（公告／Dock 展開狀態都保留）
        rows().forEach((el, i) => { el.dataset.index = String(i); });
        if (status) status.textContent = '已保存';
        if (window.srhToast) window.srhToast('已保存');
      } else {
        if (status) status.textContent = '排序儲存失敗';
        if (window.srhToast) window.srhToast('儲存失敗', false);
      }
    }).catch(() => {
      if (status) status.textContent = '排序儲存失敗，請重新整理後再試';
      if (window.srhToast) window.srhToast('儲存失敗', false);
    });
  }

  function finishDrag() {
    if (!dragging) return;
    const item = dragging;
    dragging = null;
    pointerId = null;
    item.classList.remove('dragging');
    if (status) status.textContent = '';
    if (moved) saveOrder();
  }

  document.addEventListener('pointermove', function (e) {
    if (!dragging || pointerId === null || e.pointerId !== undefined && e.pointerId !== pointerId) return;
    e.preventDefault();
    if (Math.abs(e.clientY - startY) > 4) moved = true;
    const y = e.clientY;
    const others = rows().filter(r => r !== dragging);
    let target = null;
    for (const row of others) {
      const rect = row.getBoundingClientRect();
      if (y >= rect.top && y <= rect.bottom) { target = row; break; }
    }
    if (target) {
      const rect = target.getBoundingClientRect();
      const insertAfter = y > rect.top + rect.height / 2;
      list.insertBefore(dragging, insertAfter ? target.nextSibling : target);
    } else if (others.length) {
      const first = others[0].getBoundingClientRect();
      const last = others[others.length - 1].getBoundingClientRect();
      if (y < first.top) list.insertBefore(dragging, others[0]);
      else if (y > last.bottom) list.insertBefore(dragging, others[others.length - 1].nextSibling);
    }

    // 靠近視窗上下緣時自動捲動，長列表也能拖到位置
    try {
      if (y < 70) window.scrollBy(0, -10);
      else if (y > window.innerHeight - 70) window.scrollBy(0, 10);
    } catch (err) { /* 少數嵌入式預覽不支援 scrollBy，不影響排序 */ }
  });

  document.addEventListener('pointerup', finishDrag);
  document.addEventListener('pointercancel', finishDrag);

  list.querySelectorAll(handleSelector).forEach(handle => {
    handle.addEventListener('pointerdown', function (e) {
      if (e.button !== undefined && e.button !== 0) return;
      const item = handle.closest('.sortable-item[data-index]');
      if (!item) return;
      e.preventDefault();
      dragging = item;
      pointerId = e.pointerId;
      startY = e.clientY;
      moved = false;
      item.classList.add('dragging');
      if (status) status.textContent = '拖曳中…';
    });

    // 拖曳把手只負責排序；點一下不要展開／收起卡片
    handle.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
    });
  });
}

setupSortable('ann-manage-list', 'ann-order-status', '.ann-drag', 'reorder_announcements');
setupSortable('dock-manage-list', 'dock-order-status', '.dock-drag', 'reorder_dock_items');

// AdSense 設定：publisher ID 一改，三個驗證片段即時更新；自訂模式可手動編輯
(function () {
  const input = document.getElementById('ads-publisher') || document.querySelector('input[name="ads[publisher]"]');
  const custom = document.getElementById('ads-custom-code') || document.querySelector('input[name="ads[custom_code]"]');
  const scriptEl = document.getElementById('ads-code-script');
  const txtEl = document.getElementById('ads-code-ads-txt');
  const metaEl = document.getElementById('ads-code-meta');
  if (!input || !custom || !scriptEl || !txtEl || !metaEl) return;

  const previewEls = [scriptEl, txtEl, metaEl];

  function normalizedPublisher() {
    let v = (input.value || '').trim();
    if (/^pub-/i.test(v)) v = 'ca-' + v;
    else if (/^[0-9]+$/.test(v)) v = 'ca-pub-' + v;
    // 留空時不回傳假 ID，避免一打開就看起來像已填入預設帳戶
    return v;
  }

  // 讓預覽框依內容自動長高，避免 script 較長時只看到被截斷的兩三行
  function autoGrow(el) {
    if (!el) return;
    const minH = 96;
    el.style.height = 'auto';
    const nextH = Math.max(minH, Math.min(el.scrollHeight + 2, 420));
    el.style.height = nextH + 'px';
  }

  function updatePreviews() {
    if (custom.checked) return; // 自訂模式保留管理員手動內容
    const client = normalizedPublisher();
    // 尚未填寫或格式未完整時，三個預覽框保持空白，只顯示 placeholder
    if (!/^ca-pub-[0-9]{8,20}$/i.test(client)) {
      previewEls.forEach(function (el) { el.value = ''; autoGrow(el); });
      return;
    }
    const pub = client.replace(/^ca-pub-/i, '').replace(/^pub-/i, '');
    scriptEl.value = '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' + client + '"\n     crossorigin="anonymous"><\/script>';
    txtEl.value = 'google.com, pub-' + pub + ', DIRECT, f08c47fec0942fa0';
    metaEl.value = '<meta name="google-adsense-account" content="' + client + '">';
    previewEls.forEach(autoGrow);
  }

  // 三個文字框共用「自訂程式碼模式」總開關；每段仍可用按鈕單獨鎖定／解鎖。
  function clearLocks() {
    previewEls.forEach(function (el) { delete el.dataset.locked; });
  }

  function isLocked(el) {
    return !!(el && el.dataset && el.dataset.locked === '1');
  }

  function syncEditable() {
    const globalEditable = !!custom.checked;
    previewEls.forEach(function (el) {
      const locked = isLocked(el);
      const editable = globalEditable && !locked;
      el.readOnly = !editable;
      if (editable) el.removeAttribute('readonly');
      else el.setAttribute('readonly', 'readonly');
      el.setAttribute('aria-readonly', editable ? 'false' : 'true');
      const stateEl = document.querySelector('[data-edit-state="' + el.id + '"]');
      if (stateEl) {
        stateEl.textContent = !globalEditable ? '唯讀預覽' : (locked ? '已鎖定' : '可編輯');
        stateEl.classList.toggle('is-editable', editable);
        stateEl.classList.toggle('is-locked', globalEditable && locked);
      }
    });
    document.querySelectorAll('.ads-edit-btn').forEach(function (btn) {
      const target = document.getElementById(btn.getAttribute('data-edit-target'));
      const locked = isLocked(target);
      if (!globalEditable) btn.textContent = '✏️ 開啟編輯';
      else if (locked) btn.textContent = '✏️ 編輯此段';
      else btn.textContent = '🔒 完成編輯';
      btn.setAttribute('aria-pressed', globalEditable && !locked ? 'true' : 'false');
      btn.setAttribute('title', !globalEditable ? '啟用自訂模式並編輯' : (locked ? '解鎖這段文字框' : '鎖定這段文字框'));
    });
  }

  function syncSelected() {
    document.querySelectorAll('.ads-verify-option').forEach(function (opt) {
      const radio = opt.querySelector('input[type="radio"]');
      const checked = !!(radio && radio.checked);
      opt.classList.toggle('is-selected', checked);
      const dot = opt.querySelector('.ad-position-dot');
      if (dot) dot.classList.toggle('on', checked);
      const statusEl = opt.querySelector('[data-method-status]');
      if (statusEl) {
        const label = statusEl.getAttribute('data-status-label') || '';
        statusEl.textContent = (checked ? '已選用' : '未選用') + ' · ' + label;
      }
    });
  }

  input.addEventListener('input', updatePreviews);
  previewEls.forEach(function (el) {
    el.addEventListener('input', function () { autoGrow(el); });
  });
  custom.addEventListener('change', function () {
    clearLocks();
    syncEditable();
    previewEls.forEach(autoGrow);
    if (!custom.checked) updatePreviews();
  });
  document.querySelectorAll('input[name="ads[verify_method]"]').forEach(function (radio) {
    radio.addEventListener('change', syncSelected);
  });

  // 每段獨立「編輯此段」：未開啟自訂模式時先啟用；已開啟時只切換該段文字框的鎖定狀態。
  document.querySelectorAll('.ads-edit-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const target = document.getElementById(btn.getAttribute('data-edit-target'));
      if (!target) return;
      if (!custom.checked) {
        custom.checked = true;
        clearLocks();
        syncEditable();
        target.focus();
        try { target.setSelectionRange(0, 0); } catch (err) { /* 某些瀏覽器不支援，忽略 */ }
        return;
      }
      if (isLocked(target)) delete target.dataset.locked;
      else target.dataset.locked = '1';
      syncEditable();
      if (!isLocked(target)) {
        target.focus();
        try { target.setSelectionRange(0, 0); } catch (err) { /* 某些瀏覽器不支援，忽略 */ }
      }
    });
  });

  syncEditable();
  syncSelected();
  if (!custom.checked) updatePreviews();
  previewEls.forEach(autoGrow);

  async function copyPreview(text, btn) {
    const label = btn.textContent;
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
      } else {
        const helper = document.createElement('textarea');
        helper.value = text;
        helper.style.position = 'fixed';
        helper.style.opacity = '0';
        document.body.appendChild(helper);
        helper.select();
        document.execCommand('copy');
        helper.remove();
      }
      btn.textContent = '✅ 已複製';
      setTimeout(function () { btn.textContent = label; }, 1800);
    } catch (err) {
      btn.textContent = '複製失敗';
      setTimeout(function () { btn.textContent = label; }, 1800);
    }
  }

  document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const target = document.getElementById(btn.getAttribute('data-copy-target'));
      if (!target) return;
      copyPreview(target.value !== undefined ? target.value : target.textContent, btn);
    });
  });
})();

/* v9 分頁按鈕拖曳排序：與分類管理同一套 Pointer Events 寫法，滑鼠／觸控皆可用 */
(function () {
  const list = document.getElementById('section-manage-list');
  if (!list) return;
  const status = document.getElementById('section-order-status');
  let dragging = null;

  function saveOrder() {
    const order = Array.from(list.querySelectorAll('.section-manage-row')).map(r => r.dataset.section);
    if (status) status.textContent = '儲存排序中…';
    fetch('settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: new URLSearchParams({ action: 'reorder_sections', order: JSON.stringify(order) })
    }).then(r => r.json()).then(res => {
      if (status) status.textContent = (res && res.ok) ? '分頁順序已儲存' : '排序儲存失敗';
      if (window.srhToast) window.srhToast((res && res.ok) ? '已保存' : '儲存失敗', !!(res && res.ok));
    }).catch(() => {
      if (status) status.textContent = '排序儲存失敗，請重新整理後再試';
      if (window.srhToast) window.srhToast('儲存失敗', false);
    });
  }

  function endDrag() {
    if (!dragging) return;
    dragging.classList.remove('dragging');
    dragging = null;
    saveOrder();
  }

  list.querySelectorAll('.drag-handle').forEach(handle => {
    handle.addEventListener('pointerdown', e => {
      if (e.button !== undefined && e.button !== 0) return;
      dragging = handle.closest('.section-manage-row');
      if (!dragging) return;
      e.preventDefault();
      dragging.classList.add('dragging');
      try { handle.setPointerCapture(e.pointerId); } catch (err) {}
      if (status) status.textContent = '拖曳中…';
    });

    handle.addEventListener('pointermove', e => {
      if (!dragging) return;
      e.preventDefault();
      const y = e.clientY;
      const rows = Array.from(list.querySelectorAll('.section-manage-row')).filter(r => r !== dragging);

      let target = null;
      for (const row of rows) {
        const rect = row.getBoundingClientRect();
        if (y >= rect.top && y <= rect.bottom) { target = row; break; }
      }
      if (target) {
        const rect = target.getBoundingClientRect();
        const insertAfter = y > rect.top + rect.height / 2;
        list.insertBefore(dragging, insertAfter ? target.nextSibling : target);
      } else if (rows.length) {
        const first = rows[0].getBoundingClientRect();
        const last = rows[rows.length - 1].getBoundingClientRect();
        if (y < first.top) list.insertBefore(dragging, rows[0]);
        else if (y > last.bottom) list.insertBefore(dragging, rows[rows.length - 1].nextSibling);
      }
    });

    handle.addEventListener('pointerup', endDrag);
    handle.addEventListener('pointercancel', endDrag);
  });

  window.addEventListener('pointerup', endDrag);
})();

/* v9：所有 POST 表單自動帶上目前分頁 id，避免同時開兩個分頁時寫錯資料
   （沒有 JS 時仍會用 Session 內的分頁，功能不受影響） */
(function () {
  var sectionId = <?= json_encode($section['id'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  document.querySelectorAll('form[method="post"]').forEach(function (form) {
    if (form.querySelector('input[name="section"]')) return;
    var hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = 'section';
    hidden.value = sectionId;
    form.appendChild(hidden);
  });
})();
</script>
</body>
</html>
