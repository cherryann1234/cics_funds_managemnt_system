<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

$data = json_decode(file_get_contents("php://input"));

if(!empty($data->user_id) && !empty($data->current_password) && !empty($data->new_password)) {
    $user->id = $data->user_id;
    
    // Get user current data
    if($user->getUserById()) {
        // Verify current password
        if(password_verify($data->current_password, $user->password)) {
            // Update to new password
            if($user->updatePassword($data->new_password)) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Password updated successfully."
                ));
            } else {
                http_response_code(500);
                echo json_encode(array("success" => false, "message" => "Unable to update password."));
            }
        } else {
            http_response_code(401);
            echo json_encode(array("success" => false, "message" => "Current password is incorrect."));
        }
    } else {
        http_response_code(404);
        echo json_encode(array("success" => false, "message" => "User not found."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "All fields are required."));
}
?>