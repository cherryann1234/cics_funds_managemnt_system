<?php
class Transaction {
    private $conn;
    private $table_name = "transactions";

    public $id;
    public $date;
    public $description;
    public $type;
    public $amount;
    public $status;
    public $reference_id;
    public $recorded_by;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Read all transactions
    public function read() {
        $query = "SELECT t.*, u.name as recorded_by_name 
                FROM " . $this->table_name . " t 
                LEFT JOIN users u ON t.recorded_by = u.id 
                ORDER BY t.date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Get recent transactions
    public function getRecent($limit = 5) {
        $query = "SELECT t.*, u.name as recorded_by_name 
                FROM " . $this->table_name . " t 
                LEFT JOIN users u ON t.recorded_by = u.id 
                ORDER BY t.date DESC 
                LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    // Get transactions by date range
    public function getByDateRange($start_date, $end_date) {
        $query = "SELECT t.*, u.name as recorded_by_name 
                FROM " . $this->table_name . " t 
                LEFT JOIN users u ON t.recorded_by = u.id 
                WHERE t.date BETWEEN :start_date AND :end_date 
                ORDER BY t.date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        return $stmt;
    }

    // Get total transactions count
    public function getTotalCount() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
}
?>