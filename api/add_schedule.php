<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $db->beginTransaction();
    
    // Insert schedule
    $query = "INSERT INTO schedules (phase_title, start_date, end_date) VALUES (:phase_title, :start_date, :end_date)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':phase_title', $data['phase_title']);
    $stmt->bindParam(':start_date', $data['start_date']);
    $stmt->bindParam(':end_date', $data['end_date']);
    $stmt->execute();
    
    $scheduleId = $db->lastInsertId();
    
    // Insert items
    $itemQuery = "INSERT INTO schedule_items (schedule_id, item_order, title, technology, start_time, end_time) 
                  VALUES (:schedule_id, :item_order, :title, :technology, :start_time, :end_time)";
    $itemStmt = $db->prepare($itemQuery);
    
    foreach ($data['items'] as $item) {
        $itemStmt->bindParam(':schedule_id', $scheduleId);
        $itemStmt->bindParam(':item_order', $item['item_order']);
        $itemStmt->bindParam(':title', $item['title']);
        $itemStmt->bindParam(':technology', $item['technology']);
        $itemStmt->bindParam(':start_time', $item['start_time']);
        $itemStmt->bindParam(':end_time', $item['end_time']);
        $itemStmt->execute();
    }
    
    $db->commit();
    
    echo json_encode(['success' => true, 'message' => 'Schedule added successfully', 'id' => $scheduleId]);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>