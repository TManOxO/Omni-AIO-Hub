<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

/**
 * 卡片範本（v9.3）
 * ------------------------------------------------------------------
 * 這裡集中存放「新增卡片」「新增分頁」時使用的範本內容，兩個範本來源：
 *   1) dns-leak-guard.txt   → DNS 防泄漏 · 私人 DoH 自定義版
 *   2) example-ad-mitm.txt  → 範例 · 去廣告 MITM 規則
 * 只輸出純文字（@meta 標頭 + --- + 規則本體），由 edit.php 的表單與
 * sections.php 的新分頁種子卡片共用，避免兩邊內容各寫一份而不一致。
 */

/** 回傳所有卡片範本：key => ['label'=>選單文字, 'file'=>種子檔名, 'meta'=>[...], 'body'=>規則本體] */
function card_templates(): array
{
    return [
        'dns' => [
            'label'  => 'DNS 防泄漏 · 私人 DoH 自定義版',
            'file'   => 'template-dns-doh.txt',
            'meta'   => [
                'name'     => 'DNS 防泄漏 · 私人 DoH 自定義版',
                'author'   => 'admin',
                'version'  => '1.0.0',
                'category' => 'DNS 隱私',
                'icon'     => '',
                'url'      => '',
                'install'  => '',
                'mitm'     => 'no',
                'hosts'    => '',
                'desc'     => '純自訂私人 DoH 版：依域名、IPv4、IPv6 分流，海外與國內代理／直連分流，不含公共上游；僅供參考，請依自身節點與需求調整。',
            ],
            'body'   => "# 範例規則本體（上傳前請改寫為你自己的規則）\n"
                . "DOMAIN-SUFFIX,example.com,Proxy\n"
                . "IP-CIDR,1.1.1.1/32,Direct,no-resolve\n",
        ],
        'admitm' => [
            'label'  => '範例 · 去廣告 MITM 規則',
            'file'   => 'template-ad-mitm.txt',
            'meta'   => [
                'name'     => '範例 · 去廣告 MITM 規則',
                'author'   => 'admin',
                'version'  => '2.0.0',
                'category' => '去廣告',
                'icon'     => '',
                'url'      => '',
                'install'  => '',
                'mitm'     => 'yes',
                'hosts'    => 'api.example.com, www.example.com, example.com',
                'desc'     => '範例 MITM 規則：示範需要開啟 MITM 憑證解密的去廣告套用方式，實際域名、主機名與規則請依專案需求調整。',
            ],
            'body'   => "# 範例規則本體（上傳前請改寫為你自己的規則）\n"
                . "DOMAIN-SUFFIX,ads.example.com,Reject\n"
                . "URL-REGEX,example.com/ad,Reject\n"
                . "HOST-SUFFIX,tracker.example.com,Reject\n",
        ],
    ];
}

/** 基本空白範本（新增卡片時的預設起點，內容與 v9.2 相同） */
function card_template_basic(): array
{
    return [
        'name'    => '範例 · 新規則',
        'author'  => 'admin',
        'version' => '1.0.0',
        'desc'    => '範例卡片：請改寫成你自己的規則說明，儲存前可自由修改。',
        'mitm'    => 'no',
        'hosts'   => '',
        'body'    => "# 範例規則本體（儲存前請改寫成你自己的規則）\n"
            . "DOMAIN-SUFFIX,example.com,Proxy\n"
            . "IP-CIDR,1.1.1.1/32,Direct,no-resolve\n"
            . "URL-REGEX,example.com/ad,Reject\n",
    ];
}
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

/**
 * 把範本組成完整卡片檔內容（@name … @desc + --- + 本體）
 * $overrides 可覆寫 meta（例如新分頁時把 @category 換成「<分頁名> 規則」）
 */
function card_template_text(string $key, array $overrides = [], ?string $date = null): string
{
    $templates = card_templates();
    if (!isset($templates[$key])) return '';
    $t = $templates[$key];
    $meta = array_merge($t['meta'], $overrides);
    $date = $date !== null ? $date : date('Y-m-d');

    $head  = "@name: " . $meta['name'] . "\n"
        . "@author: " . $meta['author'] . "\n"
        . "@version: " . $meta['version'] . "\n"
        . "@category: " . $meta['category'] . "\n"
        . "@icon: " . $meta['icon'] . "\n"
        . "@date: " . $date . "\n"
        . "@url: " . $meta['url'] . "\n"
        . "@install: " . $meta['install'] . "\n"
        . "@mitm: " . $meta['mitm'] . "\n";
    if ($meta['mitm'] === 'yes' && trim((string)$meta['hosts']) !== '') {
        $head .= "@hosts: " . $meta['hosts'] . "\n";
    }
    $head .= "@desc: " . $meta['desc'] . "\n";

    return $head . "---\n" . $t['body'];
}
