<?php

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_user_id']);
}

function currentAdminUsername(): ?string
{
    $name = $_SESSION['admin_username'] ?? null;

    return is_string($name) && $name !== '' ? $name : null;
}

function requireAdmin(): void
{
    if (isAdminLoggedIn()) {
        return;
    }

    $redirect = $_SERVER['REQUEST_URI'] ?? 'index.php';
    header('Location: login.php?redirect=' . urlencode($redirect));
    exit;
}

function loginAdmin(mysqli $mysqli, string $username, string $password): bool
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return false;
    }

    $stmt = $mysqli->prepare('
        SELECT ID, Username, PasswordHash
        FROM admin_users
        WHERE Username = ? AND Aktiv = 1
        LIMIT 1
    ');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row === null || !password_verify($password, $row['PasswordHash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int)$row['ID'];
    $_SESSION['admin_username'] = $row['Username'];

    return true;
}

function logoutAdmin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }
    session_destroy();
}
