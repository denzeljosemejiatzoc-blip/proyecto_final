<?php
// functions.php
session_start();

require_once __DIR__.'/db.php';

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function check_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// CAMBIA este número por TU número (código país + número, sin +, ejemplo 50212345678)
define('MERCHANT_PHONE', '50258889687');
