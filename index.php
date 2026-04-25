<?php
session_start();
require_once 'db.php';

// Check if user is logged in (optional)
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['username'] ?? 'Guest';
$user_role = $_SESSION['role'] ?? 'user';

// Handle newsletter subscription
$newsletter_message = '';
$newsletter_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'subscribe') {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $conn->prepare("INSERT INTO newsletter_subscribers (email, subscribed_at, source_page) VALUES (?, NOW(), 'home') ON DUPLICATE KEY UPDATE subscribed_at = NOW(), is_active = 1");
        $stmt->bind_param("s", $email);
        
        if ($stmt->execute()) {
            $newsletter_message = "Thank you for subscribing! You'll receive our next update.";
        } else {
            $newsletter_error = "Email already subscribed or invalid.";
        }
        $stmt->close();
    } else {
        $newsletter_error = "Please enter a valid email address.";
    }
}

// Fetch statistics for counters
$stats_query = "SELECT * FROM home_stats WHERE is_active = 1 ORDER BY display_order";
$stats_result = $conn->query($stats_query);
$statistics = [];
while ($row = $stats_result->fetch_assoc()) {
    $statistics[] = $row;
}

// If no stats in database, use defaults
if (empty($statistics)) {
    $statistics = [
        ['label' => 'Total Active Funding', 'value' => 204, 'suffix' => 'B+', 'icon' => 'fa-dollar-sign'],
        ['label' => 'Active Projects Worldwide', 'value' => 1247, 'suffix' => '', 'icon' => 'fa-project-diagram'],
        ['label' => 'Lives Impacted', 'value' => 342, 'suffix' => 'M+', 'icon' => 'fa-users'],
        ['label' => 'Effectiveness Rate', 'value' => 58, 'suffix' => '%', 'icon' => 'fa-chart-line']
    ];
}

// Fetch features
$features_query = "SELECT * FROM features WHERE is_active = 1 ORDER BY display_order";
$features_result = $conn->query($features_query);
$features = [];
while ($row = $features_result->fetch_assoc()) {
    $features[] = $row;
}

// Fetch spotlight project
$spotlight_query = "SELECT * FROM spotlight_projects WHERE is_active = 1 ORDER BY display_order LIMIT 1";
$spotlight_result = $conn->query($spotlight_query);
$spotlight = $spotlight_result->fetch_assoc();

// Fetch latest updates
$updates_query = "SELECT * FROM latest_updates WHERE is_active = 1 ORDER BY update_date DESC LIMIT 3";
$updates_result = $conn->query($updates_query);
$updates = [];
while ($row = $updates_result->fetch_assoc()) {
    $updates[] = $row;
}

// Fetch testimonials
$testimonials_query = "SELECT * FROM testimonials WHERE is_active = 1 ORDER BY display_order LIMIT 2";
$testimonials_result = $conn->query($testimonials_query);
$testimonials = [];
while ($row = $testimonials_result->fetch_assoc()) {
    $testimonials[] = $row;
}

// Fetch partners
$partners_query = "SELECT * FROM partners WHERE is_active = 1 ORDER BY display_order";
$partners_result = $conn->query($partners_query);
$partners = [];
while ($row = $partners_result->fetch_assoc()) {
    $partners[] = $row;
}

// Track page view
$page_view_stmt = $conn->prepare("INSERT INTO page_views (page_name, user_id, ip_address, user_agent) VALUES (?, ?, ?, ?)");
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$page_view_stmt->bind_param("siss", 'home', $_SESSION['user_id'] ?? null, $ip_address, $user_agent);
$page_view_stmt->execute();
$page_view_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>AidForward | Development Aid Initiative</title>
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

    /* Hero Section */
    .hero-section {
      text-align: center;
      padding: 3rem 1rem;
      background: linear-gradient(135deg, #fff5f7 0%, #ffffff 100%);
      border-radius: 20px;
      margin-bottom: 2rem;
    }

    .hero-section h1 {
      font-size: 3rem;
      margin-bottom: 1rem;
      color: #1a1a2e;
    }

    .hero-buttons {
      display: flex;
      gap: 1rem;
      justify-content: center;
      margin-top: 2rem;
      flex-wrap: wrap;
    }

    .btn-primary {
      background: #c0392b;
      color: white;
      padding: 0.8rem 2rem;
      border-radius: 50px;
      text-decoration: none;
      font-weight: 600;
      display: inline-block;
      transition: transform 0.3s, background 0.3s;
      border: none;
      cursor: pointer;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      background: #a0281c;
    }

    .btn-outline {
      background: transparent;
      color: #c0392b;
      padding: 0.8rem 2rem;
      border-radius: 50px;
      text-decoration: none;
      font-weight: 600;
      display: inline-block;
      transition: transform 0.3s;
      border: 2px solid #c0392b;
    }

    .btn-outline:hover {
      transform: translateY(-2px);
      background: rgba(192, 57, 43, 0.1);
    }

    /* Stats Grid */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 1.5rem;
      margin-bottom: 3rem;
    }

    .stat-card {
      background: white;
      padding: 1.5rem;
      border-radius: 12px;
      text-align: center;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      transition: transform 0.3s;
      cursor: default;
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
    }

    /* Feature Grid */
    .feature-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
      margin-bottom: 3rem;
    }

    .feature-card {
      text-align: center;
      padding: 2rem;
    }

    .feature-icon {
      font-size: 2.5rem;
      color: #c0392b;
      margin-bottom: 1rem;
    }

    .feature-card h3 {
      margin-bottom: 1rem;
    }

    .feature-card p {
      color: #666;
      margin-bottom: 1rem;
    }

    .link-more {
      color: #c0392b;
      text-decoration: none;
      font-weight: 600;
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

    .full-width-card {
      width: 100%;
    }

    .two-col-layout {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
      gap: 2rem;
      margin-bottom: 2rem;
    }

    /* Spotlight */
    .spotlight-grid {
      display: flex;
      gap: 2rem;
      align-items: center;
      flex-wrap: wrap;
    }

    .spotlight-text {
      flex: 2;
    }

    .spotlight-icon {
      flex: 1;
      text-align: center;
    }

    .progress-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      flex-wrap: wrap;
      margin-top: 1rem;
    }

    .progress-label {
      font-weight: 600;
      min-width: 120px;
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
      background: #d45a7a;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: flex-end;
      padding-right: 10px;
      color: white;
      font-size: 12px;
    }

    /* News & Updates */
    .news-item {
      margin-bottom: 1rem;
      padding-bottom: 0.8rem;
      border-bottom: 1px solid #f0dbe2;
    }

    .news-date {
      font-size: 0.7rem;
      color: #b13e5e;
      font-weight: 600;
      display: block;
      margin-bottom: 0.2rem;
    }

    /* Testimonials */
    .testimonial {
      font-style: italic;
    }

    /* Partners */
    .partner-logos {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-around;
      gap: 1.5rem;
      align-items: center;
    }

    .partner-logo {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.5rem;
      font-size: 2rem;
      color: #b13e5e;
      opacity: 0.7;
      transition: opacity 0.2s;
      text-decoration: none;
    }

    .partner-logo:hover {
      opacity: 1;
    }

    .partner-logo span {
      font-size: 0.7rem;
      font-weight: 600;
      color: #6b4b5a;
    }

    /* Newsletter */
    .cta-section {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-radius: 12px;
      padding: 3rem;
      text-align: center;
      color: white;
      margin-top: 2rem;
    }

    .newsletter-section {
      background: linear-gradient(120deg, #6b1a36, #8b2a4a);
    }

    .newsletter-form {
      display: flex;
      gap: 1rem;
      justify-content: center;
      margin-top: 1rem;
      flex-wrap: wrap;
    }

    .newsletter-form input {
      padding: 0.75rem 1.5rem;
      border-radius: 2rem;
      border: 1px solid #f3a2b5;
      font-family: 'Inter', sans-serif;
      min-width: 250px;
      outline: none;
    }

    .newsletter-form input:focus {
      border-color: #b13e5e;
    }

    /* Alert Messages */
    .alert-success {
      background: #d4edda;
      color: #155724;
      padding: 0.75rem;
      border-radius: 8px;
      margin-top: 1rem;
    }

    .alert-error {
      background: #f8d7da;
      color: #721c24;
      padding: 0.75rem;
      border-radius: 8px;
      margin-top: 1rem;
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

      .hero-section h1 {
        font-size: 2rem;
      }

      .stats-grid {
        grid-template-columns: 1fr;
      }

      .spotlight-grid {
        flex-direction: column;
        text-align: center;
      }

      .partner-logos {
        gap: 1rem;
      }

      .partner-logo {
        font-size: 1.5rem;
      }

      .newsletter-form {
        flex-direction: column;
        align-items: center;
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

    .stat-card, .feature-card, .card {
      animation: fadeInUp 0.6s ease-out;
    }
  </style>
</head>
<body>

  <!-- Navigation Bar -->
  <nav class="navbar">
    <div class="nav-container">
      <div class="logo">
        <i class="fas fa-hand-holding-heart"></i> 
        <span>AidForward</span>
      </div>
      <ul class="nav-links" id="navLinks">
        <li><a href="index.php" class="active">Home</a></li>
        <li><a href="problem.php">Problem</a></li>
        <li><a href="status.php">Status</a></li>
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
      <!-- Hero Section -->
      <div class="hero-section">
        <h1>Reimagining <span style="color: #b13e5e;">Development Aid</span> for a Better Future</h1>
        <p style="font-size: 1.2rem; max-width: 700px; margin: 1rem auto;">Transparent, data-driven, and community-first — transforming how global aid reaches those who need it most.</p>
        <div class="hero-buttons">
          <a href="dashboard.php" class="btn-primary"><i class="fas fa-chart-line"></i> Explore Impact Data</a>
          <a href="solutions.php" class="btn-outline"><i class="fas fa-lightbulb"></i> Discover Solutions</a>
        </div>
      </div>

      <!-- Animated Counter Section -->
      <div class="stats-grid" id="counterSection">
        <?php foreach ($statistics as $stat): ?>
        <div class="stat-card counter-card">
          <div class="stat-number"><span class="counter" data-target="<?php echo $stat['value']; ?>">0</span><?php echo $stat['suffix']; ?></div>
          <div class="stat-label"><?php echo htmlspecialchars($stat['label']); ?></div>
          <i class="fas <?php echo $stat['icon']; ?>" style="color: #d45a7a; margin-top: 0.5rem;"></i>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Feature Grid -->
      <div class="feature-grid">
        <?php if (!empty($features)): ?>
          <?php foreach ($features as $feature): ?>
          <div class="card feature-card">
            <div class="feature-icon"><i class="fas <?php echo htmlspecialchars($feature['icon_class']); ?>"></i></div>
            <h3><?php echo htmlspecialchars($feature['title']); ?></h3>
            <p><?php echo htmlspecialchars($feature['description']); ?></p>
            <a href="<?php echo htmlspecialchars($feature['link_url']); ?>" class="link-more"><?php echo htmlspecialchars($feature['link_text']); ?> <i class="fas fa-arrow-right"></i></a>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <!-- Default features -->
          <div class="card feature-card">
            <div class="feature-icon"><i class="fas fa-chart-pie"></i></div>
            <h3>Real-Time Transparency</h3>
            <p>Track every dollar from pledge to impact with our open-source dashboard and blockchain-backed audit trails.</p>
            <a href="dashboard.php" class="link-more">View Dashboard <i class="fas fa-arrow-right"></i></a>
          </div>
          <div class="card feature-card">
            <div class="feature-icon"><i class="fas fa-hand-holding-heart"></i></div>
            <h3>Community First</h3>
            <p>40% of funds channeled directly to local organizations, ensuring decisions are made by those on the ground.</p>
            <a href="solutions.php" class="link-more">Learn More <i class="fas fa-arrow-right"></i></a>
          </div>
          <div class="card feature-card">
            <div class="feature-icon"><i class="fas fa-robot"></i></div>
            <h3>AI-Powered Allocation</h3>
            <p>Predictive algorithms reduce waste by 35% and match funding with highest-need regions automatically.</p>
            <a href="solutions.php" class="link-more">Discover Tech <i class="fas fa-arrow-right"></i></a>
          </div>
        <?php endif; ?>
      </div>

      <!-- Project Spotlight Section -->
      <?php if ($spotlight): ?>
      <div class="card full-width-card">
        <div class="card-header">
          <i class="fas <?php echo htmlspecialchars($spotlight['icon_class']); ?>"></i> <?php echo htmlspecialchars($spotlight['title']); ?>
        </div>
        <div class="card-body">
          <div class="spotlight-grid">
            <div class="spotlight-text">
              <p><strong>📍 Location:</strong> <?php echo htmlspecialchars($spotlight['location']); ?> | <strong>💰 Funding:</strong> $<?php echo number_format($spotlight['funding_amount'], 1); ?>M | <strong>👥 Beneficiaries:</strong> <?php echo number_format($spotlight['beneficiaries']); ?> people</p>
              <p style="margin-top: 1rem;"><?php echo htmlspecialchars($spotlight['description']); ?></p>
              <div class="progress-item" style="margin-top: 1rem;">
                <span class="progress-label">Completion Rate</span>
                <div class="progress-bar-bg"><div class="progress-fill" style="width: <?php echo $spotlight['completion_percentage']; ?>%;"><?php echo $spotlight['completion_percentage']; ?>%</div></div>
              </div>
              <a href="<?php echo htmlspecialchars($spotlight['link_url']); ?>" class="btn-primary" style="margin-top: 1.5rem; display: inline-block;">See Live Impact <i class="fas fa-chart-simple"></i></a>
            </div>
            <div class="spotlight-icon">
              <i class="fas <?php echo htmlspecialchars($spotlight['icon_class']); ?>" style="font-size: 4rem; color: #b13e5e;"></i>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Two Column: News & Updates + Testimonial -->
      <div class="two-col-layout">
        <div class="card">
          <div class="card-header"><i class="fas fa-newspaper"></i> Latest Updates</div>
          <div class="card-body">
            <?php if (!empty($updates)): ?>
              <?php foreach ($updates as $update): ?>
              <div class="news-item">
                <span class="news-date"><?php echo date('M j, Y', strtotime($update['update_date'])); ?></span>
                <p><strong><?php echo htmlspecialchars($update['title']); ?></strong> — <?php echo htmlspecialchars($update['description']); ?></p>
              </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="news-item">
                <span class="news-date">Apr 15, 2026</span>
                <p><strong>New partnership with UN Development Programme</strong> — Scaling transparency framework to 15 additional countries.</p>
              </div>
              <div class="news-item">
                <span class="news-date">Apr 8, 2026</span>
                <p><strong>Impact report 2025 released</strong> — 23% increase in project efficiency year-over-year.</p>
              </div>
              <div class="news-item">
                <span class="news-date">Mar 28, 2026</span>
                <p><strong>Community feedback pilot</strong> reaches 50,000 beneficiaries across Kenya and Uganda.</p>
              </div>
            <?php endif; ?>
            <a href="#" class="link-more">All updates <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><i class="fas fa-quote-left"></i> Voices from the Field</div>
          <div class="card-body">
            <?php if (!empty($testimonials)): ?>
              <?php foreach ($testimonials as $index => $testimonial): ?>
              <div class="testimonial" <?php echo $index > 0 ? 'style="margin-top: 1.5rem; border-top: 1px solid #f0dbe2; padding-top: 1.5rem;"' : ''; ?>>
                <i class="fas fa-quote-right" style="color: #f3a2b5; font-size: 1.5rem; float: right;"></i>
                <p>"<?php echo htmlspecialchars($testimonial['quote']); ?>"</p>
                <p style="margin-top: 1rem;"><strong>— <?php echo htmlspecialchars($testimonial['author']); ?>,</strong> <?php echo htmlspecialchars($testimonial['title']); ?></p>
              </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="testimonial">
                <i class="fas fa-quote-right" style="color: #f3a2b5; font-size: 1.5rem; float: right;"></i>
                <p>"The transparency dashboard changed everything. For the first time, we can see exactly where funds go and hold everyone accountable. Our community now has a real voice in decisions."</p>
                <p style="margin-top: 1rem;"><strong>— Fatima Hassan,</strong> Community Leader, Ethiopia</p>
              </div>
              <div class="testimonial" style="margin-top: 1.5rem; border-top: 1px solid #f0dbe2; padding-top: 1.5rem;">
                <p>"AidForward's model helped us reduce administrative overhead by 28% while increasing our reach by 41%. This is the future of development."</p>
                <p style="margin-top: 0.5rem;"><strong>— James Mwangi,</strong> NGO Partner, Kenya</p>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Partner Logos Section -->
      <div class="card">
        <div class="card-header"><i class="fas fa-handshake"></i> Trusted by Leading Organizations</div>
        <div class="card-body">
          <div class="partner-logos">
            <?php if (!empty($partners)): ?>
              <?php foreach ($partners as $partner): ?>
              <div class="partner-logo">
                <i class="fas <?php echo htmlspecialchars($partner['icon_class']); ?>"></i>
                <span><?php echo htmlspecialchars($partner['name']); ?></span>
              </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="partner-logo"><i class="fas fa-university"></i><span>World Bank</span></div>
              <div class="partner-logo"><i class="fas fa-globe-americas"></i><span>USAID</span></div>
              <div class="partner-logo"><i class="fas fa-hand-peace"></i><span>UNDP</span></div>
              <div class="partner-logo"><i class="fas fa-heartbeat"></i><span>Global Fund</span></div>
              <div class="partner-logo"><i class="fas fa-church"></i><span>Gates Foundation</span></div>
              <div class="partner-logo"><i class="fas fa-leaf"></i><span>UNEP</span></div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Newsletter Signup -->
      <div class="cta-section newsletter-section">
        <div class="cta-content">
          <i class="fas fa-envelope-open-text" style="font-size: 2.5rem; margin-bottom: 1rem; display: inline-block;"></i>
          <h3>Stay Informed</h3>
          <p>Get the latest impact reports, project updates, and transparency insights delivered to your inbox.</p>
          
          <?php if ($newsletter_message): ?>
            <div class="alert-success"><?php echo htmlspecialchars($newsletter_message); ?></div>
          <?php endif; ?>
          
          <?php if ($newsletter_error): ?>
            <div class="alert-error"><?php echo htmlspecialchars($newsletter_error); ?></div>
          <?php endif; ?>
          
          <form method="POST" class="newsletter-form">
            <input type="hidden" name="action" value="subscribe">
            <input type="email" name="email" placeholder="Your email address" required>
            <button type="submit" class="btn-primary">Subscribe <i class="fas fa-paper-plane"></i></button>
          </form>
        </div>
      </div>

      <!-- Call to Action -->
      <div class="cta-section" style="background: linear-gradient(120deg, #6b1a36, #8b2a4a);">
        <div class="cta-content">
          <h3 style="color: white;">Ready to transform development aid?</h3>
          <p style="color: #ffe4ec;">Join a global movement of change-makers, funders, and communities.</p>
          <div class="hero-buttons" style="justify-content: center;">
            <a href="dashboard.php" class="btn-primary" style="background: white; color: #6b1a36;">Explore Dashboard</a>
            <a href="solutions.php" class="btn-outline" style="border-color: white; color: white;">View Solutions</a>
          </div>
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
        <i class="fab fa-youtube"></i>
      </div>
    </div>
  </footer>

  <script>
    // Animated Counter Functionality
    function animateCounter(element, target, suffix = '') {
      let current = 0;
      const increment = target / 50;
      const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
          element.innerText = target.toLocaleString();
          clearInterval(timer);
        } else {
          element.innerText = Math.floor(current).toLocaleString();
        }
      }, 25);
    }

    // Intersection Observer for counters
    const counterElements = document.querySelectorAll('.counter');
    const observerOptions = { threshold: 0.5, rootMargin: '0px' };

    const counterObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const element = entry.target;
          const target = parseInt(element.getAttribute('data-target'));
          animateCounter(element, target);
          counterObserver.unobserve(element);
        }
      });
    }, observerOptions);

    counterElements.forEach(counter => counterObserver.observe(counter));

    // Mobile Navigation
    const hamburger = document.getElementById('hamburger');
    const navLinks = document.getElementById('navLinks');
    
    if (hamburger && navLinks) {
      hamburger.addEventListener('click', (e) => {
        e.stopPropagation();
        navLinks.classList.toggle('show');
        const icon = hamburger.querySelector('i');
        if (icon) {
          if (navLinks.classList.contains('show')) {
            icon.classList.remove('fa-bars');
            icon.classList.add('fa-times');
          } else {
            icon.classList.remove('fa-times');
            icon.classList.add('fa-bars');
          }
        }
      });

      document.addEventListener('click', (event) => {
        if (navLinks.classList.contains('show') && 
            !navLinks.contains(event.target) && 
            !hamburger.contains(event.target)) {
          navLinks.classList.remove('show');
          const icon = hamburger.querySelector('i');
          if (icon) {
            icon.classList.remove('fa-times');
            icon.classList.add('fa-bars');
          }
        }
      });
    }

    // Active link highlight
    const currentPath = window.location.pathname.split('/').pop() || 'index.php';
    const navItems = document.querySelectorAll('.nav-links a');
    navItems.forEach(link => {
      const linkPath = link.getAttribute('href');
      if (linkPath === currentPath || (currentPath === '' && linkPath === 'index.php')) {
        link.classList.add('active');
      }
    });
  </script>
</body>
</html>