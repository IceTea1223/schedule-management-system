<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $id = isset($_GET['id']) ? $_GET['id'] : null;
    
    if ($id) {
        // Get single schedule with items
        $query = "SELECT * FROM schedules WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($schedule) {
            // Get items
            $itemQuery = "SELECT * FROM schedule_items WHERE schedule_id = :schedule_id ORDER BY item_order";
            $itemStmt = $db->prepare($itemQuery);
            $itemStmt->bindParam(':schedule_id', $id);
            $itemStmt->execute();
            $schedule['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $schedule]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Schedule not found']);
        }
    } else {
        // Get all schedules with their items
        $query = "SELECT * FROM schedules ORDER BY start_date";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($schedules as &$schedule) {
            $itemQuery = "SELECT * FROM schedule_items WHERE schedule_id = :schedule_id ORDER BY item_order";
            $itemStmt = $db->prepare($itemQuery);
            $itemStmt->bindParam(':schedule_id', $schedule['id']);
            $itemStmt->execute();
            $schedule['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        echo json_encode(['success' => true, 'data' => $schedules]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>