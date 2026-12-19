<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function isValidDate(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

function isOverdue(?string $dueDate, string $statusName): bool
{
    if (empty($dueDate) || in_array($statusName, ['Completed', 'Cancelled'], true)) {
        return false;
    }

    return $dueDate < date('Y-m-d');
}

function isDueSoon(?string $dueDate, string $statusName): bool
{
    if (empty($dueDate) || in_array($statusName, ['Completed', 'Cancelled'], true)) {
        return false;
    }

    $today = date('Y-m-d');
    $nextWeek = date('Y-m-d', strtotime('+7 days'));
    return $dueDate >= $today && $dueDate <= $nextWeek;
}

function formatDate(?string $date): string
{
    if (empty($date)) {
        return '—';
    }

    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if ($dt === false) {
        return e($date);
    }

    return $dt->format('d M Y');
}

function safeColor(?string $color, string $default = '#64748b'): string
{
    if (!empty($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        return $color;
    }

    return $default;
}

function csvSafe($value): string
{
    $str = (string)$value;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }

    return $str;
}
