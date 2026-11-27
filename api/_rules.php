
<?php

require_once __DIR__ . '/_auth.php';

// Check if a user belongs to a group
function user_is_group_member(int $groupId, int $userId): bool
{
    $stmt = db()->prepare(
        "SELECT id
         FROM group_members
         WHERE group_id = ? AND user_id = ?"
    );

    $stmt->execute([$groupId, $userId]);

    return (bool) $stmt->fetch();
}

// Allow access to a group only for its owner or members
function require_group_access(int $groupId, array $user): array
{
    $stmt = db()->prepare(
        "SELECT *
         FROM groups
         WHERE id = ?"
    );

    $stmt->execute([$groupId]);

    $group = $stmt->fetch();

    if (!$group) {
        json_out(['error' => 'Group not found'], 404);
    }

    $isOwner = (int) $group['owner_id'] === (int) $user['id'];
    $isMember = user_is_group_member($groupId, (int) $user['id']);

    if (!$isOwner && !$isMember) {
        json_out(['error' => 'You do not belong to this group'], 403);
    }

    return $group;
}

// Allow only the owner of the specified group
function require_group_owner(int $groupId, array $user): array
{
    $group = require_group_access($groupId, $user);

    if ((int) $group['owner_id'] !== (int) $user['id']) {
        json_out(['error' => 'Only the group owner can do this'], 403);
    }

    return $group;
}

// Allow only members of the specified group
function require_group_member(int $groupId, array $user): void
{
    if (!user_is_group_member($groupId, (int) $user['id'])) {
        json_out(['error' => 'You are not a member of this group'], 403);
    }
}
