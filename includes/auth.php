<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';

function db(): PDO {
    global $pdo;
    return $pdo;
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): void {
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (current_user()['role'] !== 'admin') {
        http_response_code(403);
        exit('Admins only.');
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid form token. Go back and try again.');
    }
}

/**
 * Validates and stores an uploaded quiz cover image (max 1 MB, PNG/JPG/GIF/WEBP).
 * Returns relative path 'uploads/...' on success, or null when no file was chosen / on error.
 */
function upload_cover_image(array $file, ?string &$error = null): ?string {
    $error = null;
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        $error = 'Cover image must be 1 MB or smaller.';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        $error = 'Image upload failed. Please try again.';
        return null;
    }
    if (($file['size'] ?? 0) > 1048576) {
        $error = 'Cover image must be 1 MB or smaller.';
        return null;
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = (string)finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }
    if ($mime === '' && function_exists('getimagesize')) {
        $info = @getimagesize($file['tmp_name']);
        if ($info && !empty($info['mime'])) {
            $mime = $info['mime'];
        }
    }

    $origExt = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $validExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!isset($allowedMime[$mime]) || !in_array($origExt, $validExts, true)) {
        $error = 'Only JPG, PNG, GIF, or WEBP images are allowed.';
        return null;
    }

    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $filename = 'quiz_' . bin2hex(random_bytes(8)) . '.' . $allowedMime[$mime];
    $dest = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $error = 'Could not save uploaded image.';
        return null;
    }

    return 'uploads/' . $filename;
}

function delete_cover_image(?string $relativePath): void {
    if (!$relativePath) {
        return;
    }
    if (strpos($relativePath, 'uploads/') !== 0) {
        return;
    }
    $full = __DIR__ . '/../uploads/' . basename($relativePath);
    if (is_file($full)) {
        @unlink($full);
    }
}
