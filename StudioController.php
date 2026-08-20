<?php
/**
 * Studio Controller
 */

require_once __DIR__ . '/../models/Studio.php';

class StudioController {
    protected $studio;
    
    public function __construct() {
        if (!isLoggedIn()) {
            redirect('auth/login');
        }
        
        $this->studio = new Studio();
    }
    
    protected function requireLoginJson() {
        if (!isLoggedIn()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error',
                'message' => 'Akses ditolak. Silakan login kembali.'
            ]);
            return false;
        }
        return true;
    }
    
    public function index() {
        $studios = $this->studio->getAllStudios('aktif');
        
        // Generate comma-separated list of studios for the textarea
        $studio_names = array_map(function($studio) {
            return $studio['nama_studio'];
        }, $studios);
        $textarea_value = implode(', ', $studio_names);
        
        $data = [
            'studios' => $studios,
            'textarea_value' => $textarea_value,
            'current_user' => getCurrentUser()
        ];
        
        return $this->view('studio/index', $data);
    }
    
    public function add() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        if (!$this->requireLoginJson()) {
            return;
        }
        
        header('Content-Type: application/json');
        
        $nama_studio = sanitize($_POST['nama_studio'] ?? '');
        
        if (!$nama_studio) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Nama studio harus diisi'
            ]);
            return;
        }
        
        // Reactivate a previously deleted studio if the name already exists with nonaktif status.
        $db = new Database();
        $sql = "SELECT id, status FROM studios WHERE nama_studio = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("s", $nama_studio);
        $stmt->execute();
        $res = $stmt->get_result();
        $existing = $res->fetch_assoc();
        
        if ($existing && $existing['status'] === 'aktif') {
            echo json_encode([
                'status' => 'error',
                'message' => 'Nama studio sudah ada'
            ]);
            return;
        }
        
        if ($existing && $existing['status'] === 'nonaktif') {
            $sql = "UPDATE studios SET status = 'aktif' WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("i", $existing['id']);
            if ($stmt->execute()) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Studio berhasil diaktifkan kembali'
                ]);
            } else {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Gagal mengaktifkan kembali studio'
                ]);
            }
            return;
        }
        
        if ($this->studio->addStudio($nama_studio)) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Studio berhasil ditambahkan'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal menambahkan studio'
            ]);
        }
    }
    
    public function update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        if (!$this->requireLoginJson()) {
            return;
        }
        
        header('Content-Type: application/json');
        
        $id = intval($_POST['id'] ?? 0);
        $nama_studio = sanitize($_POST['nama_studio'] ?? '');
        
        if (!$id || !$nama_studio) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Data tidak lengkap'
            ]);
            return;
        }
        
        if ($this->studio->studioNameExists($nama_studio, $id)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Nama studio sudah ada'
            ]);
            return;
        }
        
        if ($this->studio->updateStudio($id, $nama_studio)) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Studio berhasil diperbarui'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal memperbarui studio'
            ]);
        }
    }
    
    public function delete() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        if (!$this->requireLoginJson()) {
            return;
        }
        
        header('Content-Type: application/json');
        
        $id = intval($_POST['id'] ?? 0);
        
        if (!$id) {
            echo json_encode([
                'status' => 'error',
                'message' => 'ID tidak valid'
            ]);
            return;
        }
        
        if ($this->studio->deleteStudio($id)) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Studio berhasil dihapus'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal menghapus studio'
            ]);
        }
    }
    
    public function resetDefault() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        if (!$this->requireLoginJson()) {
            return;
        }
        
        header('Content-Type: application/json');
        
        if ($this->studio->restoreDefault()) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Konfigurasi studio berhasil direset ke default'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal mereset konfigurasi studio'
            ]);
        }
    }
    
    public function bulkUpdate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        
        if (!$this->requireLoginJson()) {
            return;
        }
        
        header('Content-Type: application/json');
        
        $studios_text = $_POST['studios_textarea'] ?? '';
        
        // Parse and clean studio names
        $names = explode(',', $studios_text);
        $clean_names = [];
        foreach ($names as $name) {
            $trimmed = sanitize($name);
            if ($trimmed !== '') {
                $clean_names[] = $trimmed;
            }
        }
        
        if (empty($clean_names)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Daftar studio tidak boleh kosong'
            ]);
            return;
        }
        
        $db = new Database();
        $db->beginTransaction();
        
        try {
            // Get all current studios (both active and inactive)
            $sql = "SELECT id, nama_studio, status FROM studios";
            $result = $db->query($sql);
            $existing_studios = $result->fetchAll();
            
            $existing_by_name = [];
            foreach ($existing_studios as $studio) {
                $existing_by_name[$studio['nama_studio']] = $studio;
            }
            
            $processed_ids = [];
            
            // Step 1: Insert, update, or reactivate from textarea
            foreach ($clean_names as $index => $name) {
                $urutan = $index + 1;
                
                if (isset($existing_by_name[$name])) {
                    // Studio exists in DB
                    $studio_id = $existing_by_name[$name]['id'];
                    $processed_ids[] = $studio_id;
                    
                    // Update its sequence and make it active
                    $sql_update = "UPDATE studios SET urutan = ?, status = 'aktif' WHERE id = ?";
                    $stmt = $db->prepare($sql_update);
                    $stmt->bind_param("ii", $urutan, $studio_id);
                    $stmt->execute();
                } else {
                    // Studio is brand new, insert it
                    $sql_insert = "INSERT INTO studios (nama_studio, urutan, status) VALUES (?, ?, 'aktif')";
                    $stmt = $db->prepare($sql_insert);
                    $stmt->bind_param("si", $name, $urutan);
                    $stmt->execute();
                    $processed_ids[] = $db->insertId();
                }
            }
            
            // Step 2: Soft delete any active studios NOT in the textarea
            foreach ($existing_studios as $studio) {
                if ($studio['status'] === 'aktif' && !in_array($studio['id'], $processed_ids)) {
                    $sql_soft_delete = "UPDATE studios SET status = 'nonaktif' WHERE id = ?";
                    $stmt = $db->prepare($sql_soft_delete);
                    $stmt->bind_param("i", $studio['id']);
                    $stmt->execute();
                }
            }
            
            $db->commit();
            echo json_encode([
                'status' => 'success',
                'message' => 'Konfigurasi studio berhasil disimpan'
            ]);
            
        } catch (Exception $e) {
            $db->rollback();
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal menyimpan konfigurasi: ' . $e->getMessage()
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
