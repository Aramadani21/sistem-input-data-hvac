<?php
/**
 * Profile Controller
 */

require_once __DIR__ . '/../models/User.php';

class ProfileController {
    protected $user;
    
    public function __construct() {
        if (!isLoggedIn()) {
            redirect('auth/login');
        }
        
        $this->user = new User();
    }
    
    public function index() {
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        
        $user = $this->user->getUserById($user_id);
        
        $data = [
            'user' => $user,
            'current_user' => $current_user
        ];
        
        return $this->view('profile/index', $data);
    }
    
    public function updateProfile() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        header('Content-Type: application/json');
        
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        
        $nama_lengkap = sanitize($_POST['nama_lengkap'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        
        if (!$nama_lengkap || !$email) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Nama lengkap dan email harus diisi'
            ]);
            return;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Format email tidak valid'
            ]);
            return;
        }
        
        // Check if email already exists for another user
        $existing_user = $this->user->getUserById($user_id);
        if ($email !== $existing_user['email'] && $this->user->emailExists($email)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Email sudah terdaftar'
            ]);
            return;
        }
        
        if ($this->user->updateProfile($user_id, $nama_lengkap, $email)) {
            $_SESSION['user']['nama_lengkap'] = $nama_lengkap;
            $_SESSION['user']['email'] = $email;
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Profil berhasil diperbarui'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal memperbarui profil'
            ]);
        }
    }
    
    public function changePassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        header('Content-Type: application/json');
        
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        
        $password_lama = $_POST['password_lama'] ?? '';
        $password_baru = $_POST['password_baru'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        
        if (!$password_lama || !$password_baru || !$password_confirm) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Semua field harus diisi'
            ]);
            return;
        }
        
        if ($password_baru !== $password_confirm) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Password baru tidak cocok'
            ]);
            return;
        }
        
        if (strlen($password_baru) < 6) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Password minimal 6 karakter'
            ]);
            return;
        }
        
        // Verify old password
        $user = $this->user->getUserById($user_id);
        $user_with_pass = $this->user->login($user['email'], $password_lama);
        
        if (!$user_with_pass) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Password lama tidak sesuai'
            ]);
            return;
        }
        
        if ($this->user->changePassword($user_id, $password_baru)) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Password berhasil diubah'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal mengubah password'
            ]);
        }
    }
    
    protected function view($view_path, $data = []) {
        extract($data);
        $file = __DIR__ . '/../views/' . $view_path . '.php';
        if (file_exists($file)) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '';
    }
}
