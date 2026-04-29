<?php
require_once '../config/db_connect.php';

$error = '';
$success = '';
$token_valid = false;

// 1. ከ URL ላይ ቶከኑን መቀበል እና ማረጋገጥ
if (isset($_GET['token'])) {
    $token = $_GET['token'];

    $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = :token AND reset_expiry > NOW()");
    $stmt->execute(['token' => $token]);
    $user = $stmt->fetch();

    if ($user) {
        $token_valid = true;
    } else {
        $error = "ይህ ሊንክ ትክክል አይደለም ወይም ጊዜው አልፎበታል (Invalid or expired token).";
    }
}

// 2. አዲሱ ፓስዎርድ ሲላክ (Form Submit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])) {
    $token = $_POST['token'];
    $new_password = $_POST['new_password'];

    // አሁንም ቶከኑን እንደገና እናረጋግጣለን (ለደህንነት)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = :token AND reset_expiry > NOW()");
    $stmt->execute(['token' => $token]);
    $user = $stmt->fetch();

    if ($user) {
        $password_pattern = '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';
        
        if (!preg_match($password_pattern, $new_password)) {
            $error = "የይለፍ ቃሉ ጠንካራ አይደለም!";
            $token_valid = true;
        } else {
            // አዲሱን ፓስዎርድ Hash አድርጎ ማስቀመጥ
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // ፓስዎርዱን መቀየር እና ቶከኑን ማጥፋት (አንድ ጊዜ ብቻ እንዲሰራ)
            $update_stmt = $pdo->prepare("UPDATE users SET password_hash = :pass, reset_token = NULL, reset_expiry = NULL WHERE id = :id");
            $update_stmt->execute(['pass' => $hashed_password, 'id' => $user['id']]);

            $success = "የይለፍ ቃልዎ በተሳካ ሁኔታ ተቀይሯል! አሁን በአዲሱ መግባት ይችላሉ።";
            $token_valid = false; // ፎርሙን እንደገና እንዳያሳየው
        }
    } else {
        $error = "ሊንኩ ጊዜው አልፎበታል።";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create New Password - Secure P2P Pay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .auth-container { display: flex; justify-content: center; align-items: center; min-height: 80vh; }
        .auth-card { background-color: var(--card-bg); padding: 40px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); width: 100%; max-width: 400px; }
        .form-control { width: 100%; padding: 12px 15px; border: 1px solid var(--text-muted); border-radius: 6px; background-color: var(--bg-color); color: var(--text-color); margin-bottom: 20px;}
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 6px; font-weight: bold; text-align: center; }
        .alert-error { background-color: #FEE2E2; color: #DC2626; border: 1px solid #F87171; }
        .alert-success { background-color: #D1FAE5; color: #059669; border: 1px solid #34D399; }
    </style>
</head>
<body>
    <header>
        <a href="index.php" class="logo">SecurePay</a>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <h2 style="text-align: center; margin-bottom: 20px;">Create New Password</h2>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?><br><br>
                    <a href="login.php" class="btn-primary" style="padding: 10px 20px; text-decoration: none; display: inline-block;">Go to Login</a>
                </div>
            <?php endif; ?>

            <?php if ($token_valid): ?>
                <form action="reset_password.php" method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token'] ?? $_POST['token']); ?>">
                    
                    <label style="display: block; margin-bottom: 8px; font-weight: bold;">New Strong Password</label>
                    <input type="password" name="new_password" class="form-control" 
                           pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[@$!%*?&]).{8,}" 
                           title="ቢያንስ 8 ፊደላት፣ 1 ትልቅ ፊደል (A-Z)፣ 1 ትንሽ ፊደል (a-z)፣ 1 ቁጥር (0-9) እና 1 ልዩ ምልክት (@$!%*?&)" 
                           required placeholder="Enter new secure password">
                           
                    <small style="color: var(--text-muted); font-size: 12px; display: block; margin-top: -15px; margin-bottom: 20px;">
                        Requires: 8+ chars, 1 uppercase, 1 lowercase, 1 number, 1 special char.
                    </small>

                    <button type="submit" class="btn-primary" style="width: 100%; padding: 12px;">Update Password</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>