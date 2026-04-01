<?php
require_once 'config.php';

class AuthHandler {
    private $conn;
    
    public function __construct($database) {
        $this->conn = $database;
    }
    
    public function login($username, $password) {
        $hashedPassword = hash('sha256', $password);
        $stmt = $this->conn->prepare("SELECT id, username, full_name, role FROM users WHERE username = ? AND password = ? AND is_active = TRUE");
        $stmt->bind_param("ss", $username, $hashedPassword);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            return true;
        }
        return false;
    }
    
    public function logout() {
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function hasRole($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }
    
    public function redirectToLogin() {
        header('Location: login.php');
        exit();
    }
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) !== 'login.php') {
    header('Location: login.php');
    exit();
}
?>