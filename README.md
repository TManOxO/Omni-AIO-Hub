
# Omni-AIO-Hub

Omni-AIO-Hub 是一個仿 DokuWiki、純檔案儲存、無資料庫的 All-in-One 規則倉庫，版面參考 Rule-Hub 的 iOS 18 暗色毛玻璃風格，介面為繁體中文。點擊卡片會彈出詳情模態視窗：規則條數、MITM 狀態、MITM 主機名稱、原始碼預覽與操作按鈕列。支援多個用戶端分頁（Shadowrocket、Stash…），每個分頁的卡片、分類、站點設定、公告與 Dock 完全獨立。

> PHP 版本建議 7.4 或 8.x；不需要資料庫，也不需要 Composer、Node.js。上傳到任何支援 PHP 的空間就能用，所有資料都是 `data/` 底下的純文字檔與 JSON。

![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php&logoColor=white)
![No Database](https://img.shields.io/badge/database-none-34d399)
![License](https://img.shields.io/badge/license-MIT-0a84ff)

---
- Demo示範： https://demo-hub.1337.edu.kg/index.php

---

<details>
  <summary>目錄</summary>

## 目錄

- [功能](#功能)
- [系統需求](#系統需求)
- [安裝步驟](#安裝步驟)
- [檔案與目錄權限](#檔案與目錄權限)
- [檔案結構](#檔案結構)
- [規則檔格式範例](#規則檔格式範例)
- [日常使用](#日常使用)
- [部署注意事項](#部署注意事項)
- [注意事項](#注意事項)
</details>

<details>
  <summary style="font-size: 32px; font-weight: bold;">功能</summary>

### 核心架構

- 無資料庫：每條規則是 `data/sections_data/<分頁>/pages/*.txt` 純文字檔（舊版為 `data/pages/*.txt`，升級時會自動複製），metadata 用 `@鍵: 值` 開頭，`---` 之後為規則本體。
- 站點文案不限 Shadowrocket，也可用於 Surge 等不同客戶端。

### 登入與安全

- 登入安全：bcrypt 雜湊存 `data/passhash.txt`，Session 記錄雜湊指紋；替換密碼檔後舊 Session 即時失效。
- 閒置 30 分鐘自動登出；Cookie 設 HttpOnly / SameSite，HTTPS 下自動加 Secure。

### 首頁與卡片

- 公開首頁：搜尋、分類篩選、名稱／預設排序、點卡片開詳情模態視窗、複製源碼／連結。
- 源碼預覽標題會依規則網址自動顯示 `.conf` 或 `.sgmodule`（網址無明確副檔名時，依規則本體特徵判斷；皆無法判斷時顯示 `.conf`）。
- 回饋按鈕：每條規則可在編輯頁填寫「回饋連結／GitHub 倉庫網址」（`@repo`），留空則沿用 `config.php` 的 `SITE_REPO`。
- 詳情模態視窗與「複製完整源碼」會把 metadata 區塊的 `@name:`、`@author:` 等行與 `---` 自動加上 `#`（顯示為 `#@name:`、`#---`），避免整段貼進客戶端時 `@` 行被當成規則執行；磁碟上的規則檔本身不變。

### 編輯後台

- 編輯後台：登入後可新增／編輯／刪除卡片；卡片分類改用下拉式選單勾選，一張卡片可屬多個分類；可新增／刪除自訂分類；分類可拖曳排序、可重新命名（重新命名會同步更新所有已歸類卡片的 `@category`）；網頁不提供改密碼介面。
- 卡片標籤：每張卡片可在「編輯 卡片」設定自己的「卡片類型標籤」與「MITM 標籤」，並各自選顏色；文字或顏色一改，旁邊的標籤預覽即時更新；留空時沿用站點設定的預設值。

### 站點設定與分類

- 站點設定（`settings.php`）：站點名稱、副標題、頁面標籤、安裝按鈕軟件名稱、倉庫標題、瀏覽器標題後綴、站點圖案可線上編輯，存 `data/settings.json`；站點圖案可填外部圖示 URL，或直接上傳 PNG／JPG／WebP／GIF（1 MB 以內，存到 `data/site-icon.*`，由 `site-icon.php` 輸出）；另有快速套用軟件名稱按鈕：預設只有 Shadowrocket，可在同一區塊輸入名稱新增、按每顆按鈕右側「×」刪除（清單存 `data/presets.json`，只填欄位，仍需儲存）。
- 首頁文案支援基本 Markdown（`#` 標題、`-` 清單、`**粗體**`、`` `code` ``、`[文字](網址)`），可在站點設定即時編輯及預覽。
- 分類顏色：`category-manage.php` 可為每個分類設定顏色（`data/category-colors.json`）；首頁分類篩選 pills、卡片上的分類標籤與「編輯 卡片」的分類下拉選單都會同步顯示該顏色。`data/categories.json` 仍是原本的字串陣列，舊資料不受影響；分類重新命名時顏色會一起搬移，刪除分類時顏色也會移除。
- 底部 Dock（`settings.php`）：可新增／修改／刪除 dock-item，設定圖示（emoji 或 Font Awesome）、名稱、動作（回到全部規則／聚焦搜尋／開啟連結）與是否僅管理員可見；每個 dock-item 也可用「⠿」拖曳排序。
- Font Awesome 6 透過 jsDelivr CDN 載入，用於公告類型與 Dock 的自訂圖示；若 CDN 不可用，圖示會空白但不影響其他功能。

### 公告

- 公告管理（`settings.php`）：首頁公告可新增、修改、刪除；提示橫幅（banner）的顏色直接由公告類型顏色決定，可即時改成其他顏色；`disclaimer` 玻璃聲明區塊維持 v6 的預設顯示，但顏色固定為 `#fbbf24`，不提供更改顏色（類型管理只保留名稱、圖示與樣式編輯）。每則公告以折疊卡片呈現，摘要顯示「⠿」、序號、類型、公告內容摘要與「編輯 ▾」，展開後才編輯，另有「展開全部／收起全部」。公告可用「⠿」拖曳把手上下排序（拖曳監聽已改掛在 document，拖出把手仍可追蹤）。公告類型同樣改成折疊列表，可新增／修改／刪除自訂類型，自訂類型可填 Font Awesome 圖示、顏色與顯示樣式（提示橫幅或玻璃卡片），並即時預覽；仍有公告使用中的類型不可刪除。

### AdSense／第三方廣告

- AdSense／第三方廣告（`settings.php`）：可填 AdSense publisher ID（預設留空，由管理員自行填寫；也接受 `pub-` 或純數字，儲存時自動補成 `ca-pub-`），並控制是否輸出 Auto-ads；六個廣告位置（首頁上方橫幅、卡片之間原生、預覽彈窗、頁尾、左側垂直、右側垂直）各自有啟用開關與四種模式：固定單一 AdSense slot、多 slot 隨機（A/B 測試）、AdSense 優先＋第三方 fallback、純第三方。設定存 `data/ads.json`，不寫入 `settings.json`。
- AdSense 驗證面板的三個選項旁都有 Google 官方說明連結；三個 textarea 區塊使用與「廣告位置列表」相同的 `<details class="type-fold">`／`type-summary`／`type-body` 可收合卡片排版，預設全部收起，點 summary 才展開。
- AdSense 驗證資訊：設定頁使用三選一單選介面，每個選項下方都有獨立的預覽／可編輯文字框、狀態標示與一鍵複製：① AdSense script 片段（輸出到全站 `<head>`）、② Ads.txt（儲存後自動在網站根目錄建立／更新 `ads.txt`，不需手動上傳）、③ `google-adsense-account` meta 標籤（輸出到全站 `<head>`）。未填 publisher 時三個 textarea 保持空白；填入後，未開啟自訂模式時三個 textarea 維持唯讀並依 publisher ID 自動生成；勾選「自訂程式碼模式」後三框全部開放編輯，每段可用「完成編輯／編輯此段」單獨鎖定或解鎖；取消自訂會重新生成。
- 廣告載入策略：`assets/ads.js` 以 IntersectionObserver 延遲載入；預覽彈窗內的廣告只在開啟彈窗後載入；同一位置只初始化一組廣告，AdSense 與第三方 fallback 不會重疊；AdSense 回報 unfilled 或長時間沒有填充時會收合空白版位。左右側欄用 `position: static` 跟著頁面滾動，不用 `position: fixed` 懸浮，螢幕寬度小於 1200px 時自動隱藏。

> AdSense 審批、廣告填充與收益由 Google 決定；本專案只提供較保守的版位與延遲載入邏輯，不保證審批或收益。使用手動 slot 時建議在 AdSense 後台關閉 Auto-ads，避免廣告密度過高。

### 軟件分頁

- 軟件分頁：首頁先顯示「選擇軟件」畫面，訪客揀一個分頁（例如 Shadowrocket／Surge）後才看到該分頁的卡片；每個分頁的卡片、分類、站點設定、公告、Dock 與站點圖案都是獨立保存（`data/sections_data/<分頁>/`），管理員改其中一個分頁不會影響其他分頁。分頁按鈕可新增／刪除／重新命名／自訂顏色，並可用「⠿」拖曳排序；顏色與順序同步顯示在首頁分頁列。
- 新增分頁時會自動放入兩張範本卡片（DNS 防泄漏、去廣告 MITM）作為參考；新增卡片時也可從範本下拉選單快速填入欄位（只會預填，仍需按「儲存卡片」）。

</details>

<details>
  <summary>系統需求</summary>

## 系統需求

| 項目 | 需求 | 備註 |
| --- | --- | --- |
| PHP | **7.4 或以上**（建議 8.1 – 8.3） | 專案使用箭頭函式（`fn()`）與型別宣告，因此 7.4 是最低要求；本專案在 PHP 8.4 亦已實測 |
| 資料庫 | **不需要** | 純檔案儲存 |
| Composer / Node.js | **不需要** | 沒有任何套件管理相依 |
| Web 伺服器 | Apache（建議）／ Nginx ／ PHP 內建伺服器 | Apache 需要 `mod_rewrite`、`mod_headers` 才會套用 `.htaccess` 規則 |
| PHP 擴充 | `json`、`session`（PHP 內建，一般預設已有） | 見下方說明 |
| 選用擴充 | `mbstring` | 有助於處理中文分頁名稱；沒有也會自動 fallback |
| 選用擴充 | `openssl` | 只在主機處理 HTTPS 時需要，PHP 本身不強制 |
| 磁碟 | 視規則數量而定 | 每張卡片一個數 KB 的純文字檔 |

**不需要的擴充**：`mysqli` / `pdo_mysql`、`gd`（上傳站點圖案只用 `getimagesize()` 讀尺寸，不需要 GD）、`zip`、`curl`。

**PHP 版本相關功能對照**

- PHP 7.4：`fn()` 箭頭函式、`??`、型別宣告 → 本專案最低要求。
- PHP 8.0 以上：完全可用（本專案避開了 PHP 8 專屬語法，因此向下相容）。
- 如果主機仍是 PHP 7.2／7.3，會因為箭頭函式直接 Parse error，請升級。
</details>

<details>
  <summary>安裝步驟</summary>

## 安裝步驟

### 1. 上傳檔案

將整個資料夾上傳到網站根目錄（例如 `public_html/`、`/var/www/html/`），或上傳到子目錄（例如 `/rule-hub/`）都可以，程式使用相對路徑，不綁死網域。

### 2. 建立 `data/` 並給予寫入權限

`data/` 不會隨套件附上（因為裡面有密碼雜湊與你的規則），第一次開啟網站時程式會自動建立。**但前提是網站根目錄要能被 PHP 寫入**。如果主機根目錄不允許寫入，請先手動建立：

```bash
mkdir -p data
chown -R www-data:www-data data     # www-data 換成你主機的 PHP 執行使用者
chmod 700 data
```

> Synology Web Station：用 File Station 建立 `data` 資料夾，右鍵 → 內容 → 權限，給 `http`（或 `httpd`）使用者「讀取／寫入」。

<details>
  <summary>Synology 文件夾權限建議（Synology ACL，http 使用者）</summary>

- 網站根目錄（PHP、CSS）：讀取全部勾選；管理權限全部不勾。
- `data/` 與 `data/pages/`：可讀、可寫、可刪除個別檔案；不需勾「刪除子資料夾及檔案」以外的進階寫入屬性。

<details>
  <summary>權限設定（http 使用者）</summary>

- 繼承自：`<無>`
- 類型：允許
- 套用至：全部
</details>

<details>
  <summary>管理：全部不勾</summary>

- ☐ 變更權限
- ☐ 取得擁有權
</details>

<details>
  <summary>讀取：全部勾選</summary>

- ✅ 周遊資料夾/執行檔案
- ✅ 列出資料夾/讀取資料
- ✅ 讀取屬性
- ✅ 讀取擴充屬性
- ✅ 讀取權限
</details>

<details>
  <summary>寫入</summary>

- ✅ 建立檔案/寫入資料
- ✅ 建立資料夾/附加資料
- ☐ 寫入屬性
- ☐ 寫入擴充屬性
- ☐ 刪除子資料夾及檔案
- ✅ 刪除
</details>
</details>

> cPanel / DirectAdmin：用「檔案管理員」把 `data` 權限設為 `0755` 或 `0700`（視主機執行使用者而定）。

### 3. 產生管理密碼

瀏覽器打開：

```
https://你的網址/make-hash.php?pwd=你的管理密碼
```

- 首次會產生 `data/passhash.txt`（bcrypt 雜湊）。
- 若檔案已存在，為安全起見**拒絕覆寫**；要換密碼請先用檔案管理員刪除 `data/passhash.txt`，再重跑本檔。
- **成功後請立刻刪除或改名 `make-hash.php`**，不要長期留在公開網站。

### 4. 登入

打開 `login.php` 輸入密碼登入，即可新增／編輯卡片、管理分類；登入後可從右上角「⚙ 站點設定」修改站點文案、公告類型與公告排序、底部 Dock 與 Dock 排序（v9 起寫入目前分頁的 `data/sections_data/<分頁>/settings.json`，同樣需要 `data/` 寫入權限）。

### 5. 基本設定

- `config.php`：`SITE_NAME`、`SITE_SUBTITLE`、`SITE_TAG`、`SITE_REPO`（你的 GitHub 倉庫網址，留空則不顯示「回饋」按鈕）。
- 「站點設定」：站名、副標題、站點圖案、首頁分頁文案、公告、底部 Dock、軟體分頁按鈕。
- 想加新軟體（例如 Surge）：站點設定 → 軟體分頁按鈕 → 輸入名稱＋顏色 → 新增；新分頁會自動放入兩張範本卡片（DNS 防泄漏、去廣告 MITM）作為參考。

### 部署步驟（alwaysdata / PHP 虛擬主機）

1. 將整個資料夾上傳到網站根目錄，PHP 版本建議 7.4 或 8.x。
2. 確認 `data/` 目錄可被 PHP 寫入（http 使用者給讀＋寫＋刪檔權限；根目錄 PHP 檔案唯讀即可）。
3. 瀏覽器打開：`https://你的網址/make-hash.php?pwd=你的管理密碼`
   - 首次會產生 `data/passhash.txt`。
   - 若檔案已存在，為安全起見拒絕覆寫；要換密碼請先用檔案管理員刪除 `data/passhash.txt`，再重跑本檔。
4. 打開 `login.php` 輸入密碼登入，即可新增／編輯卡片、管理分類；登入後可從右上角「⚙ 站點設定」修改站點文案、公告類型與公告排序、底部 Dock 與 Dock 排序（寫入 `data/settings.json`，同樣需要 `data/` 寫入權限）。

### 本機快速試玩（開發用）

```bash
# 需要本機有 PHP 7.4+
php -S 127.0.0.1:8080
# 打開 http://127.0.0.1:8080/make-hash.php?pwd=test123
```

> 使用內建伺服器時 `.htaccess` 不會生效，本機測試無妨，正式上線請用 Apache 或加上 Nginx 規則（見下方）。

### 用 Docker Run 執行（可選）

```bash
docker run -d --name rule-hub -p 8080:80 \
  -v "$PWD":/var/www/html \
  php:8.2-apache
docker exec rule-hub chown -R www-data:www-data /var/www/html/data
```

### 用 Docker Compose 執行（可選）

專案已附 `docker-compose.yml`，將它與網站檔案放在同一層，然後：

```bash
docker compose up -d          # 啟動（背景執行）
docker compose logs -f        # 查看 log
docker compose down           # 停止並移除容器（不會刪除 data/）
```

開啟 `http://localhost:8080/make-hash.php?pwd=你的密碼` 就可以開始使用。

`docker-compose.yml` 內容：

```yaml
services:
  rule-hub:
    image: php:8.2-apache
    container_name: rule-hub
    restart: unless-stopped
    ports:
      - "8080:80"
    environment:
      TZ: Asia/Hong_Kong
    volumes:
      - ./:/var/www/html
    command: >
      bash -c "mkdir -p /var/www/html/data &&
      chown -R www-data:www-data /var/www/html/data &&
      apache2-foreground"
```

> 容器內的 PHP 使用 `www-data`（uid 33）執行，所以啟動時會把 `data/` 的擁有者改成 `www-data`，否則寫不到卡片。第一次執行之後，你主機上的 `data/` 擁有者會變成 `33:33`，用 `sudo chown -R $USER data` 可以改回來。
> 如果 `.htaccess` 沒有生效（`data/` 可以被直接開啟），在容器補開模組再重啟：`docker compose exec rule-hub a2enmod rewrite headers && docker compose restart`。
> Synology NAS 用「Container Manager → 專案 → 新增」，將這段 compose 貼進去、資料夾指向網站目錄即可（記得先備份 `data/`）。
</details>

<details>
  <summary>檔案與目錄權限</summary>

## 檔案與目錄權限

| 路徑 | 需要權限 | 原因 |
| --- | --- | --- |
| `data/`（整個目錄） | **讀 + 寫 + 建立/刪除檔案**（`0700`，擁有者為 PHP 使用者） | 儲存卡片、分類、設定、公告、密碼雜湊、站點圖案 |
| `data/sections_data/<分頁>/` | 同上（程式會自動建立） | 每個分頁的卡片與設定 |
| `data/sections_data/<分頁>/pages/` | 讀 + 寫 + 刪檔 | 每張卡片一個 `.txt` |
| 網站根目錄（`*.php`、`lib/`、`assets/`、`.htaccess`） | **唯讀**（`644`／`755`）即可 | 程式碼不需要寫入，減少被改風險 |
| 網站根目錄本身（`ads.txt` 所在） | 需要**寫入**權限 | 如果你啟用「Ads.txt 驗證」，程式會自動在根目錄建立／更新 `ads.txt`；主機不允許寫入就請手動上傳該檔 |
| `data/passhash.txt` | `0600` | 密碼雜湊，只有 PHP 使用者可讀 |

一鍵指令（Linux，Apache + www-data）：

```bash
# 程式碼保持唯讀
find . -path ./data -prune -o -type f -name '*.php' -exec chmod 644 {} \;
find . -path ./data -prune -o -type d -exec chmod 755 {} \;

# data 目錄給 PHP 使用者獨佔讀寫
chown -R www-data:www-data data
find data -type d -exec chmod 700 {} \;
find data -type f -exec chmod 600 {} \;
```

> 如果你不想「根目錄可寫」，可以放棄自動寫 `ads.txt`，改用「③ 中繼標記」或手動建立 `ads.txt`。
</details>

<details>
  <summary>檔案結構</summary>

## 檔案結構

```
Omni-AIO-Hub/
├── .htaccess              # 根目錄：封鎖 data 外網存取、Cookie 安全標頭
├── docker-compose.yml      # 選用：Docker 快速啟動（php:8.2-apache）
├── index.php              # 公開首頁（分頁選擇畫面、卡片網格、詳情模態視窗）
├── edit.php               # 編輯／新增／刪除規則（需登入）
├── category-manage.php    # 分類新增／刪除／重新命名／拖曳排序（需登入）
├── login.php              # 登入表單
├── logout.php             # 登出
├── make-hash.php          # 產生 bcrypt 密碼雜湊
├── settings.php           # 站點文案、站點圖案、公告類型／公告排序、Dock 管理與拖曳排序（需登入）
├── site-icon.php          # 輸出上傳的站點圖案（讀 data/site-icon.*）
├── config.php             # 全站設定
├── assets/style.css       # 版面樣式
├── assets/ads.js          # AdSense／第三方廣告 lazy 載入器
├── lib/
│   ├── auth.php           # 認證與 Session
│   ├── ads.php            # 廣告設定、AdSense head 輸出與版位 HTML（data/ads.json）
│   ├── site-settings.php  # 站點文案、公告讀寫（每個分頁一份 settings.json）
│   ├── sections.php       # v9 軟體分頁清單、目前分頁與各分頁資料夾（data/sections.json）
│   ├── card-templates.php # 卡片範本（DNS 防泄漏／去廣告 MITM）
│   ├── markdown.php       # 首頁分頁文案的基本 Markdown 渲染
│   ├── presets.php        # 快速套用軟體名稱（與分頁清單共用同一份資料）
│   └── wiki-file.php      # 檔案讀寫、metadata 解析、分類 JSON（按分頁）
└── data/
    ├── .htaccess          # 整個 data 目錄禁止外網存取
    ├── sections.json      # 軟體分頁清單（v9；首次載入自動產生）
    ├── ads.json           # AdSense／第三方廣告設定（全站共用，首次儲存廣告設定後產生）
    ├── passhash.txt       # 密碼雜湊（首次執行 make-hash.php 後產生）
    ├── pages/             # 舊版（v8）規則檔；v9 只作遷移來源，仍保留原檔
    ├── categories.json    # 舊版分類清單（v9 只作遷移來源）
    ├── settings.json      # 舊版站點設定（v9 只作遷移來源）
    ├── site-icon.*        # 舊版全站圖案（v9 分頁未上傳時作為備用）
    └── sections_data/<分頁>/
        ├── pages/             # 該分頁的規則檔（每條一個 .txt）
        ├── categories.json    # 該分頁的分類清單
        ├── category-colors.json # 該分頁的分類顏色（選用）
        ├── settings.json      # 該分頁的站點文案、公告、Dock（選用）
        └── site-icon.*        # 該分頁的站點圖案（選用）
```
</details>

<details>
  <summary>規則檔格式範例</summary>

## 規則檔格式範例

```
@name: DNS 防泄漏 · 私人 DoH 自定義版
@author: admin
@version: 1.0.0
@category: DNS 隱私
@category: 功能增強
@cardtype: Surge 規則
@cardtype_color: #ff8800
@mitmlabel: MITM
@mitmlabel_color: #fcd34d
@icon:
@date: 2026-11-30
@url:
@install:
@repo:
@mitm: no
@hosts:
@desc: 規則描述…
---
DOMAIN-SUFFIX,example.com,Proxy
```

### 欄位說明

| 欄位 | 說明 |
| --- | --- |
| name | 卡片標題 |
| author | 作者，顯示為 @author |
| version | 版本號，選填 |
| category | 分類，一張卡片可寫多條 `@category:` 行（多選分類） |
| cardtype | 此卡片的「卡片類型標籤」文字，留空沿用站點設定 |
| cardtype_color | 卡片類型標籤顏色（`#rrggbb`），留空使用主題預設 |
| mitmlabel | 此卡片的「MITM 標籤」文字，留空沿用站點設定 |
| mitmlabel_color | MITM 標籤顏色（`#rrggbb`），留空使用主題預設 |
| icon | 圖示 URL，留空使用預設盾形圖示 |
| date | 日期，預設當天 |
| url | 規則原始 URL，供「複製規則連結」 |
| install | 用戶端匯入連結（scheme），選填；按鈕文字由站點設定的 `install_label` 決定 |
| repo | 此卡片「反饋此規則」按鈕要開啟的回饋連結／GitHub 倉庫網址；留空沿用 `SITE_REPO` |
| mitm | `yes` 顯示需要 MITM 解密，其餘視為否 |
| hosts | MITM 解密主機名稱，每行一個網域或以逗號分隔；僅 mitm=yes 時顯示 |
| desc | 卡片描述 |

> 規則條數由規則本體的非空、非註解（`#`）行數自動計算，不需手動填寫。
</details>

<details>
  <summary>日常使用</summary>

## 日常使用

| 想做的事 | 去哪 |
| --- | --- |
| 新增／修改卡片 | 登入後「＋ 新增新卡片」；新增時可選擇範本，表單只會預填、仍要按「儲存卡片」 |
| 管理分類（改名／顏色／排序） | 「🏷 分類管理」 |
| 改站名、站點圖案、首頁文案、公告、Dock、廣告 | 「⚙ 站點設定」 |
| 加一個新軟體分頁 | 站點設定 → 軟體分頁按鈕 → 新增（自動帶入兩張範本卡片） |
| 換管理密碼 | 刪除 `data/passhash.txt` → 重跑 `make-hash.php?pwd=新密碼` |
| 備份 | 直接壓縮 `data/`；還原就解壓覆蓋 |
</details>

---

<details>
  <summary>編輯日誌</summary>

### v11.4 追加（切換分頁下拉三條連結文字可自訂）

- 「← 返回上一頁（<分頁 id>）」：括號內容（分頁 id）由系統自動產生、不可改；括號前面嘅文字可在站點設定自訂，預設 `← 返回上一頁`。
- 「← 返回首頁（選擇分頁）」、「⇄ 重新選擇分頁…」兩條同樣可在站點設定自訂全文。
- 設定存各分頁 `settings.json` 的 `switch_prev_label` / `switch_home_label` / `switch_repick_label`；留空自動退回預設文字，唔會出現空白連結。
- 站點設定新增「切換分頁下拉」三個輸入框（返回上一頁／返回首頁／重新選擇分頁）。
- 順帶修復 ⇅ 圓鈕變方型：全站 `style.css` 加 `?v=11.4` 版本參數強制換新快取，並用 `button.sort-dir-toggle`／`#sort-dir` 提高優先權＋inline 幾何樣式鎖定正圓。

### v11.9 追加（站點設定版面調整、移除無效欄位）

- 站點設定頁上下互換：由「分頁管理 → **首頁分頁選擇畫面設定** → 站點文案 → 廣告 → 公告類型 → 公告 → Dock」，把「首頁分頁選擇畫面」卡搬上「站點文案」卡之前，避免兩個容易混淆的區塊睇錯。
- 移除分頁站點文案內的「首頁『選擇你的軟件』文案」欄位（`picker_md`）：分頁層 `settings.json` 的 `picker_md` 前端冇任何輸出點，入口選擇頁實際讀 `data/picker.json`，故屬無效欄位。鍵本身保留在 `site_settings_keys()` 只為相容舊資料，儲存時不再寫入。
- 兩張卡加入註解說明各自的儲存位置與作用範圍（`data/picker.json` vs `data/sections_data/<分頁>/settings.json`）。

### v12.4 追加（入口頁圖案上傳、入口文案修復、站點文案面板改名精簡）

- 「首頁分頁選擇畫面設定」面板（存 `data/picker.json`）：
  - 站點圖案除可填圖片網址，新增**直接上傳圖片**（PNG／JPG／WebP／GIF，1 MB 以內）；上傳後存 `data/picker-icon.*`，由 `site-icon.php?pic=1` 輸出，並加時間戳避免瀏覽器快取舊圖。上傳表單同時改為 `enctype="multipart/form-data"`。
  - 修復「標題文案（支援基本 Markdown）」無法編輯的問題：v11.9 誤把 `picker_md` 從入口面板的 POST 收集清單移除，導致改了文案也寫不進 `data/picker.json`；本版加回並保留原樣（不 trim 破壞 `#` 標題與縮排），未提交時保留舊值。
  - 預設文案改為通用版：頁面標籤預設 `主頁`、副標題預設 `腳本合集 · 一鍵安裝 · 檔案本地同步`；舊 `data/picker.json` 若仍是舊預設字（`Shadowrocket 專屬`／`Shadowrocket 專屬規則合集 …`）會自動換新，管理員自己改過的自訂文字不會被覆蓋。
- 「站點文案」面板（存 `data/sections_data/<分頁>/settings.json`）改名及精簡：
  - 標題改「站點及首頁分頁設定（可用於 Shadowrocket、Surge 等不同軟件，不必侷限單一軟件）」。
  - 「快速套用文案」改「快速套用」；「💾 儲存文案」改「💾 儲存設定」；「站點名稱（SITE_NAME）」改「首頁分頁名稱（SITE_NAME）」。
  - 移除「首頁分頁小標籤文字」與「小標籤圖示」兩欄：分頁層的 `picker_eyebrow`／`picker_icon` 在入口頁冇輸出點（入口頁讀 `data/picker.json` 自己的一組），屬無效欄位；原位置留註解說明，資料鍵保留，舊 `settings.json` 不受影響。


### v12.9 追加（入口頁圖案欄位與站點圖案版面統一）

- 「首頁分頁選擇畫面設定」的站點圖案區塊改成同「站點及首頁分頁設定 › 站點圖案（圖示 URL，或上傳圖片）」一模一樣的版面：左邊圓角預覽（未設定時顯示 🛡️ 盾牌）、右邊圖示 URL 輸入框＋「選擇檔案」上傳列＋兩行說明文字（上傳規則、儲存位置與如何回到預設盾牌）。
- 兩者共用同一組樣式（`.site-icon-editor` / `.site-icon-preview` / `.site-icon-fields` / `.site-icon-upload-row`），只差儲存位置：入口頁存 `data/picker-icon.*`（`site-icon.php?pic=1` 輸出），分頁層存 `data/sections_data/<分頁>/site-icon.*`。


### v13.4 追加（入口頁圖案顯示修復、面板改名、快取版本更新）

- 「首頁分頁選擇畫面（獨立設定）」改名為「**首頁分頁選擇畫面設定**」。
- 修復上傳圖片後入口頁／面板預覽顯示唔到嘅問題：
  - `lib/picker-settings.php` 新增 `picker_icon_file()`（找 `data/picker-icon.*`，取最新一張）與 `picker_icon_url()`（`site_icon` 有值就用該值，留空但已有上傳檔就自動生成 `site-icon.php?pic=1&v=<mtime>`）。
  - `index.php` 的入口頁品牌圖改用 `picker_icon_url()`；`settings.php` 面板預覽亦用同一函式，兩邊行為一致。
  - `site-icon.php` 的 `?pic=1` 在 `data/picker-icon.*` 不存在時，退回 `data/site-icon.*`，避免上傳後仍 404。
  - 清空 URL 後按儲存會沿用已上傳圖片；要完全回到 🛡️ 盾牌需先刪除 `data/picker-icon.*`（面板說明已同步更新）。
- 全站 `assets/style.css?v=11.4` 更新為 `v=13.4`（index.php×2、settings.php、edit.php、category-manage.php、login.php），強制瀏覽器換新 CSS 快取。
</details>

---
<details>
  <summary>部署注意事項</summary>

## 部署注意事項

**1. 一定要封鎖 `data/`**

Apache 已由 `.htaccess` 處理。Nginx 不會讀取 `.htaccess`，請自行加入：

```nginx
location ^~ /data/ { deny all; return 403; }
location ~* ^/(config\.php|lib/) { deny all; return 403; }
```

（`config.php`、`lib/` 直接訪問只會輸出空白，但封鎖更乾淨。）

**2. 使用 HTTPS**

Session Cookie 在 HTTPS 下會自動加上 `Secure`；站點圖案上傳、密碼傳輸都應該走 HTTPS。

**3. GitHub 發佈：千萬不要 commit `data/`**

`data/` 裡面有你的 `passhash.txt`（密碼雜湊）、`ads.json`（publisher ID）與你私人整理的規則。請在 repo 根目錄加入 `.gitignore`：

```gitignore
/data/
/ads.txt
.DS_Store
```

本專案已附一份 `.gitignore`，直接複製到 repo 根目錄即可。

**4. 升級／覆蓋檔案**

只覆蓋 `*.php`、`lib/`、`assets/`、`.htaccess`、`README.md`；**不要覆蓋 `data/`**。舊版（v8 或之前）第一次載入會自動把 `data/pages/*.txt`、`categories.json`、`settings.json` **複製**到 `data/sections_data/shadowrocket/`，原檔保留、不會弄丟卡片，完成後寫入 `data/.sections-migrated` 防止重跑。

**5. 第三方資源**

Font Awesome 6 由 jsDelivr CDN 載入（用於公告／Dock 自訂圖示），CDN 掛掉圖示會空白，但功能不受影響。如果不想依賴 CDN，把 CSS 下載到 `assets/` 再改 `<link>`。
</details>

<details>
  <summary>注意事項</summary>

## 注意事項

- 若使用 Nginx，`.htaccess` 不會生效，請在虛擬主機設定加入：
  ```nginx
  location ~ ^/data/ { return 403; }
  ```
- `make-hash.php` 產生密碼後建議重新命名或刪除，避免長期暴露。
- 規則僅供學習與個人使用，請遵守當地網路法規。
</details>

---

<details>
  <summary>授權</summary>
  
```
本專案採用 MIT License，詳細條款見 [`LICENSE`](LICENSE)。

Copyright (c) 2026 TManOxO

在 MIT 授權下，你可以自由使用、複製、修改、合併、發佈、再授權及販售本專案的程式碼，也可以用在商業用途；唯一的義務是保留原始的著作權聲明與授權聲明。本軟體按「現狀」提供，不附任何明示或默示的擔保。
```

</details>

<details>
  <summary>MIT License</summary>

```
MIT License

Copyright (c) 2026 TManOxO

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

</details>

> （注：部分內容由 AI 生成）
