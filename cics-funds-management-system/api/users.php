<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        $stmt = $user->read();
        $num = $stmt->rowCount();

        if($num > 0) {
            $users_arr = array();
            $users_arr["success"] = true;
            $users_arr["records"] = array();

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                extract($row);
                $user_item = array(
                    "id" => $id,
                    "username" => $username,
                    "name" => $name,
                    "email" => $email,
                    "role" => $role,
                    "status" => $status,
                    "created_at" => $created_at
                );
                array_push($users_arr["records"], $user_item);
            }

            http_response_code(200);
            echo json_encode($users_arr);
        } else {
            http_response_code(200);
            echo json_encode(array(
                "success" => true,
                "records" => array(),
                "message" => "No users found."
            ));
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->username) && !empty($data->password) && 
           !empty($data->name) && !empty($data->email) && !empty($data->role)) {
            
            $user->username = $data->username;
            $user->password = $data->password;
            $user->name = $data->name;
            $user->email = $data->email;
            $user->role = $data->role;

            // Check if username already exists
            if($user->usernameExists()) {
                http_response_code(400);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Username already exists."
                ));
                return;
            }

            if($user->create()) {
                http_response_code(201);
                echo json_encode(array(
                    "success" => true,
                    "message" => "User was created successfully."
                ));
            } else {
                http_response_code(503);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to create user."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Unable to create user. Data is incomplete."
            ));
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->id) && !empty($data->username) && 
           !empty($data->name) && !empty($data->email) && !empty($data->role)) {
            
            $user->id = $data->id;
            $user->username = $data->username;
            $user->name = $data->name;
            $user->email = $data->email;
            $user->role = $data->role;
            
            // Only set password if provided
            if(!empty($data->password)) {
                $user->password = $data->password;
            }

            if($user->update()) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "User was updated successfully."
                ));
            } else {
                http_response_code(503);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to update user."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Unable to update user. Data is incomplete."
            ));
        }
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->id)) {
            $user->id = $data->id;

            if($user->delete()) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "User was deleted successfully."
                ));
            } else {
                http_response_code(503);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to delete user. Cannot delete Super Admin."
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Unable to delete user. ID is missing."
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