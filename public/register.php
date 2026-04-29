<?php
require_once '../config/db_connect.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = htmlspecialchars(trim($_POST['fullname']));
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    // ጠንካራ ፓስዎርድ መሆኑን ማረጋገጥ (Strong Password Policy)
    $password_pattern = '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';

    if (empty($fullname) || empty($email) || empty($password)) {
        $error = "እባክዎትን ሁሉንም ቦታዎች በትክክል ይሙሉ (All fields are required).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "ያስገቡት ኢሜይል ትክክለኛ አይደለም (Invalid email).";
    } elseif (!preg_match($password_pattern, $password)) {
        $error = "The password must contain at least 8 characters, one uppercase letter, one lowercase letter, one number, and one special character (@$!%*?&)";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            
            if ($stmt->rowCount() > 0) {
                $error = "ይህ ኢሜይል ከዚህ በፊት ተመዝግቧል (Email exists).";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $insert_stmt = $pdo->prepare("INSERT INTO users (fullname, email, password_hash) VALUES (:name, :email, :pass)");
                $insert_stmt->execute(['name' => $fullname, 'email' => $email, 'pass' => $hashed_password]);
                $success = "አካውንትዎ በተሳካ ሁኔታ ተፈጥሯል! አሁን መግባት (Login) ይችላሉ።";
            }
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            $error = "የሲስተም ስህተት አጋጥሟል (System Error).";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Secure P2P Pay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .auth-container { display: flex; justify-content: center; align-items: center; min-height: 80vh; }
        .auth-card { background-color: var(--card-bg); padding: 40px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); width: 100%; max-width: 450px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-control { width: 100%; padding: 10px 15px; border: 1px solid var(--text-muted); border-radius: 6px; background-color: var(--bg-color); color: var(--text-color); }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 6px; text-align: center; font-weight: bold; }
        .alert-error { background-color: #FEE2E2; color: #DC2626; border: 1px solid #F87171; }
        .alert-success { background-color: #D1FAE5; color: #059669; border: 1px solid #34D399; }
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
            <h2 style="text-align: center; margin-bottom: 20px;">Create Secure Account</h2>
            
            <?php if (!empty($error)): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
            <?php if (!empty($success)): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

            <form action="register.php" method="POST">
                <input type="hidden" name="csrf_token" value="dummy">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Strong Password</label>
                    <input type="password" name="password" class="form-control" required>
                    <small style="color: var(--text-muted); font-size: 12px;">Requires: 8+ chars, 1 uppercase, 1 lowercase, 1 number, 1 special char (@$!%*?&).</small>
                </div>
                <button type="submit" class="btn-primary" style="width: 100%; padding: 12px; font-size: 16px;">Register</button>
            </form>
            <p style="text-align: center; margin-top: 20px; color: var(--text-muted);">
                Already have an account? <a href="login.php" style="color: var(--primary-color); font-weight: bold;">Login Here</a>
            </p>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
</body>
</html>