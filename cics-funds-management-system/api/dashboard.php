<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/Collection.php';
include_once '../models/Disbursement.php';
include_once '../models/Transaction.php';

$database = new Database();
$db = $database->getConnection();

$collection = new Collection($db);
$disbursement = new Disbursement($db);
$transaction = new Transaction($db);

// Get financial summary
$total_collections = $collection->getTotal();
$total_disbursements = $disbursement->getTotal();
$current_balance = $total_collections - $total_disbursements;
$total_transactions = $transaction->getTotalCount();

// Get recent transactions
$recent_transactions = $transaction->getRecent(5);

$dashboard_data = array(
    "success" => true,
    "total_collections" => floatval($total_collections),
    "total_disbursements" => floatval($total_disbursements),
    "current_balance" => floatval($current_balance),
    "total_transactions" => intval($total_transactions),
    "recent_transactions" => array()
);

while ($row = $recent_transactions->fetch(PDO::FETCH_ASSOC)) {
    extract($row);
    $transaction_item = array(
        "id" => $id,
        "date" => $date,
        "description" => $description,
        "type" => $type,
        "amount" => floatval($amount),
        "status" => $status,
        "recorded_by" => $recorded_by_name
    );
    array_push($dashboard_data["recent_transactions"], $transaction_item);
}

http_response_code(200);
echo json_encode($dashboard_data);
?>