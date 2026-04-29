<?php
require_once '../config/db_connect.php';

$message = '';
$reset_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // ኢሜይሉ ዳታቤዝ ውስጥ መኖሩን ማረጋገጥ
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            // ደህንነቱ የተጠበቀ 64 ፊደል/ቁጥር ያለው ቶከን ማመንጨት
            $token = bin2hex(random_bytes(32));
            // ቶከኑ ከ 1 ሰዓት በኋላ ዋጋ አልባ እንዲሆን ማዘጋጀት
            $expiry = date('Y-m-d H:i:s', time() + 3600);

            // ቶከኑን ዳታቤዝ ውስጥ ማስቀመጥ
           // የሰዓት ልዩነት (Timezone mismatch) እንዳይፈጠር ጊዜውን በ MySQL (NOW) እንሰጠዋለን
           $update_stmt = $pdo->prepare("UPDATE users SET reset_token = :token, reset_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = :id");
           $update_stmt->execute(['token' => $token, 'id' => $user['id']]);
            // ለሙከራ (Testing): ትክክለኛው ሲስተም ይህንን ሊንክ በኢሜይል ነው የሚልከው
            $reset_link = "https://localhost/secure-p2p-pay/public/reset_password.php?token=" . $token;
            $message = "የይለፍ ቃል መቀየሪያ ሊንክ ተዘጋጅቷል! (Check the simulated email link below)";
        } else {
            // የደህንነት ጥንቃቄ (Information Disclosure መከላከል)
            // ኢሜይሉ ባይኖርም እንኳን "ተልኳል" እንላለን፣ አጥቂዎች ኢሜይሉ መኖር አለመኖሩን እንዳያውቁ
            $message = "ኢሜይሉ ትክክል ከሆነ፣ የመቀየሪያ ሊንክ ይላካል።";
        }
    } else {
        $message = "እባክዎትን ትክክለኛ ኢሜይል ያስገቡ።";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password - Secure P2P Pay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .auth-container { display: flex; justify-content: center; align-items: center; min-height: 80vh; }
        .auth-card { background-color: var(--card-bg); padding: 40px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); width: 100%; max-width: 400px; text-align: center; }
        .form-control { width: 100%; padding: 12px 15px; border: 1px solid var(--text-muted); border-radius: 6px; background-color: var(--bg-color); color: var(--text-color); margin-bottom: 20px;}
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 6px; font-weight: bold; }
        .alert-info { background-color: #DBEAFE; color: #1E3A8A; border: 1px solid #93C5FD; }
        .simulated-email { margin-top: 20px; padding: 15px; border: 2px dashed #10B981; border-radius: 8px; text-align: left; background-color: var(--bg-color); }
    </style>
</head>
<body>
    <header>
        <a href="index.php" class="logo">SecurePay</a>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <h2 style="margin-bottom: 15px;">Reset Password</h2>
            <p style="color: var(--text-muted); margin-bottom: 20px;">Enter your email to receive a password reset link.</p>

            <?php if (!empty($message)): ?>
                <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if (!empty($reset_link)): ?>
                <div class="simulated-email">
                    <strong style="color: #10B981;">[Simulated Email Inbox]</strong><br><br>
                    Click the link below to reset your password:<br>
                    <a href="<?php echo $reset_link; ?>" style="color: var(--primary-color); word-break: break-all;">Reset Password Link</a>
                </div>
            <?php else: ?>
                <form action="forgot_password.php" method="POST">
                    <input type="email" name="email" class="form-control" required placeholder="Enter your email address">
                    <button type="submit" class="btn-primary" style="width: 100%; padding: 12px;">Send Reset Link</button>
                </form>
            <?php endif; ?>
            
            <div style="margin-top: 20px;">
                <a href="login.php" style="color: var(--text-muted);">Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>