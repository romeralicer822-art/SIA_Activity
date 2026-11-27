
<?php

require_once __DIR__ . '/_rules.php';

$user = require_login();
$method = $_SERVER['REQUEST_METHOD'];

// GET: View expenses in a group
if ($method === 'GET') {
    $groupId = (int) ($_GET['group_id'] ?? 0);

    if ($groupId <= 0) {
        json_out(['error' => 'Group ID is required'], 400);
    }

    require_group_access($groupId, $user);

    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;

    $stmt = db()->prepare(
        "SELECT e.id, e.group_id, e.payer_id, e.description,
                e.amount, e.expense_date, e.created_by,
                u.full_name AS payer_name
         FROM expenses e
         JOIN users u ON u.id = e.payer_id
         WHERE e.group_id = ?
         ORDER BY e.expense_date DESC, e.id DESC
         LIMIT 20 OFFSET $offset"
);

$stmt->execute([$groupId]);

    json_out([
        'page' => $page,
        'per_page' => $limit,
        'expenses' => $stmt->fetchAll()
    ]);
}

// POST: Add a new expense
if ($method === 'POST') {
    $data = json_in();

    $groupId = (int) ($data['group_id'] ?? 0);
    $payerId = (int) ($data['payer_id'] ?? 0);
    $description = trim($data['description'] ?? '');
    $amount = $data['amount'] ?? 0;
    $expenseDate = $data['expense_date'] ?? '';
    $shares = $data['shares'] ?? [];

    if (
        $groupId <= 0 ||
        $payerId <= 0 ||
        $description === '' ||
        !is_numeric($amount) ||
        (float) $amount <= 0 ||
        !is_string($expenseDate) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expenseDate) ||
        !is_array($shares) ||
        count($shares) === 0
    ) {
        json_out(['error' => 'Please provide valid expense details and shares'], 400);
    }

    require_group_access($groupId, $user);

    if (!user_is_group_member($groupId, $payerId)) {
        json_out(['error' => 'Payer must belong to this group'], 400);
    }

    $totalCents = (int) round((float) $amount * 100);
    $shareTotal = 0;
    $shareUsers = [];

    foreach ($shares as $share) {
        $shareUserId = (int) ($share['user_id'] ?? 0);
        $shareAmount = $share['share_amount'] ?? 0;

        if (
            $shareUserId <= 0 ||
            !is_numeric($shareAmount) ||
            (float) $shareAmount <= 0
        ) {
            json_out(['error' => 'Invalid expense share'], 400);
        }

        if (isset($shareUsers[$shareUserId])) {
            json_out(['error' => 'Duplicate user in expense shares'], 400);
        }

        if (!user_is_group_member($groupId, $shareUserId)) {
            json_out(['error' => 'Every person sharing must belong to the group'], 400);
        }

        $shareUsers[$shareUserId] = true;
        $shareTotal += (int) round((float) $shareAmount * 100);
    }

    if ($shareTotal !== $totalCents) {
        json_out(['error' => 'The total shares must equal the expense amount'], 400);
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO expenses
             (group_id, payer_id, description, amount, expense_date, created_by)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $groupId,
            $payerId,
            $description,
            $amount,
            $expenseDate,
            $user['id']
        ]);

        $expenseId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            "INSERT INTO expense_shares
             (expense_id, user_id, share_amount)
             VALUES (?, ?, ?)"
        );

        foreach ($shares as $share) {
            $stmt->execute([
                $expenseId,
                (int) $share['user_id'],
                $share['share_amount']
            ]);
        }

        $pdo->commit();

        json_out([
            'message' => 'Expense added successfully',
            'expense_id' => $expenseId
        ], 201);

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// PUT: Update an expense created by the logged-in user
if ($method === 'PUT') {
    $data = json_in();

    $expenseId = (int) ($data['id'] ?? 0);
    $payerId = (int) ($data['payer_id'] ?? 0);
    $description = trim($data['description'] ?? '');
    $amount = $data['amount'] ?? 0;
    $expenseDate = $data['expense_date'] ?? '';
    $shares = $data['shares'] ?? [];

    if (
        $expenseId <= 0 ||
        $payerId <= 0 ||
        $description === '' ||
        !is_numeric($amount) ||
        (float) $amount <= 0 ||
        !is_string($expenseDate) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expenseDate) ||
        !is_array($shares) ||
        count($shares) === 0
    ) {
        json_out(['error' => 'Please provide valid expense details and shares'], 400);
    }

    $stmt = db()->prepare("SELECT * FROM expenses WHERE id = ?");
    $stmt->execute([$expenseId]);
    $expense = $stmt->fetch();

    if (!$expense) {
        json_out(['error' => 'Expense not found'], 404);
    }

    if ((int) $expense['created_by'] !== (int) $user['id']) {
        json_out(['error' => 'You can only edit expenses you created'], 403);
    }

    $groupId = (int) $expense['group_id'];

    require_group_access($groupId, $user);

    if (!user_is_group_member($groupId, $payerId)) {
        json_out(['error' => 'Payer must belong to this group'], 400);
    }

    $totalCents = (int) round((float) $amount * 100);
    $shareTotal = 0;
    $shareUsers = [];

    foreach ($shares as $share) {
        $shareUserId = (int) ($share['user_id'] ?? 0);
        $shareAmount = $share['share_amount'] ?? 0;

        if (
            $shareUserId <= 0 ||
            !is_numeric($shareAmount) ||
            (float) $shareAmount <= 0
        ) {
            json_out(['error' => 'Invalid expense share'], 400);
        }

        if (isset($shareUsers[$shareUserId])) {
            json_out(['error' => 'Duplicate user in expense shares'], 400);
        }

        if (!user_is_group_member($groupId, $shareUserId)) {
            json_out(['error' => 'Every person sharing must belong to the group'], 400);
        }

        $shareUsers[$shareUserId] = true;
        $shareTotal += (int) round((float) $shareAmount * 100);
    }

    if ($shareTotal !== $totalCents) {
        json_out(['error' => 'The total shares must equal the expense amount'], 400);
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "UPDATE expenses
             SET payer_id = ?, description = ?, amount = ?, expense_date = ?
             WHERE id = ?"
        );

        $stmt->execute([
            $payerId,
            $description,
            $amount,
            $expenseDate,
            $expenseId
        ]);

        $stmt = $pdo->prepare(
            "DELETE FROM expense_shares WHERE expense_id = ?"
        );
        $stmt->execute([$expenseId]);

        $stmt = $pdo->prepare(
            "INSERT INTO expense_shares
             (expense_id, user_id, share_amount)
             VALUES (?, ?, ?)"
        );

        foreach ($shares as $share) {
            $stmt->execute([
                $expenseId,
                (int) $share['user_id'],
                $share['share_amount']
            ]);
        }

        $pdo->commit();

        json_out(['message' => 'Expense updated successfully']);

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// DELETE: Delete an expense created by the logged-in user
if ($method === 'DELETE') {
    $expenseId = (int) ($_GET['id'] ?? 0);

    if ($expenseId <= 0) {
        json_out(['error' => 'Expense ID is required'], 400);
    }

    $stmt = db()->prepare("SELECT * FROM expenses WHERE id = ?");
    $stmt->execute([$expenseId]);
    $expense = $stmt->fetch();

    if (!$expense) {
        json_out(['error' => 'Expense not found'], 404);
    }

    if ((int) $expense['created_by'] !== (int) $user['id']) {
        json_out(['error' => 'You can only delete expenses you created'], 403);
    }

    require_group_access((int) $expense['group_id'], $user);

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "DELETE FROM expense_shares WHERE expense_id = ?"
        );
        $stmt->execute([$expenseId]);

        $stmt = $pdo->prepare(
            "DELETE FROM expenses WHERE id = ?"
        );
        $stmt->execute([$expenseId]);

        $pdo->commit();

        json_out(['message' => 'Expense deleted successfully']);

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

json_out(['error' => 'Method not allowed'], 405);
