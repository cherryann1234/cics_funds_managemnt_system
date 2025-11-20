<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/Disbursement.php';

$database = new Database();
$db = $database->getConnection();

$disbursement = new Disbursement($db);

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        $stmt = $disbursement->read();
        $num = $stmt->rowCount();

        if($num > 0) {
            $disbursements_arr = array();
            $disbursements_arr["success"] = true;
            $disbursements_arr["records"] = array();

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                extract($row);
                $disbursement_item = array(
                    "id" => $id,
                    "description" => $description,
                    "amount" => $amount,
                    "date" => $date,
                    "purpose" => $purpose,
                    "recorded_by" => $recorded_by_name,
                    "created_at" => $created_at
                );
                array_push($disbursements_arr["records"], $disbursement_item);
            }

            http_response_code(200);
            echo json_encode($disbursements_arr);
        } else {
            http_response_code(200);
            echo json_encode(array(
                "success" => true,
                "records" => array(),
                "message" => "No disbursements found."
            ));
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->description) && !empty($data->amount) && 
           !empty($data->date) && !empty($data->recorded_by)) {
            
            $disbursement->description = $data->description;
            $disbursement->amount = $data->amount;
            $disbursement->date = $data->date;
            $disbursement->purpose = $data->purpose;
            $disbursement->recorded_by = $data->recorded_by;

            if($disbursement->create()) {
                http_response_code(201);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Disbursement was created successfully."
                ));
            } else {
                http_response_code(503);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to create disbursement."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Unable to create disbursement. Data is incomplete."
            ));
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->id) && !empty($data->description) && 
           !empty($data->amount) && !empty($data->date)) {
            
            $disbursement->id = $data->id;
            $disbursement->description = $data->description;
            $disbursement->amount = $data->amount;
            $disbursement->date = $data->date;
            $disbursement->purpose = $data->purpose;

            if($disbursement->update()) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Disbursement was updated successfully."
                ));
            } else {
                http_response_code(503);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to update disbursement."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Unable to update disbursement. Data is incomplete."
            ));
        }
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->id)) {
            $disbursement->id = $data->id;

            if($disbursement->delete()) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Disbursement was deleted successfully."
                ));
            } else {
                http_response_code(503);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to delete disbursement."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Unable to delete disbursement. ID is missing."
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