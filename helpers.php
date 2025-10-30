<?php
// helpers.php - auth & utilities

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Authentication helpers
if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        return !empty($_SESSION['user_id']);
    }
}

if (!function_exists('current_user_id')) {
    function current_user_id() {
        return $_SESSION['user_id'] ?? null;
    }
}

if (!function_exists('current_user_role')) {
    function current_user_role() {
        return $_SESSION['user_role'] ?? null;
    }
}

if (!function_exists('require_login')) {
    function require_login() {
        if (!is_logged_in()) {
            header('Location: login.php');
            exit;
        }
    }
}

if (!function_exists('require_role')) {
    function require_role($role) {
        require_login();
        if (current_user_role() !== $role && current_user_role() !== 'admin') {
            die('Access denied (role)');
        }
    }
}

// Flash message helpers
if (!function_exists('flash_set')) {
    function flash_set($k, $m) {
        $_SESSION['flash'][$k] = $m;
    }
}

if (!function_exists('flash_get')) {
    function flash_get($k) {
        $v = $_SESSION['flash'][$k] ?? null;
        unset($_SESSION['flash'][$k]);
        return $v;
    }
}

if (!function_exists('flash_has')) {
    function flash_has($k) {
        return isset($_SESSION['flash'][$k]);
    }
}
