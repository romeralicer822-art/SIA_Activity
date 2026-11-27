
<?php

require_once __DIR__ . '/_rules.php';

$user = require_login();
$pdo = db();

header('Content-Type: application/json');

function get_json_input(): array
{
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $groupId = (int) ($_GET['group_id'] ?? 0);

    if ($groupId <= 0) {
        json_out(['error' => 'group_id is required'], 400);
    }

    require_group_access($groupId, $user);

    $stmt = $pdo->prepare(
        "SELECT s.*, 
                f.full_name AS from_user_name,
                t.full_name AS to_user_name
         FROM settlements s
         JOIN users f ON f.id = s.from_user_id
         JOIN users t ON t.id = s.to_user_id
         WHERE s.group_id = ?
         ORDER BY s.settlement_date DESC, s.id DESC"
    );
    $stmt->execute([$groupId]);

    json_out($stmt->fetchAll(PDO::FETCH_ASSOC));
}

if ($method === 'POST') {
    $data = get_json_input();

    $groupId = (int) ($data['group_id'] ?? 0);
    $fromUserId = (int) ($data['from_user_id'] ?? 0);
    $toUserId = (int) ($data['to_user_id'] ?? 0);
    $amount = (float) ($data['amount'] ?? 0);
    $settlementDate = $data['settlement_date'] ?? '';

    if ($groupId <= 0 || $fromUserId <= 0 || $toUserId <= 0 ||
        $amount <= 0 || !$settlementDate) {
        json_out(['error' => 'Please provide all required fields'], 400);
    }

    if ($fromUserId === $toUserId) {
        json_out(['error' => 'Sender and receiver must be different'], 400);
    }

    require_group_member($groupId, $user);

    foreach ([$fromUserId, $toUserId] as $memberId) {
        if (!user_is_group_member($groupId, $memberId)) {
            json_out(['error' => 'Both users must belong to this group'], 400);
        }
    }

    $stmt = $pdo->prepare(
        "INSERT INTO settlements
         (group_id, from_user_id, to_user_id, amount, settlement_date, created_by)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $groupId,
        $fromUserId,
        $toUserId,
        $amount,
        $settlementDate,
        $user['id']
    ]);

    json_out([
        'message' => 'Settlement recorded successfully',
        'id' => (int) $pdo->lastInsertId()
    ], 201);
}

if ($method === 'PUT') {
    $data = get_json_input();

    $id = (int) ($data['id'] ?? 0);
    $fromUserId = (int) ($data['from_user_id'] ?? 0);
    $toUserId = (int) ($data['to_user_id'] ?? 0);
    $amount = (float) ($data['amount'] ?? 0);
    $settlementDate = $data['settlement_date'] ?? '';

    if ($id <= 0 || $fromUserId <= 0 || $toUserId <= 0 ||
        $amount <= 0 || !$settlementDate) {
        json_out(['error' => 'Please provide all required fields'], 400);
    }

    if ($fromUserId === $toUserId) {
        json_out(['error' => 'Sender and receiver must be different'], 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM settlements WHERE id = ?");
    $stmt->execute([$id]);
    $settlement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settlement) {
        json_out(['error' => 'Settlement not found'], 404);
    }

    $groupId = (int) $settlement['group_id'];

    require_group_member($groupId, $user);

    if ((int) $settlement['created_by'] !== (int) $user['id']) {
        json_out(['error' => 'You can only edit settlements you created'], 403);
    }

    foreach ([$fromUserId, $toUserId] as $memberId) {
        if (!user_is_group_member($groupId, $memberId)) {
            json_out(['error' => 'Both users must belong to this group'], 400);
        }
    }

    $stmt = $pdo->prepare(
        "UPDATE settlements
         SET from_user_id = ?, to_user_id = ?, amount = ?, settlement_date = ?
         WHERE id = ?"
    );

    $stmt->execute([
        $fromUserId,
        $toUserId,
        $amount,
        $settlementDate,
        $id
    ]);

    json_out(['message' => 'Settlement updated successfully']);
}

if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        json_out(['error' => 'Settlement id is required'], 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM settlements WHERE id = ?");
    $stmt->execute([$id]);
    $settlement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settlement) {
        json_out(['error' => 'Settlement not found'], 404);
    }

    require_group_member((int) $settlement['group_id'], $user);

    if ((int) $settlement['created_by'] !== (int) $user['id']) {
        json_out(['error' => 'You can only delete settlements you created'], 403);
    }

    $stmt = $pdo->prepare("DELETE FROM settlements WHERE id = ?");
    $stmt->execute([$id]);

    json_out(['message' => 'Settlement deleted successfully']);
}

json_out(['error' => 'Method not allowed'], 405);
