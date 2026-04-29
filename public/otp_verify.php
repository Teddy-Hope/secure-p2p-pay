<?php
session_start();
// ሎጊን መጀመሪያ ካልተደረገ ወደ ሎጊን ይመለሳል
if (!isset($_SESSION['temp_user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../config/db_connect.php';

$error = '';
// ለሙከራ (Testing) ብቻ - ትክክለኛው ሲስተም በኢሜይል ይልከዋል
$debug_otp = $_SESSION['debug_otp'] ?? 'Error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_otp = trim($_POST['otp']);
    $user_id = $_SESSION['temp_user_id'];

    $stmt = $pdo->prepare("SELECT id, fullname, otp_code, otp_expiry FROM users WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch();

    // OTPው ትክክል መሆኑን እና ጊዜው አለማለፉን ማረጋገጥ
    if ($user && $user['otp_code'] === $entered_otp && strtotime($user['otp_expiry']) > time()) {
        // OTP አጥፋ
        $pdo->prepare("UPDATE users SET otp_code = NULL, otp_expiry = NULL WHERE id = :id")->execute(['id' => $user_id]);
        
        // ሙሉ የ Session ፍቃድ መስጠት
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['fullname'] = $user['fullname'];
        unset($_SESSION['temp_user_id']);
        unset($_SESSION['debug_otp']);
        
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "ያስገቡት ኮድ ትክክል አይደለም ወይም ጊዜው አልፏል (Invalid or expired OTP).";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>2FA Verification - Secure P2P Pay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .auth-container { display: flex; justify-content: center; align-items: center; min-height: 80vh; }
        .auth-card { background-color: var(--card-bg); padding: 40px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); width: 100%; max-width: 400px; text-align: center; }
        .form-control { width: 100%; padding: 15px; border: 1px solid var(--text-muted); border-radius: 6px; background-color: var(--bg-color); color: var(--text-color); font-size: 24px; text-align: center; letter-spacing: 5px; margin-bottom: 20px;}
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 6px; text-align: center; font-weight: bold; }
        .alert-error { background-color: #FEE2E2; color: #DC2626; border: 1px solid #F87171; }
        .alert-info { background-color: #DBEAFE; color: #1E3A8A; border: 1px solid #93C5FD; font-size: 14px; margin-bottom: 20px;}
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
            <h2 style="margin-bottom: 10px;">Two-Factor Authentication</h2>
            <p style="color: var(--text-muted); margin-bottom: 20px;">We've sent a 6-digit code to your email.</p>
            
            <?php if (!empty($error)): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
            
            <div class="alert alert-info">
                <strong>Test OTP Code:</strong> <?php echo $debug_otp; ?>
            </div>

            <form action="otp_verify.php" method="POST">
                <input type="text" name="otp" class="form-control" maxlength="6" required placeholder="000000" autocomplete="off">
                <button type="submit" class="btn-primary" style="width: 100%; padding: 12px; font-size: 16px;">Verify & Login</button>
            </form>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
</body>
</html>