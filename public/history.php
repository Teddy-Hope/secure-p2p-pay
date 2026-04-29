<?php
require_once '../includes/auth_check.php';
require_once '../config/db_connect.php';

$user_id = $_SESSION['user_id'];

// የዚህን ተጠቃሚ *ሁሉንም* የክፍያ ታሪኮች ከዳታቤዝ ማምጣት
$stmt = $pdo->prepare("
    SELECT t.*, u.fullname as other_person 
    FROM transactions t
    LEFT JOIN users u ON (t.sender_id = u.id OR t.receiver_id = u.id) AND u.id != :user_id
    WHERE t.sender_id = :user_id_sender OR t.receiver_id = :user_id_receiver
    ORDER BY t.created_at DESC
");
$stmt->execute([
    'user_id' => $user_id,
    'user_id_sender' => $user_id,
    'user_id_receiver' => $user_id
]);
$transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transaction History - Secure P2P Pay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .container { max-width: 1000px; margin: 40px auto; padding: 20px; background: var(--card-bg); border-radius: 12px; }
        .transaction-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .transaction-table th, .transaction-table td { padding: 15px; text-align: left; border-bottom: 1px solid var(--text-muted); }
        .text-green { color: var(--secondary-color); font-weight: bold; }
        .text-red { color: #EF4444; font-weight: bold; }
    </style>
</head>
<body>
    <header>
        <a href="dashboard.php" class="logo">SecurePay</a>
        <div class="nav-actions">
            <a href="dashboard.php" class="btn-primary" data-en="Back to Dashboard" data-am="ወደ ዋናው ገጽ">Back to Dashboard</a>
        </div>
    </header>

    <div class="container">
        <h2 data-en="Full Transaction History" data-am="ሙሉ የክፍያ ታሪክ">Full Transaction History</h2>
        <div style="max-height: 350px; overflow-y: auto; border: 1px solid var(--text-muted); border-radius: 8px;">
        <table class="transaction-table">
            <thead>
                <tr>
                    <th data-en="Date" data-am="ቀን">Date</th>
                    <th data-en="Description" data-am="ዝርዝር">Description</th>
                    <th data-en="Amount" data-am="መጠን">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td><?php echo date('M d, Y h:i A', strtotime($tx['created_at'])); ?></td>
                        <td><?php echo $tx['sender_id'] == $user_id ? "Sent to " . htmlspecialchars($tx['other_person']) : "Received from " . htmlspecialchars($tx['other_person']); ?></td>
                        <td>
                            <?php if ($tx['sender_id'] == $user_id): ?>
                                <span class="text-red">- <?php echo number_format($tx['amount'], 2); ?> ብር</span>
                            <?php else: ?>
                                <span class="text-green">+ <?php echo number_format($tx['amount'], 2); ?> ብር</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
</body>
</html>