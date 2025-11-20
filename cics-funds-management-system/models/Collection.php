<?php
class Collection {
    private $conn;
    private $table_name = "collections";

    public $id;
    public $contributor_name;
    public $amount;
    public $date;
    public $description;
    public $recorded_by;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create collection
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                SET contributor_name=:contributor_name, amount=:amount, 
                    date=:date, description=:description, recorded_by=:recorded_by";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->contributor_name = htmlspecialchars(strip_tags($this->contributor_name));
        $this->amount = htmlspecialchars(strip_tags($this->amount));
        $this->date = htmlspecialchars(strip_tags($this->date));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->recorded_by = htmlspecialchars(strip_tags($this->recorded_by));

        // Bind values
        $stmt->bindParam(":contributor_name", $this->contributor_name);
        $stmt->bindParam(":amount", $this->amount);
        $stmt->bindParam(":date", $this->date);
        $stmt->bindParam(":description", $this->description);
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
                SET date=:date, description=:description, type='Collection', 
                    amount=:amount, status='completed', reference_id=:reference_id, 
                    recorded_by=:recorded_by";

        $stmt = $this->conn->prepare($query);

        $description = "Collection from " . $this->contributor_name;
        if(!empty($this->description)) {
            $description .= " - " . $this->description;
        }

        $stmt->bindParam(":date", $this->date);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":amount", $this->amount);
        $stmt->bindParam(":reference_id", $this->id);
        $stmt->bindParam(":recorded_by", $this->recorded_by);

        $stmt->execute();
    }

    // Read all collections
    public function read() {
        $query = "SELECT c.*, u.name as recorded_by_name 
                FROM " . $this->table_name . " c 
                LEFT JOIN users u ON c.recorded_by = u.id 
                ORDER BY c.date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Update collection
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                SET contributor_name=:contributor_name, amount=:amount, 
                    date=:date, description=:description 
                WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->contributor_name = htmlspecialchars(strip_tags($this->contributor_name));
        $this->amount = htmlspecialchars(strip_tags($this->amount));
        $this->date = htmlspecialchars(strip_tags($this->date));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind values
        $stmt->bindParam(":contributor_name", $this->contributor_name);
        $stmt->bindParam(":amount", $this->amount);
        $stmt->bindParam(":date", $this->date);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Delete collection
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Get total collections
    public function getTotal() {
        $query = "SELECT SUM(amount) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] ? $row['total'] : 0;
    }

    // Get collections by date range
    public function getByDateRange($start_date, $end_date) {
        $query = "SELECT c.*, u.name as recorded_by_name 
                FROM " . $this->table_name . " c 
                LEFT JOIN users u ON c.recorded_by = u.id 
                WHERE c.date BETWEEN :start_date AND :end_date 
                ORDER BY c.date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        return $stmt;
    }
}
?>