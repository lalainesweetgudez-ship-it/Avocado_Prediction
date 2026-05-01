<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $location): void
{
    header("Location: {$location}");
    exit();
}

function add_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function consume_flash_messages(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);

    return is_array($messages) ? $messages : [];
}

function current_user_id(): ?int
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    return (int) $_SESSION['user_id'];
}

function is_logged_in(): bool
{
    return current_user_id() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        add_flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
}

function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function normalize_name(string $name): string
{
    return trim(preg_replace('/\s+/', ' ', $name));
}

function validate_contact_number(string $contact): bool
{
    return (bool) preg_match('/^09\d{9}$/', $contact);
}

function store_image_upload(array $file): ?string
{
    $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image upload failed. Please try again.');
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Profile images must be 5 MB or smaller.');
    }

    $tmpName = $file['tmp_name'] ?? '';
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('The uploaded image could not be verified.');
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($tmpName) ?: '';

    if (!isset($allowedTypes[$mimeType])) {
        throw new RuntimeException('Only JPG, PNG, and WEBP images are allowed.');
    }

    $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0777, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('The upload folder could not be created.');
    }

    $filename = sprintf(
        '%s_%s.%s',
        date('YmdHis'),
        bin2hex(random_bytes(6)),
        $allowedTypes[$mimeType]
    );

    $absolutePath = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmpName, $absolutePath)) {
        throw new RuntimeException('The image could not be saved.');
    }

    return 'uploads/' . $filename;
}

function build_reset_link(string $token): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/.');

    return sprintf('%s://%s%s/reset_password.php?token=%s', $scheme, $host, $basePath, urlencode($token));
}

