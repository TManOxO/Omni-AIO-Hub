<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// category-manage.php — 分類新增／刪除／重新命名／拖曳排序（需登入，無資料庫，存 data/categories.json）
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/wiki-file.php';
require __DIR__ . '/lib/site-settings.php';
require __DIR__ . '/lib/ads.php';
require_once __DIR__ . '/lib/sections.php';
auth_require_login();

// v9：分類只屬於「目前分頁」，切換分頁等同切換另一套分類
// 若表單／AJAX 帶了分頁 id，先切換再處理，避免寫錯分頁
if (isset($_POST['section'])) {
    $postedSection = section_valid_id($_POST['section']);
    if ($postedSection !== '') section_set_active($postedSection);
}
$section = section_admin_active();
$site = site_settings_load();
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 拖曳排序：AJAX 提交 JSON 陣列，回傳 JSON（不重新整理頁面）
    if ($action === 'reorder') {
        $order = json_decode((string)($_POST['order'] ?? '[]'), true);
        if (!is_array($order)) {
            $order = $_POST['order'] ?? [];   // 兼容 order[] 陣列表單
            if (!is_array($order)) $order = [];
        }
        wiki_reorder_categories($order);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'categories' => wiki_load_categories()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $name = trim((string)($_POST['category'] ?? ''));

    if ($action === 'add' && $name !== '') {
        wiki_add_category($name);
        $color = trim((string)($_POST['color'] ?? ''));
        if ($color !== '') wiki_category_color_set($name, $color);
        $flash = '已新增分類：' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    } elseif ($action === 'color' && $name !== '') {
        $color = trim((string)($_POST['color'] ?? ''));
        if (wiki_category_color_set($name, $color)) {
            $flash = '已更新分類顏色：' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ' ' . htmlspecialchars($color, ENT_QUOTES, 'UTF-8');
        } else {
            $flash = '顏色格式不正確，請使用 #RRGGBB。';
        }
    } elseif ($action === 'delete' && $name !== '') {
        wiki_remove_category($name);
        wiki_category_color_delete($name);
        $flash = '已刪除分類：' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '（已歸類的規則不受影響）';
    } elseif ($action === 'rename') {
        // 重新命名：同步更新分類清單與所有已歸類規則的 @category
        $res = wiki_rename_category(
            trim((string)($_POST['old'] ?? '')),
            trim((string)($_POST['new'] ?? ''))
        );
        $flash = htmlspecialchars($res['message'], ENT_QUOTES, 'UTF-8');
    }
}

$categories = wiki_load_categories();
$categoryColors = wiki_category_colors_load();

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="zh-TW" class="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>分類管理 · <?= e($site['site_name']) ?></title>
<link rel="stylesheet" href="assets/style.css?v=13.4">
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
    <h1 style="margin:0;font-size:20px;">分類管理</h1>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <span class="section-badge" style="--sec-color:<?= e($section['color']) ?>;">目前分頁：<?= e($section['label']) ?></span>
      <!-- v10.4：切換分頁下拉排在登出前面（返回連結收在選單內）；登出固定最右 -->
      <a class="btn-ghost ios-btn" href="settings.php?section=<?= e($section['id']) ?>">⚙ 站點設定</a>
      <?= section_switch_menu($section) ?>
      <a class="btn-ghost ios-btn" href="logout.php">登出</a>
    </div>
  </div>

  <?php if ($flash !== ''): ?>
    <div class="notice" style="margin-bottom:16px;"><?= $flash ?></div>
  <?php endif; ?>

  <div class="edit-card ios-glass">
    <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
      <input type="hidden" name="action" value="add">
      <div class="edit-field" style="flex:1;min-width:200px;margin:0;">
        <label>新分類名稱</label>
        <input name="category" placeholder="例：遊戲規則、隱私防護…" required>
      </div>
      <div class="edit-field" style="flex:0 0 120px;margin:0;">
        <label>分類顏色</label>
        <input type="color" name="color" value="#0a84ff" style="height:42px;padding:4px;">
      </div>
      <button type="submit" class="btn-primary ios-btn" style="margin-top:18px;">＋ 新增分類</button>
    </form>
  </div>

  <div class="edit-card ios-glass">
    <div class="cat-manage-head">
      <label style="display:block;font-size:12px;color:var(--text-muted);">「<?= e($section['label']) ?>」分頁的分類（共 <?= count($categories) ?> 項）</label>
      <span class="cat-order-status" id="cat-order-status">拖曳 ⠿ 可調整順序，放開後自動儲存</span>
    </div>
    <div class="cat-manage-list" id="cat-manage-list">
      <?php if (empty($categories)): ?>
        <p class="muted">尚無分類。</p>
      <?php endif; ?>
      <?php foreach ($categories as $c): ?>
        <div class="cat-manage-row" data-cat="<?= e($c) ?>">
          <div class="cat-manage-main">
            <span class="drag-handle" title="按住拖曳調整順序" aria-label="拖曳排序">⠿</span>
            <form method="post" class="cat-rename-form" onsubmit="return confirmRename(this);">
              <input type="hidden" name="action" value="rename">
              <input type="hidden" name="old" value="<?= e($c) ?>">
              <input class="cat-rename-input" name="new" value="<?= e($c) ?>" aria-label="分類名稱" required>
              <button type="submit" class="btn-ghost ios-btn">✏️ 重新命名</button>
            </form>
          </div>
          <form method="post" class="cat-color-form">
            <input type="hidden" name="action" value="color">
            <input type="hidden" name="category" value="<?= e($c) ?>">
            <input type="color" name="color" value="<?= e($categoryColors[$c] ?? '#0a84ff') ?>" aria-label="分類顏色" title="分類顏色">
            <button type="submit" class="btn-ghost ios-btn">🎨 儲存顏色</button>
          </form>
          <form method="post" onsubmit="return confirm('確定要刪除分類「<?= e($c) ?>」嗎？\n（已歸類於此分類的規則不會被刪除）');">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="category" value="<?= e($c) ?>">
            <button type="submit" class="btn-danger ios-btn">🗑 刪除</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script src="assets/ui-common.js"></script>
<script>
// 重新命名前確認：比對輸入值並提示將同步更新已歸類規則
function confirmRename(form) {
  const oldName = form.querySelector('input[name="old"]').value;
  const newName = (form.querySelector('input[name="new"]').value || '').trim();
  if (!newName) { alert('請輸入新的分類名稱。'); return false; }
  if (newName === oldName) { alert('新名稱與原名相同，無需變更。'); return false; }
  return confirm('確定將分類「' + oldName + '」更名為「' + newName + '」？\n已歸類於此分類的規則會同步更新分類名稱。');
}

// 拖曳排序：以 Pointer Events 實作，滑鼠與觸控皆可用；放開後自動 AJAX 儲存順序
(function () {
  const list = document.getElementById('cat-manage-list');
  if (!list) return;
  const status = document.getElementById('cat-order-status');
  let dragging = null;

  function saveOrder() {
    const order = Array.from(list.querySelectorAll('.cat-manage-row')).map(r => r.dataset.cat);
    if (status) status.textContent = '儲存排序中…';
    fetch('category-manage.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: new URLSearchParams({ action: 'reorder', section: <?= json_encode($section['id'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>, order: JSON.stringify(order) })
    }).then(r => r.json()).then(res => {
      if (status) status.textContent = (res && res.ok) ? '排序已儲存' : '排序儲存失敗';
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
      dragging = handle.closest('.cat-manage-row');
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
      const rows = Array.from(list.querySelectorAll('.cat-manage-row')).filter(r => r !== dragging);

      // 找目前指標所在的列，依上下半部決定插在其前或後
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
        // 拖到清單最上方或最下方時，移到兩端
        const first = rows[0].getBoundingClientRect();
        const last = rows[rows.length - 1].getBoundingClientRect();
        if (y < first.top) list.insertBefore(dragging, rows[0]);
        else if (y > last.bottom) list.insertBefore(dragging, rows[rows.length - 1].nextSibling);
      }
    });

    handle.addEventListener('pointerup', endDrag);
    handle.addEventListener('pointercancel', endDrag);
  });

  // 保險：若 pointer capture 失效，放開時仍能收尾並儲存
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
