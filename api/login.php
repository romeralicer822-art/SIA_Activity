
<?php

require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Method not allowed'], 405);
}

$data = json_in();

$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if ($email === '' || $password === '') {
    json_out(['error' => 'Email and password are required'], 400);
}

$stmt = db()->prepare(
    "SELECT id, full_name, email, password, role
     FROM users
     WHERE email = ?"
);

$stmt->execute([$email]);

$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    json_out(['error' => 'Invalid email or password'], 401);
}

session_regenerate_id(true);

$_SESSION['user_id'] = (int) $user['id'];

json_out([
    'message' => 'Login successful',
    'user' => [
        'id' => (int) $user['id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role']
    ]
]);
