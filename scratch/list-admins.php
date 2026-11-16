<?php
require_once dirname(__DIR__, 4) . '/wp-load.php';

$admins = get_users(['role' => 'administrator']);
foreach ($admins as $u) {
    echo "Admin ID: " . $u->ID . " | Login: " . $u->user_login . " | Email: " . $u->user_email . "\n";
}
