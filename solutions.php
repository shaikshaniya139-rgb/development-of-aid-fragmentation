<?php
session_start();
require_once 'db.php';

// Check if user is logged in (optional - remove if public page)
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['username'] ?? 'Guest';
$user_role = $_SESSION['role'] ?? 'user';

// Handle form submissions for feedback, subscriptions, etc.
$message = '';
$error = '';

// Handle solution feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'feedback') {
        $solution_name = $_POST['solution_name'];
        $feedback = trim($_POST['feedback']);
        $rating = $_POST['rating'];
        $user_id = $_SESSION['user_id'] ?? null;
        $user_email = $_POST['email'] ?? null;
        
        $stmt = $conn->prepare("INSERT INTO solution_feedback (solution_name, feedback, rating, user_id, user_email, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssiis", $solution_name, $feedback, $rating, $user_id, $user_email);
        
        if ($stmt->execute()) {
            $message = "Thank you for your feedback!";
        } else {
            $error = "Error submitting feedback: " . $conn->error;
        }
        $stmt->close();
    }
    
    // Handle newsletter subscription
    elseif (isset($_POST['action']) && $_POST['action'] === 'subscribe') {
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $stmt = $conn->prepare("INSERT INTO newsletter_subscribers (email, subscribed_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE subscribed_at = NOW(), is_active = 1");
            $stmt->bind_param("s", $email);
            
            if ($stmt->execute()) {
                $message = "Successfully subscribed to updates!";
            } else {
                $error = "Email already subscribed or invalid.";
            }
            $stmt->close();
        } else {
            $error = "Please enter a valid email address.";
        }
    }
}

// Fetch solution statistics from database
$stats_query = "SELECT 
                COUNT(DISTINCT s.id) as total_solutions,
                COUNT(DISTINCT sf.id) as total_feedback,
                AVG(sf.rating) as avg_rating,
                COUNT(DISTINCT ns.id) as subscribers
                FROM solutions s
                LEFT JOIN solution_feedback sf ON s.name = sf.solution_name
                LEFT JOIN newsletter_subscribers ns ON ns.is_active = 1";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Fetch active solutions
$solutions_query = "SELECT * FROM solutions WHERE is_active = 1 ORDER BY priority ASC, created_at DESC";
$solutions_result = $conn->query($solutions_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>AidForward | Solutions & Innovations</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;600;700&display=swap" rel="stylesheet">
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

    /* Alert Messages */
    .alert {
      padding: 1rem;
      border-radius: 8px;
      margin-bottom: 2rem;
      animation: slideDown 0.5s ease;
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

    /* Cards */
    .card {
      background: white;
      border-radius: 12px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      overflow: hidden;
      margin-bottom: 2rem;
      transition: transform 0.3s, box-shadow 0.3s;
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }

    .solution-card {
      text-align: center;
      padding: 2rem;
    }

    .solution-card.highlight {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }

    .solution-card.highlight .tag {
      background: rgba(255,255,255,0.2);
      color: white;
    }

    .solution-icon {
      font-size: 3rem;
      margin-bottom: 1rem;
      color: #c0392b;
    }

    .solution-card.highlight .solution-icon {
      color: white;
    }

    .solution-card h3 {
      margin-bottom: 1rem;
      font-size: 1.3rem;
    }

    .tag {
      display: inline-block;
      background: #ecf0f1;
      padding: 0.3rem 1rem;
      border-radius: 20px;
      font-size: 0.8rem;
      margin-top: 1rem;
    }

    .solutions-showcase {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
      margin-bottom: 3rem;
    }

    .full-width-card {
      width: 100%;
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

    .framework-steps {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 2rem;
    }

    .step {
      display: flex;
      gap: 1rem;
    }

    .step-number {
      font-size: 2rem;
      font-weight: bold;
      color: #c0392b;
      min-width: 50px;
    }

    .step-content h4 {
      margin-bottom: 0.5rem;
      color: #c0392b;
    }

    .two-col-layout {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
      margin-bottom: 2rem;
    }

    .tech-list {
      list-style: none;
    }

    .tech-list li {
      padding: 0.8rem 0;
      border-bottom: 1px solid #ecf0f1;
    }

    .tech-list i {
      color: #c0392b;
      width: 30px;
      margin-right: 0.5rem;
    }

    .case-highlight {
      background: #f9f9f9;
      padding: 1.5rem;
      border-radius: 8px;
    }

    .quote {
      font-size: 1.1rem;
      font-style: italic;
      display: block;
      margin-bottom: 1rem;
      color: #c0392b;
    }

    .link-more {
      display: inline-block;
      margin-top: 1rem;
      color: #c0392b;
      text-decoration: none;
      font-weight: 600;
    }

    .timeline {
      padding: 1rem;
    }

    .timeline-item {
      display: flex;
      gap: 1rem;
      margin-bottom: 1.5rem;
      position: relative;
    }

    .timeline-dot {
      width: 12px;
      height: 12px;
      background: #c0392b;
      border-radius: 50%;
      margin-top: 0.5rem;
    }

    .timeline-content {
      flex: 1;
    }

    .cta-section {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-radius: 12px;
      padding: 3rem;
      text-align: center;
      color: white;
      margin-top: 2rem;
    }

    .cta-content h3 {
      font-size: 1.8rem;
      margin-bottom: 1rem;
    }

    .cta-content p {
      margin-bottom: 2rem;
    }

    .btn-primary {
      background: white;
      color: #c0392b;
      padding: 0.8rem 2rem;
      border-radius: 50px;
      text-decoration: none;
      font-weight: 600;
      display: inline-block;
      transition: transform 0.3s;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
    }

    /* Feedback Form */
    .feedback-form {
      background: #f9f9f9;
      padding: 1rem;
      border-radius: 8px;
      margin-top: 1rem;
    }

    .form-group {
      margin-bottom: 1rem;
    }

    .form-group label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 600;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 0.5rem;
      border: 1px solid #ddd;
      border-radius: 5px;
    }

    .rating-stars {
      display: flex;
      gap: 0.5rem;
      cursor: pointer;
    }

    .star {
      font-size: 1.5rem;
      color: #ddd;
      transition: color 0.3s;
    }

    .star.active {
      color: #ffc107;
    }

    /* Footer */
    .footer {
      background: #1a1a2e;
      color: white;
      text-align: center;
      padding: 2rem;
      margin-top: 3rem;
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

      .framework-steps {
        grid-template-columns: 1fr;
      }

      .step {
        flex-direction: column;
      }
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
      font-size: 2rem;
      font-weight: bold;
      color: #c0392b;
    }

    .stat-label {
      color: #666;
      font-size: 0.9rem;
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
        <li><a href="existing.php">Existing</a></li>
        <li><a href="solutions.php" class="active">Solutions</a></li>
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
        <h1><i class="fas fa-lightbulb"></i> Transformative Solutions</h1>
        <p>Data-driven, transparent, and community-first approaches to reshape development aid</p>
      </div>

      <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>
      
      <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <!-- Stats Bar -->
      <div class="stats-bar">
        <div class="stat-card">
          <div class="stat-number"><?php echo $stats['total_solutions'] ?? 0; ?></div>
          <div class="stat-label">Active Solutions</div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $stats['total_feedback'] ?? 0; ?></div>
          <div class="stat-label">Feedback Received</div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo number_format($stats['avg_rating'] ?? 0, 1); ?> ★</div>
          <div class="stat-label">Average Rating</div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $stats['subscribers'] ?? 0; ?></div>
          <div class="stat-label">Newsletter Subscribers</div>
        </div>
      </div>

      <!-- Hero solution grid - Dynamic from database -->
      <div class="solutions-showcase">
        <?php if ($solutions_result && $solutions_result->num_rows > 0): ?>
          <?php while ($solution = $solutions_result->fetch_assoc()): ?>
            <div class="card solution-card <?php echo $solution['is_featured'] ? 'highlight' : ''; ?>">
              <div class="solution-icon"><i class="fas <?php echo $solution['icon_class']; ?>"></i></div>
              <h3><?php echo htmlspecialchars($solution['title']); ?></h3>
              <p><?php echo htmlspecialchars($solution['description']); ?></p>
              <div class="tag"><?php echo htmlspecialchars($solution['status']); ?></div>
              
              <!-- Feedback button for each solution -->
              <button class="btn-feedback" onclick="openFeedbackModal('<?php echo htmlspecialchars($solution['title']); ?>')" style="margin-top: 1rem; background: rgba(192,57,43,0.1); border: none; padding: 0.5rem 1rem; border-radius: 5px; cursor: pointer;">
                <i class="fas fa-comment"></i> Give Feedback
              </button>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <!-- Default solutions if no database entries -->
          <div class="card solution-card highlight">
            <div class="solution-icon"><i class="fas fa-link"></i></div>
            <h3>Integrated Digital Infrastructure</h3>
            <p>Unified platform connecting donors, implementers, and communities — real-time tracking from pledge to impact.</p>
            <div class="tag">Pilot ready</div>
          </div>
          <div class="card solution-card">
            <div class="solution-icon"><i class="fas fa-chart-line"></i></div>
            <h3>AI-Driven Resource Allocation</h3>
            <p>Predictive algorithms to match funding with highest-need regions, reducing waste by an estimated 35%.</p>
            <div class="tag">Emerging</div>
          </div>
          <div class="card solution-card">
            <div class="solution-icon"><i class="fas fa-users"></i></div>
            <h3>Community Feedback Loops</h3>
            <p>Mobile-based participatory monitoring giving beneficiaries a direct voice in project evaluation.</p>
            <div class="tag">Scalable</div>
          </div>
        <?php endif; ?>
      </div>

      <!-- detailed strategy area -->
      <div class="card full-width-card">
        <div class="card-header maroon-bg-light">
          <i class="fas fa-road"></i> Strategic Framework for 2030
        </div>
        <div class="card-body">
          <div class="framework-steps">
            <div class="step">
              <div class="step-number">01</div>
              <div class="step-content">
                <h4>Radical Transparency</h4>
                <p>Blockchain-based audit trails for every transaction — from multilateral pledges to local procurement. Open data standards enforced across all implementing partners.</p>
              </div>
            </div>
            <div class="step">
              <div class="step-number">02</div>
              <div class="step-content">
                <h4>Localization First</h4>
                <p>Channel at least 40% of core funding directly to grassroots organizations, with simplified reporting and capacity-building grants.</p>
              </div>
            </div>
            <div class="step">
              <div class="step-number">03</div>
              <div class="step-content">
                <h4>Adaptive Management</h4>
                <p>Real-time dashboards with dynamic budget reallocation based on field data. Stop-light risk indicators to flag underperforming projects.</p>
              </div>
            </div>
            <div class="step">
              <div class="step-number">04</div>
              <div class="step-content">
                <h4>Outcome-Based Financing</h4>
                <p>Shift from input-tracking to impact bonds and results-based aid, incentivizing measurable improvements in health, education, and livelihoods.</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- two column: innovation & case study -->
      <div class="two-col-layout">
        <div class="card">
          <div class="card-header"><i class="fas fa-microchip"></i> Tech Innovations</div>
          <div class="card-body">
            <ul class="tech-list">
              <li><i class="fas fa-database"></i> <strong>Open Aid API:</strong> Interoperable data exchange between 50+ major donors.</li>
              <li><i class="fas fa-satellite-dish"></i> <strong>Remote Sensing:</strong> Satellite imagery to verify infrastructure & agricultural projects.</li>
              <li><i class="fas fa-mobile-alt"></i> <strong>Offline-first apps:</strong> Field data collection in low-connectivity zones.</li>
              <li><i class="fas fa-robot"></i> <strong>Smart contract disbursements:</strong> Automatic fund release upon verified milestones.</li>
            </ul>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><i class="fas fa-chalkboard-user"></i> Case Study: Pilot Success</div>
          <div class="card-body">
            <div class="case-highlight">
              <span class="quote">"Transparency + local ownership reduced overhead by 28% and increased school enrollment by 41%."</span>
              <p>— Rural Education Initiative, Malawi (2024-2025). Using AidForward's dashboard, community committees tracked every dollar, leading to faster procurement and higher teacher retention.</p>
              <a href="dashboard.php" class="link-more">View real-time dashboard <i class="fas fa-chart-simple"></i></a>
            </div>
          </div>
        </div>
      </div>

      <!-- Implementation roadmap -->
      <div class="card">
        <div class="card-header">Roadmap to Scale <i class="fas fa-calendar-alt"></i></div>
        <div class="timeline">
          <div class="timeline-item">
            <div class="timeline-dot"></div>
            <div class="timeline-content"><strong>2026 Q3:</strong> Launch open-source transparency framework + 5 country pilots.</div>
          </div>
          <div class="timeline-item">
            <div class="timeline-dot"></div>
            <div class="timeline-content"><strong>2027 Q1:</strong> AI allocation tool beta release & partner onboarding (UN agencies, INGOs).</div>
          </div>
          <div class="timeline-item">
            <div class="timeline-dot"></div>
            <div class="timeline-content"><strong>2028:</strong> Global coalition of 30+ governments adopting outcome-based financing standards.</div>
          </div>
          <div class="timeline-item">
            <div class="timeline-dot"></div>
            <div class="timeline-content"><strong>2030:</strong> Full SDG alignment — reduce inefficiency by 50% and lift 100M+ out of poverty.</div>
          </div>
        </div>
      </div>

      <!-- Newsletter Subscription -->
      <div class="card">
        <div class="card-header"><i class="fas fa-envelope"></i> Stay Updated</div>
        <div class="card-body">
          <form method="POST" style="max-width: 500px; margin: 0 auto;">
            <input type="hidden" name="action" value="subscribe">
            <div class="form-group">
              <label for="email">Subscribe to our newsletter</label>
              <div style="display: flex; gap: 1rem;">
                <input type="email" id="email" name="email" placeholder="Enter your email" required style="flex: 1;">
                <button type="submit" class="btn-primary" style="background: #c0392b; color: white;">Subscribe</button>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- Call to action -->
      <div class="cta-section">
        <div class="cta-content">
          <h3>Ready to be part of the solution?</h3>
          <p>Join a growing network of change-makers, funders, and field partners.</p>
          <a href="dashboard.php" class="btn-primary">Explore Impact Data <i class="fas fa-arrow-right"></i></a>
        </div>
      </div>
    </div>
  </main>

  <!-- Feedback Modal -->
  <div id="feedbackModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5);">
    <div style="background: white; margin: 50px auto; padding: 2rem; border-radius: 10px; width: 90%; max-width: 500px;">
      <span onclick="closeFeedbackModal()" style="float: right; font-size: 2rem; cursor: pointer;">&times;</span>
      <h3>Provide Feedback</h3>
      <form method="POST">
        <input type="hidden" name="action" value="feedback">
        <input type="hidden" name="solution_name" id="feedbackSolutionName">
        <div class="form-group">
          <label>Rating</label>
          <div class="rating-stars" id="ratingStars">
            <i class="fas fa-star star" data-rating="1"></i>
            <i class="fas fa-star star" data-rating="2"></i>
            <i class="fas fa-star star" data-rating="3"></i>
            <i class="fas fa-star star" data-rating="4"></i>
            <i class="fas fa-star star" data-rating="5"></i>
          </div>
          <input type="hidden" name="rating" id="ratingValue" required>
        </div>
        <div class="form-group">
          <label>Your Email (optional)</label>
          <input type="email" name="email" placeholder="Enter your email">
        </div>
        <div class="form-group">
          <label>Feedback</label>
          <textarea name="feedback" rows="4" required placeholder="Share your thoughts about this solution..."></textarea>
        </div>
        <button type="submit" class="btn-primary" style="background: #c0392b; color: white; width: 100%;">Submit Feedback</button>
      </form>
    </div>
  </div>

  <footer class="footer">
    <div class="footer-container">
      <p>© 2026 AidForward — Empowering sustainable development through transparency & innovation.</p>
      <div class="footer-icons">
        <i class="fab fa-twitter"></i>
        <i class="fab fa-linkedin"></i>
        <i class="fab fa-github"></i>
      </div>
    </div>
  </footer>

  <script>
    // Mobile menu toggle
    const hamburger = document.getElementById('hamburger');
    const navLinks = document.getElementById('navLinks');
    
    if (hamburger) {
      hamburger.addEventListener('click', () => {
        navLinks.classList.toggle('active');
      });
    }
    
    // Feedback modal functions
    function openFeedbackModal(solutionName) {
      document.getElementById('feedbackSolutionName').value = solutionName;
      document.getElementById('feedbackModal').style.display = 'block';
    }
    
    function closeFeedbackModal() {
      document.getElementById('feedbackModal').style.display = 'none';
    }
    
    // Rating stars functionality
    const stars = document.querySelectorAll('.star');
    const ratingInput = document.getElementById('ratingValue');
    
    stars.forEach(star => {
      star.addEventListener('click', function() {
        const rating = this.dataset.rating;
        ratingInput.value = rating;
        
        stars.forEach(s => {
          if (s.dataset.rating <= rating) {
            s.style.color = '#ffc107';
          } else {
            s.style.color = '#ddd';
          }
        });
      });
    });
    
    // Close modal when clicking outside
    window.onclick = function(event) {
      const modal = document.getElementById('feedbackModal');
      if (event.target === modal) {
        closeFeedbackModal();
      }
    }
  </script>
</body>
</html>
