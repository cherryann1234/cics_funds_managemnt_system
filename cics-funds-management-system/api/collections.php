<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/Collection.php';

$database = new Database();
$db = $database->getConnection();

$collection = new Collection($db);

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        $stmt = $collection->read();
        $num = $stmt->rowCount();

        if($num > 0) {
            $collections_arr = array();
            $collections_arr["success"] = true;
            $collections_arr["records"] = array();

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                extract($row);
                $collection_item = array(
                    "id" => $id,
                    "contributor_name" => $contributor_name,
                    "amount" => $amount,
                    "date" => $date,
                    "description" => $description,
                    "recorded_by" => $recorded_by_name,
                    "created_at" => $created_at
                );
                array_push($collections_arr["records"], $collection_item);
            }

            http_response_code(200);
            echo json_encode($collections_arr);
        } else {
            http_response_code(200);
            echo json_encode(array(
                "success" => true,
                "records" => array(),
                "message" => "No collections found."
            ));
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->contributor_name) && !empty($data->amount) && 
           !empty($data->date) && !empty($data->recorded_by)) {
            
            $collection->contributor_name = $data->contributor_name;
            $collection->amount = $data->amount;
            $collection->date = $data->date;
            $collection->description = $data->description;
            $collection->recorded_by = $data->recorded_by;

            if($collection->create()) {
                http_response_code(201);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Collection was created successfully."
                ));
            } else {
                http_response_code(503);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to create collection."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Unable to create collection. Data is incomplete."
            ));
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->id) && !empty($data->contributor_name) && 
           !empty($data->amount) && !empty($data->date)) {
            
            $collection->id = $data->id;
            $collection->contributor_name = $data->contributor_name;
            $collection->amount = $data->amount;
            $collection->date = $data->date;
            $collection->description = $data->description;

            if($collection->update()) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Collection was updated successfully."
                ));
            } else {
                http_response_code(503);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to update collection."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Unable to update collection. Data is incomplete."
            ));
        }
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->id)) {
            $collection->id = $data->id;

            if($collection->delete()) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Collection was deleted successfully."
                ));
            } else {
                http_response_code(503);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to delete collection."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Unable to delete collection. ID is missing."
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