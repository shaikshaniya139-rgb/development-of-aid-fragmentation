<?php
session_start();
require_once 'db.php';

// Check if user is logged in (optional)
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['username'] ?? 'Guest';

// Fetch real-time statistics from database
$stats_query = "SELECT * FROM aid_statistics WHERE year = YEAR(CURDATE()) ORDER BY updated_at DESC LIMIT 1";
$stats_result = $conn->query($stats_query);
$current_stats = $stats_result->fetch_assoc();

// If no data for current year, use latest available
if (!$current_stats) {
    $stats_query = "SELECT * FROM aid_statistics ORDER BY year DESC, updated_at DESC LIMIT 1";
    $stats_result = $conn->query($stats_query);
    $current_stats = $stats_result->fetch_assoc();
}

// Fetch sector allocation data
$sector_query = "SELECT sector_name, percentage, amount_billion FROM sector_allocation WHERE year = YEAR(CURDATE()) ORDER BY percentage DESC";
$sector_result = $conn->query($sector_query);
$sectors = [];
while ($row = $sector_result->fetch_assoc()) {
    $sectors[] = $row;
}

// Fetch regional funding data
$region_query = "SELECT region_name, amount_billion FROM regional_funding WHERE year = YEAR(CURDATE()) ORDER BY amount_billion DESC";
$region_result = $conn->query($region_query);
$regions = [];
while ($row = $region_result->fetch_assoc()) {
    $regions[] = $row;
}

// Fetch SDG progress data
$sdg_query = "SELECT sdg_number, sdg_name, progress_percentage FROM sdg_progress WHERE year = YEAR(CURDATE()) ORDER BY sdg_number";
$sdg_result = $conn->query($sdg_query);
$sdg_progress = [];
while ($row = $sdg_result->fetch_assoc()) {
    $sdg_progress[] = $row;
}

// Fetch top aid recipients
$recipients_query = "SELECT * FROM aid_recipients WHERE year = YEAR(CURDATE()) ORDER BY amount_billion DESC LIMIT 5";
$recipients_result = $conn->query($recipients_query);
$recipients = [];
while ($row = $recipients_result->fetch_assoc()) {
    $recipients[] = $row;
}

// Fetch insights
$insights_query = "SELECT * FROM status_insights WHERE is_active = 1 ORDER BY display_order";
$insights_result = $conn->query($insights_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>AidForward | Current Status</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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

    /* Stats Grid */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 1.5rem;
      margin-bottom: 2rem;
    }

    .stat-card {
      background: white;
      padding: 1.5rem;
      border-radius: 12px;
      text-align: center;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      transition: transform 0.3s;
    }

    .stat-card:hover {
      transform: translateY(-5px);
    }

    .stat-number {
      font-size: 2.5rem;
      font-weight: bold;
      color: #c0392b;
      margin-bottom: 0.5rem;
    }

    .stat-label {
      color: #666;
      font-size: 0.9rem;
      margin-bottom: 0.5rem;
    }

    .trend {
      font-size: 0.85rem;
      margin-top: 0.5rem;
    }

    .trend.up {
      color: #27ae60;
    }

    .trend.down {
      color: #e74c3c;
    }

    .trend.neutral {
      color: #f39c12;
    }

    /* Cards */
    .card {
      background: white;
      border-radius: 12px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      overflow: hidden;
      margin-bottom: 2rem;
    }

    .card-header {
      background: #c0392b;
      color: white;
      padding: 1rem 1.5rem;
      font-size: 1.2rem;
      font-weight: 600;
    }

    .card-header i {
      margin-right: 0.5rem;
    }

    .card-body {
      padding: 1.5rem;
    }

    .two-col-layout {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
      gap: 2rem;
      margin-bottom: 2rem;
    }

    .full-width-card {
      width: 100%;
    }

    /* Progress List */
    .progress-list {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    .progress-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      flex-wrap: wrap;
    }

    .progress-label {
      width: 200px;
      font-weight: 600;
    }

    .progress-label i {
      margin-right: 0.5rem;
      color: #c0392b;
    }

    .progress-bar-bg {
      flex: 1;
      background: #ecf0f1;
      border-radius: 10px;
      height: 25px;
      overflow: hidden;
    }

    .progress-fill {
      height: 100%;
      background: #c0392b;
      border-radius: 10px;
      transition: width 1s ease;
      display: flex;
      align-items: center;
      justify-content: flex-end;
      padding-right: 10px;
      color: white;
      font-size: 12px;
    }

    .progress-percent {
      min-width: 45px;
      font-weight: 600;
      color: #333;
    }

    .note-text {
      margin-top: 1rem;
      font-size: 0.85rem;
      color: #666;
      text-align: center;
    }

    /* Insight Grid */
    .insight-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 1.5rem;
      margin-bottom: 2rem;
    }

    .insight-card {
      text-align: center;
      padding: 1.5rem;
    }

    .insight-icon {
      font-size: 2.5rem;
      color: #c0392b;
      margin-bottom: 1rem;
    }

    .insight-card h3 {
      margin-bottom: 0.5rem;
    }

    .insight-card p {
      color: #666;
      font-size: 0.95rem;
    }

    /* Table */
    .table-wrapper {
      overflow-x: auto;
    }

    .data-table {
      width: 100%;
      border-collapse: collapse;
    }

    .data-table thead {
      background: #f8f9fa;
    }

    .data-table th, .data-table td {
      padding: 1rem;
      text-align: left;
      border-bottom: 1px solid #ecf0f1;
    }

    .data-table th {
      font-weight: 600;
      color: #333;
    }

    .data-table tr:hover {
      background: #f8f9fa;
    }

    .trend.up {
      color: #27ae60;
      margin-left: 5px;
    }

    .trend.down {
      color: #e74c3c;
      margin-left: 5px;
    }

    .trend.neutral {
      color: #f39c12;
      margin-left: 5px;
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

      .two-col-layout {
        grid-template-columns: 1fr;
      }

      .progress-item {
        flex-direction: column;
        align-items: flex-start;
      }

      .progress-label {
        width: 100%;
      }

      .stats-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Animation */
    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .stat-card, .card, .insight-card {
      animation: fadeInUp 0.6s ease-out;
    }

    /* Data Update Badge */
    .update-badge {
      text-align: right;
      font-size: 0.75rem;
      color: #999;
      margin-bottom: 1rem;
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
        <li><a href="status.php" class="active">Status</a></li>
        <li><a href="existing.php">Existing</a></li>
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
        <h1><i class="fas fa-chart-simple"></i> Current Status of Global Aid</h1>
        <p>Real-time insights & trends shaping development effectiveness</p>
      </div>

      <div class="update-badge">
        <i class="fas fa-sync-alt"></i> Last updated: <?php echo date('F d, Y H:i:s'); ?>
      </div>

      <!-- KPI Row -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-number">$<?php echo number_format($current_stats['total_oda_billion'] ?? 204, 0); ?>B</div>
          <div class="stat-label">Total ODA (<?php echo $current_stats['year'] ?? date('Y'); ?> estimate)</div>
          <div class="trend up"><i class="fas fa-arrow-up"></i> +<?php echo $current_stats['oda_growth_percent'] ?? 4.2; ?>% vs <?php echo ($current_stats['year'] ?? date('Y')) - 1; ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $current_stats['effectiveness_percent'] ?? 58; ?>%</div>
          <div class="stat-label">Aid effectiveness satisfaction</div>
          <div class="trend <?php echo ($current_stats['effectiveness_trend'] ?? 'down') == 'up' ? 'up' : 'down'; ?>">
            <i class="fas fa-arrow-<?php echo ($current_stats['effectiveness_trend'] ?? 'down') == 'up' ? 'up' : 'down'; ?>"></i> 
            <?php echo abs($current_stats['effectiveness_change'] ?? 2); ?>% YoY
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $current_stats['active_countries'] ?? 132; ?></div>
          <div class="stat-label">Countries with active aid projects</div>
          <div class="trend neutral"><i class="fas fa-minus"></i> Stable coverage</div>
        </div>
      </div>

      <!-- Charts row: two columns -->
      <div class="two-col-layout">
        <div class="card">
          <div class="card-header">Aid Allocation by Sector <i class="fas fa-chart-pie"></i></div>
          <div class="card-body">
            <canvas id="sectorChart" width="400" height="300" style="max-width:100%; height:auto;"></canvas>
          </div>
        </div>
        <div class="card">
          <div class="card-header">Regional Funding Distribution <i class="fas fa-globe-africa"></i></div>
          <div class="card-body">
            <canvas id="regionChart" width="400" height="300" style="max-width:100%; height:auto;"></canvas>
          </div>
        </div>
      </div>

      <!-- Progress timeline section -->
      <div class="card full-width-card">
        <div class="card-header">SDG Progress & Aid Alignment</div>
        <div class="card-body">
          <div class="progress-list">
            <?php foreach ($sdg_progress as $sdg): ?>
            <div class="progress-item">
              <div class="progress-label">
                <i class="fas <?php echo get_sdg_icon($sdg['sdg_number']); ?>"></i> 
                <?php echo htmlspecialchars($sdg['sdg_name']); ?>
              </div>
              <div class="progress-bar-bg">
                <div class="progress-fill" style="width: <?php echo $sdg['progress_percentage']; ?>%;">
                  <?php if ($sdg['progress_percentage'] > 25): ?><?php echo $sdg['progress_percentage']; ?>%<?php endif; ?>
                </div>
              </div>
              <span class="progress-percent"><?php echo $sdg['progress_percentage']; ?>%</span>
            </div>
            <?php endforeach; ?>
          </div>
          <p class="note-text"><i class="fas fa-info-circle"></i> Based on OECD & World Bank development indicators, <?php echo date('Y'); ?> snapshot.</p>
        </div>
      </div>

      <!-- Status insights -->
      <div class="insight-grid">
        <?php if ($insights_result && $insights_result->num_rows > 0): ?>
          <?php while ($insight = $insights_result->fetch_assoc()): ?>
            <div class="card insight-card">
              <i class="fas <?php echo htmlspecialchars($insight['icon_class']); ?> insight-icon"></i>
              <h3><?php echo htmlspecialchars($insight['title']); ?></h3>
              <p><?php echo htmlspecialchars($insight['description']); ?></p>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <!-- Default insights -->
          <div class="card insight-card">
            <i class="fas fa-chart-line insight-icon"></i>
            <h3>Effectiveness Gap</h3>
            <p>While funding increases, only 41% of projects meet original objectives on time. Fragmentation remains the #1 barrier.</p>
          </div>
          <div class="card insight-card">
            <i class="fas fa-digging insight-icon"></i>
            <h3>Localization Trend</h3>
            <p>Direct funding to local orgs grew by 18% in <?php echo date('Y'); ?> — a promising shift toward community-led development.</p>
          </div>
          <div class="card insight-card">
            <i class="fas fa-chart-scatter insight-icon"></i>
            <h3>Transparency Index</h3>
            <p>IATI data usage increased 27%, yet only 35% of projects publish real-time financial data.</p>
          </div>
        <?php endif; ?>
      </div>

      <!-- Additional data table -->
      <div class="card">
        <div class="card-header">Top 5 Aid Recipients (<?php echo date('Y'); ?>)</div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr><th>Country</th><th>Total Aid (USD B)</th><th>Primary Sector</th><th>Effectiveness Score</th> </tr>
            </thead>
            <tbody>
              <?php foreach ($recipients as $recipient): ?>
              <tr>
                <td><?php echo htmlspecialchars($recipient['country_name']); ?></td>
                <td>$<?php echo number_format($recipient['amount_billion'], 1); ?>B</td>
                <td><?php echo htmlspecialchars($recipient['primary_sector']); ?></td>
                <td>
                  <?php echo $recipient['effectiveness_score']; ?>
                  <?php if ($recipient['trend'] == 'up'): ?>
                    <span class="trend up"><i class="fas fa-arrow-up"></i></span>
                  <?php elseif ($recipient['trend'] == 'down'): ?>
                    <span class="trend down"><i class="fas fa-arrow-down"></i></span>
                  <?php else: ?>
                    <span class="trend neutral"><i class="fas fa-minus"></i></span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>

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
    // Sector chart
    const sectorCtx = document.getElementById('sectorChart').getContext('2d');
    new Chart(sectorCtx, {
      type: 'doughnut',
      data: {
        labels: <?php echo json_encode(array_column($sectors, 'sector_name')); ?>,
        datasets: [{
          data: <?php echo json_encode(array_column($sectors, 'percentage')); ?>,
          backgroundColor: ['#d45a7a', '#b13e5e', '#9a2e4e', '#6b1a36', '#f3a2b5', '#e74c3c', '#c0392b'],
          borderWidth: 0
        }]
      },
      options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } } }
    });
    
    // Region chart
    const regionCtx = document.getElementById('regionChart').getContext('2d');
    new Chart(regionCtx, {
      type: 'bar',
      data: {
        labels: <?php echo json_encode(array_column($regions, 'region_name')); ?>,
        datasets: [{
          label: 'Aid received (Billion USD)',
          data: <?php echo json_encode(array_column($regions, 'amount_billion')); ?>,
          backgroundColor: '#b13e5e',
          borderRadius: 8
        }]
      },
      options: { 
        responsive: true, 
        maintainAspectRatio: true, 
        scales: { 
          y: { 
            beginAtZero: true, 
            title: { display: true, text: 'USD Billions' } 
          } 
        } 
      }
    });
  </script>
  <script src="js/main.js"></script>
</body>
</html>

<?php
// Helper function for SDG icons
function get_sdg_icon($sdg_number) {
    $icons = [
        1 => 'fa-hand-holding-heart',
        2 => 'fa-apple-alt',
        3 => 'fa-hand-holding-medical',
        4 => 'fa-book-open',
        5 => 'fa-venus-mars',
        6 => 'fa-water',
        7 => 'fa-bolt',
        8 => 'fa-briefcase',
        9 => 'fa-industry',
        10 => 'fa-chart-line',
        11 => 'fa-city',
        12 => 'fa-recycle',
        13 => 'fa-tree',
        14 => 'fa-fish',
        15 => 'fa-leaf',
        16 => 'fa-gavel',
        17 => 'fa-handshake'
    ];
    return $icons[$sdg_number] ?? 'fa-chart-simple';
}
?>