<?php
session_start();
require_once 'db.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if email exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            // In a real application, you would send a password reset email here
            // For demo purposes, we'll just show a success message
            $message = "If an account exists with this email, you will receive password reset instructions.";
        } else {
            // Don't reveal if email exists or not for security
            $message = "If an account exists with this email, you will receive password reset instructions.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | SecuriCore</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        }

        .forgot-container {
            width: 100%;
            max-width: 460px;
            background: white;
            border-radius: 2rem;
            box-shadow: 0 25px 45px -12px rgba(0, 0, 0, 0.25);
            padding: 2.2rem;
        }

        .brand h2 {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(120deg, #2563eb, #1e40af);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            margin-bottom: 1rem;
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
        }

        .input-group input {
            width: 100%;
            padding: 0.9rem 1rem 0.9rem 2.8rem;
            font-size: 1rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 1.2rem;
            outline: none;
        }

        .input-group input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }

        .reset-btn {
            width: 100%;
            background: linear-gradient(95deg, #1e3a8a, #2563eb);
            border: none;
            padding: 0.9rem;
            border-radius: 1.5rem;
            font-weight: 700;
            font-size: 1rem;
            color: white;
            cursor: pointer;
        }

        .back-link {
            text-align: center;
            margin-top: 1.5rem;
        }

        .back-link a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 600;
        }

        .message {
            background: #d1fae5;
            border-left: 4px solid #10b981;
            padding: 0.7rem 1rem;
            border-radius: 1rem;
            margin-bottom: 1.5rem;
            color: #065f46;
        }

        .error-message {
            background: #fee2e2;
            border-left: 4px solid #ef4444;
            padding: 0.7rem 1rem;
            border-radius: 1rem;
            margin-bottom: 1.5rem;
            color: #b91c1c;
        }
    </style>
</head>
<body>
<div class="forgot-container">
    <div class="brand">
        <h2><i class="fas fa-key"></i> Forgot Password</h2>
    </div>

    <?php if ($message): ?>
    <div class="message">
        <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="error-message">
        <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="input-group">
            <i class="fas fa-envelope"></i>
            <input type="email" name="email" placeholder="Enter your email address" required>
        </div>

        <button type="submit" class="reset-btn">Send Reset Instructions</button>

        <div class="back-link">
            <a href="login.php">← Back to Login</a>
        </div>
    </form>
</div>
</body>
</html>