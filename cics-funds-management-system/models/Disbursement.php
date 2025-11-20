<?php
class Disbursement {
    private $conn;
    private $table_name = "disbursements";

    public $id;
    public $description;
    public $amount;
    public $date;
    public $purpose;
    public $recorded_by;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create disbursement
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                SET description=:description, amount=:amount, 
                    date=:date, purpose=:purpose, recorded_by=:recorded_by";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->amount = htmlspecialchars(strip_tags($this->amount));
        $this->date = htmlspecialchars(strip_tags($this->date));
        $this->purpose = htmlspecialchars(strip_tags($this->purpose));
        $this->recorded_by = htmlspecialchars(strip_tags($this->recorded_by));

        // Bind values
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":amount", $this->amount);
        $stmt->bindParam(":date", $this->date);
        $stmt->bindParam(":purpose", $this->purpose);
        $stmt->bindParam(":recorded_by", $this->recorded_by);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            $this->addToTransactions();
            return true;
        }
        return false;
    }

    // Add to transactions table
    private function addToTransactions() {
        $query = "INSERT INTO transactions 
                SET date=:date, description=:description, type='Disbursement', 
                    amount=:amount, status='completed', reference_id=:reference_id, 
                    recorded_by=:recorded_by";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":date", $this->date);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":amount", $this->amount);
        $stmt->bindParam(":reference_id", $this->id);
        $stmt->bindParam(":recorded_by", $this->recorded_by);

        $stmt->execute();
    }

    // Read all disbursements
    public function read() {
        $query = "SELECT d.*, u.name as recorded_by_name 
                FROM " . $this->table_name . " d 
                LEFT JOIN users u ON d.recorded_by = u.id 
                ORDER BY d.date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Update disbursement
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                SET description=:description, amount=:amount, 
                    date=:date, purpose=:purpose 
                WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->amount = htmlspecialchars(strip_tags($this->amount));
        $this->date = htmlspecialchars(strip_tags($this->date));
        $this->purpose = htmlspecialchars(strip_tags($this->purpose));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind values
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":amount", $this->amount);
        $stmt->bindParam(":date", $this->date);
        $stmt->bindParam(":purpose", $this->purpose);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Delete disbursement
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Get total disbursements
    public function getTotal() {
        $query = "SELECT SUM(amount) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] ? $row['total'] : 0;
    }

    // Get disbursements by date range
    public function getByDateRange($start_date, $end_date) {
        $query = "SELECT d.*, u.name as recorded_by_name 
                FROM " . $this->table_name . " d 
                LEFT JOIN users u ON d.recorded_by = u.id 
                WHERE d.date BETWEEN :start_date AND :end_date 
                ORDER BY d.date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        return $stmt;
    }
}
?>