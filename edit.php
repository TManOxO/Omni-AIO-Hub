<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// edit.php — 編輯／新增規則（需登入）；含刪除規則按鈕
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/wiki-file.php';
require __DIR__ . '/lib/site-settings.php';
require __DIR__ . '/lib/ads.php';
require_once __DIR__ . '/lib/sections.php';
auth_require_login();

// v9：編輯卡片只作用於「目前分頁」，不會影響其他分頁的內容
$section = section_admin_active();
$site = site_settings_load();
$categories = wiki_load_categories();

$pageId = $_GET['id'] ?? ($_POST['pageid'] ?? 'new-rule');
$pageId = wiki_sanitize_id($pageId);
$raw = wiki_read_raw($pageId);
$exists = file_exists(wiki_page_path($pageId));
$parsed = wiki_parse_page($raw);
$m = $parsed['meta'];
$body = $parsed['body'];
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';
    $pageId = wiki_sanitize_id($_POST['pageid'] ?? 'new-rule');

    if ($action === 'delete') {
        if ($pageId !== 'new-rule' && file_exists(wiki_page_path($pageId))) {
            wiki_delete_page($pageId);
            header('Location: index.php?section=' . urlencode($section['id']));
            exit;
        }
        $flash = '找不到要刪除的規則。';
    } else {
        $postedCats = $_POST['categories'] ?? [];
        if (!is_array($postedCats)) $postedCats = [];
        $postedCats = array_values(array_unique(array_filter(array_map(function ($c) {
            return trim((string)$c);
        }, $postedCats), function ($c) {
            return $c !== '';
        })));
        // v9.6：沒有勾選任何分類就保持空白（不再自動套用第一個分類／「<分頁名> 規則」）

        $cardTypeColor = (string)($_POST['cardtype_color'] ?? '');
        $mitmColor = (string)($_POST['mitmlabel_color'] ?? '');
        $meta = [
            'name'     => trim($_POST['name'] ?? ''),
            'author'   => trim($_POST['author'] ?? SITE_AUTHOR),
            'version'  => trim($_POST['version'] ?? ''),
            'category' => $postedCats ? $postedCats[0] : '',
            'categories' => $postedCats,
            'cardtype' => trim($_POST['cardtype'] ?? ''),
            'cardtype_color' => preg_match('/^#[0-9a-fA-F]{6}$/', $cardTypeColor) ? strtolower($cardTypeColor) : '',
            'mitmlabel' => trim($_POST['mitmlabel'] ?? ''),
            'mitmlabel_color' => preg_match('/^#[0-9a-fA-F]{6}$/', $mitmColor) ? strtolower($mitmColor) : '',
            'icon'     => trim($_POST['icon'] ?? ''),
            'date'     => trim($_POST['date'] ?? date('Y-m-d')),
            'time'     => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', trim((string)($_POST['time'] ?? ''))) ? trim($_POST['time']) : '',
            'url'      => trim($_POST['url'] ?? ''),
            'install'  => trim($_POST['install'] ?? ''),
            'repo'     => trim($_POST['repo'] ?? ''),
            'mitm'     => trim($_POST['mitm'] ?? 'no'),
            'hosts'    => trim($_POST['hosts'] ?? ''),
            'desc'     => trim($_POST['desc'] ?? ''),
        ];
        $body = $_POST['body'] ?? '';

        // v9.10：新增卡片必須用唯一檔名。舊版固定存成 new-rule.txt，第 2 張起就覆寫同一檔
        // （表面睇落最多得 3 張卡）。依名稱 slug 產生 id，碰撞時加 -2、-3… 後綴。
        if ($pageId === 'new-rule' || $pageId === '') {
            $base = wiki_sanitize_id(strtolower(trim((string)$meta['name'])));
            // 中文／特殊名稱會變成一串底線，改用 card 開頭；後綴加隨機 hex，避免同名卡片碰撞覆寫
            if ($base === '' || preg_match('/^_+$/', $base)) $base = 'card';
            do {
                $pageId = $base . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
            } while (file_exists(wiki_page_path($pageId)));
        }

        // 自動把表單選擇的分類補進清單（若尚未存在）；沒有勾選時不會新增任何分類
        foreach ($meta['categories'] as $c) {
            if ($c !== '' && !in_array($c, $categories, true)) {
                $categories = wiki_add_category($c);
            }
        }

        $content = wiki_compose_page($meta, $body);
        if (wiki_save_page($pageId, $content)) {
            header('Location: index.php?section=' . urlencode($section['id']));
            exit;
        }
        $flash = '儲存失敗，請確認 data/ 目錄具備寫入權限。';
    }
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$selectedCats = $m['categories'] ?? [];
if (!is_array($selectedCats) || !$selectedCats) $selectedCats = [$m['category']];
$cleanSelectedCats = array_values(array_filter($selectedCats, fn($c) => trim((string)$c) !== ''));
$selectedCatText = $cleanSelectedCats ? implode('、', $cleanSelectedCats) : '尚未選擇分類';
$catOptions = $categories;
foreach ($selectedCats as $sc) {
    if ($sc !== '' && !in_array($sc, $catOptions, true)) $catOptions[] = $sc;
}
$categoryColors = wiki_category_colors_load();
$formCardType = ($m['cardtype'] ?? '') !== '' ? $m['cardtype'] : $site['card_type'];
$formCardTypeColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($m['cardtype_color'] ?? '')) ? strtolower($m['cardtype_color']) : '#7dd3fc';
$formMitmLabel = ($m['mitmlabel'] ?? '') !== '' ? $m['mitmlabel'] : $site['mitm_label'];
$formMitmColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($m['mitmlabel_color'] ?? '')) ? strtolower($m['mitmlabel_color']) : '#fcd34d';

// v9.3：範本集中在 lib/card-templates.php（dns-leak-guard ／ example-ad-mitm 兩個檔案的原內容）
require_once __DIR__ . '/lib/card-templates.php';
$tplBasic = card_template_basic();
$tplAll = card_templates();

// v9.2：新增卡片時預填「卡片範本」，令每次新增都有起點；編輯既有卡片時完全不套用（不會蓋掉你的內容）
// v9.3：預填內容改用第一個範本（DNS 防泄漏），但仍可於上方選單改用其他範本
if (!$exists) {
    $tplDefault = $tplAll['dns']['meta'];
    if (trim((string)($m['name'] ?? '')) === '')    $m['name'] = '範例 · ' . $section['label'] . ' · DNS 防泄漏';
    if (trim((string)($m['author'] ?? '')) === '')  $m['author'] = $tplDefault['author'];
    if (trim((string)($m['version'] ?? '')) === '') $m['version'] = $tplDefault['version'];
    if (trim((string)($m['desc'] ?? '')) === '')    $m['desc'] = $tplDefault['desc'];
    if (trim((string)($m['mitm'] ?? '')) === '')    $m['mitm'] = $tplDefault['mitm'];
    if (trim((string)($m['hosts'] ?? '')) === '')   $m['hosts'] = $tplDefault['hosts'];
    if (trim((string)$body) === '') {
        $body = $tplAll['dns']['body'];
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW" class="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>編輯卡片 · <?= e($site['site_name']) ?></title>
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
    <h1 style="margin:0;font-size:20px;"><?= $exists ? '編輯 卡片' : '新增 卡片' ?></h1>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <span class="section-badge" style="--sec-color:<?= e($section['color']) ?>;">目前分頁：<?= e($section['label']) ?></span>
      <!-- v10.4：切換分頁下拉排在登出前面（返回連結收在選單內）；登出固定最右 -->
      <a class="btn-ghost ios-btn" href="category-manage.php?section=<?= e($section['id']) ?>">🏷 分類管理</a>
      <a class="btn-ghost ios-btn" href="settings.php?section=<?= e($section['id']) ?>">⚙ 站點設定</a>
      <?= section_switch_menu($section) ?>
      <a class="btn-ghost ios-btn" href="logout.php">登出</a>
    </div>
  </div>

  <?php if ($flash !== ''): ?>
    <div class="notice" style="margin-bottom:16px;"><?= e($flash) ?></div>
  <?php endif; ?>

  <form method="post" id="rule-form">
    <input type="hidden" name="action" id="form-action" value="save">
    <div class="edit-card ios-glass">
      <!-- v9.2：卡片範本快速填入（只填欄位，唔會自動儲存） -->
      <div class="tpl-bar">
        <span class="tpl-bar-label">📋 卡片範本</span>
        <select id="tpl-select" aria-label="選擇卡片範本" class="tpl-select">
          <option value="basic">基本範本（空白起點）</option>
          <?php foreach ($tplAll as $key => $tpl): ?>
            <option value="<?= e($key) ?>"<?= $key === 'dns' ? ' selected' : '' ?>><?= e($tpl['label']) ?></option>
          <?php endforeach; ?>
        </select>
        <span class="tpl-bar-hint">揀範本只會填入下方欄位，仍需自行修改並按「儲存卡片」；新增分頁時亦會自動建立這兩張範本卡片。</span>
      </div>
      <div class="edit-grid">
        <div class="edit-field">
          <label>規則 ID（英文、數字、減號，作為檔名）</label>
          <input name="pageid" value="<?= e($pageId) ?>" required>
        </div>
        <div class="edit-field">
          <label>規則名稱</label>
          <input name="name" value="<?= e($m['name']) ?>" placeholder="例：DNS 防泄漏 · 指定代理出口">
        </div>
        <div class="edit-field">
          <label>作者</label>
          <input name="author" value="<?= e($m['author']) ?>">
        </div>
        <div class="edit-field">
          <label>版本</label>
          <input name="version" value="<?= e($m['version']) ?>" placeholder="例：1.0.0">
        </div>
        <div class="edit-field" style="grid-column:1/-1;">
          <label>分類（可多選；用下拉選單勾選）</label>
          <div class="cat-select" id="cat-select">
            <button type="button" class="cat-select-toggle" id="cat-select-toggle" aria-expanded="false" aria-controls="cat-select-menu">
              <span class="cat-select-value" id="cat-select-value"><?= e($selectedCatText) ?></span>
              <span class="cat-select-chevron">▾</span>
            </button>
            <div class="cat-select-menu" id="cat-select-menu" hidden>
              <?php foreach ($catOptions as $c): ?>
                <label class="cat-select-option">
                  <input type="checkbox" name="categories[]" value="<?= e($c) ?>" <?= in_array($c, $selectedCats, true) ? 'checked' : '' ?>>
                  <span class="cat-dot" style="background:<?= e($categoryColors[$c] ?? '#64748b') ?>;"></span>
                  <span><?= e($c) ?></span>
                </label>
              <?php endforeach; ?>
              <p class="cat-select-hint">一張卡片可勾選多個分類；沒有勾選就留空（不會自動套用任何分類，卡片只會出現在「全部」）。</p>
            </div>
          </div>
        </div>
        <div class="edit-field">
          <label>卡片類型標籤</label>
          <div class="label-editor" data-label-editor data-fallback="<?= e($site['card_type']) ?>">
            <div class="label-editor-row">
              <input type="text" name="cardtype" data-label-text value="<?= e($formCardType) ?>" placeholder="例：Shadowrocket 規則">
              <label class="color-pick" title="選擇標籤顏色">
                <input type="color" name="cardtype_color" data-label-color value="<?= e($formCardTypeColor) ?>" aria-label="卡片類型標籤顏色">
                <span class="color-code" data-label-code><?= e($formCardTypeColor) ?></span>
              </label>
            </div>
            <div class="label-preview-row">
              <span class="preview-caption">預覽</span>
              <span class="card-type label-preview" data-label-preview><?= e($formCardType) ?></span>
            </div>
          </div>
        </div>
        <div class="edit-field">
          <label>MITM 標籤（僅開啟 MITM 時顯示）</label>
          <div class="label-editor" data-label-editor data-fallback="<?= e($site['mitm_label']) ?>">
            <div class="label-editor-row">
              <input type="text" name="mitmlabel" data-label-text value="<?= e($formMitmLabel) ?>" placeholder="例：MITM">
              <label class="color-pick" title="選擇標籤顏色">
                <input type="color" name="mitmlabel_color" data-label-color value="<?= e($formMitmColor) ?>" aria-label="MITM 標籤顏色">
                <span class="color-code" data-label-code><?= e($formMitmColor) ?></span>
              </label>
            </div>
            <div class="label-preview-row">
              <span class="preview-caption">預覽</span>
              <span class="card-mitm label-preview" data-label-preview><?= e($formMitmLabel) ?></span>
            </div>
          </div>
        </div>
        <div class="edit-field edit-field-row">
          <div>
            <label>日期（日曆選擇或手動輸入 YYYY-MM-DD）</label>
            <input type="date" name="date" maxlength="10" value="<?= e($m['date']) ?>">
          </div>
          <div>
            <label>時間（僅用於排序先後，卡片唔顯示）</label>
            <input type="time" name="time" value="<?= e($m['time'] ?? '') ?>">
          </div>
        </div>
        <div class="edit-field">
          <label>圖示 URL（留空使用預設盾形圖示）</label>
          <input name="icon" value="<?= e($m['icon']) ?>" placeholder="https://…/icon.png">
        </div>
        <div class="edit-field">
          <label>是否需要 <?= e($formMitmLabel) ?></label>
          <select name="mitm" id="mitm-select">
            <option value="no" <?= strtolower($m['mitm']) !== 'yes' ? 'selected' : '' ?>>否</option>
            <option value="yes" <?= strtolower($m['mitm']) === 'yes' ? 'selected' : '' ?>>是</option>
          </select>
        </div>
        <div class="edit-field">
          <label>規則原始 URL（複製用）</label>
          <input name="url" value="<?= e($m['url']) ?>" placeholder="https://raw.githubusercontent.com/…/rule.conf">
        </div>
        <div class="edit-field">
          <label><?= e($site['install_label']) ?> 匯入連結（可留空）</label>
          <input name="install" value="<?= e($m['install']) ?>" placeholder="shadowrocket://add/…">
        </div>
        <div class="edit-field">
          <label>回饋連結／GitHub 倉庫網址（選填，留空沿用 config.php 的 SITE_REPO）</label>
          <input name="repo" value="<?= e($m['repo']) ?>" placeholder="https://github.com/使用者/倉庫">
        </div>
      </div>

      <div class="edit-field" id="hosts-field" style="margin-top:14px;<?= strtolower($m['mitm']) !== 'yes' ? 'display:none;' : '' ?>">
        <label><?= e($formMitmLabel) ?> 解密主機名（Hostname，每行一個域名，可留空）</label>
        <textarea name="hosts" rows="4" placeholder="api.weibo.com&#10;weibo.com"><?= e($m['hosts']) ?></textarea>
      </div>

      <div class="edit-field" style="margin-top:14px;">
        <label>規則描述</label>
        <textarea name="desc" rows="3" placeholder="簡短說明這條規則的用途、注意事項…"><?= e($m['desc']) ?></textarea>
      </div>
    </div>

    <div class="edit-card ios-glass">
      <div class="edit-field">
        <label>規則本體（<?= e($site['install_label']) ?> Rule / Rewrite / Script 純文字）</label>
        <textarea class="body-area" name="body" placeholder="DOMAIN-SUFFIX,example.com,Proxy&#10;URL-REGEX,…"><?= e($body) ?></textarea>
      </div>
      <div class="edit-actions">
        <button type="submit" class="btn-primary ios-btn" onclick="document.getElementById('form-action').value='save';">💾 儲存卡片</button>
        <a class="btn-ghost ios-btn" href="index.php?section=<?= e($section['id']) ?>">取消</a>
        <?php if ($exists): ?>
          <button type="submit" class="btn-danger ios-btn"
            onclick="return confirm('確定要刪除這條規則嗎？此動作無法還原。');"
            formaction="edit.php"
            onmousedown="document.getElementById('form-action').value='delete';">🗑 刪除卡片</button>
        <?php endif; ?>
      </div>
    </div>
  </form>
</div>

<script src="assets/ui-common.js"></script>
<script>
// 切換 MITM 時顯示／隱藏主機名欄位
const mitmSelect = document.getElementById('mitm-select');
const hostsField = document.getElementById('hosts-field');
mitmSelect.addEventListener('change', () => {
  hostsField.style.display = mitmSelect.value === 'yes' ? '' : 'none';
});

// 分類下拉多選：用按鈕展開選單，點選項勾選；點外面或按 Esc 收起
(function () {
  const box = document.getElementById('cat-select');
  const toggle = document.getElementById('cat-select-toggle');
  const menu = document.getElementById('cat-select-menu');
  const value = document.getElementById('cat-select-value');
  if (!box || !toggle || !menu || !value) return;

  function syncText() {
    const names = Array.from(menu.querySelectorAll('input[name="categories[]"]:checked'))
      .map(el => el.value.trim()).filter(Boolean);
    value.textContent = names.length ? names.join('、') : '尚未選擇分類';
  }

  function close() {
    menu.hidden = true;
    toggle.setAttribute('aria-expanded', 'false');
    box.classList.remove('open');
  }

  toggle.addEventListener('click', function (e) {
    e.preventDefault();
    const opening = menu.hidden;
    menu.hidden = !opening;
    toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
    box.classList.toggle('open', opening);
  });

  menu.addEventListener('change', syncText);
  document.addEventListener('click', function (e) {
    if (!box.contains(e.target)) close();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') close();
  });

  // 預覽點擊時不收起，方便直接改勾選
  menu.addEventListener('click', function (e) { e.stopPropagation(); });
  syncText();
})();

// 標籤顏色即時預覽：文字／色碼／底色／邊框一起更新
(function () {
  function colorWithAlpha(hex, alpha) {
    if (!hex || !/^#[0-9a-fA-F]{6}$/.test(hex)) return 'transparent';
    const r = parseInt(hex.slice(1, 3), 16);
    const g = parseInt(hex.slice(3, 5), 16);
    const b = parseInt(hex.slice(5, 7), 16);
    return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
  }

  document.querySelectorAll('[data-label-editor]').forEach(function (editor) {
    const text = editor.querySelector('[data-label-text]');
    const color = editor.querySelector('[data-label-color]');
    const code = editor.querySelector('[data-label-code]');
    const preview = editor.querySelector('[data-label-preview]');
    if (!text || !color || !preview) return;

    function paint() {
      const value = text.value.trim() || editor.dataset.fallback || '';
      const hex = color.value;
      preview.textContent = value;
      preview.style.color = hex;
      preview.style.background = colorWithAlpha(hex, 0.15);
      preview.style.borderColor = colorWithAlpha(hex, 0.45);
      if (code) code.textContent = hex.toUpperCase();
    }

    text.addEventListener('input', paint);
    color.addEventListener('input', paint);
    paint();
  });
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

<script>
// v9.2：卡片範本 → 填入表單欄位（name/version/desc/mitm/hosts/body），不自動提交
(function () {
  // v9.3：範本內容由 PHP（lib/card-templates.php）輸出，避免 JS 與 PHP 兩份內容不同步
  const TPL = <?= json_encode(array_merge(
      ['basic' => $tplBasic],
      array_map(static function ($t) { return $t['meta'] + ['body' => $t['body']]; }, $tplAll)
  ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const sel = document.getElementById('tpl-select');
  if (!sel) return;
  sel.addEventListener('change', function () {
    const t = TPL[sel.value];
    if (!t) return;
    const form = document.getElementById('rule-form');
    if (!form) return;
    if (!confirm('套用範本「' + sel.options[sel.selectedIndex].text + '」會覆蓋下面已填的內容，繼續嗎？')) return;
    ['name', 'version', 'desc', 'mitm', 'hosts', 'body'].forEach(function (k) {
      const el = form.querySelector('[name="' + k + '"]');
      if (el) el.value = t[k];
    });
  });
})();
</script>
</body>
</html>
