<?php
/**
 * Studio Model Class
 */

require_once __DIR__ . '/../../config/database.php';

class Studio {
    protected $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // Get all studios
    public function getAllStudios($status = 'aktif') {
        $sql = "SELECT id, nama_studio, urutan FROM studios WHERE status = ? ORDER BY urutan ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("s", $status);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get studio by ID
    public function getStudioById($id) {
        $sql = "SELECT id, nama_studio, urutan, status FROM studios WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Add new studio
    public function addStudio($nama_studio) {
        // Get max urutan
        $sql = "SELECT MAX(urutan) as max_urutan FROM studios";
        $result = $this->db->query($sql);
        $data = $result->fetch();
        $urutan = ($data['max_urutan'] ?? 0) + 1;
        
        $sql = "INSERT INTO studios (nama_studio, urutan) VALUES (?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("si", $nama_studio, $urutan);
        return $stmt->execute();
    }
    
    // Update studio
    public function updateStudio($id, $nama_studio) {
        $sql = "UPDATE studios SET nama_studio = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("si", $nama_studio, $id);
        return $stmt->execute();
    }
    
    // Delete studio
    public function deleteStudio($id) {
        $sql = "UPDATE studios SET status = 'nonaktif' WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
    
    // Restore default studios
    public function restoreDefault() {
        $default_studios = [
            'Studio A',
            'Studio B',
            'Studio C',
            'Studio D',
            'Studio E',
            'Studio F'
        ];
        
        // Soft delete all studios
        $sql = "UPDATE studios SET status = 'nonaktif'";
        $this->db->query($sql);
        
        // Insert or reactivate default studios
        foreach ($default_studios as $index => $nama) {
            $urutan = $index + 1;
            
            // Check if exists
            $sql_check = "SELECT id FROM studios WHERE nama_studio = ?";
            $stmt = $this->db->prepare($sql_check);
            $stmt->bind_param("s", $nama);
            $stmt->execute();
            $res = $stmt->get_result();
            $existing = $res->fetch_assoc();
            
            if ($existing) {
                // Reactivate and update sequence
                $sql_update = "UPDATE studios SET status = 'aktif', urutan = ? WHERE id = ?";
                $stmt_up = $this->db->prepare($sql_update);
                $stmt_up->bind_param("ii", $urutan, $existing['id']);
                $stmt_up->execute();
            } else {
                // Insert new
                $sql_insert = "INSERT INTO studios (nama_studio, urutan, status) VALUES (?, ?, 'aktif')";
                $stmt_in = $this->db->prepare($sql_insert);
                $stmt_in->bind_param("si", $nama, $urutan);
                $stmt_in->execute();
            }
        }
        
        return true;
    }
    
    // Check studio name exists
    public function studioNameExists($nama_studio, $exclude_id = null, $status = 'aktif') {
        $sql = "SELECT id FROM studios WHERE nama_studio = ?";
        if ($status !== null) {
            $sql .= " AND status = ?";
        }
        if ($exclude_id) {
            $sql .= " AND id != ?";
        }

        $stmt = $this->db->prepare($sql);
        if ($status !== null && $exclude_id) {
            $stmt->bind_param("ssi", $nama_studio, $status, $exclude_id);
        } elseif ($status !== null) {
            $stmt->bind_param("ss", $nama_studio, $status);
        } elseif ($exclude_id) {
            $stmt->bind_param("si", $nama_studio, $exclude_id);
        } else {
            $stmt->bind_param("s", $nama_studio);
        }
        
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }
    
    // Count total studios
    public function countStudios() {
        $sql = "SELECT COUNT(*) as total FROM studios WHERE status = 'aktif'";
        $result = $this->db->query($sql);
        $data = $result->fetch();
        return $data['total'];
    }
    
    // Bulk update studios
    public function bulkUpdateStudios($studios_array) {
        foreach ($studios_array as $index => $nama) {
            $urutan = $index + 1;
            
            if (isset($nama['id'])) {
                // Update existing
                $sql = "UPDATE studios SET nama_studio = ?, urutan = ? WHERE id = ?";
                $stmt = $this->db->prepare($sql);
                $stmt->bind_param("sii", $nama['nama'], $urutan, $nama['id']);
            } else {
                // Insert new
                $sql = "INSERT INTO studios (nama_studio, urutan) VALUES (?, ?)";
                $stmt = $this->db->prepare($sql);
                $stmt->bind_param("si", $nama['nama'], $urutan);
            }
            
            $stmt->execute();
        }
        
        return true;
    }
}
