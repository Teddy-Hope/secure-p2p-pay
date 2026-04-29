<?php
// 1. ሎጊን ያላደረገ ሰው እንዳይገባ መቆለፍ
require_once '../includes/auth_check.php';
require_once '../config/db_connect.php';

$status = ''; // success ወይም error
$message = '';
$receipt = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sender_id = $_SESSION['user_id'];
    $receiver_email = filter_var(trim($_POST['receiver_email']), FILTER_SANITIZE_EMAIL);
    $amount = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);

    // 2. መሰረታዊ ማረጋገጫዎች (Input Validation)
    if (!$amount || $amount <= 0) {
        $status = 'error';
        $message = "የገንዘብ መጠኑ ትክክል አይደለም (Invalid amount).";
    } else {
        try {
            // ዳታቤዙ ሌላ ስራ እንዳይሰራ መቆለፍ (Start Transaction)
            $pdo->beginTransaction();

            // 3. የተቀባዩን መረጃ ማምጣት
            $stmt = $pdo->prepare("SELECT id, fullname FROM users WHERE email = :email");
            $stmt->execute(['email' => $receiver_email]);
            $receiver = $stmt->fetch();

            if (!$receiver) {
                throw new Exception("ይህ ኢሜይል ያለው ተጠቃሚ አልተገኘም (Receiver not found).");
            }
            if ($receiver['id'] === $sender_id) {
                throw new Exception("ለራስዎ ገንዘብ መላክ አይችሉም (Cannot send money to yourself).");
            }

            // 4. የላኪውን ቀሪ ሂሳብ ማረጋገጥ (Pessimistic Locking - ሌላ ሰው እንዳይነካው FOR UPDATE እንጠቀማለን)
            $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $sender_id]);
            $sender = $stmt->fetch();

            if ($sender['balance'] < $amount) {
                throw new Exception("በቂ ቀሪ ሂሳብ የለዎትም (Insufficient balance).");
            }

            // 5. ገንዘቡን ከላኪው መቀነስ
            $stmt = $pdo->prepare("UPDATE users SET balance = balance - :amount WHERE id = :id");
            $stmt->execute(['amount' => $amount, 'id' => $sender_id]);

            // 6. ገንዘቡን ለተቀባዩ መጨመር
            $stmt = $pdo->prepare("UPDATE users SET balance = balance + :amount WHERE id = :id");
            $stmt->execute(['amount' => $amount, 'id' => $receiver['id']]);

            // 7. ታሪኩን መመዝገብ (Audit Trail)
            $stmt = $pdo->prepare("INSERT INTO transactions (sender_id, receiver_id, amount, description) VALUES (:sender, :receiver, :amount, :desc)");
            $stmt->execute([
                'sender' => $sender_id,
                'receiver' => $receiver['id'],
                'amount' => $amount,
                'desc' => "P2P Transfer"
            ]);

            // ሁሉንም ነገር በተሳካ ሁኔታ መመዝገብ (Commit Transaction)
            $pdo->commit();

            $status = 'success';
            $message = "ገንዘብዎ በተሳካ ሁኔታ ተላልፏል!";
            $receipt = [
                'to' => $receiver['fullname'],
                'amount' => $amount,
                'date' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            // ስህተት ከተፈጠረ የተሰሩትን ስራዎች በሙሉ ወደነበሩበት መመለስ (Rollback)
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $status = 'error';
            $message = $e->getMessage();
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $status = 'error';
            $message = "የሲስተም ስህተት አጋጥሟል (System Error).";
        }
    }
} else {
    // ቀጥታ ሊንኩን ነክቶ ከመጣ ወደ ዳሽቦርድ መመለስ
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Result - Secure P2P Pay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .result-container { display: flex; justify-content: center; align-items: center; min-height: 80vh; }
        .result-card { background-color: var(--card-bg); padding: 40px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); width: 100%; max-width: 500px; text-align: center; }
        .icon-circle { width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto; font-size: 40px; }
        .success-icon { background-color: #D1FAE5; color: #10B981; }
        .error-icon { background-color: #FEE2E2; color: #EF4444; }
        .receipt-box { background-color: var(--bg-color); border: 1px dashed var(--text-muted); padding: 20px; border-radius: 8px; margin: 20px 0; text-align: left; }
        .receipt-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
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

    <div class="result-container">
        <div class="result-card">
            <?php if ($status === 'success'): ?>
                <div class="icon-circle success-icon">✓</div>
                <h2 style="color: #10B981;" data-en="Transfer Successful!" data-am="ዝውውሩ ተሳክቷል!">Transfer Successful!</h2>
                <p style="color: var(--text-muted); margin-top: 10px;"><?php echo htmlspecialchars($message); ?></p>
                
                <div class="receipt-box">
                    <div class="receipt-row">
                        <span style="color: var(--text-muted);" data-en="Sent To:" data-am="የተላከለት፡">Sent To:</span>
                        <strong><?php echo htmlspecialchars($receipt['to']); ?></strong>
                    </div>
                    <div class="receipt-row">
                        <span style="color: var(--text-muted);" data-en="Amount:" data-am="መጠን፡">Amount:</span>
                        <strong style="font-size: 18px; color: var(--primary-color);"><?php echo number_format($receipt['amount'], 2); ?> ብር</strong>
                    </div>
                    <div class="receipt-row">
                        <span style="color: var(--text-muted);" data-en="Date:" data-am="ቀን፡">Date:</span>
                        <span><?php echo $receipt['date']; ?></span>
                    </div>
                </div>

            <?php else: ?>
                <div class="icon-circle error-icon">✕</div>
                <h2 style="color: #EF4444;" data-en="Transfer Failed" data-am="ዝውውሩ አልተሳካም">Transfer Failed</h2>
                <p style="color: var(--text-muted); margin-top: 20px;"><?php echo htmlspecialchars($message); ?></p>
            <?php endif; ?>

            <a href="dashboard.php" class="btn-primary" style="display: inline-block; padding: 12px 30px; margin-top: 20px; text-decoration: none;" data-en="Back to Dashboard" data-am="ወደ ዋናው ገጽ ተመለስ">Back to Dashboard</a>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
</body>
</html>