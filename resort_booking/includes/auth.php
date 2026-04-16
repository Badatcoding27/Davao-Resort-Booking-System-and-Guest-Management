<?php
// ============================================================
//  includes/auth.php  —  Session & auth helpers
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}
function isAdmin(): bool {
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'admin';
}
function isGuest(): bool {
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'guest';
}
function isOwner(): bool {
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'owner';
}
function requireLogin(string $redirect = '/resort_booking/login.php'): void {
    if (!isLoggedIn()) {
        header('Location: ' . $redirect);
        exit;
    }
}
function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}
function requireOwner(): void {
    requireLogin();
    if (!isOwner()) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}
function sendNotification(PDO $db, int $userId, string $message): void {
    $stmt = $db->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)');
    $stmt->execute([$userId, $message]);
}
function loginUser(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email']= $user['email'];
    $_SESSION['user_role'] = $user['role'];
}
function logoutUser(): void {
    $_SESSION = [];
    session_destroy();
}
function currentUser(): array {
    return [
        'id'    => $_SESSION['user_id']    ?? 0,
        'name'  => $_SESSION['user_name']  ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role']  ?? '',
    ];
}
function genBookingRef(): string {
    return 'BK-' . strtoupper(substr(uniqid('', true), -6));
}
function fmtMoney(float $n): string {
    return '₱' . number_format($n, 2);
}
function flash(string $key, string $msg): void {
    $_SESSION['flash'][$key] = $msg;
}
function getFlash(string $key): string {
    $msg = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $msg;
}
