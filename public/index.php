<?php
require_once '../config/Auth.php';
$auth = new Auth();

// Check if user is logged in
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit();
}

$currentUser = $auth->getCurrentUser();
$isAdmin = $auth->isAdmin();

// Database connection
$host = 'localhost';
$dbname = 'schedule_management';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Handle API requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['action'])) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        
        $action = $_GET['action'] ?? '';
        
        // GET schedules
        if ($action === 'get') {
            $id = isset($_GET['id']) ? $_GET['id'] : null;
            
            if ($id) {
                // Check if user has access to this schedule
                if (!$isAdmin) {
                    $stmt = $pdo->prepare("SELECT * FROM schedules WHERE id = ? AND (created_by = ? OR created_by IS NULL)");
                    $stmt->execute([$id, $currentUser['id']]);
                } else {
                    $stmt = $pdo->prepare("SELECT * FROM schedules WHERE id = ?");
                    $stmt->execute([$id]);
                }
                $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($schedule) {
                    $stmt = $pdo->prepare("SELECT * FROM schedule_items WHERE schedule_id = ? ORDER BY item_order");
                    $stmt->execute([$id]);
                    $schedule['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                echo json_encode(['success' => true, 'data' => $schedule]);
            } else {
                // Get user's schedules or all for admin
                if (!$isAdmin) {
                    $stmt = $pdo->prepare("SELECT * FROM schedules WHERE created_by = ? OR created_by IS NULL ORDER BY start_date");
                    $stmt->execute([$currentUser['id']]);
                } else {
                    $stmt = $pdo->query("SELECT * FROM schedules ORDER BY start_date");
                }
                $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($schedules as &$schedule) {
                    $stmt = $pdo->prepare("SELECT * FROM schedule_items WHERE schedule_id = ? ORDER BY item_order");
                    $stmt->execute([$schedule['id']]);
                    $schedule['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                echo json_encode(['success' => true, 'data' => $schedules]);
            }
            exit;
        }
        
        // POST - Add/Update/Delete
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            // Delete
            if ($action === 'delete') {
                // Check permission
                if (!$isAdmin) {
                    $check = $pdo->prepare("SELECT created_by FROM schedules WHERE id = ?");
                    $check->execute([$data['id']]);
                    $schedule = $check->fetch();
                    if ($schedule && $schedule['created_by'] != $currentUser['id']) {
                        echo json_encode(['success' => false, 'message' => 'Permission denied']);
                        exit;
                    }
                }
                
                $stmt = $pdo->prepare("DELETE FROM schedules WHERE id = ?");
                $stmt->execute([$data['id']]);
                echo json_encode(['success' => true, 'message' => 'Schedule deleted']);
                exit;
            }
            
            // Add or Update
            $pdo->beginTransaction();
            
            if ($action === 'add') {
                $stmt = $pdo->prepare("INSERT INTO schedules (phase_title, start_date, end_date, created_by) VALUES (?, ?, ?, ?)");
                $stmt->execute([$data['phase_title'], $data['start_date'], $data['end_date'], $currentUser['id']]);
                $scheduleId = $pdo->lastInsertId();
            } else if ($action === 'update') {
                // Check permission for update
                if (!$isAdmin) {
                    $check = $pdo->prepare("SELECT created_by FROM schedules WHERE id = ?");
                    $check->execute([$data['id']]);
                    $schedule = $check->fetch();
                    if ($schedule && $schedule['created_by'] != $currentUser['id']) {
                        echo json_encode(['success' => false, 'message' => 'Permission denied']);
                        exit;
                    }
                }
                
                $stmt = $pdo->prepare("UPDATE schedules SET phase_title = ?, start_date = ?, end_date = ? WHERE id = ?");
                $stmt->execute([$data['phase_title'], $data['start_date'], $data['end_date'], $data['id']]);
                $scheduleId = $data['id'];
                
                // Delete old items
                $stmt = $pdo->prepare("DELETE FROM schedule_items WHERE schedule_id = ?");
                $stmt->execute([$scheduleId]);
            }
            
            // Insert new items
            $itemStmt = $pdo->prepare("INSERT INTO schedule_items (schedule_id, item_order, title, technology, start_time, end_time) VALUES (?, ?, ?, ?, ?, ?)");
            
            foreach ($data['items'] as $item) {
                $itemStmt->execute([$scheduleId, $item['item_order'], $item['title'], $item['technology'], $item['start_time'], $item['end_time']]);
            }
            
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Schedule saved successfully']);
            exit;
        }
    }
} catch (Exception $e) {
    if (isset($pdo)) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Management System</title>
    <style>
        /* Previous styles plus new navbar styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }

        /* Navbar Styles */
        .navbar {
            background: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e0e0e0;
            flex-wrap: wrap;
            gap: 15px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-details {
            text-align: right;
        }

        .user-name {
            font-weight: 600;
            color: #4a5568;
        }

        .user-role {
            font-size: 12px;
            color: #667eea;
            font-weight: 600;
        }

        .admin-badge {
            background: #f56565;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            margin-left: 8px;
        }

        .btn-logout {
            background: #f56565;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: #e53e3e;
            transform: translateY(-1px);
        }

        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .controls {
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a67d8;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #48bb78;
            color: white;
        }

        .btn-secondary {
            background: #a0aec0;
            color: white;
        }

        .btn-edit {
            background: #4299e1;
            color: white;
            padding: 5px 15px;
            font-size: 12px;
        }

        .btn-delete {
            background: #f56565;
            color: white;
            padding: 5px 15px;
            font-size: 12px;
        }

        .btn-add-item {
            background: #48bb78;
            color: white;
            padding: 8px 15px;
            margin: 10px 0;
        }

        .btn-remove {
            background: #f56565;
            color: white;
            padding: 5px 10px;
            margin-top: 10px;
        }

        .schedule-card {
            background: white;
            margin: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .schedule-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .schedule-header h2 {
            margin: 0;
            font-size: 1.5em;
        }

        .schedule-dates {
            font-size: 14px;
            opacity: 0.9;
            margin-top: 5px;
        }

        .schedule-content {
            padding: 20px;
            display: none;
        }

        .schedule-content.active {
            display: block;
        }

        .schedule-table {
            width: 100%;
            border-collapse: collapse;
        }

        .schedule-table th,
        .schedule-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        .schedule-table th {
            background: #f7fafc;
            font-weight: 600;
            color: #4a5568;
        }

        .item-actions {
            display: flex;
            gap: 10px;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            width: 90%;
            max-width: 700px;
            border-radius: 10px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #4a5568;
        }

        .form-group input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            font-size: 14px;
        }

        .schedule-item {
            border: 1px solid #e2e8f0;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            background: #f7fafc;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            justify-content: flex-end;
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #a0aec0;
        }

        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            color: white;
            z-index: 9999;
            animation: slideIn 0.3s ease;
        }

        .toast.success { background: #48bb78; }
        .toast.error { background: #f56565; }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        h3 {
            margin: 20px 0 10px 0;
            color: #4a5568;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="navbar">
            <div class="logo">
                <strong>📅 Schedule Manager</strong>
            </div>
            <div class="user-info">
                <div class="user-details">
                    <div class="user-name">
                        <?php echo htmlspecialchars($currentUser['username']); ?>
                        <?php if ($isAdmin): ?>
                            <span class="admin-badge">Admin</span>
                        <?php endif; ?>
                    </div>
                    <div class="user-role"><?php echo ucfirst($currentUser['role']); ?></div>
                </div>
                <button class="btn-logout" onclick="window.location.href='logout.php'">Logout</button>
            </div>
        </div>
        
        <header>
            <h1>Schedule Management System</h1>
            <p>Control and monitor your training schedules</p>
        </header>

        <div class="controls">
            <button class="btn btn-primary" onclick="showAddScheduleForm()">+ Add New Schedule</button>
        </div>

        <div id="schedules-container">
            <div class="loading">Loading schedules...</div>
        </div>
    </div>

    <!-- Modal -->
    <div id="schedule-modal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 id="modal-title">Add New Schedule</h2>
            <form id="schedule-form">
                <input type="hidden" id="schedule-id">
                <div class="form-group">
                    <label>Phase Title:</label>
                    <input type="text" id="phase-title" required>
                </div>
                <div class="form-group">
                    <label>Start Date:</label>
                    <input type="date" id="start-date" required>
                </div>
                <div class="form-group">
                    <label>End Date:</label>
                    <input type="date" id="end-date" required>
                </div>
                
                <h3>Schedule Items</h3>
                <div id="schedule-items-container"></div>
                <button type="button" class="btn-add-item" onclick="addScheduleItem()">+ Add Item</button>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Save Schedule</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentScheduleId = null;

        function loadSchedules() {
            fetch('?action=get')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displaySchedules(data.data);
                    } else {
                        showToast('Failed to load schedules: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Network error: ' + error.message, 'error');
                });
        }

        function displaySchedules(schedules) {
            const container = document.getElementById('schedules-container');
            
            if (!schedules || schedules.length === 0) {
                container.innerHTML = '<div class="loading">No schedules found. Click "Add New Schedule" to create one.</div>';
                return;
            }
            
            container.innerHTML = schedules.map(schedule => `
                <div class="schedule-card">
                    <div class="schedule-header" onclick="toggleSchedule(${schedule.id})">
                        <div>
                            <h2>${escapeHtml(schedule.phase_title)}</h2>
                            <div class="schedule-dates">
                                📅 ${formatDate(schedule.start_date)} - ${formatDate(schedule.end_date)}
                            </div>
                        </div>
                        <div class="item-actions" onclick="event.stopPropagation()">
                            <button class="btn-edit" onclick="editSchedule(${schedule.id})">✏️ Edit</button>
                            <button class="btn-delete" onclick="deleteSchedule(${schedule.id})">🗑️ Delete</button>
                        </div>
                    </div>
                    <div class="schedule-content" id="schedule-${schedule.id}">
                        ${schedule.items && schedule.items.length > 0 ? `
                            <table class="schedule-table">
                                <thead>
                                    <tr><th>#</th><th>Title</th><th>Technology</th><th>Start Time</th><th>End Time</th></tr>
                                </thead>
                                <tbody>
                                    ${schedule.items.map(item => `
                                        <tr>
                                            <td>${item.item_order}</td>
                                            <td>${escapeHtml(item.title)}</td>
                                            <td><strong>${escapeHtml(item.technology)}</strong></td>
                                            <td>${item.start_time}</td>
                                            <td>${item.end_time}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        ` : '<p>No items in this schedule</p>'}
                    </div>
                </div>
            `).join('');
        }

        function toggleSchedule(scheduleId) {
            const content = document.getElementById(`schedule-${scheduleId}`);
            if (content) content.classList.toggle('active');
        }

        function showAddScheduleForm() {
            currentScheduleId = null;
            document.getElementById('modal-title').textContent = 'Add New Schedule';
            document.getElementById('schedule-form').reset();
            document.getElementById('schedule-id').value = '';
            document.getElementById('schedule-items-container').innerHTML = '';
            addScheduleItem();
            document.getElementById('schedule-modal').style.display = 'block';
        }

        function editSchedule(scheduleId) {
            fetch(`?action=get&id=${scheduleId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        const schedule = data.data;
                        currentScheduleId = schedule.id;
                        document.getElementById('modal-title').textContent = 'Edit Schedule';
                        document.getElementById('schedule-id').value = schedule.id;
                        document.getElementById('phase-title').value = schedule.phase_title;
                        document.getElementById('start-date').value = schedule.start_date;
                        document.getElementById('end-date').value = schedule.end_date;
                        
                        const container = document.getElementById('schedule-items-container');
                        container.innerHTML = '';
                        
                        if (schedule.items && schedule.items.length > 0) {
                            schedule.items.forEach(item => addScheduleItem(item));
                        } else {
                            addScheduleItem();
                        }
                        
                        document.getElementById('schedule-modal').style.display = 'block';
                    } else {
                        showToast('Schedule not found', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Error loading schedule: ' + error.message, 'error');
                });
        }

        function addScheduleItem(itemData = null) {
            const container = document.getElementById('schedule-items-container');
            const itemDiv = document.createElement('div');
            itemDiv.className = 'schedule-item';
            itemDiv.innerHTML = `
                <div class="form-group">
                    <label>Title:</label>
                    <input type="text" class="item-title" value="${itemData ? escapeHtml(itemData.title) : ''}" required>
                </div>
                <div class="form-group">
                    <label>Technology:</label>
                    <input type="text" class="item-technology" value="${itemData ? escapeHtml(itemData.technology) : ''}" required>
                </div>
                <div class="form-group">
                    <label>Start Time:</label>
                    <input type="time" class="item-start-time" value="${itemData ? itemData.start_time : ''}" required>
                </div>
                <div class="form-group">
                    <label>End Time:</label>
                    <input type="time" class="item-end-time" value="${itemData ? itemData.end_time : ''}" required>
                </div>
                <button type="button" class="btn-remove" onclick="this.closest('.schedule-item').remove()">Remove</button>
                ${itemData && itemData.id ? `<input type="hidden" class="item-id" value="${itemData.id}">` : ''}
            `;
            container.appendChild(itemDiv);
        }

        document.getElementById('schedule-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const scheduleId = document.getElementById('schedule-id').value;
            const formData = {
                phase_title: document.getElementById('phase-title').value,
                start_date: document.getElementById('start-date').value,
                end_date: document.getElementById('end-date').value,
                items: []
            };
            
            if (scheduleId) formData.id = parseInt(scheduleId);
            
            const items = document.querySelectorAll('#schedule-items-container .schedule-item');
            if (items.length === 0) {
                showToast('Please add at least one schedule item', 'error');
                return;
            }
            
            items.forEach((item, index) => {
                formData.items.push({
                    item_order: index + 1,
                    title: item.querySelector('.item-title').value,
                    technology: item.querySelector('.item-technology').value,
                    start_time: item.querySelector('.item-start-time').value,
                    end_time: item.querySelector('.item-end-time').value
                });
            });
            
            const action = scheduleId ? 'update' : 'add';
            
            fetch(`?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeModal();
                    loadSchedules();
                    showToast('Schedule saved successfully!', 'success');
                } else {
                    showToast(data.message || 'Failed to save schedule', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Network error: ' + error.message, 'error');
            });
        });

        function deleteSchedule(scheduleId) {
            if (confirm('Are you sure you want to delete this schedule?')) {
                fetch(`?action=delete`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: scheduleId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadSchedules();
                        showToast('Schedule deleted successfully!', 'success');
                    } else {
                        showToast(data.message || 'Failed to delete schedule', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Network error: ' + error.message, 'error');
                });
            }
        }

        function closeModal() {
            document.getElementById('schedule-modal').style.display = 'none';
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function showToast(message, type) {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }

        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded, initializing...');
            loadSchedules();
            
            window.onclick = function(event) {
                const modal = document.getElementById('schedule-modal');
                if (event.target === modal) closeModal();
            }
        });
    </script>
</body>
</html>