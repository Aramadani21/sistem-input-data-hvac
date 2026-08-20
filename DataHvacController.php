<?php
/**
 * Data HVAC Controller
 */

require_once __DIR__ . '/../models/DataHvac.php';
require_once __DIR__ . '/../models/Studio.php';

class DataHvacController {
    protected $data_hvac;
    protected $studio;
    
    public function __construct() {
        if (!isLoggedIn()) {
            redirect('auth/login');
        }
        
        $this->data_hvac = new DataHvac();
        $this->studio = new Studio();
    }
    
    public function index() {
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        
        $studios = $this->studio->getAllStudios();
        $tanggal = sanitize($_GET['tanggal'] ?? date('Y-m-d'));
        
        $data_today = $this->data_hvac->getDataByTanggal($user_id, $tanggal);
        $time_slots = [
            '11:00', '12:00', '13:00', '14:00', '15:00',
            '16:00', '17:00', '18:00', '19:00', '20:00',
            '21:00', '22:00'
        ];
        $grid_data = [];
        foreach ($data_today as $row) {
            $jam_key = date('H:i', strtotime($row['jam']));
            $grid_data[$jam_key][$row['studio_id']] = $row;
        }
        
        $data = [
            'studios' => $studios,
            'tanggal' => $tanggal,
            'data_today' => $data_today,
            'time_slots' => $time_slots,
            'grid_data' => $grid_data,
            'current_user' => $current_user
        ];
        
        return $this->view('data_hvac/index', $data);
    }
    
    public function save() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        header('Content-Type: application/json');
        
        $current_user = getCurrentUser();
        $user_id = $current_user['id'];
        
        $studio_id = intval($_POST['studio_id'] ?? 0);
        $tanggal = sanitize($_POST['tanggal'] ?? date('Y-m-d'));
        $jam = sanitize($_POST['jam'] ?? date('H:i'));
        $thermostat_min = floatval($_POST['thermostat_min'] ?? 0);
        $thermostat_max = floatval($_POST['thermostat_max'] ?? 0);
        $thermostat_avg = floatval($_POST['thermostat_avg'] ?? 0);
        $thermogun_min = floatval($_POST['thermogun_min'] ?? 0);
        $thermogun_max = floatval($_POST['thermogun_max'] ?? 0);
        $thermogun_avg = floatval($_POST['thermogun_avg'] ?? 0);
        $catatan = sanitize($_POST['catatan'] ?? '');
        $readings = $_POST['readings'] ?? [];
        
        // Validasi
        if (empty($readings) && !$studio_id) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Studio harus dipilih'
            ]);
            return;
        }

        $studio = null;
        if (empty($readings)) {
            $studio = $this->studio->getStudioById($studio_id);
            if (!$studio) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Studio tidak ditemukan'
                ]);
                return;
            }
        }
        
        if (!empty($readings) && is_array($readings)) {
            $inserted = 0;
            foreach ($readings as $jam_key => $studio_values) {
                $jam_actual = str_replace('_', ':', $jam_key);
                foreach ($studio_values as $studio_key => $values) {
                    $studio_id_item = intval($studio_key);
                    $thermostat_value = trim($values['thermostat'] ?? '');
                    $thermogun_value = trim($values['thermogun'] ?? '');

                    // If both empty, skip this cell
                    if ($thermostat_value === '' && $thermogun_value === '') {
                        continue;
                    }

                    // Treat empty as 0 when the other value is present (allow explicit 0)
                    if ($thermostat_value === '') {
                        $thermostat_value = 0;
                    }
                    if ($thermogun_value === '') {
                        $thermogun_value = 0;
                    }

                    if (!is_numeric($thermostat_value) || !is_numeric($thermogun_value)) {
                        continue;
                    }

                    $studio_item = $this->studio->getStudioById($studio_id_item);
                    if (!$studio_item) {
                        continue;
                    }

                    if ($this->data_hvac->saveData(
                        $user_id,
                        $studio_id_item,
                        $studio_item['nama_studio'],
                        $tanggal,
                        $jam_actual,
                        floatval($thermostat_value),
                        floatval($thermostat_value),
                        floatval($thermostat_value),
                        floatval($thermogun_value),
                        floatval($thermogun_value),
                        floatval($thermogun_value),
                        $catatan
                    )) {
                        $inserted++;
                    }
                }
            }

            if ($inserted > 0) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Data berhasil disimpan untuk ' . $inserted . ' entri'
                ]);
                return;
            }
            echo json_encode([
                'status' => 'error',
                'message' => 'Tidak ada data baru yang disimpan. Periksa kembali input Anda.'
            ]);
            return;
        }

        // Old single-entry fallback
        if ($this->data_hvac->saveData($user_id, $studio_id, $studio['nama_studio'], $tanggal, $jam, $thermostat_min, $thermostat_max, $thermostat_avg, $thermogun_min, $thermogun_max, $thermogun_avg, $catatan)) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Data berhasil disimpan atau diperbarui'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal menyimpan data'
            ]);
        }
    }
    
    public function update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        header('Content-Type: application/json');
        
        $id = intval($_POST['id'] ?? 0);
        $thermostat_min = floatval($_POST['thermostat_min'] ?? 0);
        $thermostat_max = floatval($_POST['thermostat_max'] ?? 0);
        $thermostat_avg = floatval($_POST['thermostat_avg'] ?? 0);
        $thermogun_min = floatval($_POST['thermogun_min'] ?? 0);
        $thermogun_max = floatval($_POST['thermogun_max'] ?? 0);
        $thermogun_avg = floatval($_POST['thermogun_avg'] ?? 0);
        $catatan = sanitize($_POST['catatan'] ?? '');
        
        if ($this->data_hvac->updateData($id, $thermostat_min, $thermostat_max, $thermostat_avg, $thermogun_min, $thermogun_max, $thermogun_avg, $catatan)) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Data berhasil diperbarui'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal memperbarui data'
            ]);
        }
    }
    
    public function delete() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        header('Content-Type: application/json');
        
        $id = intval($_POST['id'] ?? 0);
        
        if ($this->data_hvac->deleteData($id)) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Data berhasil dihapus'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal menghapus data'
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
