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

if(!empty($data->email)) {
    $user->email = $data->email;
    
    // Check if email exists
    if($user->emailExists()) {
        // Generate reset token (in a real app, you'd send this via email)
        $reset_token = bin2hex(random_bytes(32));
        $reset_expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Save token to database
        if($user->saveResetToken($reset_token, $reset_expiry)) {
            // In a real application, you would:
            // 1. Send email with reset link
            // 2. Use a proper email service
            // For demo purposes, we'll just return the token
            
            http_response_code(200);
            echo json_encode(array(
                "success" => true,
                "message" => "Password reset link has been sent to your email.",
                "reset_token" => $reset_token // Remove this in production
            ));
        } else {
            http_response_code(500);
            echo json_encode(array("success" => false, "message" => "Unable to process reset request."));
        }
    } else {
        http_response_code(404);
        echo json_encode(array("success" => false, "message" => "Email not found."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "Email is required."));
}
?>