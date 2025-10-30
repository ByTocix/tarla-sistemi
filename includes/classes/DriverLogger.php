<?php
// includes/classes/DriverLogger.php

class DriverLogger {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Log kaydı oluştur
     */
    public function createLog($driver_id, $log_type, $data = []) {
        try {
            $field_id = $data['field_id'] ?? null;
            $task_id = $data['task_id'] ?? null;
            $latitude = $data['latitude'] ?? null;
            $longitude = $data['longitude'] ?? null;
            $notes = $data['notes'] ?? null;
            
            $stmt = $this->pdo->prepare("
                INSERT INTO driver_logs 
                (driver_id, log_type, field_id, task_id, latitude, longitude, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $success = $stmt->execute([
                $driver_id, $log_type, $field_id, $task_id, $latitude, $longitude, $notes
            ]);
            
            if ($success) {
                $log_id = $this->pdo->lastInsertId();
                error_log("✅ LOG CREATED - Driver: $driver_id, Type: $log_type, ID: $log_id");
                return $log_id;
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("🚨 DriverLogger Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Şoför giriş logu
     */
    public function logLogin($driver_id, $latitude = null, $longitude = null, $notes = null) {
        return $this->createLog($driver_id, 'login', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'notes' => $notes
        ]);
    }
    
    /**
     * Şoför çıkış logu
     */
    public function logLogout($driver_id, $latitude = null, $longitude = null, $notes = null) {
        return $this->createLog($driver_id, 'logout', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'notes' => $notes
        ]);
    }
    
    /**
     * Görev başlangıç logu
     */
    public function logTaskStart($driver_id, $task_id, $field_id = null, $latitude = null, $longitude = null, $notes = null) {
        return $this->createLog($driver_id, 'task_start', [
            'task_id' => $task_id,
            'field_id' => $field_id,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'notes' => $notes
        ]);
    }
    
    /**
     * Görev tamamlama logu
     */
    public function logTaskComplete($driver_id, $task_id, $field_id = null, $latitude = null, $longitude = null, $notes = null) {
        return $this->createLog($driver_id, 'task_complete', [
            'task_id' => $task_id,
            'field_id' => $field_id,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'notes' => $notes
        ]);
    }
    
    /**
     * Mola başlangıç logu
     */
    public function logBreakStart($driver_id, $latitude = null, $longitude = null, $notes = null) {
        return $this->createLog($driver_id, 'break_start', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'notes' => $notes
        ]);
    }
    
    /**
     * Mola bitiş logu
     */
    public function logBreakEnd($driver_id, $latitude = null, $longitude = null, $notes = null) {
        return $this->createLog($driver_id, 'break_end', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'notes' => $notes
        ]);
    }
    
    /**
     * Şoför loglarını getir
     */
    public function getDriverLogs($driver_id, $limit = 50, $offset = 0, $filters = []) {
        try {
            $sql = "
                SELECT dl.*, 
                       f.name as field_name,
                       t.title as task_title,
                       u.full_name as driver_name,
                       u.username as driver_username
                FROM driver_logs dl
                LEFT JOIN fields f ON dl.field_id = f.id
                LEFT JOIN tasks t ON dl.task_id = t.id
                LEFT JOIN users u ON dl.driver_id = u.id
                WHERE dl.driver_id = ?
            ";
            
            $params = [$driver_id];
            
            // Filtreler
            if (!empty($filters['log_type'])) {
                $sql .= " AND dl.log_type = ?";
                $params[] = $filters['log_type'];
            }
            
            if (!empty($filters['start_date'])) {
                $sql .= " AND DATE(dl.created_at) >= ?";
                $params[] = $filters['start_date'];
            }
            
            if (!empty($filters['end_date'])) {
                $sql .= " AND DATE(dl.created_at) <= ?";
                $params[] = $filters['end_date'];
            }
            
            if (!empty($filters['field_id'])) {
                $sql .= " AND dl.field_id = ?";
                $params[] = $filters['field_id'];
            }
            
            $sql .= " ORDER BY dl.created_at DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("🚨 getDriverLogs Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Log detayını getir
     */
    public function getLogDetail($log_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT dl.*, 
                       f.name as field_name, f.location as field_location,
                       t.title as task_title, t.description as task_description,
                       u.username as driver_username, u.full_name as driver_name,
                       u.email as driver_email, u.phone as driver_phone
                FROM driver_logs dl
                LEFT JOIN fields f ON dl.field_id = f.id
                LEFT JOIN tasks t ON dl.task_id = t.id
                LEFT JOIN users u ON dl.driver_id = u.id
                WHERE dl.id = ?
            ");
            
            $stmt->execute([$log_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("🚨 getLogDetail Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Şoför istatistiklerini getir
     */
    public function getDriverStats($driver_id, $period = 'month') {
        try {
            $date_condition = "";
            switch ($period) {
                case 'today':
                    $date_condition = "AND DATE(created_at) = CURDATE()";
                    break;
                case 'week':
                    $date_condition = "AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                    break;
                case 'month':
                    $date_condition = "AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                    break;
            }
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total_logs,
                    SUM(CASE WHEN log_type = 'login' THEN 1 ELSE 0 END) as login_count,
                    SUM(CASE WHEN log_type = 'logout' THEN 1 ELSE 0 END) as logout_count,
                    SUM(CASE WHEN log_type = 'task_start' THEN 1 ELSE 0 END) as task_start_count,
                    SUM(CASE WHEN log_type = 'task_complete' THEN 1 ELSE 0 END) as task_complete_count,
                    SUM(CASE WHEN log_type = 'break_start' THEN 1 ELSE 0 END) as break_start_count,
                    SUM(CASE WHEN log_type = 'break_end' THEN 1 ELSE 0 END) as break_end_count
                FROM driver_logs 
                WHERE driver_id = ? $date_condition
            ");
            
            $stmt->execute([$driver_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("🚨 getDriverStats Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Moderator'a ait tüm şoförlerin loglarını getir
     */
    public function getModeratorDriverLogs($moderator_id, $limit = 100, $filters = []) {
        try {
            $sql = "
                SELECT dl.*, 
                       f.name as field_name,
                       t.title as task_title,
                       u.full_name as driver_name,
                       u.username as driver_username,
                       creator.username as moderator_name
                FROM driver_logs dl
                LEFT JOIN fields f ON dl.field_id = f.id
                LEFT JOIN tasks t ON dl.task_id = t.id
                LEFT JOIN users u ON dl.driver_id = u.id
                LEFT JOIN users creator ON u.created_by = creator.id
                WHERE u.created_by = ?
            ";
            
            $params = [$moderator_id];
            
            // Filtreler
            if (!empty($filters['driver_id'])) {
                $sql .= " AND dl.driver_id = ?";
                $params[] = $filters['driver_id'];
            }
            
            if (!empty($filters['log_type'])) {
                $sql .= " AND dl.log_type = ?";
                $params[] = $filters['log_type'];
            }
            
            if (!empty($filters['start_date'])) {
                $sql .= " AND DATE(dl.created_at) >= ?";
                $params[] = $filters['start_date'];
            }
            
            if (!empty($filters['end_date'])) {
                $sql .= " AND DATE(dl.created_at) <= ?";
                $params[] = $filters['end_date'];
            }
            
            $sql .= " ORDER BY dl.created_at DESC LIMIT ?";
            $params[] = $limit;
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("🚨 getModeratorDriverLogs Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Log tipine göre Türkçe açıklama getir
     */
    public function getLogTypeDescription($log_type) {
        $descriptions = [
            'login' => 'Sisteme Giriş',
            'logout' => 'Sistemden Çıkış',
            'task_start' => 'Görev Başlangıcı',
            'task_complete' => 'Görev Tamamlandı',
            'break_start' => 'Mola Başlangıcı',
            'break_end' => 'Mola Bitişi'
        ];
        
        return $descriptions[$log_type] ?? $log_type;
    }
    
    /**
     * Log tipine göre ikon getir
     */
    public function getLogTypeIcon($log_type) {
        $icons = [
            'login' => 'bi-box-arrow-in-right',
            'logout' => 'bi-box-arrow-right',
            'task_start' => 'bi-play-fill',
            'task_complete' => 'bi-check-circle-fill',
            'break_start' => 'bi-cup-straw',
            'break_end' => 'bi-cup'
        ];
        
        return $icons[$log_type] ?? 'bi-circle';
    }
    
    /**
     * Log tipine göre renk getir
     */
    public function getLogTypeColor($log_type) {
        $colors = [
            'login' => 'success',
            'logout' => 'secondary',
            'task_start' => 'primary',
            'task_complete' => 'warning',
            'break_start' => 'info',
            'break_end' => 'dark'
        ];
        
        return $colors[$log_type] ?? 'light';
    }
}
?>
