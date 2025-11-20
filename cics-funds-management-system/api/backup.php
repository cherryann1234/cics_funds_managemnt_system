<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/User.php';
include_once '../models/Collection.php';
include_once '../models/Disbursement.php';
include_once '../models/Transaction.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        // Create backup data
        $backup_data = array();
        
        // Get users data
        $user = new User($db);
        $users_stmt = $user->read();
        $backup_data['users'] = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get collections data
        $collection = new Collection($db);
        $collections_stmt = $collection->read();
        $backup_data['collections'] = $collections_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get disbursements data
        $disbursement = new Disbursement($db);
        $disbursements_stmt = $disbursement->read();
        $backup_data['disbursements'] = $disbursements_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get transactions data
        $transaction = new Transaction($db);
        $transactions_stmt = $transaction->read();
        $backup_data['transactions'] = $transactions_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add backup metadata
        $backup_data['backup_metadata'] = array(
            'backup_date' => date('Y-m-d H:i:s'),
            'database_name' => 'cics_funds_management',
            'total_records' => array(
                'users' => count($backup_data['users']),
                'collections' => count($backup_data['collections']),
                'disbursements' => count($backup_data['disbursements']),
                'transactions' => count($backup_data['transactions'])
            )
        );
        
        http_response_code(200);
        echo json_encode(array(
            "success" => true,
            "backup_data" => $backup_data,
            "message" => "Backup data retrieved successfully. Save this data to a file for backup purposes."
        ));
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->backup_data)) {
            $backup_data = $data->backup_data;
            
            // Validate backup data structure
            if(!isset($backup_data->users) || !isset($backup_data->collections) || 
               !isset($backup_data->disbursements) || !isset($backup_data->transactions)) {
                http_response_code(400);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Invalid backup data structure."
                ));
                return;
            }
            
            try {
                // Start transaction
                $db->beginTransaction();
                
                // Clear existing data (optional - you might want to merge instead)
                // $db->exec("DELETE FROM transactions");
                // $db->exec("DELETE FROM disbursements");
                // $db->exec("DELETE FROM collections");
                // $db->exec("DELETE FROM users WHERE role != 'Super Admin'");
                
                // Restore users
                $user = new User($db);
                $users_restored = 0;
                foreach($backup_data->users as $user_data) {
                    // Skip restoring Super Admin users to avoid conflicts
                    if($user_data->role === 'Super Admin') continue;
                    
                    $user->username = $user_data->username;
                    $user->password = $user_data->password;
                    $user->name = $user_data->name;
                    $user->email = $user_data->email;
                    $user->role = $user_data->role;
                    
                    if($user->create()) {
                        $users_restored++;
                    }
                }
                
                // Restore collections
                $collection = new Collection($db);
                $collections_restored = 0;
                foreach($backup_data->collections as $collection_data) {
                    $collection->contributor_name = $collection_data->contributor_name;
                    $collection->amount = $collection_data->amount;
                    $collection->date = $collection_data->date;
                    $collection->description = $collection_data->description;
                    $collection->recorded_by = $collection_data->recorded_by;
                    
                    if($collection->create()) {
                        $collections_restored++;
                    }
                }
                
                // Restore disbursements
                $disbursement = new Disbursement($db);
                $disbursements_restored = 0;
                foreach($backup_data->disbursements as $disbursement_data) {
                    $disbursement->description = $disbursement_data->description;
                    $disbursement->amount = $disbursement_data->amount;
                    $disbursement->date = $disbursement_data->date;
                    $disbursement->purpose = $disbursement_data->purpose;
                    $disbursement->recorded_by = $disbursement_data->recorded_by;
                    
                    if($disbursement->create()) {
                        $disbursements_restored++;
                    }
                }
                
                // Commit transaction
                $db->commit();
                
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Data restored successfully.",
                    "restored_counts" => array(
                        "users" => $users_restored,
                        "collections" => $collections_restored,
                        "disbursements" => $disbursements_restored
                    )
                ));
                
            } catch (Exception $e) {
                // Rollback transaction on error
                $db->rollBack();
                
                http_response_code(500);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Restore failed: " . $e->getMessage()
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "No backup data provided."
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