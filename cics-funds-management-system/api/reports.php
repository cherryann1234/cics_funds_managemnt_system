<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/Report.php';
include_once '../models/Collection.php';
include_once '../models/Disbursement.php';
include_once '../models/Transaction.php';

$database = new Database();
$db = $database->getConnection();

$report = new Report($db);
$collection = new Collection($db);
$disbursement = new Disbursement($db);
$transaction = new Transaction($db);

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        if(isset($_GET['start_date']) && isset($_GET['end_date'])) {
            $start_date = $_GET['start_date'];
            $end_date = $_GET['end_date'];
            
            // Generate comprehensive financial report
            $financial_report = $report->generateFinancialReport($start_date, $end_date);
            
            if($financial_report) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "report" => $financial_report,
                    "message" => "Report generated successfully."
                ));
            } else {
                http_response_code(500);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to generate report."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Start date and end date are required."
            ));
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->start_date) && !empty($data->end_date) && !empty($data->report_type)) {
            
            $start_date = $data->start_date;
            $end_date = $data->end_date;
            $report_type = $data->report_type;
            
            switch($report_type) {
                case 'financial_summary':
                    $report_data = $report->generateFinancialReport($start_date, $end_date);
                    break;
                case 'collections_only':
                    $report_data = $report->generateCollectionsReport($start_date, $end_date);
                    break;
                case 'disbursements_only':
                    $report_data = $report->generateDisbursementsReport($start_date, $end_date);
                    break;
                case 'transaction_history':
                    $report_data = $report->generateTransactionHistory($start_date, $end_date);
                    break;
                default:
                    $report_data = $report->generateFinancialReport($start_date, $end_date);
                    break;
            }
            
            if($report_data) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "report_type" => $report_type,
                    "report" => $report_data,
                    "message" => "Report generated successfully."
                ));
            } else {
                http_response_code(500);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to generate report."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Unable to generate report. Data is incomplete."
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