<?php
/**
 * Report Controller (PDF Export)
 */

require_once __DIR__ . '/../models/DataHvac.php';
require_once __DIR__ . '/../models/User.php';

class ReportController {
    protected $data_hvac;
    protected $user;
    
    public function __construct() {
        if (!isLoggedIn()) {
            redirect('auth/login');
        }
        
        $this->data_hvac = new DataHvac();
        $this->user = new User();
    }
    
    public function index() {
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        
        // Get date range with data
        $date_range = $this->data_hvac->getDateRangeWithData($user_id);
        
        $data = [
            'date_range' => $date_range,
            'current_user' => $current_user
        ];
        
        return $this->view('report/index', $data);
    }
    
    public function exportPDF() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        $tanggal_mulai = sanitize($_POST['tanggal_mulai'] ?? date('Y-m-d'));
        $tanggal_akhir = sanitize($_POST['tanggal_akhir'] ?? $tanggal_mulai);
        
        // Check if there is data
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        $data = $this->data_hvac->getDataForPDF($user_id, $tanggal_mulai, $tanggal_akhir);
        
        if (empty($data)) {
            $_SESSION['error'] = 'Tidak ada data untuk periode yang dipilih';
            redirect('report');
        }
        
        // Redirect to print view, which triggers automatic PDF download
        redirect('report/print?tanggal_mulai=' . $tanggal_mulai . '&tanggal_akhir=' . $tanggal_akhir . '&auto=1');
    }
    
    public function printReport() {
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        
        $tanggal_mulai = sanitize($_GET['tanggal_mulai'] ?? date('Y-m-d'));
        $tanggal_akhir = sanitize($_GET['tanggal_akhir'] ?? $tanggal_mulai);
        $auto = intval($_GET['auto'] ?? 0);
        
        $data = $this->data_hvac->getDataForPDF($user_id, $tanggal_mulai, $tanggal_akhir);
        
        if (empty($data)) {
            echo '<div style="font-family: sans-serif; text-align: center; margin-top: 50px;"><h3>Tidak ada data untuk dicetak</h3><a href="' . APP_URL . '/report">Kembali</a></div>';
            exit;
        }
        
        $view_data = [
            'data' => $data,
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_akhir' => $tanggal_akhir,
            'current_user' => $current_user,
            'auto' => $auto
        ];
        
        // Load the report template directly
        $file = __DIR__ . '/../views/report/print.php';
        if (file_exists($file)) {
            extract($view_data);
            ob_start();
            include $file;
            return ob_get_clean();
        }
        
        return 'File template print.php tidak ditemukan.';
    }
    
    public function exportCSV() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        
        $tanggal_mulai = sanitize($_POST['tanggal_mulai'] ?? date('Y-m-d'));
        $tanggal_akhir = sanitize($_POST['tanggal_akhir'] ?? $tanggal_mulai);
        
        // Get data
        $data = $this->data_hvac->getDataForPDF($user_id, $tanggal_mulai, $tanggal_akhir);
        
        if (empty($data)) {
            $_SESSION['error'] = 'Tidak ada data untuk periode yang dipilih';
            redirect('report');
        }
        
        // Generate CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="HVAC_' . date('Y-m-d_H-i-s') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Header
        fputcsv($output, [
            'Tanggal',
            'Jam',
            'Studio',
            'Thermostat Min',
            'Thermostat Max',
            'Thermostat Rata-rata',
            'Thermogun Min',
            'Thermogun Max',
            'Thermogun Rata-rata',
            'Catatan'
        ]);
        
        // Data
        foreach ($data as $row) {
            fputcsv($output, [
                formatTanggal($row['tanggal'], 'd-m-Y'),
                $row['jam'],
                $row['nama_studio'],
                $row['thermostat_min'],
                $row['thermostat_max'],
                $row['thermostat_avg'],
                $row['thermogun_min'],
                $row['thermogun_max'],
                $row['thermogun_avg'],
                $row['catatan']
            ]);
        }
        
        fclose($output);
        exit;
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
