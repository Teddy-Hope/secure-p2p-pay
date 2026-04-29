<?php
require_once '../includes/auth_check.php';
require_once '../config/db_connect.php';

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// የተጠቃሚውን ትክክለኛ የገንዘብ መጠን (Balance) ከዳታቤዝ ማምጣት
$stmt = $pdo->prepare("SELECT balance FROM users WHERE id = :id");
$stmt->execute(['id' => $user_id]);
$user_data = $stmt->fetch();
$balance = $user_data['balance'];

// የቅርብ ጊዜ የክፍያ ታሪኮችን ማምጣት (LIMIT 5 የነበረውን ወደ LIMIT 20 ቀይረነዋል)
$tx_stmt = $pdo->prepare("
    SELECT t.*, u.fullname as other_person 
    FROM transactions t
    LEFT JOIN users u ON (t.sender_id = u.id OR t.receiver_id = u.id) AND u.id != :user_id
    WHERE t.sender_id = :user_id_sender OR t.receiver_id = :user_id_receiver
    ORDER BY t.created_at DESC LIMIT 20
");
$tx_stmt->execute([
    'user_id' => $user_id,
    'user_id_sender' => $user_id,
    'user_id_receiver' => $user_id
]);
$transactions = $tx_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Secure P2P Pay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-container { max-width: 1200px; margin: 40px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        .balance-card { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); }
        .balance-amount { font-size: 40px; font-weight: 700; margin: 10px 0; }
        .card { background-color: var(--card-bg); padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05); margin-bottom: 30px; }
        .form-group { margin-bottom: 15px; }
        .form-control { width: 100%; padding: 10px; border: 1px solid var(--text-muted); border-radius: 6px; background-color: var(--bg-color); color: var(--text-color); }
        .transaction-table { width: 100%; border-collapse: collapse; }
        .transaction-table th, .transaction-table td { padding: 12px; text-align: left; border-bottom: 1px solid var(--text-muted); }
        .text-green { color: var(--secondary-color); font-weight: bold; }
        .text-red { color: #EF4444; font-weight: bold; }
        .user-profile { display: flex; align-items: center; gap: 15px; margin-bottom: 20px; }
        .user-profile img { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid white; }
        
        /* አዲሱ የ Scrollable ዲዛይን ስታይል */
        .scrollable-history {
            max-height: 350px; 
            overflow-y: auto; 
            border: 1px solid var(--text-muted); 
            border-radius: 8px;
            /* ለ Scrollbar ዲዛይን */
            scrollbar-width: thin;
        }
    </style>
</head>
<body>
    <header>
        <a href="index.php" class="logo">SecurePay</a>
        <div class="nav-actions">
            <button id="theme-toggle" class="btn-icon">🌙 Dark</button>
            <button id="lang-toggle" class="btn-icon">🇪🇹 አማ</button>
            <a href="logout.php" class="btn-icon" style="color: #EF4444; border-color: #EF4444;" data-en="Logout" data-am="ውጣ">Logout</a>
        </div>
    </header>

    <div class="dashboard-container">
        <div>
            <div class="balance-card">
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($fullname); ?>&background=random&color=fff" alt="User Avatar">
                    <div>
                        <p style="margin: 0; font-size: 14px; opacity: 0.9;" data-en="Welcome back," data-am="እንኳን ደህና መጡ፣">Welcome back,</p>
                        <h3 style="margin: 0;"><?php echo htmlspecialchars($fullname); ?></h3>
                    </div>
                </div>
                <p data-en="Available Balance" data-am="ያለዎት ቀሪ ሂሳብ">Available Balance</p>
                <div class="balance-amount"><?php echo number_format($balance, 2); ?> ብር</div>
                <p style="font-size: 14px; opacity: 0.8;" data-en="Fully Encrypted & Secure" data-am="በከፍተኛ ደህንነት የተጠበቀ">Fully Encrypted & Secure</p>
            </div>

            <div class="card" style="margin-top: 30px;">
                <h3 style="margin-bottom: 20px;" data-en="Quick Transfer" data-am="ፈጣን የገንዘብ ማስተላለፊያ">Quick Transfer</h3>
                <form action="send_money.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo bin2hex(random_bytes(32)); ?>">
                    <div class="form-group">
                        <label data-en="Recipient Email" data-am="የተቀባይ ኢሜይል">Recipient Email</label>
                        <input type="email" name="receiver_email" class="form-control" placeholder="receiver@example.com" required>
                    </div>
                    <div class="form-group">
                        <label data-en="Amount (ETB)" data-am="የገንዘብ መጠን (በብር)">Amount (ETB)</label>
                        <input type="number" name="amount" class="form-control" placeholder="0.00" min="1" required>
                    </div>
                    <button type="submit" class="btn-primary" style="width: 100%; padding: 12px; margin-top: 10px;" data-en="Send Money Securely" data-am="በአስተማማኝ ሁኔታ ላክ">Send Money Securely</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="margin: 0;" data-en="Recent Transactions" data-am="የቅርብ ጊዜ ዝውውሮች">Recent Transactions</h3>
                <a href="history.php" style="color: var(--primary-color); text-decoration: none; font-weight: bold;" data-en="View All" data-am="ሁሉንም እይ">View All →</a>
            </div>
            
            <div class="scrollable-history">
                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th data-en="Date" data-am="ቀን">Date</th>
                            <th data-en="Transaction Details" data-am="የዝውውር ዝርዝር">Transaction Details</th>
                            <th data-en="Amount" data-am="መጠን">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($transactions) > 0): ?>
                            <?php foreach ($transactions as $tx): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($tx['created_at'])); ?></td>
                                    <td>
                                        <?php 
                                            if ($tx['sender_id'] == $user_id) {
                                                echo "Sent to " . htmlspecialchars($tx['other_person']);
                                            } else {
                                                echo "Received from " . htmlspecialchars($tx['other_person']);
                                            }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($tx['sender_id'] == $user_id): ?>
                                            <span class="text-red">- <?php echo number_format($tx['amount'], 2); ?> ብር</span>
                                        <?php else: ?>
                                            <span class="text-green">+ <?php echo number_format($tx['amount'], 2); ?> ብር</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: var(--text-muted); padding: 20px;" data-en="No recent transactions." data-am="ምንም የቅርብ ጊዜ ዝውውር የለም።">No recent transactions found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
</body>
</html>