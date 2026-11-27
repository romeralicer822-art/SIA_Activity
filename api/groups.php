
<?php

require_once __DIR__ . '/_rules.php';

$user = require_login();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->prepare(
        "SELECT DISTINCT g.id, g.group_name, g.description,
                g.owner_id, g.created_at
         FROM groups g
         LEFT JOIN group_members gm ON gm.group_id = g.id
         WHERE g.owner_id = ? OR gm.user_id = ?
         ORDER BY g.id DESC"
    );

    $stmt->execute([$user['id'], $user['id']]);

    json_out($stmt->fetchAll());
}

if ($method === 'POST') {
    if ($user['role'] !== 'owner') {
        json_out(['error' => 'Only group owners can create groups'], 403);
    }

    $data = json_in();

    $groupName = trim($data['group_name'] ?? '');
    $description = trim($data['description'] ?? '');

    if ($groupName === '') {
        json_out(['error' => 'Group name is required'], 400);
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO groups (group_name, description, owner_id)
             VALUES (?, ?, ?)"
        );

        $stmt->execute([$groupName, $description, $user['id']]);

        $groupId = (int) $pdo->lastInsertId();

        // Add the owner as a group member
        $stmt = $pdo->prepare(
            "INSERT INTO group_members (group_id, user_id)
             VALUES (?, ?)"
        );

        $stmt->execute([$groupId, $user['id']]);

        $pdo->commit();

        json_out([
            'message' => 'Group created successfully',
            'group_id' => $groupId
        ], 201);

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

if ($method === 'PUT') {
    $data = json_in();

    $groupId = (int) ($data['id'] ?? 0);
    $groupName = trim($data['group_name'] ?? '');
    $description = trim($data['description'] ?? '');

    if ($groupId <= 0 || $groupName === '') {
        json_out(['error' => 'Valid group ID and group name are required'], 400);
    }

    require_group_owner($groupId, $user);

    $stmt = db()->prepare(
        "UPDATE groups
         SET group_name = ?, description = ?
         WHERE id = ?"
    );

    $stmt->execute([$groupName, $description, $groupId]);

    json_out(['message' => 'Group updated successfully']);
}

if ($method === 'DELETE') {
    $groupId = (int) ($_GET['id'] ?? 0);

    if ($groupId <= 0) {
        json_out(['error' => 'Valid group ID is required'], 400);
    }

    require_group_owner($groupId, $user);

    $pdo = db();
    $pdo->beginTransaction();

    try {
        // Delete shares belonging to expenses in this group
        $stmt = $pdo->prepare(
            "DELETE es FROM expense_shares es
             INNER JOIN expenses e ON e.id = es.expense_id
             WHERE e.group_id = ?"
        );
        $stmt->execute([$groupId]);

        $stmt = $pdo->prepare("DELETE FROM expenses WHERE group_id = ?");
        $stmt->execute([$groupId]);

        $stmt = $pdo->prepare("DELETE FROM settlements WHERE group_id = ?");
        $stmt->execute([$groupId]);

        $stmt = $pdo->prepare("DELETE FROM group_members WHERE group_id = ?");
        $stmt->execute([$groupId]);

        $stmt = $pdo->prepare("DELETE FROM groups WHERE id = ?");
        $stmt->execute([$groupId]);

        $pdo->commit();

        json_out(['message' => 'Group deleted successfully']);

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

json_out(['error' => 'Method not allowed'], 405);
