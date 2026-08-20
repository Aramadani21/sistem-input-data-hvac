<?php
/**
 * Dashboard Controller
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/DataHvac.php';
require_once __DIR__ . '/../models/Studio.php';

class DashboardController {
    protected $user;
    protected $data_hvac;
    protected $studio;
    
    public function __construct() {
        if (!isLoggedIn()) {
            redirect('auth/login');
        }
        
        $this->user = new User();
        $this->data_hvac = new DataHvac();
        $this->studio = new Studio();
    }
    
    public function index() {
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        
        // Get statistics
        $stats = [
            'total_users' => $this->user->countUsers(),
            'total_studios' => $this->studio->countStudios(),
        ];
        
        // Get recent data
        $today = date('Y-m-d');
        $today_data = $this->data_hvac->getDataByTanggal($user_id, $today);
        if (!is_array($today_data)) {
            $today_data = [];
        }
        
        // Get data range
        $date_range = $this->data_hvac->getDateRangeWithData($user_id);
        $date_range = array_merge([
            'tanggal_awal' => null,
            'tanggal_akhir' => null,
            'total_hari' => 0
        ], (array) $date_range);
        
        $data = [
            'stats' => $stats,
            'today_data' => $today_data,
            'date_range' => $date_range,
            'current_user' => $current_user
        ];
        
        return $this->view('dashboard/index', $data);
    }
    
    public function getDataHarian() {
        if (!isLoggedIn()) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak terautentikasi']);
            return;
        }
        
        header('Content-Type: application/json');
        
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        
        $tanggal = sanitize($_POST['tanggal'] ?? date('Y-m-d'));
        
        $data = $this->data_hvac->getDataByTanggal($user_id, $tanggal);
        
        echo json_encode([
            'status' => 'success',
            'data' => $data
        ]);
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
