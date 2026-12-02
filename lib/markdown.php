<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

/**
 * lib/markdown.php — 極簡 Markdown 渲染（v9.4）
 * ------------------------------------------------------------------
 * 只支援「基本 Markdown」，用於「首頁分頁」文案與站點設定的即時預覽：
 *   # / ## / ### 標題、- 或 * 無序清單、1. 有序清單、**粗體**、*斜體*、
 *   `行內程式碼`、[文字](網址) 連結、空行分段、段落內換行。
 * 目的：管理員在「站點設定」用 Markdown 寫首頁分頁文案，前台安全輸出成 HTML。
 * 所有輸入先 htmlspecialchars，再組標籤，避免 XSS；連結只允許 http(s)、mailto、相對路徑。
 */

/** 行內樣式：粗體、斜體、行內程式碼、連結（輸入已轉義） */
function md_basic_inline(string $text): string
{
    // `code`
    $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);
    // **粗體**
    $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text);
    // *斜體*（避免吃掉已產生的標籤，只處理不含 < 的片段）
    $text = preg_replace('/\*([^*<>]+)\*/', '<em>$1</em>', $text);
    // [文字](網址)
    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', static function ($m) {
        $href = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        if (!preg_match('#^(https?://|mailto:|/|\#)#i', $href)) return $m[0];
        return '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer nofollow">' . $m[1] . '</a>';
    }, $text);
    return $text;
}

/** 把基本 Markdown 轉成安全 HTML */
function md_basic_render(string $md): string
{
    $md = str_replace(["\r\n", "\r"], "\n", $md);
    if (trim($md) === '') return '';

    $lines = explode("\n", $md);
    $html = [];
    $listTag = '';      // '' / 'ul' / 'ol'
    $para = [];         // 目前段落的行

    $flushPara = static function () use (&$para, &$html) {
        if (!$para) return;
        $html[] = '<p>' . implode('<br>', array_map('md_basic_inline', $para)) . '</p>';
        $para = [];
    };
    $closeList = static function () use (&$listTag, &$html) {
        if ($listTag !== '') {
            $html[] = '</' . $listTag . '>';
            $listTag = '';
        }
    };

    foreach ($lines as $line) {
        $raw = $line;
        $trim = trim($raw);

        // 空行：結束段落與清單
        if ($trim === '') {
            $flushPara();
            $closeList();
            continue;
        }

        // 標題 # ~ ######
        if (preg_match('/^(#{1,6})\s+(.*)$/', $trim, $m)) {
            $flushPara();
            $closeList();
            $level = strlen($m[1]);
            $html[] = '<h' . $level . '>' . md_basic_inline(htmlspecialchars($m[2], ENT_QUOTES, 'UTF-8')) . '</h' . $level . '>';
            continue;
        }

        // 分隔線 --- / ***
        if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $trim)) {
            $flushPara();
            $closeList();
            $html[] = '<hr>';
            continue;
        }

        // 無序清單 - * +
        if (preg_match('/^[-*+]\s+(.*)$/', $trim, $m)) {
            $flushPara();
            if ($listTag !== 'ul') { $closeList(); $html[] = '<ul>'; $listTag = 'ul'; }
            $html[] = '<li>' . md_basic_inline(htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8')) . '</li>';
            continue;
        }

        // 有序清單 1. 2)
        if (preg_match('/^\d+[.)]\s+(.*)$/', $trim, $m)) {
            $flushPara();
            if ($listTag !== 'ol') { $closeList(); $html[] = '<ol>'; $listTag = 'ol'; }
            $html[] = '<li>' . md_basic_inline(htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8')) . '</li>';
            continue;
        }

        // 普通文字：先結束清單，再累積成段落
        $closeList();
        $para[] = htmlspecialchars($trim, ENT_QUOTES, 'UTF-8');
    }
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

    $flushPara();
    $closeList();
    return implode("\n", $html);
}
