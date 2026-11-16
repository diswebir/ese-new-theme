<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

$users = get_users(['number' => 5]);
foreach ($users as $u) {
    echo "User ID: " . $u->ID . " | Login: " . $u->user_login . " | Email: " . $u->user_email . "\n";
}
