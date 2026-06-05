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
    
    // Update schedule
    $query = "UPDATE schedules SET phase_title = :phase_title, start_date = :start_date, end_date = :end_date WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':phase_title', $data['phase_title']);
    $stmt->bindParam(':start_date', $data['start_date']);
    $stmt->bindParam(':end_date', $data['end_date']);
    $stmt->bindParam(':id', $data['id']);
    $stmt->execute();
    
    // Delete old items
    $deleteQuery = "DELETE FROM schedule_items WHERE schedule_id = :schedule_id";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->bindParam(':schedule_id', $data['id']);
    $deleteStmt->execute();
    
    // Insert new items
    $itemQuery = "INSERT INTO schedule_items (schedule_id, item_order, title, technology, start_time, end_time) 
                  VALUES (:schedule_id, :item_order, :title, :technology, :start_time, :end_time)";
    $itemStmt = $db->prepare($itemQuery);
    
    foreach ($data['items'] as $item) {
        $itemStmt->bindParam(':schedule_id', $data['id']);
        $itemStmt->bindParam(':item_order', $item['item_order']);
        $itemStmt->bindParam(':title', $item['title']);
        $itemStmt->bindParam(':technology', $item['technology']);
        $itemStmt->bindParam(':start_time', $item['start_time']);
        $itemStmt->bindParam(':end_time', $item['end_time']);
        $itemStmt->execute();
    }
    
    $db->commit();
    
    echo json_encode(['success' => true, 'message' => 'Schedule updated successfully']);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>