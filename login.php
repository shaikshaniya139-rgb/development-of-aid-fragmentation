<?php
session_start();
require_once 'db.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$email = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    // Get user's IP address
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    // Check for too many failed attempts
    $stmt = $db->prepare("SELECT COUNT(*) as attempts FROM login_attempts WHERE email = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $stmt->execute([$email]);
    $attempts = $stmt->fetch();
    
    if ($attempts['attempts'] >= 5) {
        $error = "Too many failed attempts. Please try again in 15 minutes.";
    } else {
        // Validate credentials
        $stmt = $db->prepare("SELECT id, username, email, password FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            
            // Clear login attempts for this email
            $stmt = $db->prepare("DELETE FROM login_attempts WHERE email = ?");
            $stmt->execute([$email]);
            
            // Update last login time
            $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Handle remember me
            if ($remember_me) {
                $token = bin2hex(random_bytes(32));
                $stmt = $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                $stmt->execute([$token, $user['id']]);
                
                setcookie('remember_token', $token, time() + (86400 * 30), "/", "", false, true); // 30 days
                setcookie('user_email', $email, time() + (86400 * 30), "/", "", false, true);
            }
            
            header("Location: dashboard.php");
            exit();
        } else {
            // Log failed attempt
            $stmt = $db->prepare("INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)");
            $stmt->execute([$email, $ip_address]);
            
            $error = "Invalid email or password. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Access Portal | Secure Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(145deg, #e0eafc 0%, #cfdef3 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            transition: background 0.3s ease, color 0.2s ease;
        }

        body.dark {
            background: linear-gradient(135deg, #141e30 0%, #1f2a44 100%);
        }

        .login-container {
            width: 100%;
            max-width: 460px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(2px);
            border-radius: 2rem;
            box-shadow: 0 25px 45px -12px rgba(0, 0, 0, 0.25), 0 8px 18px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: background 0.25s ease, box-shadow 0.3s;
        }

        body.dark .login-container {
            background: rgba(25, 32, 56, 0.95);
            backdrop-filter: blur(2px);
            box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.5);
        }

        .login-card {
            padding: 2.2rem 2rem 2.5rem;
        }

        .login-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.8rem;
        }

        .brand h2 {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(120deg, #2563eb, #1e40af);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            letter-spacing: -0.3px;
        }

        body.dark .brand h2 {
            background: linear-gradient(120deg, #93c5fd, #60a5fa);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
        }

        .theme-toggle {
            background: rgba(0, 0, 0, 0.05);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.2s;
            color: #1e293b;
        }

        body.dark .theme-toggle {
            background: rgba(255, 255, 255, 0.1);
            color: #f1f5f9;
        }

        .theme-toggle:hover {
            background: rgba(0, 0, 0, 0.12);
            transform: scale(0.96);
        }

        .welcome-text {
            margin-bottom: 1.8rem;
        }

        .welcome-text h3 {
            font-size: 1.6rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 0.4rem;
        }

        body.dark .welcome-text h3 {
            color: #f1f5f9;
        }

        .welcome-text p {
            color: #475569;
            font-size: 0.9rem;
            font-weight: 400;
        }

        body.dark .welcome-text p {
            color: #cbd5e1;
        }

        .input-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .input-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1.1rem;
            transition: color 0.2s;
            pointer-events: none;
        }

        .input-group input {
            width: 100%;
            padding: 0.9rem 1rem 0.9rem 2.8rem;
            font-size: 1rem;
            font-family: 'Inter', monospace;
            border: 1.5px solid #e2e8f0;
            border-radius: 1.2rem;
            background: white;
            outline: none;
            transition: all 0.2s linear;
            font-weight: 500;
            color: #0f172a;
        }

        body.dark .input-group input {
            background: #1e293b;
            border-color: #334155;
            color: #f8fafc;
        }

        .input-group input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }

        body.dark .input-group input:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.25);
        }

        .options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 0.5rem 0 1.6rem;
            font-size: 0.85rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            cursor: pointer;
            color: #334155;
            font-weight: 500;
        }

        body.dark .checkbox-label {
            color: #cbd5e6;
        }

        .checkbox-label input {
            accent-color: #3b82f6;
            width: 16px;
            height: 16px;
            margin: 0;
        }

        .forgot-link {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 600;
            transition: 0.2s;
        }

        .forgot-link:hover {
            text-decoration: underline;
            color: #2563eb;
        }

        .login-btn {
            width: 100%;
            background: #1e3a8a;
            background: linear-gradient(95deg, #1e3a8a, #2563eb);
            border: none;
            padding: 0.9rem;
            border-radius: 1.5rem;
            font-weight: 700;
            font-size: 1rem;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            cursor: pointer;
            transition: transform 0.1s ease, box-shadow 0.2s;
            box-shadow: 0 6px 14px rgba(37, 99, 235, 0.25);
        }

        .login-btn:active {
            transform: scale(0.97);
        }

        .login-btn:hover {
            background: linear-gradient(95deg, #1e40af, #3b82f6);
            box-shadow: 0 10px 20px -5px #2563eb70;
        }

        .signup-prompt {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.9rem;
            color: #475569;
        }

        body.dark .signup-prompt {
            color: #cbd5e6;
        }

        .signup-prompt a {
            color: #3b82f6;
            font-weight: 600;
            text-decoration: none;
        }

        .signup-prompt a:hover {
            text-decoration: underline;
        }

        .error-message {
            background: #fee2e2;
            border-left: 4px solid #ef4444;
            padding: 0.7rem 1rem;
            border-radius: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            font-weight: 500;
            color: #b91c1c;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        body.dark .error-message {
            background: #3b1e1e;
            color: #fecaca;
            border-left-color: #f97316;
        }

        .error-message i {
            font-size: 1rem;
        }

        .hidden {
            display: none;
        }

        @keyframes fadeSlide {
            from {
                opacity: 0;
                transform: translateY(8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-card {
            animation: fadeSlide 0.4s ease-out;
        }

        .success-message {
            background: #d1fae5;
            border-left: 4px solid #10b981;
            padding: 0.7rem 1rem;
            border-radius: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            font-weight: 500;
            color: #065f46;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        body.dark .success-message {
            background: #064e3b;
            color: #a7f3d0;
            border-left-color: #34d399;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 1.6rem;
            }
            .brand h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <div class="brand">
                <h2><i class="fas fa-lock" style="font-size: 1.4rem; margin-right: 6px;"></i> SecuriCore</h2>
            </div>
            <button class="theme-toggle" id="themeToggleBtn" aria-label="Dark mode toggle">
                <i class="fas fa-moon"></i>
            </button>
        </div>

        <div class="welcome-text">
            <h3>Welcome back</h3>
            <p>Sign in to access your secure dashboard</p>
        </div>

        <?php if ($error): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-triangle"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['registered']) && $_GET['registered'] == 'success'): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i>
            <span>Registration successful! Please login.</span>
        </div>
        <?php endif; ?>

        <form id="loginForm" method="POST" action="">
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" id="email" name="email" placeholder="Email address" 
                       value="<?php echo htmlspecialchars($email); ?>" autocomplete="email" required>
            </div>

            <div class="input-group">
                <i class="fas fa-key"></i>
                <input type="password" id="password" name="password" placeholder="Password" 
                       autocomplete="current-password" required>
            </div>

            <div class="options-row">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember_me" id="rememberCheckbox"> Remember me
                </label>
                <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
            </div>

            <button type="submit" class="login-btn" id="loginButton">
                <i class="fas fa-arrow-right-to-bracket"></i> Sign in
            </button>

            <div class="signup-prompt">
                Don't have an account? <a href="register.php">Create account</a>
            </div>
        </form>
    </div>
</div>

<script>
    // Theme toggle functionality
    const themeToggle = document.getElementById('themeToggleBtn');
    
    function initTheme() {
        const storedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const isDark = storedTheme === 'dark' || (storedTheme === null && prefersDark);
        if (isDark) {
            document.body.classList.add('dark');
            updateThemeIcon(true);
        } else {
            document.body.classList.remove('dark');
            updateThemeIcon(false);
        }
    }
    
    function updateThemeIcon(isDark) {
        const iconElement = themeToggle.querySelector('i');
        if (isDark) {
            iconElement.classList.remove('fa-moon');
            iconElement.classList.add('fa-sun');
        } else {
            iconElement.classList.remove('fa-sun');
            iconElement.classList.add('fa-moon');
        }
    }
    
    function toggleTheme() {
        const currentlyDark = document.body.classList.contains('dark');
        if (currentlyDark) {
            document.body.classList.remove('dark');
            localStorage.setItem('theme', 'light');
            updateThemeIcon(false);
        } else {
            document.body.classList.add('dark');
            localStorage.setItem('theme', 'dark');
            updateThemeIcon(true);
        }
    }
    
    themeToggle.addEventListener('click', toggleTheme);
    initTheme();
    
    // Form submission handling
    const form = document.getElementById('loginForm');
    const submitBtn = document.getElementById('loginButton');
    
    form.addEventListener('submit', function(e) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> Signing in...';
    });
</script>
</body>
</html>