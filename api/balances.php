
<?php

require_once __DIR__ . '/_rules.php';

$user = require_login();
$pdo = db();

header('Content-Type: application/json');

$groupId = (int) ($_GET['group_id'] ?? 0);

if ($groupId <= 0) {
    json_out(['error' => 'group_id is required'], 400);
}

require_group_access($groupId, $user);

// Get all group members.
$stmt = $pdo->prepare(
    "SELECT u.id, u.full_name
     FROM group_members gm
     JOIN users u ON u.id = gm.user_id
     WHERE gm.group_id = ?
     ORDER BY u.full_name"
);
$stmt->execute([$groupId]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

$balances = [];

// Start every member with a zero balance.
foreach ($members as $member) {
    $id = (int) $member['id'];

    $balances[$id] = [
        'user_id' => $id,
        'full_name' => $member['full_name'],
        'paid' => 0,
        'share' => 0,
        'settlements_paid' => 0,
        'settlements_received' => 0,
        'balance' => 0
    ];
}

// Calculate expenses paid by each member.
$stmt = $pdo->prepare(
    "SELECT payer_id, SUM(amount) AS total
     FROM expenses
     WHERE group_id = ?
     GROUP BY payer_id"
);
$stmt->execute([$groupId]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $id = (int) $row['payer_id'];

    if (isset($balances[$id])) {
        $balances[$id]['paid'] = (float) $row['total'];
    }
}

// Calculate each member's share of expenses.
$stmt = $pdo->prepare(
    "SELECT es.user_id, SUM(es.share_amount) AS total
     FROM expense_shares es
     JOIN expenses e ON e.id = es.expense_id
     WHERE e.group_id = ?
     GROUP BY es.user_id"
);
$stmt->execute([$groupId]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $id = (int) $row['user_id'];

    if (isset($balances[$id])) {
        $balances[$id]['share'] = (float) $row['total'];
    }
}

// Calculate settlements paid by each member.
$stmt = $pdo->prepare(
    "SELECT from_user_id, SUM(amount) AS total
     FROM settlements
     WHERE group_id = ?
     GROUP BY from_user_id"
);
$stmt->execute([$groupId]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $id = (int) $row['from_user_id'];

    if (isset($balances[$id])) {
        $balances[$id]['settlements_paid'] = (float) $row['total'];
    }
}

// Calculate settlements received by each member.
$stmt = $pdo->prepare(
    "SELECT to_user_id, SUM(amount) AS total
     FROM settlements
     WHERE group_id = ?
     GROUP BY to_user_id"
);
$stmt->execute([$groupId]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $id = (int) $row['to_user_id'];

    if (isset($balances[$id])) {
        $balances[$id]['settlements_received'] = (float) $row['total'];
    }
}

// Calculate each member's final balance in cents.
$debtors = [];
$creditors = [];

foreach ($balances as &$balance) {
    $paid = (int) round($balance['paid'] * 100);
    $share = (int) round($balance['share'] * 100);
    $settlementsPaid = (int) round($balance['settlements_paid'] * 100);
    $settlementsReceived = (int) round($balance['settlements_received'] * 100);

    $net = $paid - $share + $settlementsPaid - $settlementsReceived;

    $balance['balance'] = $net / 100;

    if ($net < 0) {
        $debtors[] = [
            'user_id' => $balance['user_id'],
            'full_name' => $balance['full_name'],
            'remaining' => abs($net)
        ];
    } elseif ($net > 0) {
        $creditors[] = [
            'user_id' => $balance['user_id'],
            'full_name' => $balance['full_name'],
            'remaining' => $net
        ];
    }
}
unset($balance);

// Simplify who pays whom.
$payments = [];

$i = 0;
$j = 0;

while ($i < count($debtors) && $j < count($creditors)) {
    $amount = min(
        $debtors[$i]['remaining'],
        $creditors[$j]['remaining']
    );

    if ($amount > 0) {
        $payments[] = [
            'from_user_id' => $debtors[$i]['user_id'],
            'from_user_name' => $debtors[$i]['full_name'],
            'to_user_id' => $creditors[$j]['user_id'],
            'to_user_name' => $creditors[$j]['full_name'],
            'amount' => $amount / 100
        ];
    }

    $debtors[$i]['remaining'] -= $amount;
    $creditors[$j]['remaining'] -= $amount;

    if ($debtors[$i]['remaining'] === 0) {
        $i++;
    }

    if ($creditors[$j]['remaining'] === 0) {
        $j++;
    }
}

// Return the balance report.
json_out([
    'group_id' => $groupId,
    'balances' => array_values($balances),
    'who_pays_whom' => $payments
]);
