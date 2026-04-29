<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
require_once '../config/db_connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "እባክዎትን ኢሜይል እና የይለፍ ቃል ያስገቡ።";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user) {
                // 1. አካውንቱ መቆለፉን ማረጋገጥ (Account Lockout Check)
                if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                    $error = "ለደህንነት ሲባል አካውንትዎ ለጊዜው ተቆልፏል። እባክዎትን ከ15 ደቂቃ በኋላ ይሞክሩ።";
                } 
                // 2. ፓስዎርድ ከተመሳሰለ (Success)
                elseif (password_verify($password, $user['password_hash'])) {
                    // የተሳሳተ ሙከራን ዜሮ ማድረግ እና OTP ማመንጨት
                    $otp = sprintf("%06d", mt_rand(1, 999999));
                    
                    $update_stmt = $pdo->prepare("UPDATE users SET login_attempts = 0, locked_until = NULL, otp_code = :otp, otp_expiry = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE id = :id");
                    $update_stmt->execute(['otp' => $otp, 'id' => $user['id']]);

                    $_SESSION['debug_otp'] = $otp; 
                    $_SESSION['temp_user_id'] = $user['id']; 
                    
                    header("Location: otp_verify.php");
                    exit();
                } 
                // 3. ፓስዎርድ ከተሳሳተ (Failed Attempt)
                else {
                    $attempts = $user['login_attempts'] + 1;
                    if ($attempts >= 3) {
                        // 3 ጊዜ ከተሳሳተ ለ 15 ደቂቃ መቆለፍ
                        $lock_stmt = $pdo->prepare("UPDATE users SET login_attempts = :attempts, locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = :id");
                        $lock_stmt->execute(['attempts' => $attempts, 'id' => $user['id']]);
                        $error = "ለደህንነት ሲባል አካውንትዎ ለ 15 ደቂቃ ተቆልፏል።";
                    } else {
                        $update_stmt = $pdo->prepare("UPDATE users SET login_attempts = :attempts WHERE id = :id");
                        $update_stmt->execute(['attempts' => $attempts, 'id' => $user['id']]);
                        $error = "ኢሜይል ወይም የይለፍ ቃል ትክክል አይደለም (Invalid credentials).";
                    }
                }
            } else {
                $error = "ኢሜይል ወይም የይለፍ ቃል ትክክል አይደለም (Invalid credentials).";
            }
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            $error = "የሲስተም ስህተት አጋጥሟል።";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Secure P2P Pay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .auth-container { display: flex; justify-content: center; align-items: center; min-height: 80vh; }
        .auth-card { background-color: var(--card-bg); padding: 40px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); width: 100%; max-width: 400px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-control { width: 100%; padding: 10px 15px; border: 1px solid var(--text-muted); border-radius: 6px; background-color: var(--bg-color); color: var(--text-color); }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 6px; text-align: center; font-weight: bold; }
        .alert-error { background-color: #FEE2E2; color: #DC2626; border: 1px solid #F87171; }
        
        /* አዲስ የተጨመረው የ Forgot Password ሊንክ ስታይል */
        .forgot-password-link {
            display: block;
            text-align: right;
            margin-top: -10px;
            margin-bottom: 20px;
            font-size: 14px;
            color: var(--primary-color);
            text-decoration: none;
        }
        .forgot-password-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <header>
        <a href="index.php" class="logo">SecurePay</a>
        <div class="nav-actions">
            <button id="theme-toggle" class="btn-icon">🌙 Dark</button>
            <button id="lang-toggle" class="btn-icon">🇪🇹 አማ</button>
        </div>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <h2 style="text-align: center; margin-bottom: 20px;">Secure Login</h2>
            <?php if (!empty($error)): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

            <form action="login.php" method="POST">
                <input type="hidden" name="csrf_token" value="dummy">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                
                <a href="forgot_password.php" class="forgot-password-link">Forgot Password?</a>

                <button type="submit" class="btn-primary" style="width: 100%; padding: 12px; font-size: 16px;">Login</button>
            </form>
            <p style="text-align: center; margin-top: 20px; color: var(--text-muted);">
                Don't have an account? <a href="register.php" style="color: var(--primary-color); font-weight: bold;">Register Here</a>
            </p>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
</body>
</html>