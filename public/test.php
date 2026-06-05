<?php
echo "<h1>Schedule System Test</h1>";
echo "<h2>Testing Database Connection...</h2>";

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        echo "<p style='color:green'>✓ Database connection successful!</p>";
        
        // Test query
        $query = "SELECT COUNT(*) as count FROM schedules";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p>✓ Found " . $result['count'] . " schedules in database</p>";
        
        // List all schedules
        $query = "SELECT * FROM schedules";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Current Schedules:</h3>";
        echo "<ul>";
        foreach ($schedules as $schedule) {
            echo "<li>" . $schedule['phase_title'] . " (" . $schedule['start_date'] . " to " . $schedule['end_date'] . ")</li>";
        }
        echo "</ul>";
        
    } else {
        echo "<p style='color:red'>✗ Database connection failed!</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='index.php'>Go to Main Page →</a>";
?>