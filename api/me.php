<?php

require_once __DIR__ . '/_auth.php';

$user = current_user();

json_out([
    'user' => $user
]);
