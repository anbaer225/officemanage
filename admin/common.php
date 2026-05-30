<?php
error_reporting(0);
session_start();
require('../function.php');
$config = require('../config.php');

// Use explicit variable assignment instead of extract() to prevent variable pollution
$client_id     = $config['client_id'];
$tenant_id     = $config['tenant_id'];
$client_secret = $config['client_secret'];
$domain        = $config['domain'];
$sku_id        = $config['sku_id'];
$sku_id2       = $config['sku_id2'];
$page_config   = $config['page_config'];
$is_invitation_code = $config['is_invitation_code'];
$is_invitation_ck   = $config['is_invitation_ck'];
$admin         = $config['admin'];
$db            = $config['db'];

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// CSRF token generation
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// CSRF token validation
function validate_csrf_token() {
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
