<?php
/**
 * Manajemen sesi & penjaga akses
 */
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- Pelanggan ---------- */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    static $u = null;
    if ($u === null) {
        $stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $u = $stmt->fetch() ?: null;
    }
    return $u;
}

function require_user(): array
{
    $u = current_user();
    if (!$u) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
    return $u;
}

/* ---------- Admin ---------- */
function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) return null;
    static $a = null;
    if ($a === null) {
        $stmt = db()->prepare("SELECT * FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $a = $stmt->fetch() ?: null;
    }
    return $a;
}

function require_admin(): array
{
    $a = current_admin();
    if (!$a) {
        header('Location: ' . base_url('admin_login.php'));
        exit;
    }
    return $a;
}

/* ---------- URL dasar (agar path konsisten di subfolder) ---------- */
function base_url(string $path = ''): string
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    // Naik dari /dashboard atau /admin ke root proyek bila perlu
    $dir = preg_replace('#/(dashboard|admin)$#', '', $dir);
    return ($dir ?: '') . '/' . ltrim($path, '/');
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $s = '';
    foreach (array_slice($parts, 0, 2) as $p) $s .= mb_strtoupper(mb_substr($p, 0, 1));
    return $s ?: 'U';
}
