<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
// index.php — 公開首頁（仿 Rule-Hub 版面），點卡片開啟詳情模態視窗
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/wiki-file.php';
require __DIR__ . '/lib/site-settings.php';
require __DIR__ . '/lib/ads.php';
require_once __DIR__ . '/lib/sections.php';

// v9 軟件分頁：訪客要先揀軟件分頁，之後才顯示該分頁的卡片內容
$sections = sections_load();

// 「重新選擇分頁」：清掉目前的選擇，回到選擇畫面
if (isset($_GET['pick'])) {
    section_clear_active();
}

$activeSection = null;
if (isset($_GET['section'])) {
    $requestedId = section_valid_id($_GET['section']);
    if ($requestedId !== '') $activeSection = section_find($requestedId);
}
if ($activeSection) {
    section_set_active($activeSection['id']);
} else {
    $activeSection = section_active();
}

$site = site_settings_load();

/* ------------------------------------------------------------------
 * 尚未選擇分頁：只顯示「選擇軟件」畫面，不輸出任何卡片內容。
 * 這樣訪客揀 Surge 時不會見到 Shadowrocket 的卡片，反之亦然。
 * ------------------------------------------------------------------ */
if (!$activeSection) {
    $pickerCounts = [];
    $pickerTotal = 0;
    foreach ($sections as $s) {
        $pickerCounts[$s['id']] = count(wiki_list_pages_in($s['id']));
        $pickerTotal += $pickerCounts[$s['id']];
    }
    $pickerLogin = auth_check_login();
    $pickerIcon = trim((string)($site['site_icon'] ?? ''));

    // v9.4：首頁分頁文案改由「站點設定」用基本 Markdown 編輯，未設定時用預設文案
    require_once __DIR__ . '/lib/markdown.php';
    $pickerMd = trim((string)($site['picker_md'] ?? ''));
    if ($pickerMd === '') $pickerMd = site_picker_md_default();
    $pickerHtml = md_basic_render($pickerMd);
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
    // v9.4：首頁分頁畫面同樣顯示公告（與內頁同一份資料，可在站點設定新增／編輯／排序）
    $announcements = $site['announcements'];
    $announcementTypes = [];
    foreach ($site['announcement_types'] as $t) {
        $announcementTypes[$t['id']] = $t;
    }
?>
<!DOCTYPE html>
<html lang="zh-TW" class="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($site['site_name']) ?> · 選擇軟件</title>
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
<?= ads_head() ?>
</head>
<body>
<div class="ambient-mesh"><div class="aurora-orb orb-1"></div><div class="aurora-orb orb-2"></div><div class="aurora-orb orb-3"></div></div>
<div class="cyber-grid"></div>
<!--
該專案由 TManOxO 及 AI 建立而成
作者 Github: @TManOxO
專案倉庫：TManOxO/Omni-AIO-Hub
本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
-->
<!-- 分頁選擇畫面：頂部沿用首頁品牌列，下面用分頁 pills 直接進入各軟件分頁 -->
<header class="site-header">
  <div class="container">
    <div class="header-bar ios-glass">
      <div class="brand">
        <?php if ($pickerIcon !== ''): ?>
          <img class="brand-logo" src="<?= e($pickerIcon) ?>" alt="" onerror="this.outerHTML='<div class=&quot;card-icon-fallback&quot;>🛡️</div>'">
        <?php else: ?>
          <div class="card-icon-fallback">🛡️</div>
        <?php endif; ?>
        <div>
          <div class="brand-title">
            <h1><?= e($site['site_name']) ?></h1>
            <span class="badge-tag">iOS 18 Fluid UI</span>
          </div>
          <p class="brand-sub"><?= e($site['site_subtitle']) ?></p>
        </div>
      </div>
      <div class="header-actions">
        <span class="pill"><?= e($site['site_tag']) ?></span>
        <?php if ($pickerLogin): ?>
          <a class="btn-primary ios-btn" href="edit.php?id=new-rule">＋ 新增新卡片</a>
          <a class="btn-ghost ios-btn" href="category-manage.php">🏷 分類管理</a>
          <a class="btn-ghost ios-btn" href="settings.php">⚙ 站點設定</a>
          <a class="btn-ghost ios-btn" href="logout.php">登出</a>
        <?php else: ?>
          <a class="btn-ghost ios-btn" href="login.php">管理登入</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>

<main class="container">

  <!-- 公告區（與內頁同一份資料，可在「站點設定」新增／刪除／修改，可拖曳排序） -->
  <?php foreach ($announcements as $a): ?>
    <?php
      $aType = $a['type'] ?? 'notice';
      $aTitle = trim((string)($a['title'] ?? ''));
      $aText = trim((string)($a['text'] ?? ''));
      if ($aText === '') continue;
      $typeDef = $announcementTypes[$aType] ?? [
          'id' => 'notice', 'label' => '提示橫幅', 'icon' => '', 'color' => '#fbbf24', 'style' => 'banner',
      ];
      $aColor = $typeDef['color'] ?? '#fbbf24';
      $aStyle = ($typeDef['style'] ?? 'glass') === 'banner' ? 'banner' : 'glass';
      $aIcon = site_icon_html((string)($typeDef['icon'] ?? ''));
    ?>
    <?php if ($aStyle === 'banner'): ?>
      <div class="notice ann-custom" style="--ann-color:<?= e($aColor) ?>;--ann-bg:<?= e(site_color_rgba($aColor, 0.15)) ?>;--ann-border:<?= e(site_color_rgba($aColor, 0.45)) ?>;color:<?= e($aColor) ?>;background:<?= e(site_color_rgba($aColor, 0.15)) ?>;border-color:<?= e(site_color_rgba($aColor, 0.45)) ?>;">
        <?php if ($aIcon !== ''): ?><span class="ann-icon"><?= $aIcon ?></span><?php endif; ?><?= nl2br(e($aText)) ?>
      </div>
    <?php else: ?>
      <div class="disclaimer ios-glass" style="--ann-color:<?= e($aColor) ?>;--ann-bg:<?= e(site_color_rgba($aColor, 0.15)) ?>;--ann-border:<?= e(site_color_rgba($aColor, 0.45)) ?>;">
        <div style="display:flex;gap:12px;align-items:flex-start;">
          <div class="warn-icon"><?= $aIcon !== '' ? $aIcon : '⚠️' ?></div>
          <p><?php if ($aTitle !== ''): ?><strong><?= e($aTitle) ?></strong><?php endif; ?><?= nl2br(e($aText)) ?></p>
        </div>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>

  <section class="picker-card ios-glass">
    <div class="picker-head">
      <div class="picker-head-text">
        <!-- v9.5：小標籤文字與圖示可在「站點設定」自訂（圖示支援 emoji 或 Font Awesome class） -->
        <span class="picker-eyebrow">
          <?php if (trim((string)($site['picker_icon'] ?? '')) !== ''): ?><span class="picker-eyebrow-icon"><?= site_icon_html((string)$site['picker_icon']) ?></span><?php endif; ?>
          <?php if (trim((string)($site['picker_eyebrow'] ?? '')) !== ''): ?><span class="picker-eyebrow-text"><?= e($site['picker_eyebrow']) ?></span><?php endif; ?>
        </span>
        <!-- v9.4：文案由站點設定的基本 Markdown 產生，這裡只保留 Markdown 渲染結果 -->
        <div class="picker-md"><?= $pickerHtml ?></div>
      </div>
      <div class="picker-stat">
        <span class="picker-stat-num"><?= count($sections) ?></span>
        <span class="picker-stat-lbl">個分頁</span>
      </div>
    </div>

    <div class="pill-list no-scrollbar picker-pills" aria-label="軟件分頁">
      <?php foreach ($sections as $s):
        $color = $s['color'];
        $style = '--cat-color:' . $color . ';--cat-bg:' . site_color_rgba($color, 0.15) . ';--cat-border:' . site_color_rgba($color, 0.45) . ';';
      ?>
        <a class="cat-pill has-color picker-pill" style="<?= e($style) ?>" href="index.php?section=<?= e($s['id']) ?>">
          <span class="picker-pill-dot"></span><?= e($s['label']) ?><span class="picker-pill-count"><?= (int)$pickerCounts[$s['id']] ?></span>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="picker-foot">
      <span class="picker-foot-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> 共 <?= count($sections) ?> 個分頁 · <?= (int)$pickerTotal ?> 條規則；每個分頁的卡片、分類與站點設定獨立保存。</span>
    </div>
  </section>
</main>

<!-- v9.5：分頁選擇畫面也顯示底部 Dock（項目與內頁共用「站點設定 → 底部 Dock」設定）
     未選擇分頁前，「全部規則」「搜尋」會先帶你進入第一個分頁；管理員專用項目只對已登入者顯示 -->
<nav class="dock">
  <div class="dock-inner">
    <?php foreach ($site['dock_items'] as $dItem): ?>
      <?php if (!empty($dItem['admin_only']) && !$pickerLogin) continue; ?>
      <?php $dIcon = site_icon_html((string)$dItem['icon']); ?>
      <?php $dockFirstHref = 'index.php?section=' . rawurlencode((string)($sections[0]['id'] ?? 'shadowrocket')); ?>
      <div class="dock-item">
        <?php if ($dItem['action'] === 'home' || $dItem['action'] === 'search'): ?>
          <a href="<?= e($dockFirstHref) ?>" title="先進入第一個分頁即可使用"><span><?= $dIcon ?></span><span class="hidden sm:inline"><?= e($dItem['label']) ?></span></a>
        <?php else: ?>
          <a href="<?= e($dItem['href'] !== '' ? $dItem['href'] : '#') ?>"><span><?= $dIcon ?></span><span class="hidden sm:inline"><?= e($dItem['label']) ?></span></a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</nav>
<!--
該專案由 TManOxO 及 AI 建立而成
作者 Github: @TManOxO
專案倉庫：TManOxO/Omni-AIO-Hub
本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
-->
<script src="assets/ads.js" defer></script>
</body>
</html>
<?php
    exit;
}

$announcements = $site['announcements'];
$announcementTypes = [];
foreach ($site['announcement_types'] as $t) {
    $announcementTypes[$t['id']] = $t;
}

$isLogin = auth_check_login();
$pages = wiki_list_pages();
$catCounts = wiki_category_counts($pages);
$categories = wiki_load_categories();
$categoryColors = wiki_category_colors_load(); // 分類自訂顏色（data/category-colors.json）
$siteIcon = trim((string)($site['site_icon'] ?? ''));

// v8 廣告版位：先產生 HTML 骨架，實際 AdSense／第三方載入交由 assets/ads.js 延遲執行
$adTopHtml = ads_render('home_top');
$adInlineHtml = ads_render('inline_native');
$adModalHtml = ads_render('modal');
$adFooterHtml = ads_render('footer');
$adLeftHtml = ads_render('left_sidebar');
$adRightHtml = ads_render('right_sidebar');

$total = count($pages);
$mitmTotal = count(array_filter($pages, fn($p) => strtolower($p['meta']['mitm']) === 'yes'));
$now = date('Y-m-d H:i');
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
// 分類清單：已設定分類為主，再補上規則中出現但尚未列入清單的分類
$pills = [];
foreach ($categories as $c) {
    $pills[$c] = $catCounts[$c] ?? 0;
}
foreach ($catCounts as $c => $n) {
    if (!isset($pills[$c])) $pills[$c] = $n;
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="zh-TW" class="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= e($site['site_name']) ?> · <?= e($site['html_suffix']) ?></title>
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
<?= ads_head() ?>
</head>
<body>

<div class="ambient-mesh"><div class="aurora-orb orb-1"></div><div class="aurora-orb orb-2"></div><div class="aurora-orb orb-3"></div></div>
<div class="cyber-grid"></div>

<!-- 動態島 -->
<div class="dynamic-island">
  <div class="island-inner">
    <div style="display:flex;align-items:center;gap:8px;">
      <span class="island-dot"></span>
      <span id="island-status">資料已同步</span>
    </div>
    <span class="island-count" id="island-count"><?= $total ?></span>
  </div>
</div>

<!-- 頂部列 -->
<header class="site-header">
  <div class="container">
    <div class="header-bar ios-glass">
      <div class="brand">
        <?php if ($siteIcon !== ''): ?>
          <img class="brand-logo" src="<?= e($siteIcon) ?>" alt="" onerror="this.outerHTML='<div class=&quot;card-icon-fallback&quot;>🛡️</div>'">
        <?php else: ?>
          <div class="card-icon-fallback">🛡️</div>
        <?php endif; ?>
        <div>
          <div class="brand-title">
            <h1><?= e($site['site_name']) ?></h1>
            <span class="badge-tag">iOS 18 Fluid UI</span>
          </div>
          <p class="brand-sub"><?= e($site['site_subtitle']) ?></p>
        </div>
      </div>
      <div class="header-actions">
        <span class="pill"><?= e($site['site_tag']) ?></span>
        <?php if ($isLogin): ?>
          <a class="btn-primary ios-btn" href="edit.php?id=new-rule">＋ 新增新卡片</a>
          <a class="btn-ghost ios-btn" href="category-manage.php">🏷 分類管理</a>
          <a class="btn-ghost ios-btn" href="settings.php">⚙ 站點設定</a>
          <a class="btn-ghost ios-btn" href="logout.php">登出</a>
        <?php else: ?>
          <a class="btn-ghost ios-btn" href="login.php">管理登入</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>
<!--
該專案由 TManOxO 及 AI 建立而成
作者 Github: @TManOxO
專案倉庫：TManOxO/Omni-AIO-Hub
本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
-->
<!-- v9 軟件分頁切換列：顏色可於站點設定自訂，順序可拖曳 -->
<div class="container">
  <nav class="section-tabs ios-glass" aria-label="軟件分頁">
    <div class="section-tabs-head">
      <span class="section-tabs-label">目前分頁：<strong style="color:<?= e($activeSection['color']) ?>;"><?= e($activeSection['label']) ?></strong></span>
      <a class="section-switch" href="index.php?pick=1"><span class="switch-icon" aria-hidden="true">⇄</span>重新選擇分頁</a>
    </div>
    <!-- v9.3：分頁列改回 <div class="pill-list no-scrollbar"> + <a class="cat-pill has-color"> 連結列，
         與「選擇你的軟件」畫面同一套外觀（顏色圓點 + 規則數），點按即以 ?section=<id> 進入該分頁，資料仍完全隔離 -->
    <div class="pill-list no-scrollbar" id="tabNav" aria-label="軟件分頁">
      <?php foreach ($sections as $s):
        $isActive = $s['id'] === $activeSection['id'];
        $secStyle = '--cat-color:' . $s['color'] . ';--cat-bg:' . site_color_rgba($s['color'], 0.15) . ';--cat-border:' . site_color_rgba($s['color'], 0.45) . ';';
        $secCount = count(wiki_list_pages_in($s['id']));
      ?>
        <a class="cat-pill has-color tab-pill<?= $isActive ? ' active' : '' ?>"<?= $isActive ? ' aria-current="true"' : '' ?> style="<?= e($secStyle) ?>" href="index.php?section=<?= e($s['id']) ?>" title="切換到 <?= e($s['label']) ?> 分頁"><span class="tab-pill-dot"></span><?= e($s['label']) ?><span class="tab-pill-count"><?= (int)$secCount ?></span></a>
      <?php endforeach; ?>
    </div>
  </nav>
</div>

<div class="site-layout<?= $adLeftHtml !== '' ? ' has-left' : '' ?><?= $adRightHtml !== '' ? ' has-right' : '' ?>">
  <?php if ($adLeftHtml !== ''): ?>
    <aside class="ad-rail ad-rail-left" aria-label="左側廣告"><?= $adLeftHtml ?></aside>
  <?php endif; ?>

<main class="container">

  <?= $adTopHtml ?>

  <!-- 公告區（可在「站點設定」新增／刪除／修改，可拖曳排序） -->
  <?php foreach ($announcements as $a): ?>
    <?php
      $aType = $a['type'] ?? 'notice';
      $aTitle = trim((string)($a['title'] ?? ''));
      $aText = trim((string)($a['text'] ?? ''));
      if ($aText === '') continue;
      $typeDef = $announcementTypes[$aType] ?? [
          'id' => 'notice', 'label' => '提示橫幅', 'icon' => '', 'color' => '#fbbf24', 'style' => 'banner',
      ];
      $aColor = $typeDef['color'] ?? '#fbbf24';
      $aStyle = ($typeDef['style'] ?? 'glass') === 'banner' ? 'banner' : 'glass';
      $aIcon = site_icon_html((string)($typeDef['icon'] ?? ''));
    ?>
    <?php if ($aStyle === 'banner'): ?>
      <div class="notice ann-custom" style="--ann-color:<?= e($aColor) ?>;--ann-bg:<?= e(site_color_rgba($aColor, 0.15)) ?>;--ann-border:<?= e(site_color_rgba($aColor, 0.45)) ?>;color:<?= e($aColor) ?>;background:<?= e(site_color_rgba($aColor, 0.15)) ?>;border-color:<?= e(site_color_rgba($aColor, 0.45)) ?>;">
        <?php if ($aIcon !== ''): ?><span class="ann-icon"><?= $aIcon ?></span><?php endif; ?><?= nl2br(e($aText)) ?>
      </div>
    <?php else: ?>
      <div class="disclaimer ios-glass" style="--ann-color:<?= e($aColor) ?>;--ann-bg:<?= e(site_color_rgba($aColor, 0.15)) ?>;--ann-border:<?= e(site_color_rgba($aColor, 0.45)) ?>;">
        <div style="display:flex;gap:12px;align-items:flex-start;">
          <div class="warn-icon"><?= $aIcon !== '' ? $aIcon : '⚠️' ?></div>
          <p><?php if ($aTitle !== ''): ?><strong><?= e($aTitle) ?></strong><?php endif; ?><?= nl2br(e($aText)) ?></p>
        </div>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>

  <!-- 統計 Bento -->
  <section class="bento">
    <div class="bento-card ios-glass">
      <div>
        <p class="bento-label">收錄規則總數</p>
        <div class="bento-value"><span class="num"><?= $total ?></span><span class="sub" style="color:#34d399;">● 資料同步</span></div>
      </div>
      <div class="bento-icon ic-blue">🧩</div>
    </div>
    <div class="bento-card ios-glass">
      <div>
        <p class="bento-label">需要 <?= e($site['mitm_label']) ?> 解密</p>
        <div class="bento-value"><span class="num" style="color:#fbbf24;"><?= $mitmTotal ?></span><span class="sub">條規則</span></div>
      </div>
      <div class="bento-icon ic-amber">📦</div>
    </div>
    <div class="bento-card ios-glass">
      <div>
        <p class="bento-label">分類數量</p>
        <div class="bento-value"><span class="num" style="color:#f472b6;"><?= count($pills) ?></span><span class="sub" style="color:#67e8f9;">自訂分類</span></div>
      </div>
      <div class="bento-icon ic-pink">❤️</div>
    </div>
    <div class="bento-card ios-glass">
      <div>
        <p class="bento-label"><?= e($site['repo_label']) ?></p>
        <div class="bento-value"><span style="font-size:14px;font-weight:700;color:#c4b5fd;">純檔案儲存 · 一鍵匯入</span></div>
      </div>
      <div class="bento-icon ic-purple">🛠️</div>
    </div>
  </section>

  <!-- 搜尋 + 篩選 -->
  <section class="toolbar ios-glass">
    <div class="toolbar-row">
      <div class="search-box">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.5 10.5a7.5 7.5 0 0013.15 6.15z"/></svg>
        <input id="search-input" type="text" placeholder="搜尋規則名稱、域名、作者或標籤…" oninput="applyFilters()">
      </div>
      <div class="segmented" role="tablist">
        <button id="sort-default" class="active" onclick="setSort('default')">預設排序</button>
        <button id="sort-name" onclick="setSort('name')">名稱排序</button>
      </div>
    </div>
    <div class="pills">
      <div class="pill-list no-scrollbar" id="category-pills">
        <button class="cat-pill active" data-cat="全部" onclick="selectCategory(this)">全部 <?= $total ?></button>
        <?php foreach ($pills as $cat => $n):
          $catColor = $categoryColors[$cat] ?? '';
          $catStyle = $catColor !== ''
              ? '--cat-color:' . $catColor . ';--cat-bg:' . site_color_rgba($catColor, 0.15) . ';--cat-border:' . site_color_rgba($catColor, 0.45) . ';'
              : '';
        ?>
          <button class="cat-pill<?= $catColor !== '' ? ' has-color' : '' ?>" data-cat="<?= e($cat) ?>"<?= $catStyle !== '' ? ' style="' . e($catStyle) . '"' : '' ?> onclick="selectCategory(this)"><?= e($cat) ?> <?= $n ?></button>
        <?php endforeach; ?>
      </div>
      <div class="counter"><span class="dot"></span><span id="counter-label">全部 · <?= $total ?> 條規則</span></div>
    </div>
  </section>
<!--
該專案由 TManOxO 及 AI 建立而成
作者 Github: @TManOxO
專案倉庫：TManOxO/Omni-AIO-Hub
本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
-->
  <!-- 規則卡片網格 -->
  <section class="grid" id="plugin-grid">
    <?php $cardIndex = 0; foreach ($pages as $p): $cardIndex++;
      $m = $p['meta'];
      $name = $m['name'] !== '' ? $m['name'] : $p['id'];
      $cats = $m['categories'] ?? [];
      if (!is_array($cats) || !$cats) $cats = [$m['category']];
      $cats = array_values(array_unique(array_filter(array_map('trim', $cats), fn($c) => $c !== '')));
      $tags = $cats;
      $iconUrl = $m['icon'];
      $isMitm = strtolower($m['mitm']) === 'yes';
      $cardType = ($m['cardtype'] ?? '') !== '' ? $m['cardtype'] : $site['card_type'];
      $mitmLabel = ($m['mitmlabel'] ?? '') !== '' ? $m['mitmlabel'] : $site['mitm_label'];
      $cardTypeColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($m['cardtype_color'] ?? '')) ? strtolower($m['cardtype_color']) : '';
      $mitmColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($m['mitmlabel_color'] ?? '')) ? strtolower($m['mitmlabel_color']) : '';
      $labelVars = [];
      if ($cardTypeColor !== '') {
          $labelVars[] = '--cardtype-color:' . $cardTypeColor;
          $labelVars[] = '--cardtype-bg:' . site_color_rgba($cardTypeColor, 0.15);
          $labelVars[] = '--cardtype-border:' . site_color_rgba($cardTypeColor, 0.45);
      }
      if ($mitmColor !== '') {
          $labelVars[] = '--mitmlabel-color:' . $mitmColor;
          $labelVars[] = '--mitmlabel-bg:' . site_color_rgba($mitmColor, 0.15);
          $labelVars[] = '--mitmlabel-border:' . site_color_rgba($mitmColor, 0.45);
      }
    ?>
    <article class="plugin-card ios-glass"
      data-id="<?= e($p['id']) ?>"
      data-name="<?= e($name) ?>"
      data-desc="<?= e($m['desc']) ?>"
      data-category="<?= e($m['category']) ?>"
      data-categories="<?= e(json_encode($cats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
      data-cardtype="<?= e($cardType) ?>"
      data-cardtypecolor="<?= e($cardTypeColor) ?>"
      data-mitmlabel="<?= e($mitmLabel) ?>"
      data-mitmlabelcolor="<?= e($mitmColor) ?>"
      data-author="<?= e($m['author']) ?>"
      data-tags="<?= e(implode(' ', $tags)) ?>"
      data-date="<?= e($m['date']) ?>"
      data-version="<?= e($m['version']) ?>"
      data-mitm="<?= $isMitm ? 'yes' : 'no' ?>"
      data-hosts="<?= e($m['hosts']) ?>"
      data-count="<?= (int)$p['ruleCount'] ?>"
      data-url="<?= e($m['url']) ?>"
      data-install="<?= e($m['install']) ?>"
      data-repo="<?= e($m['repo']) ?>"
      data-icon="<?= e($iconUrl) ?>"
      <?php if ($labelVars): ?>style="<?= e(implode(';', $labelVars)) ?>"<?php endif; ?>>
      <div class="card-top">
        <?php if ($iconUrl !== ''): ?>
          <img class="card-icon" src="<?= e($iconUrl) ?>" alt="" loading="lazy" onerror="this.outerHTML='<div class=&quot;card-icon-fallback&quot;>🛡️</div>'">
        <?php else: ?>
          <div class="card-icon-fallback">🛡️</div>
        <?php endif; ?>
        <div class="card-head">
          <h3 class="card-title"><?= e($name) ?></h3>
          <div class="card-meta">
            <span class="author">@<?= e($m['author']) ?></span>
            <span class="card-type"><?= e($cardType) ?></span>
            <?php if ($isMitm): ?><span class="card-mitm"><?= e($mitmLabel) ?></span><?php endif; ?>
            <?php if ($m['version'] !== ''): ?><span class="card-version"><?= e($m['version']) ?></span><?php endif; ?>
          </div>
        </div>
      </div>
      <p class="card-desc"><?= e($m['desc']) ?></p>
      <div class="card-tags">
        <?php foreach ($tags as $t):
          $tagColor = $categoryColors[$t] ?? '';
          $tagStyle = $tagColor !== ''
              ? '--tag-color:' . $tagColor . ';--tag-bg:' . site_color_rgba($tagColor, 0.15) . ';--tag-border:' . site_color_rgba($tagColor, 0.45) . ';'
              : '';
        ?><span class="tag<?= $tagColor !== '' ? ' has-color' : '' ?>"<?= $tagStyle !== '' ? ' style="' . e($tagStyle) . '"' : '' ?>><?= e($t) ?></span><?php endforeach; ?>
      </div>
      <div class="card-footer">
        <span class="card-date"><?= e($m['date']) ?></span>
        <div class="card-actions">
          <?php if ($m['url'] !== ''): ?>
            <button class="btn-copy ios-btn" onclick="event.stopPropagation(); copyText('<?= e($m['url']) ?>', this)">📋 複製 URL</button>
          <?php endif; ?>
          <?php if ($m['install'] !== ''): ?>
            <a class="btn-install ios-btn" href="<?= e($m['install']) ?>" onclick="event.stopPropagation()">⚡ <?= e($site['install_label']) ?></a>
          <?php endif; ?>
          <?php if ($isLogin): ?>
            <a class="btn-copy ios-btn" href="edit.php?id=<?= e($p['id']) ?>" onclick="event.stopPropagation()">✏️ 編輯</a>
          <?php endif; ?>
        </div>
      </div>
    </article>

    <?php if ($cardIndex === 2 && $adInlineHtml !== ''): ?>
      <div class="ad-inline-wrap"><?= $adInlineHtml ?></div>
    <?php endif; ?>

    <!-- 該規則完整原始碼（隱藏，供詳情模態讀取） -->
    <pre class="rule-source" id="src-<?= e($p['id']) ?>" hidden><?= e($p['raw']) ?></pre>
    <?php endforeach; ?>
  </section>

  <!-- 空狀態 -->
  <div class="empty ios-glass" id="empty-state" style="display:none;">
    <div class="emoji">🛸</div>
    <h3>找不到符合的規則</h3>
    <p>試試更換關鍵字或清除篩選標籤。</p>
    <button class="btn-primary ios-btn" onclick="resetFilters()">重置所有篩選條件</button>
  </div>

  <!-- 頁尾廣告 -->
  <?= $adFooterHtml ?>

  <!-- 頁尾 -->
  <footer class="site-footer">
    <div class="row">
      <span>🧩 <?= e($site['site_name']) ?></span><span>·</span>
      <span>資料更新：<span style="font-family:ui-monospace,Menlo,monospace;color:#67e8f9;"><?= e($now) ?></span></span>
      <?php if (SITE_REPO !== ''): ?><span>·</span><a href="<?= e(SITE_REPO) ?>" target="_blank" rel="noopener noreferrer">GitHub</a><?php endif; ?>
    </div>
    <p style="margin-top:8px;opacity:0.75;">規則僅供學習與個人使用；本站採純檔案儲存，無資料庫。</p>
  </footer>
</main>

  <?php if ($adRightHtml !== ''): ?>
    <aside class="ad-rail ad-rail-right" aria-label="右側廣告"><?= $adRightHtml ?></aside>
  <?php endif; ?>
</div><!-- .site-layout -->

<!-- 詳情模態視窗 -->
<div class="modal-overlay" id="modal-overlay" hidden>
  <div class="modal-panel ios-glass" role="dialog" aria-modal="true">
    <button class="modal-close" id="modal-close" aria-label="關閉">✕</button>

    <div class="modal-head">
      <div class="modal-icon" id="m-icon">🛡️</div>
      <div class="modal-head-text">
        <div class="modal-title-row">
          <h3 id="m-title"></h3>
          <span class="modal-badge" id="m-badge"><?= e($site['card_type']) ?></span>
          <span class="modal-version" id="m-version"></span>
        </div>
        <div class="modal-sub" id="m-sub"></div>
      </div>
    </div>

    <p class="modal-desc" id="m-desc"></p>

    <div class="modal-stats">
      <div class="stat-box">
        <div class="stat-label">分流與攔截規則</div>
        <div class="stat-value stat-amber" id="m-count"></div>
      </div>
      <div class="stat-box">
        <div class="stat-label" id="m-mitm-label"><?= e($site['mitm_label']) ?> 證書解密</div>
        <div class="stat-value" id="m-mitm"></div>
      </div>
    </div>

    <?= $adModalHtml ?>

    <div class="modal-hosts" id="m-hosts-wrap" hidden>
      <div class="hosts-label" id="m-hosts-label"><?= e($site['mitm_label']) ?> 解密主機名 (Hostname)：</div>
      <div class="hosts-box" id="m-hosts"></div>
    </div>

    <div class="preview-head">
      <span id="m-preview-label">覆寫源碼預覽（.conf）：</span>
      <button class="copy-link" id="m-copy-src">複製完整源碼</button>
    </div>
    <pre class="modal-code" id="m-code"></pre>

    <div class="modal-actions">
      <button class="ghost-btn" id="m-feedback">💬 反饋此規則</button>
      <button class="ghost-btn" id="m-gen">🔗 生成安裝連結</button>
      <button class="ghost-btn" id="m-copy-link">📋 複製規則連結</button>
      <a class="primary-btn" id="m-install" href="#">⚡ 匯入 <?= e($site['install_label']) ?></a>
    </div>
  </div>
</div>
<!--
該專案由 TManOxO 及 AI 建立而成
作者 Github: @TManOxO
專案倉庫：TManOxO/Omni-AIO-Hub
本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
-->
<!-- 底部 Dock（項目可在「站點設定」新增／刪除／修改） -->
<nav class="dock">
  <div class="dock-inner">
    <?php foreach ($site['dock_items'] as $dItem): ?>
      <?php if (!empty($dItem['admin_only']) && !$isLogin) continue; ?>
      <?php $dIcon = site_icon_html((string)$dItem['icon']); ?>
      <div class="dock-item">
        <?php if ($dItem['action'] === 'home'): ?>
          <button onclick="resetFilters()"><span><?= $dIcon ?></span><span class="hidden sm:inline"><?= e($dItem['label']) ?></span></button>
        <?php elseif ($dItem['action'] === 'search'): ?>
          <button onclick="document.getElementById('search-input').focus()"><span><?= $dIcon ?></span><span class="hidden sm:inline"><?= e($dItem['label']) ?></span></button>
        <?php else: ?>
          <a href="<?= e($dItem['href'] !== '' ? $dItem['href'] : '#') ?>"><span><?= $dIcon ?></span><span class="hidden sm:inline"><?= e($dItem['label']) ?></span></a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</nav>

<script>
let activeCat = '全部';
let sortMode = 'default';
let currentRule = null;

const REPO_URL = <?= json_encode(SITE_REPO, JSON_UNESCAPED_SLASHES) ?>;
const MITM_LABEL = <?= json_encode($site['mitm_label'], JSON_UNESCAPED_UNICODE) ?>;

function selectCategory(btn) {
  activeCat = btn.dataset.cat;
  document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  applyFilters();
}

function setSort(mode) {
  sortMode = mode;
  document.getElementById('sort-default').classList.toggle('active', mode === 'default');
  document.getElementById('sort-name').classList.toggle('active', mode === 'name');
  applyFilters();
}

function applyFilters() {
  const q = document.getElementById('search-input').value.trim().toLowerCase();
  const cards = Array.from(document.querySelectorAll('.plugin-card'));
  let visible = 0;

  cards.forEach(card => {
    const hay = [card.dataset.name, card.dataset.desc, card.dataset.author, card.dataset.tags, card.dataset.category].join(' ').toLowerCase();
    let cardCats = [];
    try { cardCats = JSON.parse(card.dataset.categories || '[]'); } catch (err) { cardCats = [card.dataset.category]; }
    const matchCat = activeCat === '全部' || cardCats.includes(activeCat);
    const matchQ = q === '' || hay.includes(q);
    if (matchCat && matchQ) { card.style.display = ''; visible++; }
    else { card.style.display = 'none'; }
  });

  if (sortMode === 'name') {
    const grid = document.getElementById('plugin-grid');
    cards.sort((a, b) => a.dataset.name.localeCompare(b.dataset.name, 'zh-Hant'));
    cards.forEach(c => grid.appendChild(c));
  }

  document.getElementById('empty-state').style.display = visible === 0 ? '' : 'none';
  document.getElementById('counter-label').textContent = (activeCat === '全部' ? '全部' : activeCat) + ' · ' + visible + ' 條規則';
  document.getElementById('island-count').textContent = visible;
}

function resetFilters() {
  document.getElementById('search-input').value = '';
  activeCat = '全部';
  document.querySelectorAll('.cat-pill').forEach(b => b.classList.toggle('active', b.dataset.cat === '全部'));
  applyFilters();
}

function copyText(text, btn) {
  if (!text) { alert('此規則尚未設定連結。'); return; }
  navigator.clipboard.writeText(text).then(() => {
    if (btn) {
      const old = btn.textContent;
      btn.textContent = '✅ 已複製';
      setTimeout(() => btn.textContent = old, 1500);
    }
  });
}
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
/* ---------- 詳情模態視窗 ---------- */
const overlay = document.getElementById('modal-overlay');

/**
 * 判斷規則檔類型（顯示於源碼預覽標題括號內）：
 * 1. 優先看規則網址的副檔名：.conf → conf、.sgmodule → sgmodule。
 * 2. 網址沒有明確副檔名時，依本體特徵推斷：模組常見 #! 標頭或 [Script] / [MITM] 等區段。
 * 3. 皆無法判斷時退回 .conf。
 */
function detectRuleExt(url, body) {
  const path = (url || '').split('#')[0].split('?')[0];
  const m = path.match(/\.([a-z0-9]+)$/i);
  if (m) {
    const ext = m[1].toLowerCase();
    if (ext === 'conf' || ext === 'sgmodule') return ext;
  }
  if (/^\s*#!/.test(body || '') || /\[(Script|MITM|URL Rewrite|Header Rewrite|Map Local|Map Remote)\]/i.test(body || '')) {
    return 'sgmodule';
  }
  return 'conf';
}

/**
 * 預覽／複製用：把 metadata 區塊的 @ 欄位與分隔線加上 # 變註解，
 * 避免整段貼進 Shadowrocket／Surge 等軟件時，把 @name: 等行當成規則一起運行。
 * 僅改顯示與複製內容，磁碟上的原始規則檔不變。
 */
function commentRuleMeta(raw) {
  const lines = (raw || '').split(/\r\n|\r|\n/);
  let metaDone = false;
  return lines.map(function (line) {
    if (!metaDone) {
      if (line.trim() === '---') {
        metaDone = true;
        return '#' + line;
      }
      if (/^\s*@[a-zA-Z_]+\s*:/.test(line)) {
        return '#' + line;
      }
    }
    return line;
  }).join('\n');
}

function hexToRgba(hex, alpha) {
  if (!hex || !/^#[0-9a-fA-F]{6}$/.test(hex)) return 'transparent';
  const r = parseInt(hex.slice(1, 3), 16);
  const g = parseInt(hex.slice(3, 5), 16);
  const b = parseInt(hex.slice(5, 7), 16);
  return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
}

function paintLabel(el, color) {
  if (!color || !/^#[0-9a-fA-F]{6}$/.test(color)) {
    el.style.color = '';
    el.style.background = '';
    el.style.borderColor = '';
    return;
  }
  el.style.color = color;
  el.style.background = hexToRgba(color, 0.15);
  el.style.borderColor = hexToRgba(color, 0.45);
}

function openModal(card) {
  const d = card.dataset;
  currentRule = d;

  document.getElementById('m-title').textContent = d.name;
  document.getElementById('m-sub').textContent = '作者: @' + d.author + ' · 更新於 ' + d.date;
  document.getElementById('m-desc').textContent = d.desc || '（尚無描述）';
  document.getElementById('m-version').textContent = d.version ? ('v' + d.version) : '';
  document.getElementById('m-version').style.display = d.version ? '' : 'none';

  const badge = document.getElementById('m-badge');
  badge.textContent = d.cardtype || '';
  paintLabel(badge, d.cardtypecolor);

  const mitmLabel = d.mitmlabel || MITM_LABEL;
  document.getElementById('m-mitm-label').textContent = mitmLabel + ' 證書解密';
  document.getElementById('m-hosts-label').textContent = mitmLabel + ' 解密主機名 (Hostname)：';

  document.getElementById('m-count').textContent = d.count + ' 條規則';

  const mitmWrap = document.getElementById('m-hosts-wrap');
  const hostsBox = document.getElementById('m-hosts');
  if (d.mitm === 'yes') {
    document.getElementById('m-mitm').textContent = '需要開啟';
    document.getElementById('m-mitm').classList.add('stat-green');
    const hosts = (d.hosts || '').split(/[\n,，]+/).map(h => h.trim()).filter(Boolean);
    if (hosts.length) {
      hostsBox.textContent = hosts.join(' · ');
      mitmWrap.hidden = false;
    } else {
      mitmWrap.hidden = true;
    }
  } else {
    document.getElementById('m-mitm').textContent = '無需 ' + mitmLabel;
    document.getElementById('m-mitm').classList.add('stat-green');
    mitmWrap.hidden = true;
  }

  // 圖示
  const iconEl = document.getElementById('m-icon');
  if (d.icon) {
    iconEl.innerHTML = '<img src="' + d.icon + '" alt="" onerror="this.outerHTML=\'🛡️\'">';
  } else {
    iconEl.textContent = '🛡️';
  }

  // 原始碼（metadata 顯示時加上 # 註解；依規則網址副檔名切換 .conf / .sgmodule）
  const srcEl = document.getElementById('src-' + d.id);
  const rawCode = srcEl ? srcEl.textContent : '';
  document.getElementById('m-code').textContent = commentRuleMeta(rawCode);
  document.getElementById('m-preview-label').textContent = '覆寫源碼預覽（.' + detectRuleExt(d.url, rawCode) + '）：';
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
  // 底部按鈕
  const installBtn = document.getElementById('m-install');
  if (d.install) {
    installBtn.href = d.install;
    installBtn.style.display = '';
  } else {
    installBtn.removeAttribute('href');
    installBtn.style.display = 'none';
  }

  overlay.hidden = false;
  document.body.style.overflow = 'hidden';
  // 通知 ads.js：彈窗已打開，現在才載入 modal 內的廣告
  document.dispatchEvent(new CustomEvent('sr:modal-open', {detail: {root: overlay}}));
}

function closeModal() {
  overlay.hidden = true;
  document.body.style.overflow = '';
  currentRule = null;
}

document.querySelectorAll('.plugin-card').forEach(card => {
  card.addEventListener('click', () => openModal(card));
});

document.getElementById('modal-close').addEventListener('click', closeModal);
overlay.addEventListener('click', e => { if (e.target === overlay) closeModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

document.getElementById('m-copy-src').addEventListener('click', function () {
  copyText(document.getElementById('m-code').textContent, this);
});
document.getElementById('m-copy-link').addEventListener('click', function () {
  copyText(currentRule ? currentRule.url : '', this);
});
document.getElementById('m-gen').addEventListener('click', function () {
  copyText(currentRule ? currentRule.install : '', this);
});
document.getElementById('m-feedback').addEventListener('click', function () {
  // 優先使用規則自訂的回饋／GitHub 倉庫網址，留空才退回 config.php 的 SITE_REPO
  const target = (currentRule && currentRule.repo) ? currentRule.repo : REPO_URL;
  if (target) {
    window.open(target, '_blank', 'noopener');
  } else {
    alert('此規則尚未設定回饋連結（可於規則編輯頁的「回饋連結／GitHub 倉庫網址」填入，或於 config.php 的 SITE_REPO 設定）。');
  }
});

// 卡片滑鼠聚光
// v9.2：分頁 tabs 按鈕 → 以 ?section=<id> 進入對應分頁（與原本 pills 連線完全等價）
// v9.3：改回 .cat-pill 連結列，連結本身已可直接跳轉；以下保留舊 .tab-btn 的處理，令舊版分頁按鈕仍可運作
(() => {
  const nav = document.getElementById('tabNav');
  if (!nav) return;
  nav.addEventListener('click', ev => {
    const btn = ev.target.closest('.tab-btn');
    if (!btn || !btn.dataset.section) return;
    window.location.href = 'index.php?section=' + encodeURIComponent(btn.dataset.section);
  });
  nav.addEventListener('keydown', ev => {
    if (ev.key !== 'Enter' && ev.key !== ' ') return;
    const btn = ev.target.closest('.tab-btn');
    if (!btn) return;
    ev.preventDefault();
    window.location.href = 'index.php?section=' + encodeURIComponent(btn.dataset.section);
  });
})();

document.addEventListener('mousemove', e => {
  const card = e.target.closest('.plugin-card');
  if (!card) return;
  const r = card.getBoundingClientRect();
  card.style.setProperty('--mouse-x', (e.clientX - r.left) + 'px');
  card.style.setProperty('--mouse-y', (e.clientY - r.top) + 'px');
});
</script>
<!--
該專案由 TManOxO 及 AI 建立而成
作者 Github: @TManOxO
專案倉庫：TManOxO/Omni-AIO-Hub
本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
-->
<script src="assets/ads.js" defer></script>
</body>
</html>
