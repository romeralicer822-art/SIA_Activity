
<?php

require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function current_user(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare(
        "SELECT id, full_name, email, role
         FROM users
         WHERE id = ?"
    );

    $stmt->execute([$_SESSION['user_id']]);

    $user = $stmt->fetch();

    return $user ?: null;
}

function require_login(): array
{
    $user = current_user();

    if (!$user) {
        json_out(['error' => 'Please log in first'], 401);
    }

    return $user;
}

function require_role(string $role): array
{
    $user = require_login();

    if ($user['role'] !== $role) {
        json_out(['error' => 'You are not authorized'], 403);
    }

    return $user;
}
