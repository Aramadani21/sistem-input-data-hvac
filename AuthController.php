<?php
/**
 * Auth Controller
 */

require_once __DIR__ . '/../models/User.php';

class AuthController {
    protected $user;
    
    public function __construct() {
        $this->user = new User();
    }
    
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = sanitize($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (!$email || !$password) {
                $_SESSION['error'] = 'Email dan password harus diisi';
                return $this->view('auth/login');
            }
            
            $user_data = $this->user->login($email, $password);
            
            if ($user_data) {
                $_SESSION['user'] = $user_data;
                $_SESSION['success'] = 'Login berhasil. Selamat datang ' . $user_data['nama_lengkap'];
                redirect('dashboard');
            } else {
                $_SESSION['error'] = 'Email atau password salah';
                return $this->view('auth/login');
            }
        }
        
        if (isLoggedIn()) {
            redirect('dashboard');
        }
        
        return $this->view('auth/login');
    }
    
    public function register() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nama_lengkap = sanitize($_POST['nama_lengkap'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $password_confirm = $_POST['password_confirm'] ?? '';
            
            // Validasi
            if (!$nama_lengkap || !$email || !$password || !$password_confirm) {
                $_SESSION['error'] = 'Semua field harus diisi';
                return $this->view('auth/register');
            }
            
            if ($password !== $password_confirm) {
                $_SESSION['error'] = 'Password tidak cocok';
                return $this->view('auth/register');
            }
            
            if (strlen($password) < 6) {
                $_SESSION['error'] = 'Password minimal 6 karakter';
                return $this->view('auth/register');
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['error'] = 'Format email tidak valid';
                return $this->view('auth/register');
            }
            
            if ($this->user->emailExists($email)) {
                $_SESSION['error'] = 'Email sudah terdaftar';
                return $this->view('auth/register');
            }
            
            if ($this->user->register($nama_lengkap, $email, $password)) {
                $_SESSION['success'] = 'Registrasi berhasil. Silakan login';
                redirect('auth/login');
            } else {
                $_SESSION['error'] = 'Terjadi kesalahan saat registrasi';
                return $this->view('auth/register');
            }
        }
        
        if (isLoggedIn()) {
            redirect('dashboard');
        }
        
        return $this->view('auth/register');
    }
    
    public function logout() {
        session_destroy();
        $_SESSION = [];
        redirect('auth/login');
    }
    
    protected function view($view_path) {
        $file = __DIR__ . '/../views/' . $view_path . '.php';
        if (file_exists($file)) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '';
    }
}
