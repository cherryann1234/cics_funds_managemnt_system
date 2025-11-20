<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/Transaction.php';

$database = new Database();
$db = $database->getConnection();

$transaction = new Transaction($db);

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        // Check if date range is provided
        if(isset($_GET['start_date']) && isset($_GET['end_date'])) {
            $start_date = $_GET['start_date'];
            $end_date = $_GET['end_date'];
            
            $stmt = $transaction->getByDateRange($start_date, $end_date);
        } else {
            $stmt = $transaction->read();
        }
        
        $num = $stmt->rowCount();

        if($num > 0) {
            $transactions_arr = array();
            $transactions_arr["success"] = true;
            $transactions_arr["records"] = array();

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                extract($row);
                $transaction_item = array(
                    "id" => $id,
                    "date" => $date,
                    "description" => $description,
                    "type" => $type,
                    "amount" => floatval($amount),
                    "status" => $status,
                    "reference_id" => $reference_id,
                    "recorded_by" => $recorded_by_name,
                    "created_at" => $created_at
                );
                array_push($transactions_arr["records"], $transaction_item);
            }

            http_response_code(200);
            echo json_encode($transactions_arr);
        } else {
            http_response_code(200);
            echo json_encode(array(
                "success" => true,
                "records" => array(),
                "message" => "No transactions found."
            ));
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(array(
            "success" => false,
            "message" => "Method not allowed."
        ));
        break;
}
?>