<?php
session_start();

class Auth {
    public static function checkAuth() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: login.php");
            exit();
        }
    }

    public static function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }

    public static function isJudge() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'judge';
    }

    public static function login($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
    }

    public static function logout() {
        session_destroy();
        header("Location: login.php");
        exit();
    }
}
?>