<?php
require_once 'database.php';
require_once 'session.php';

class Auth {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        Session::start();
    }
    
    public function register($username, $email, $password, $role = 'user') {
        try {
            // Check if user exists
            $check = $this->db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check->execute([$username, $email]);
            if ($check->rowCount() > 0) {
                return ['success' => false, 'message' => 'Username or email already exists'];
            }
            
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $this->db->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $email, $hashedPassword, $role]);
            
            return ['success' => true, 'message' => 'Registration successful'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function login($username, $password) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Update last login
                $update = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update->execute([$user['id']]);
                
                // Set session
                Session::set('user_id', $user['id']);
                Session::set('username', $user['username']);
                Session::set('user_email', $user['email']);
                Session::set('user_role', $user['role']);
                
                return ['success' => true, 'message' => 'Login successful', 'role' => $user['role']];
            }
            
            return ['success' => false, 'message' => 'Invalid username or password'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function logout() {
        Session::destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    public function isAuthenticated() {
        return Session::isLoggedIn();
    }
    
    public function isAdmin() {
        return Session::isAdmin();
    }
    
    public function getCurrentUser() {
        return Session::getUser();
    }
}
?>