<?php
session_start();
require_once 'db.php';

// Check if user is logged in (optional)
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['username'] ?? 'Guest';
$user_role = $_SESSION['role'] ?? 'user';

// Handle filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : 'all';
$region_filter = isset($_GET['region']) ? $_GET['region'] : 'all';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'impact_score';

// Fetch categories for filter
$categories_query = "SELECT DISTINCT category FROM existing_initiatives WHERE is_active = 1 AND category IS NOT NULL ORDER BY category";
$categories_result = $conn->query($categories_query);
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row['category'];
}

// Fetch regions for filter
$regions_query = "SELECT DISTINCT region FROM existing_initiatives WHERE is_active = 1 AND region IS NOT NULL ORDER BY region";
$regions_result = $conn->query($regions_query);
$regions = [];
while ($row = $regions_result->fetch_assoc()) {
    $regions[] = $row['region'];
}

// Fetch statistics
$stats_query = "SELECT 
                COUNT(*) as total_initiatives,
                SUM(budget_million) as total_budget,
                SUM(impact_score) / COUNT(*) as avg_impact_score,
                COUNT(DISTINCT organization) as total_orgs
                FROM existing_initiatives WHERE is_active = 1";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Fetch initiatives with filters
$query = "SELECT ei.*, 
          COUNT(DISTINCT el.id) as like_count,
          COUNT(DISTINCT ec.id) as comment_count
          FROM existing_initiatives ei
          LEFT JOIN initiative_likes el ON ei.id = el.initiative_id
          LEFT JOIN initiative_comments ec ON ei.id = ec.initiative_id
          WHERE ei.is_active = 1";

$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (ei.title LIKE ? OR ei.description LIKE ? OR ei.organization LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if ($category_filter !== 'all') {
    $query .= " AND ei.category = ?";
    $params[] = $category_filter;
    $types .= "s";
}

if ($region_filter !== 'all') {
    $query .= " AND ei.region = ?";
    $params[] = $region_filter;
    $types .= "s";
}

$query .= " GROUP BY ei.id";

// Add sorting
switch ($sort_by) {
    case 'budget':
        $query .= " ORDER BY ei.budget_million DESC";
        break;
    case 'impact_score':
        $query .= " ORDER BY ei.impact_score DESC";
        break;
    case 'year':
        $query .= " ORDER BY ei.start_year DESC";
        break;
    case 'likes':
        $query .= " ORDER BY like_count DESC";
        break;
    default:
        $query .= " ORDER BY ei.impact_score DESC";
}

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$initiatives = $stmt->get_result();
$stmt->close();

// Handle like/unlike via AJAX
if (isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'like') {
    header('Content-Type: application/json');
    $initiative_id = $_POST['initiative_id'];
    $user_id = $_SESSION['user_id'] ?? null;
    $ip_address = getClientIP();
    
    if ($user_id || $ip_address) {
        // Check if already liked
        $check_stmt = $conn->prepare("SELECT id FROM initiative_likes WHERE initiative_id = ? AND (user_id = ? OR ip_address = ?)");
        $check_stmt->bind_param("iis", $initiative_id, $user_id, $ip_address);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Unlike
            $delete_stmt = $conn->prepare("DELETE FROM initiative_likes WHERE initiative_id = ? AND (user_id = ? OR ip_address = ?)");
            $delete_stmt->bind_param("iis", $initiative_id, $user_id, $ip_address);
            $delete_stmt->execute();
            $liked = false;
        } else {
            // Like
            $insert_stmt = $conn->prepare("INSERT INTO initiative_likes (initiative_id, user_id, ip_address) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("iis", $initiative_id, $user_id, $ip_address);
            $insert_stmt->execute();
            $liked = true;
        }
        
        // Get updated count
        $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM initiative_likes WHERE initiative_id = ?");
        $count_stmt->bind_param("i", $initiative_id);
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $count = $count_result->fetch_assoc()['count'];
        
        echo json_encode(['success' => true, 'liked' => $liked, 'count' => $count]);
        exit();
    }
    
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_comment') {
    $initiative_id = $_POST['initiative_id'];
    $comment = trim($_POST['comment']);
    $user_id = $_SESSION['user_id'] ?? null;
    $author_name = $_SESSION['username'] ?? 'Guest';
    
    if (!empty($comment)) {
        $stmt = $conn->prepare("INSERT INTO initiative_comments (initiative_id, user_id, author_name, comment, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiss", $initiative_id, $user_id, $author_name, $comment);
        $stmt->execute();
        $stmt->close();
        
        header("Location: existing.php?msg=comment_added#" . $initiative_id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>AidForward | Existing Initiatives</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Inter', sans-serif;
      background: #f5f7fb;
      color: #1a1a2e;
      line-height: 1.6;
    }

    /* Navigation */
    .navbar {
      background: white;
      box-shadow: 0 2px 20px rgba(0,0,0,0.1);
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .nav-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 1rem 2rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .logo {
      font-size: 1.5rem;
      font-weight: 700;
      color: #c0392b;
    }

    .logo i {
      margin-right: 0.5rem;
    }

    .nav-links {
      display: flex;
      list-style: none;
      gap: 2rem;
    }

    .nav-links a {
      text-decoration: none;
      color: #333;
      font-weight: 500;
      transition: color 0.3s;
    }

    .nav-links a:hover, .nav-links a.active {
      color: #c0392b;
    }

    .hamburger {
      display: none;
      font-size: 1.5rem;
      cursor: pointer;
    }

    /* Main Content */
    .page-main {
      max-width: 1200px;
      margin: 0 auto;
      padding: 2rem;
    }

    .container {
      width: 100%;
    }

    .page-header {
      text-align: center;
      margin-bottom: 3rem;
    }

    .page-header h1 {
      font-size: 2.5rem;
      color: #c0392b;
      margin-bottom: 1rem;
    }

    .page-header h1 i {
      margin-right: 1rem;
    }

    .page-header p {
      font-size: 1.2rem;
      color: #666;
    }

    /* Stats Bar */
    .stats-bar {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
      margin-bottom: 2rem;
    }

    .stat-card {
      background: white;
      padding: 1rem;
      border-radius: 8px;
      text-align: center;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .stat-number {
      font-size: 1.8rem;
      font-weight: bold;
      color: #c0392b;
    }

    .stat-label {
      color: #666;
      font-size: 0.85rem;
    }

    /* Filters */
    .filters-section {
      background: white;
      padding: 1.5rem;
      border-radius: 12px;
      margin-bottom: 2rem;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .filters-grid {
      display: flex;
      gap: 1rem;
      flex-wrap: wrap;
      align-items: flex-end;
    }

    .filter-group {
      flex: 1;
      min-width: 150px;
    }

    .filter-group label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 600;
      color: #555;
    }

    .filter-group input,
    .filter-group select {
      width: 100%;
      padding: 0.5rem;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-family: 'Inter', sans-serif;
    }

    .btn-filter {
      background: #c0392b;
      color: white;
      padding: 0.5rem 1.5rem;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-weight: 600;
    }

    .btn-reset {
      background: #95a5a6;
      color: white;
      padding: 0.5rem 1.5rem;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-weight: 600;
      text-decoration: none;
      display: inline-block;
    }

    /* Initiatives Grid */
    .initiatives-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
      gap: 1.5rem;
    }

    .initiative-card {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      transition: transform 0.3s, box-shadow 0.3s;
    }

    .initiative-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }

    .card-badge {
      background: #c0392b;
      color: white;
      padding: 0.3rem 1rem;
      display: inline-block;
      font-size: 0.75rem;
      font-weight: 600;
    }

    .card-content {
      padding: 1.5rem;
    }

    .card-title {
      font-size: 1.3rem;
      margin-bottom: 0.5rem;
      color: #333;
    }

    .card-org {
      color: #c0392b;
      font-weight: 600;
      margin-bottom: 0.5rem;
    }

    .card-description {
      color: #666;
      margin-bottom: 1rem;
      line-height: 1.5;
    }

    .card-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      margin-bottom: 1rem;
      font-size: 0.85rem;
      color: #777;
    }

    .card-meta i {
      margin-right: 0.3rem;
      color: #c0392b;
    }

    .impact-score {
      display: inline-block;
      background: #2ed573;
      color: white;
      padding: 0.2rem 0.6rem;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: bold;
    }

    .card-actions {
      display: flex;
      gap: 1rem;
      margin-top: 1rem;
      padding-top: 1rem;
      border-top: 1px solid #ecf0f1;
    }

    .btn-like {
      background: none;
      border: none;
      cursor: pointer;
      color: #e74c3c;
      font-size: 1rem;
    }

    .btn-like:hover {
      transform: scale(1.1);
    }

    .btn-comment {
      background: none;
      border: none;
      cursor: pointer;
      color: #3498db;
    }

    .comment-count, .like-count {
      margin-left: 0.3rem;
      color: #666;
    }

    /* Modal */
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
      padding: 2rem;
      border-radius: 12px;
      width: 90%;
      max-width: 600px;
      position: relative;
    }

    .close {
      float: right;
      font-size: 2rem;
      cursor: pointer;
      color: #999;
    }

    .close:hover {
      color: #333;
    }

    /* Comment Section */
    .comment-section {
      margin-top: 1rem;
      max-height: 300px;
      overflow-y: auto;
    }

    .comment {
      background: #f8f9fa;
      padding: 0.8rem;
      margin-bottom: 0.8rem;
      border-radius: 8px;
    }

    .comment-author {
      font-weight: bold;
      color: #c0392b;
    }

    .comment-date {
      font-size: 0.7rem;
      color: #999;
      float: right;
    }

    .comment-text {
      margin-top: 0.5rem;
      color: #555;
    }

    /* Alert */
    .alert {
      padding: 1rem;
      border-radius: 8px;
      margin-bottom: 1rem;
      animation: slideDown 0.5s ease;
    }

    .alert-success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    @keyframes slideDown {
      from {
        opacity: 0;
        transform: translateY(-20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Footer */
    .footer {
      background: #1a1a2e;
      color: white;
      text-align: center;
      padding: 2rem;
      margin-top: 3rem;
    }

    .footer-container {
      max-width: 1200px;
      margin: 0 auto;
    }

    .footer-icons {
      margin-top: 1rem;
    }

    .footer-icons i {
      margin: 0 0.5rem;
      font-size: 1.2rem;
      cursor: pointer;
      transition: color 0.3s;
    }

    .footer-icons i:hover {
      color: #c0392b;
    }

    /* Loading Spinner */
    .loading {
      text-align: center;
      padding: 2rem;
    }

    .spinner {
      border: 3px solid #f3f3f3;
      border-top: 3px solid #c0392b;
      border-radius: 50%;
      width: 40px;
      height: 40px;
      animation: spin 1s linear infinite;
      margin: 0 auto;
    }

    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }

    /* Responsive */
    @media (max-width: 768px) {
      .nav-links {
        display: none;
        flex-direction: column;
        position: absolute;
        top: 70px;
        left: 0;
        right: 0;
        background: white;
        padding: 1rem;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      }

      .nav-links.active {
        display: flex;
      }

      .hamburger {
        display: block;
      }

      .page-header h1 {
        font-size: 1.8rem;
      }

      .filters-grid {
        flex-direction: column;
      }

      .initiatives-grid {
        grid-template-columns: 1fr;
      }
      
      .stats-bar {
        grid-template-columns: repeat(2, 1fr);
      }
    }
  </style>
</head>
<body>

  <nav class="navbar">
    <div class="nav-container">
      <div class="logo">
        <i class="fas fa-hand-holding-heart"></i> 
        <span>AidForward</span>
      </div>
      <ul class="nav-links" id="navLinks">
        <li><a href="index.php">Home</a></li>
        <li><a href="problem.php">Problem</a></li>
        <li><a href="status.php">Status</a></li>
        <li><a href="existing.php" class="active">Existing</a></li>
        <li><a href="solutions.php">Solutions</a></li>
        <li><a href="dashboard.php">Dashboard</a></li>
      </ul>
      <div class="hamburger" id="hamburger">
        <i class="fas fa-bars"></i>
      </div>
    </div>
  </nav>

  <main class="page-main">
    <div class="container">
      <div class="page-header">
        <h1><i class="fas fa-building"></i> Existing Initiatives</h1>
        <p>Current development aid projects and their impact on communities worldwide</p>
      </div>

      <?php if (isset($_GET['msg']) && $_GET['msg'] === 'comment_added'): ?>
        <div class="alert alert-success">Comment added successfully!</div>
      <?php endif; ?>

      <!-- Statistics Bar -->
      <div class="stats-bar">
        <div class="stat-card">
          <div class="stat-number"><?php echo number_format($stats['total_initiatives'] ?? 0); ?></div>
          <div class="stat-label">Active Initiatives</div>
        </div>
        <div class="stat-card">
          <div class="stat-number">$<?php echo number_format(($stats['total_budget'] ?? 0), 0); ?>M</div>
          <div class="stat-label">Total Budget</div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo number_format(($stats['avg_impact_score'] ?? 0), 1); ?>★</div>
          <div class="stat-label">Avg Impact Score</div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $stats['total_orgs'] ?? 0; ?></div>
          <div class="stat-label">Organizations</div>
        </div>
      </div>

      <!-- Filters Section -->
      <div class="filters-section">
        <form method="GET" action="">
          <div class="filters-grid">
            <div class="filter-group">
              <label><i class="fas fa-search"></i> Search</label>
              <input type="text" name="search" placeholder="Search by title, org, or description..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="filter-group">
              <label><i class="fas fa-tag"></i> Category</label>
              <select name="category">
                <option value="all" <?php echo $category_filter == 'all' ? 'selected' : ''; ?>>All Categories</option>
                <?php foreach ($categories as $category): ?>
                  <option value="<?php echo htmlspecialchars($category); ?>" <?php echo $category_filter == $category ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($category); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="filter-group">
              <label><i class="fas fa-globe"></i> Region</label>
              <select name="region">
                <option value="all" <?php echo $region_filter == 'all' ? 'selected' : ''; ?>>All Regions</option>
                <?php foreach ($regions as $region): ?>
                  <option value="<?php echo htmlspecialchars($region); ?>" <?php echo $region_filter == $region ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($region); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="filter-group">
              <label><i class="fas fa-sort"></i> Sort By</label>
              <select name="sort">
                <option value="impact_score" <?php echo $sort_by == 'impact_score' ? 'selected' : ''; ?>>Impact Score</option>
                <option value="budget" <?php echo $sort_by == 'budget' ? 'selected' : ''; ?>>Budget (High to Low)</option>
                <option value="year" <?php echo $sort_by == 'year' ? 'selected' : ''; ?>>Start Year (Newest)</option>
                <option value="likes" <?php echo $sort_by == 'likes' ? 'selected' : ''; ?>>Most Liked</option>
              </select>
            </div>
            <div class="filter-group">
              <label>&nbsp;</label>
              <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Apply Filters</button>
                <a href="existing.php" class="btn-reset"><i class="fas fa-redo"></i> Reset</a>
              </div>
            </div>
          </div>
        </form>
      </div>

      <!-- Initiatives Grid -->
      <div class="initiatives-grid">
        <?php if ($initiatives && $initiatives->num_rows > 0): ?>
          <?php while ($initiative = $initiatives->fetch_assoc()): ?>
            <div class="initiative-card" id="initiative-<?php echo $initiative['id']; ?>">
              <div class="card-badge"><?php echo htmlspecialchars($initiative['category'] ?? 'General'); ?></div>
              <div class="card-content">
                <h3 class="card-title"><?php echo htmlspecialchars($initiative['title']); ?></h3>
                <p class="card-org"><i class="fas fa-building"></i> <?php echo htmlspecialchars($initiative['organization']); ?></p>
                <p class="card-description"><?php echo htmlspecialchars(substr($initiative['description'], 0, 150)); ?>...</p>
                <div class="card-meta">
                  <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($initiative['region']); ?></span>
                  <span><i class="fas fa-calendar"></i> Since <?php echo $initiative['start_year']; ?></span>
                  <span><i class="fas fa-dollar-sign"></i> $<?php echo number_format($initiative['budget_million'], 1); ?>M</span>
                  <span><span class="impact-score">★ <?php echo $initiative['impact_score']; ?>/10</span></span>
                </div>
                <div class="card-actions">
                  <button class="btn-like" onclick="toggleLike(<?php echo $initiative['id']; ?>, this)">
                    <i class="fas fa-heart"></i>
                    <span class="like-count"><?php echo $initiative['like_count'] ?? 0; ?></span>
                  </button>
                  <button class="btn-comment" onclick="openCommentModal(<?php echo $initiative['id']; ?>, '<?php echo htmlspecialchars($initiative['title']); ?>')">
                    <i class="fas fa-comment"></i>
                    <span class="comment-count"><?php echo $initiative['comment_count'] ?? 0; ?></span>
                  </button>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div style="text-align: center; padding: 3rem; grid-column: 1/-1;">
            <i class="fas fa-inbox" style="font-size: 3rem; color: #ccc;"></i>
            <p style="margin-top: 1rem; color: #999;">No initiatives found matching your criteria.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <!-- Comment Modal -->
  <div id="commentModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeCommentModal()">&times;</span>
      <h3 id="modalTitle">Add Comment</h3>
      <form method="POST" action="">
        <input type="hidden" name="action" value="add_comment">
        <input type="hidden" name="initiative_id" id="commentInitiativeId">
        <div class="form-group" style="margin-bottom: 1rem;">
          <label for="comment">Your Comment</label>
          <textarea name="comment" id="comment" rows="4" required style="width: 100%; padding: 0.5rem; border: 1px solid #ddd; border-radius: 5px; font-family: inherit;"></textarea>
        </div>
        <button type="submit" class="btn-filter" style="width: 100%;">Post Comment</button>
      </form>
    </div>
  </div>

  <footer class="footer">
    <div class="footer-container">
      <p>© <?php echo date('Y'); ?> AidForward — Empowering sustainable development through transparency & innovation.</p>
      <div class="footer-icons">
        <i class="fab fa-twitter"></i>
        <i class="fab fa-linkedin"></i>
        <i class="fab fa-github"></i>
      </div>
    </div>
  </footer>

  <script>
    // Mobile navigation
    const hamburger = document.getElementById('hamburger');
    const navLinks = document.getElementById('navLinks');
    
    if (hamburger) {
      hamburger.addEventListener('click', () => {
        navLinks.classList.toggle('active');
      });
    }

    // Like functionality
    async function toggleLike(initiativeId, button) {
      const likeCountSpan = button.querySelector('.like-count');
      const currentCount = parseInt(likeCountSpan.textContent);
      
      try {
        const formData = new FormData();
        formData.append('ajax_action', 'like');
        formData.append('initiative_id', initiativeId);
        
        const response = await fetch('existing.php', {
          method: 'POST',
          body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
          likeCountSpan.textContent = data.count;
          if (data.liked) {
            button.style.transform = 'scale(1.1)';
            setTimeout(() => {
              button.style.transform = 'scale(1)';
            }, 200);
          }
        }
      } catch (error) {
        console.error('Error:', error);
      }
    }

    // Comment modal functions
    function openCommentModal(initiativeId, title) {
      document.getElementById('commentInitiativeId').value = initiativeId;
      document.getElementById('modalTitle').innerHTML = 'Comment on: ' + title;
      document.getElementById('commentModal').style.display = 'block';
    }
    
    function closeCommentModal() {
      document.getElementById('commentModal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
      const modal = document.getElementById('commentModal');
      if (event.target === modal) {
        closeCommentModal();
      }
    }
    
    // Active link highlight
    const currentPath = window.location.pathname.split('/').pop() || 'existing.php';
    const navItems = document.querySelectorAll('.nav-links a');
    navItems.forEach(link => {
      const linkPath = link.getAttribute('href');
      if (linkPath === currentPath) {
        link.classList.add('active');
      }
    });
  </script>
</body>
</html>