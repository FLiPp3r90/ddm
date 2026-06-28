<?php

require_once __DIR__ . '/config.php';

/** Hash des initialen Standard-Passworts „changeme“. */
const ADMIN_INITIAL_PASSWORD_HASH = '$2y$10$O6IxbsUEJgtDnoup7MX9AuW9gGQXP.qAiX9z3Tg0qxjv3h/TvUR2q';

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_user_id']);
}

function currentAdminUserId(): ?int
{
    $id = $_SESSION['admin_user_id'] ?? null;

    return is_numeric($id) ? (int)$id : null;
}

function currentAdminUsername(): ?string
{
    $name = $_SESSION['admin_username'] ?? null;

    return is_string($name) && $name !== '' ? $name : null;
}

function mustChangePassword(): bool
{
    return !empty($_SESSION['admin_must_change_password']);
}

function setAdminSession(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int)$user['ID'];
    $_SESSION['admin_username'] = $user['Username'];
    $_SESSION['admin_must_change_password'] = (int)($user['MustChangePassword'] ?? 0) === 1;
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

function requirePasswordChanged(): void
{
    if (!mustChangePassword()) {
        return;
    }

    $script = basename($_SERVER['PHP_SELF'] ?? '');
    if (in_array($script, ['change_password.php', 'logout.php'], true)) {
        return;
    }

    header('Location: change_password.php');
    exit;
}

function loadAdminUserById(mysqli $mysqli, int $id): ?array
{
    $stmt = $mysqli->prepare('
        SELECT ID, Username, Email, PasswordHash, MustChangePassword, Aktiv
        FROM admin_users
        WHERE ID = ?
        LIMIT 1
    ');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc() ?: null;
}

function loginAdmin(mysqli $mysqli, string $username, string $password): bool
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return false;
    }

    $stmt = $mysqli->prepare('
        SELECT ID, Username, Email, PasswordHash, MustChangePassword, Aktiv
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

    if (password_verify($password, ADMIN_INITIAL_PASSWORD_HASH)) {
        $row['MustChangePassword'] = 1;
        $upd = $mysqli->prepare('UPDATE admin_users SET MustChangePassword = 1 WHERE ID = ?');
        $uid = (int)$row['ID'];
        $upd->bind_param('i', $uid);
        $upd->execute();
    }

    setAdminSession($row);

    return true;
}

function loginAdminWithToken(mysqli $mysqli, string $token): bool
{
    $token = trim($token);
    if ($token === '' || strlen($token) > 64) {
        return false;
    }

    $stmt = $mysqli->prepare('
        SELECT ID, Username, Email, PasswordHash, MustChangePassword, Aktiv
        FROM admin_users
        WHERE LoginToken = ?
          AND LoginTokenExpires > NOW()
          AND Aktiv = 1
        LIMIT 1
    ');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row === null) {
        return false;
    }

    $row['MustChangePassword'] = 1;
    setAdminSession($row);

    $clear = $mysqli->prepare('
        UPDATE admin_users
        SET LoginToken = NULL, LoginTokenExpires = NULL, MustChangePassword = 1
        WHERE ID = ?
    ');
    $uid = (int)$row['ID'];
    $clear->bind_param('i', $uid);
    $clear->execute();

    $_SESSION['admin_must_change_password'] = true;

    return true;
}

function validateNewPassword(string $password): ?string
{
    if (strlen($password) < adminPasswordMinLength()) {
        return 'Das Passwort muss mindestens ' . adminPasswordMinLength() . ' Zeichen lang sein.';
    }

    if (password_verify($password, ADMIN_INITIAL_PASSWORD_HASH)) {
        return 'Das initiale Standard-Passwort darf nicht erneut verwendet werden.';
    }

    return null;
}

function updateAdminPassword(mysqli $mysqli, int $userId, string $newPassword, bool $requireOld, ?string $oldPassword = null): ?string
{
    $error = validateNewPassword($newPassword);
    if ($error !== null) {
        return $error;
    }

    $user = loadAdminUserById($mysqli, $userId);
    if ($user === null) {
        return 'Benutzer nicht gefunden.';
    }

    if ($requireOld) {
        if ($oldPassword === null || $oldPassword === '' || !password_verify($oldPassword, $user['PasswordHash'])) {
            return 'Das aktuelle Passwort ist falsch.';
        }
    }

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $mysqli->prepare('
        UPDATE admin_users
        SET PasswordHash = ?, MustChangePassword = 0, LoginToken = NULL, LoginTokenExpires = NULL
        WHERE ID = ?
    ');
    $stmt->bind_param('si', $hash, $userId);
    if (!$stmt->execute()) {
        return 'Passwort konnte nicht gespeichert werden.';
    }

    $_SESSION['admin_must_change_password'] = false;

    return null;
}

function generateLoginTokenForUser(mysqli $mysqli, int $userId): ?string
{
    $token = bin2hex(random_bytes(32));
    $days = loginTokenTtlDays();
    $expires = (new DateTimeImmutable("+{$days} days"))->format('Y-m-d H:i:s');

    $stmt = $mysqli->prepare('
        UPDATE admin_users
        SET LoginToken = ?, LoginTokenExpires = ?, MustChangePassword = 1
        WHERE ID = ? AND Aktiv = 1
    ');
    $stmt->bind_param('ssi', $token, $expires, $userId);
    if (!$stmt->execute() || $stmt->affected_rows === 0) {
        return null;
    }

    return $token;
}

function buildAdminLoginUrl(?string $token = null): string
{
    $url = appBaseUrl() . '/admin/login.php';
    if ($token !== null && $token !== '') {
        $url .= '?token=' . urlencode($token);
    }

    return $url;
}

function createAdminUser(mysqli $mysqli, string $username, string $email): array
{
    $username = trim($username);
    $email = trim($email);

    if ($username === '') {
        return ['ok' => false, 'error' => 'Benutzername ist erforderlich.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Bitte eine gültige E-Mail-Adresse angeben.'];
    }

    $tempPassword = bin2hex(random_bytes(16));
    $hash = password_hash($tempPassword, PASSWORD_DEFAULT);

    $stmt = $mysqli->prepare('
        INSERT INTO admin_users (Username, Email, PasswordHash, MustChangePassword, Aktiv)
        VALUES (?, ?, ?, 1, 1)
    ');
    $stmt->bind_param('sss', $username, $email, $hash);
    if (!$stmt->execute()) {
        if ($mysqli->errno === 1062) {
            return ['ok' => false, 'error' => 'Dieser Benutzername ist bereits vergeben.'];
        }

        return ['ok' => false, 'error' => 'Benutzer konnte nicht angelegt werden.'];
    }

    $userId = (int)$stmt->insert_id;
    $token = generateLoginTokenForUser($mysqli, $userId);
    if ($token === null) {
        return ['ok' => false, 'error' => 'Login-Token konnte nicht erzeugt werden.'];
    }

    require_once __DIR__ . '/mail.php';
    $loginUrl = buildAdminLoginUrl($token);
    $mailSent = sendAdminLoginLinkMail($email, $username, $loginUrl);

    return [
        'ok' => true,
        'user_id' => $userId,
        'mail_sent' => $mailSent,
        'login_url' => $loginUrl,
    ];
}

function resendAdminLoginLink(mysqli $mysqli, int $userId): array
{
    $stmt = $mysqli->prepare('SELECT ID, Username, Email, Aktiv FROM admin_users WHERE ID = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user === null) {
        return ['ok' => false, 'error' => 'Benutzer nicht gefunden.'];
    }

    if ((int)$user['Aktiv'] !== 1) {
        return ['ok' => false, 'error' => 'Inaktive Benutzer erhalten keinen Login-Link.'];
    }

    $email = trim((string)($user['Email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Keine gültige E-Mail-Adresse hinterlegt.'];
    }

    $token = generateLoginTokenForUser($mysqli, $userId);
    if ($token === null) {
        return ['ok' => false, 'error' => 'Login-Token konnte nicht erzeugt werden.'];
    }

    require_once __DIR__ . '/mail.php';
    $loginUrl = buildAdminLoginUrl($token);
    $mailSent = sendAdminLoginLinkMail($email, $user['Username'], $loginUrl);

    return [
        'ok' => true,
        'mail_sent' => $mailSent,
        'login_url' => $loginUrl,
    ];
}

function listAdminUsers(mysqli $mysqli): array
{
    $res = $mysqli->query('
        SELECT ID, Username, Email, MustChangePassword, Aktiv, ErstelltAm,
               (LoginToken IS NOT NULL AND LoginTokenExpires > NOW()) AS HasValidToken
        FROM admin_users
        ORDER BY Username
    ');

    if (!$res) {
        return [];
    }

    return $res->fetch_all(MYSQLI_ASSOC);
}

function countAdminUsers(mysqli $mysqli): int
{
    $res = $mysqli->query('SELECT COUNT(*) AS cnt FROM admin_users');

    return $res ? (int)$res->fetch_assoc()['cnt'] : 0;
}

function countActiveAdminUsers(mysqli $mysqli): int
{
    $res = $mysqli->query('SELECT COUNT(*) AS cnt FROM admin_users WHERE Aktiv = 1');

    return $res ? (int)$res->fetch_assoc()['cnt'] : 0;
}

function deleteAdminUser(mysqli $mysqli, int $userId, int $actingUserId): array
{
    if ($userId === $actingUserId) {
        return ['ok' => false, 'error' => 'Sie können Ihren eigenen Account nicht löschen.'];
    }

    $user = loadAdminUserById($mysqli, $userId);
    if ($user === null) {
        return ['ok' => false, 'error' => 'Benutzer nicht gefunden.'];
    }

    if (countAdminUsers($mysqli) <= 1) {
        return ['ok' => false, 'error' => 'Der letzte Admin-Benutzer kann nicht gelöscht werden.'];
    }

    if ((int)$user['Aktiv'] === 1 && countActiveAdminUsers($mysqli) <= 1) {
        return ['ok' => false, 'error' => 'Der letzte aktive Admin-Benutzer kann nicht gelöscht werden.'];
    }

    $stmt = $mysqli->prepare('DELETE FROM admin_users WHERE ID = ?');
    $stmt->bind_param('i', $userId);
    if (!$stmt->execute() || $stmt->affected_rows === 0) {
        return ['ok' => false, 'error' => 'Benutzer konnte nicht gelöscht werden.'];
    }

    return ['ok' => true];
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
