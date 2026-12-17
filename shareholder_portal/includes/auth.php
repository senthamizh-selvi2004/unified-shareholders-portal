<?php
/**
 * Authentication and Role Guard Middleware
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

/**
 * Determine app root relative path for clean linking
 */
function get_base_url() {
    $script = $_SERVER['SCRIPT_NAME'];
    $dir = dirname($script);
    
    // Normalize path based on directory depth
    if (strpos($script, '/admin/') !== false || strpos($script, '/shareholder/') !== false || strpos($script, '/auth/') !== false) {
        return '../';
    }
    return './';
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if logged-in user is an Admin / Registrar
 */
function is_admin() {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Check if logged-in user is a Shareholder
 */
function is_shareholder() {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'shareholder';
}

/**
 * Enforce general authentication
 */
function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', 'Please sign in to access this page.');
        $base = get_base_url();
        header("Location: {$base}auth/login.php");
        exit;
    }
}

/**
 * Enforce Admin (Registrar) role access
 */
function require_admin() {
    require_login();
    if (!is_admin()) {
        set_flash('danger', 'Access denied. Administrator / Registrar privileges required.');
        $base = get_base_url();
        header("Location: {$base}shareholder/index.php");
        exit;
    }
}

/**
 * Enforce Shareholder role access
 */
function require_shareholder() {
    require_login();
    if (!is_shareholder()) {
        set_flash('danger', 'Access denied. Shareholder account required.');
        $base = get_base_url();
        header("Location: {$base}admin/index.php");
        exit;
    }
}

/**
 * Fetch fresh user record from database
 */
function get_logged_user($pdo) {
    if (!is_logged_in()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}
