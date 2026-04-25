<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Handle form submissions
$message = '';
$error = '';

// Add new problem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_problem') {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $priority = $_POST['priority'];
        $category = $_POST['category'];
        $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null;
        $created_by = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("INSERT INTO problems (title, description, priority, category, assigned_to, created_by, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'open', NOW())");
        $stmt->bind_param("ssssii", $title, $description, $priority, $category, $assigned_to, $created_by);
        
        if ($stmt->execute()) {
            $message = "Problem added successfully!";
        } else {
            $error = "Error adding problem: " . $conn->error;
        }
        $stmt->close();
    }
    
    // Update problem status
    elseif ($_POST['action'] === 'update_status') {
        $problem_id = $_POST['problem_id'];
        $status = $_POST['status'];
        $resolution_notes = trim($_POST['resolution_notes']);
        $resolved_by = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("UPDATE problems SET status = ?, resolution_notes = ?, resolved_by = ?, resolved_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssii", $status, $resolution_notes, $resolved_by, $problem_id);
        
        if ($stmt->execute()) {
            $message = "Problem status updated!";
        } else {
            $error = "Error updating status: " . $conn->error;
        }
        $stmt->close();
    }
    
    // Add comment
    elseif ($_POST['action'] === 'add_comment') {
        $problem_id = $_POST['problem_id'];
        $comment = trim($_POST['comment']);
        $user_id = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("INSERT INTO problem_comments (problem_id, user_id, comment, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iis", $problem_id, $user_id, $comment);
        
        if ($stmt->execute()) {
            $message = "Comment added successfully!";
        } else {
            $error = "Error adding comment: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle delete request
if (isset($_GET['delete'])) {
    $problem_id = $_GET['delete'];
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'] ?? 'user';
    
    // Only admin or problem creator can delete
    $stmt = $conn->prepare("DELETE FROM problems WHERE id = ? AND (created_by = ? OR ? = 'admin')");
    $stmt->bind_param("iis", $problem_id, $user_id, $user_role);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = "Problem deleted successfully!";
    } else {
        $error = "Error deleting problem or unauthorized action!";
    }
    $stmt->close();
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$priority_filter = isset($_GET['priority']) ? $_GET['priority'] : 'all';
$category_filter = isset($_GET['category']) ? $_GET['category'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT p.*, 
          u1.username as created_by_name,
          u2.username as assigned_to_name,
          u3.username as resolved_by_name,
          COUNT(DISTINCT pc.id) as comment_count
          FROM problems p
          LEFT JOIN users u1 ON p.created_by = u1.id
          LEFT JOIN users u2 ON p.assigned_to = u2.id
          LEFT JOIN users u3 ON p.resolved_by = u3.id
          LEFT JOIN problem_comments pc ON p.id = pc.problem_id
          WHERE 1=1";

$params = [];
$types = "";

if ($status_filter !== 'all') {
    $query .= " AND p.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($priority_filter !== 'all') {
    $query .= " AND p.priority = ?";
    $params[] = $priority_filter;
    $types .= "s";
}

if ($category_filter !== 'all') {
    $query .= " AND p.category = ?";
    $params[] = $category_filter;
    $types .= "s";
}

if (!empty($search)) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$query .= " GROUP BY p.id ORDER BY p.priority = 'high' DESC, p.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$problems = $stmt->get_result();
$stmt->close();

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
                SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed,
                SUM(CASE WHEN priority = 'high' AND status != 'resolved' AND status != 'closed' THEN 1 ELSE 0 END) as high_priority_active
                FROM problems";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get users for assignment dropdown
$users_query = "SELECT id, username FROM users WHERE is_active = 1 ORDER BY username";
$users_result = $conn->query($users_query);

// Get categories for filter
$categories_query = "SELECT DISTINCT category FROM problems WHERE category IS NOT NULL ORDER BY category";
$categories_result = $conn->query($categories_query);
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row['category'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Problem Management System</title>
    <style>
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
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .stat-card {
            text-align: center;
            padding: 15px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #666;
            margin-top: 5px;
        }
        
        .stat-card.highlight {
            background: #ff4757;
            color: white;
        }
        
        .stat-card.highlight .stat-number {
            color: white;
        }
        
        .stat-card.highlight .stat-label {
            color: #ffe0e0;
        }
        
        .content {
            padding: 30px;
        }
        
        .add-problem-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 20px;
            transition: transform 0.3s;
        }
        
        .add-problem-btn:hover {
            transform: translateY(-2px);
        }
        
        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-group label {
            font-weight: 600;
            color: #555;
        }
        
        select, input[type="text"] {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .search-box {
            display: flex;
            gap: 10px;
            margin-left: auto;
        }
        
        .search-box input {
            width: 250px;
        }
        
        .problems-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .problem-card {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s;
            position: relative;
        }
        
        .problem-card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transform: translateY(-5px);
        }
        
        .priority-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .priority-high {
            background: #ff4757;
            color: white;
        }
        
        .priority-medium {
            background: #ffa502;
            color: white;
        }
        
        .priority-low {
            background: #1e90ff;
            color: white;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
            margin-top: 10px;
        }
        
        .status-open {
            background: #ff4757;
            color: white;
        }
        
        .status-in_progress {
            background: #ffa502;
            color: white;
        }
        
        .status-resolved {
            background: #2ed573;
            color: white;
        }
        
        .status-closed {
            background: #747d8c;
            color: white;
        }
        
        .problem-title {
            font-size: 1.2em;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
            padding-right: 80px;
        }
        
        .problem-description {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .problem-meta {
            font-size: 12px;
            color: #999;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }
        
        .problem-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            transition: opacity 0.3s;
        }
        
        .btn:hover {
            opacity: 0.8;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-danger {
            background: #ff4757;
            color: white;
        }
        
        .btn-success {
            background: #2ed573;
            color: white;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            overflow-y: auto;
        }
        
        .modal-content {
            background: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            position: relative;
        }
        
        .close {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 30px;
            cursor: pointer;
            color: #999;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .comment-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        
        .comment {
            background: #f8f9fa;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
        }
        
        .comment-author {
            font-weight: bold;
            color: #667eea;
        }
        
        .comment-date {
            font-size: 11px;
            color: #999;
            float: right;
        }
        
        @media (max-width: 768px) {
            .stats-bar {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filters {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box {
                margin-left: 0;
            }
            
            .problems-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 Problem Management System</h1>
            <p>Track, manage, and resolve issues efficiently</p>
        </div>
        
        <div class="stats-bar">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Problems</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['open']; ?></div>
                <div class="stat-label">Open</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['in_progress']; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['resolved']; ?></div>
                <div class="stat-label">Resolved</div>
            </div>
            <div class="stat-card highlight">
                <div class="stat-number"><?php echo $stats['high_priority_active']; ?></div>
                <div class="stat-label">🔥 High Priority Active</div>
            </div>
        </div>
        
        <div class="content">
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <button class="add-problem-btn" onclick="openAddModal()">+ Add New Problem</button>
            
            <div class="filters">
                <div class="filter-group">
                    <label>Status:</label>
                    <select id="statusFilter" onchange="applyFilters()">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All</option>
                        <option value="open" <?php echo $status_filter == 'open' ? 'selected' : ''; ?>>Open</option>
                        <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="closed" <?php echo $status_filter == 'closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Priority:</label>
                    <select id="priorityFilter" onchange="applyFilters()">
                        <option value="all" <?php echo $priority_filter == 'all' ? 'selected' : ''; ?>>All</option>
                        <option value="high" <?php echo $priority_filter == 'high' ? 'selected' : ''; ?>>High</option>
                        <option value="medium" <?php echo $priority_filter == 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="low" <?php echo $priority_filter == 'low' ? 'selected' : ''; ?>>Low</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Category:</label>
                    <select id="categoryFilter" onchange="applyFilters()">
                        <option value="all" <?php echo $category_filter == 'all' ? 'selected' : ''; ?>>All</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo htmlspecialchars($category); ?>" <?php echo $category_filter == $category ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search problems..." value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn btn-primary" onclick="searchProblems()">Search</button>
                </div>
            </div>
            
            <div class="problems-grid">
                <?php if ($problems->num_rows > 0): ?>
                    <?php while ($problem = $problems->fetch_assoc()): ?>
                        <div class="problem-card">
                            <div class="priority-badge priority-<?php echo $problem['priority']; ?>">
                                <?php echo ucfirst($problem['priority']); ?> Priority
                            </div>
                            <div class="problem-title"><?php echo htmlspecialchars($problem['title']); ?></div>
                            <div class="problem-description">
                                <?php echo nl2br(htmlspecialchars(substr($problem['description'], 0, 150))); ?>
                                <?php if (strlen($problem['description']) > 150): ?>...<?php endif; ?>
                            </div>
                            <div class="status-badge status-<?php echo str_replace('_', '', $problem['status']); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $problem['status'])); ?>
                            </div>
                            <div class="problem-meta">
                                <div>📅 Created: <?php echo date('M d, Y H:i', strtotime($problem['created_at'])); ?></div>
                                <div>👤 By: <?php echo htmlspecialchars($problem['created_by_name']); ?></div>
                                <?php if ($problem['assigned_to_name']): ?>
                                    <div>👨‍💻 Assigned to: <?php echo htmlspecialchars($problem['assigned_to_name']); ?></div>
                                <?php endif; ?>
                                <div>💬 Comments: <?php echo $problem['comment_count']; ?></div>
                            </div>
                            <div class="problem-actions">
                                <button class="btn btn-primary" onclick="viewProblem(<?php echo $problem['id']; ?>)">View Details</button>
                                <?php if ($problem['status'] != 'resolved' && $problem['status'] != 'closed'): ?>
                                    <button class="btn btn-success" onclick="updateStatus(<?php echo $problem['id']; ?>)">Update Status</button>
                                <?php endif; ?>
                                <?php if ($_SESSION['user_id'] == $problem['created_by'] || ($_SESSION['role'] ?? '') == 'admin'): ?>
                                    <button class="btn btn-danger" onclick="deleteProblem(<?php echo $problem['id']; ?>)">Delete</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 50px; color: #999;">
                        <p>No problems found. Click "Add New Problem" to create one.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Add Problem Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2>Add New Problem</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_problem">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" required>
                </div>
                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" required></textarea>
                </div>
                <div class="form-group">
                    <label>Priority *</label>
                    <select name="priority" required>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" placeholder="e.g., Technical, Billing, Support">
                </div>
                <div class="form-group">
                    <label>Assign To</label>
                    <select name="assigned_to">
                        <option value="">Unassigned</option>
                        <?php while ($user = $users_result->fetch_assoc()): ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Add Problem</button>
            </form>
        </div>
    </div>
    
    <!-- View Problem Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content" style="max-width: 700px;">
            <span class="close" onclick="closeViewModal()">&times;</span>
            <div id="viewContent"></div>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeStatusModal()">&times;</span>
            <h2>Update Problem Status</h2>
            <form method="POST" id="statusForm">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="problem_id" id="statusProblemId">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <option value="open">Open</option>
                        <option value="in_progress">In Progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Resolution Notes</label>
                    <textarea name="resolution_notes" placeholder="Describe how the problem was resolved..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Update Status</button>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }
        
        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }
        
        function viewProblem(id) {
            fetch(`get_problem.php?id=${id}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('viewContent').innerHTML = data;
                    document.getElementById('viewModal').style.display = 'block';
                });
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
        }
        
        function updateStatus(id) {
            document.getElementById('statusProblemId').value = id;
            document.getElementById('statusModal').style.display = 'block';
        }
        
        function closeStatusModal() {
            document.getElementById('statusModal').style.display = 'none';
        }
        
        function deleteProblem(id) {
            if (confirm('Are you sure you want to delete this problem?')) {
                window.location.href = `?delete=${id}`;
            }
        }
        
        function applyFilters() {
            const status = document.getElementById('statusFilter').value;
            const priority = document.getElementById('priorityFilter').value;
            const category = document.getElementById('categoryFilter').value;
            const search = document.getElementById('searchInput').value;
            window.location.href = `?status=${status}&priority=${priority}&category=${category}&search=${encodeURIComponent(search)}`;
        }
        
        function searchProblems() {
            applyFilters();
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target == document.getElementById('addModal')) {
                closeAddModal();
            }
            if (event.target == document.getElementById('viewModal')) {
                closeViewModal();
            }
            if (event.target == document.getElementById('statusModal')) {
                closeStatusModal();
            }
        }
    </script>
</body>
</html>