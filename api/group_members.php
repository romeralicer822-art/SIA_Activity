
<?php

require_once __DIR__ . '/_rules.php';

$user = require_login();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_in();

    $groupId = (int) ($data['group_id'] ?? 0);
    $email = trim($data['email'] ?? '');

    if ($groupId <= 0 || $email === '') {
        json_out(['error' => 'Group ID and member email are required'], 400);
    }

    require_group_owner($groupId, $user);

    $stmt = db()->prepare(
        "SELECT id, full_name, role
         FROM users
         WHERE email = ?"
    );

    $stmt->execute([$email]);
    $member = $stmt->fetch();

    if (!$member) {
        json_out(['error' => 'User not found'], 404);
    }

    if ($member['role'] !== 'member') {
        json_out(['error' => 'Only member accounts can be invited'], 400);
    }

    if (user_is_group_member($groupId, (int) $member['id'])) {
        json_out(['error' => 'User is already in this group'], 409);
    }

    $stmt = db()->prepare(
        "INSERT INTO group_members (group_id, user_id)
         VALUES (?, ?)"
    );

    $stmt->execute([$groupId, $member['id']]);

    json_out([
        'message' => 'Member added successfully',
        'member' => $member
    ], 201);
}

if ($method === 'DELETE') {
    $groupId = (int) ($_GET['group_id'] ?? 0);
    $memberId = (int) ($_GET['user_id'] ?? 0);

    if ($groupId <= 0 || $memberId <= 0) {
        json_out(['error' => 'Group ID and user ID are required'], 400);
    }

    $group = require_group_owner($groupId, $user);

    if ($memberId === (int) $group['owner_id']) {
        json_out(['error' => 'The group owner cannot be removed'], 400);
    }

    if (!user_is_group_member($groupId, $memberId)) {
        json_out(['error' => 'User is not a member of this group'], 404);
    }

    $stmt = db()->prepare(
        "DELETE FROM group_members
         WHERE group_id = ? AND user_id = ?"
    );

    $stmt->execute([$groupId, $memberId]);

    json_out(['message' => 'Member removed successfully']);
}

json_out(['error' => 'Method not allowed'], 405);
