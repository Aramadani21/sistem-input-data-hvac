<?php
/**
 * Data HVAC Model Class
 */

require_once __DIR__ . '/../../config/database.php';

class DataHvac {
    protected $db;
    
    public function __construct() {
        $this->db = new Database();
        $this->ensureStudioNameColumn();
    }
    
    protected function ensureStudioNameColumn() {
        $sql = "SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'data_hvac' AND COLUMN_NAME = 'studio_name'";
        $stmt = $this->db->prepare($sql);
        if ($stmt) {
            $schema = DB_NAME;
            $stmt->bind_param("s", $schema);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            if (empty($row['total'])) {
                $alter_sql = "ALTER TABLE data_hvac ADD COLUMN studio_name VARCHAR(100) NOT NULL DEFAULT '' AFTER studio_id";
                $this->db->query($alter_sql);
                $update_sql = "UPDATE data_hvac dh JOIN studios s ON dh.studio_id = s.id SET dh.studio_name = s.nama_studio WHERE dh.studio_name = ''";
                $this->db->query($update_sql);
            }
        }
    }
    
    // Add data HVAC
    public function addData($user_id, $studio_id, $studio_name, $tanggal, $jam, $thermostat_min, $thermostat_max, $thermostat_avg, $thermogun_min, $thermogun_max, $thermogun_avg, $catatan = null) {
        $sql = "INSERT INTO data_hvac (user_id, studio_id, studio_name, tanggal, jam, thermostat_min, thermostat_max, thermostat_avg, thermogun_min, thermogun_max, thermogun_avg, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("iisssdddddds", $user_id, $studio_id, $studio_name, $tanggal, $jam, $thermostat_min, $thermostat_max, $thermostat_avg, $thermogun_min, $thermogun_max, $thermogun_avg, $catatan);
        
        return $stmt->execute();
    }

    // Save or update data HVAC for the same user/studio/date/time
    public function saveData($user_id, $studio_id, $studio_name, $tanggal, $jam, $thermostat_min, $thermostat_max, $thermostat_avg, $thermogun_min, $thermogun_max, $thermogun_avg, $catatan = null) {
        $existingId = $this->getDataId($user_id, $studio_id, $tanggal, $jam);
        if ($existingId) {
            return $this->updateData($existingId, $thermostat_min, $thermostat_max, $thermostat_avg, $thermogun_min, $thermogun_max, $thermogun_avg, $catatan);
        }
        return $this->addData($user_id, $studio_id, $studio_name, $tanggal, $jam, $thermostat_min, $thermostat_max, $thermostat_avg, $thermogun_min, $thermogun_max, $thermogun_avg, $catatan);
    }

    public function getDataId($user_id, $studio_id, $tanggal, $jam) {
        $sql = "SELECT id FROM data_hvac WHERE user_id = ? AND studio_id = ? AND tanggal = ? AND jam = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("iiss", $user_id, $studio_id, $tanggal, $jam);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['id'] ?? null;
    }
    
    // Get data by tanggal dan user
    public function getDataByTanggal($user_id, $tanggal) {
        $sql = "SELECT dh.*, dh.studio_name AS nama_studio FROM data_hvac dh 
                WHERE dh.user_id = ? AND dh.tanggal = ? 
                ORDER BY dh.studio_name ASC, dh.jam ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("is", $user_id, $tanggal);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get data by bulan
    public function getDataByBulan($user_id, $bulan, $tahun) {
        $sql = "SELECT dh.*, dh.studio_name AS nama_studio FROM data_hvac dh 
                WHERE dh.user_id = ? AND MONTH(dh.tanggal) = ? AND YEAR(dh.tanggal) = ? 
                ORDER BY dh.tanggal DESC, dh.studio_name ASC, dh.jam ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("iii", $user_id, $bulan, $tahun);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get data by ID
    public function getDataById($id) {
        $sql = "SELECT dh.*, dh.studio_name AS nama_studio FROM data_hvac dh 
                WHERE dh.id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Update data HVAC
    public function updateData($id, $thermostat_min, $thermostat_max, $thermostat_avg, $thermogun_min, $thermogun_max, $thermogun_avg, $catatan) {
        $sql = "UPDATE data_hvac SET thermostat_min = ?, thermostat_max = ?, thermostat_avg = ?, thermogun_min = ?, thermogun_max = ?, thermogun_avg = ?, catatan = ? WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ddddddsi", $thermostat_min, $thermostat_max, $thermostat_avg, $thermogun_min, $thermogun_max, $thermogun_avg, $catatan, $id);
        
        return $stmt->execute();
    }
    
    // Delete data HVAC
    public function deleteData($id) {
        $sql = "DELETE FROM data_hvac WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
    
    // Get data for PDF export
    public function getDataForPDF($user_id, $tanggal_mulai, $tanggal_akhir = null) {
        if (!$tanggal_akhir) {
            $tanggal_akhir = $tanggal_mulai;
        }
        
        $sql = "SELECT dh.*, dh.studio_name AS nama_studio, u.nama_lengkap FROM data_hvac dh 
                JOIN users u ON dh.user_id = u.id
                WHERE dh.user_id = ? AND dh.tanggal >= ? AND dh.tanggal <= ? 
                ORDER BY dh.tanggal ASC, dh.studio_name ASC, dh.jam ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("iss", $user_id, $tanggal_mulai, $tanggal_akhir);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Check data exists
    public function dataExists($user_id, $studio_id, $tanggal, $jam) {
        $sql = "SELECT id FROM data_hvac WHERE user_id = ? AND studio_id = ? AND tanggal = ? AND jam = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("iiss", $user_id, $studio_id, $tanggal, $jam);
        $stmt->execute();
        
        return $stmt->get_result()->num_rows > 0;
    }
    
    // Get date range with data
    public function getDateRangeWithData($user_id) {
        $sql = "SELECT MIN(tanggal) as tanggal_awal, MAX(tanggal) as tanggal_akhir, COUNT(DISTINCT DATE(tanggal)) as total_hari FROM data_hvac WHERE user_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Get summary data by studio dan tanggal
    public function getSummaryByStudioAndDate($studio_id, $tanggal) {
        $sql = "SELECT 
                    COUNT(*) as total_data,
                    AVG(thermostat_avg) as rata_thermostat,
                    AVG(thermogun_avg) as rata_thermogun,
                    MIN(thermostat_min) as min_thermostat,
                    MAX(thermostat_max) as max_thermostat,
                    MIN(thermogun_min) as min_thermogun,
                    MAX(thermogun_max) as max_thermogun
                FROM data_hvac 
                WHERE studio_id = ? AND tanggal = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("is", $studio_id, $tanggal);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
}
