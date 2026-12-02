<?php
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

// lib/auth.php — 登入認證：bcrypt 雜湊、Session 指紋、閒置逾時
require_once __DIR__ . '/../config.php';

function auth_check_login(): bool {
    if (!file_exists(PASSHASH_FILE)) return false;
    $currentHash = trim(file_get_contents(PASSHASH_FILE));
    if ($currentHash === '') return false;

    // 閒置逾時自動登出
    if (isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > IDLE_TIMEOUT) {
            auth_logout();
            return false;
        }
    }

    // passhash.txt 被替換後，舊 Session 指紋不符即時失效
    if (!isset($_SESSION['passhash_fingerprint']) || $_SESSION['passhash_fingerprint'] !== $currentHash) {
        auth_logout();
        return false;
    }

    $_SESSION['last_activity'] = time();
    return true;
}

function auth_verify_password(string $plainPwd): bool {
    if (!file_exists(PASSHASH_FILE)) return false;
    $hash = trim(file_get_contents(PASSHASH_FILE));
    if ($hash === '') return false;
    return password_verify($plainPwd, $hash);
}

function auth_set_session_fingerprint(): void {
    $h = trim(file_get_contents(PASSHASH_FILE));
    $_SESSION['passhash_fingerprint'] = $h;
    $_SESSION['last_activity'] = time();
}

function auth_logout(): void {
    session_unset();
    session_destroy();
    setcookie(session_name(), '', time() - 3600, '/');
}
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

function auth_require_login(): void {
    if (!auth_check_login()) {
        header('Location: login.php');
        exit;
    }
}
