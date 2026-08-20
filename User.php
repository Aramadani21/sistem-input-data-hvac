<?php
/**
 * User Model Class
 */

require_once __DIR__ . '/../../config/database.php';

class User {
    protected $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // Register user baru
    public function register($nama_lengkap, $email, $password) {
        $sql = "INSERT INTO users (nama_lengkap, email, password, role) VALUES (?, ?, ?, 'teknisi')";
        $stmt = $this->db->prepare($sql);
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        $stmt->bind_param("sss", $nama_lengkap, $email, $hashed_password);
        return $stmt->execute();
    }
    
    // Login user
    public function login($email, $password) {
        $sql = "SELECT id, nama_lengkap, email, role, password FROM users WHERE email = ? AND status = 'aktif'";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $user = $result->fetch_assoc();
        
        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']); // Hapus password dari hasil
            return $user;
        }
        
        return false;
    }
    
    // Get user by ID
    public function getUserById($id) {
        $sql = "SELECT id, nama_lengkap, email, role, status FROM users WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Get all users
    public function getAllUsers($limit = null, $offset = 0) {
        $sql = "SELECT id, nama_lengkap, email, role, status, created_at FROM users ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("ii", $limit, $offset);
        } else {
            $stmt = $this->db->prepare($sql);
        }
        
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Update profile
    public function updateProfile($id, $nama_lengkap, $email) {
        $sql = "UPDATE users SET nama_lengkap = ?, email = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ssi", $nama_lengkap, $email, $id);
        return $stmt->execute();
    }
    
    // Change password
    public function changePassword($id, $password_baru) {
        $sql = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $hashed_password = password_hash($password_baru, PASSWORD_BCRYPT);
        $stmt->bind_param("si", $hashed_password, $id);
        return $stmt->execute();
    }
    
    // Check email exists
    public function emailExists($email) {
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }
    
    // Count total users
    public function countUsers() {
        $sql = "SELECT COUNT(*) as total FROM users";
        $result = $this->db->query($sql);
        $data = $result->fetch();
        return $data['total'];
    }
    
    // Update user role (admin only)
    public function updateRole($id, $role) {
        if (!in_array($role, ['admin', 'teknisi'])) {
            return false;
        }
        
        $sql = "UPDATE users SET role = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("si", $role, $id);
        return $stmt->execute();
    }
    
    // Deactivate user
    public function deactivateUser($id) {
        $sql = "UPDATE users SET status = 'nonaktif' WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
