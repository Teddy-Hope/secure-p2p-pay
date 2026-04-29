<?php
// config/db_connect.php

// የዳታቤዝ መረጃዎች (ከላይ በፈጠርነው መሰረት)
$host = 'localhost';
$db   = 'secure_p2p_db';
$user = 'p2p_admin';
$pass = 'SecurePass123!';
$charset = 'utf8mb4'; // የ Unicode ጥቃቶችን ለመከላከል

// Data Source Name (DSN)
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// የደህንነት ማረጋገጫዎች (Security Options)
$options = [
    // 1. ስህተቶች ሲፈጠሩ ለተጠቃሚው ከማሳየት ይልቅ (ይህ መረጃ ለአጥቂዎች ይጠቅማል) በጀርባ Exception እንዲፈጥር ማድረግ
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    
    // 2. መረጃን በ Array መልክ ብቻ ማምጣት
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    
    // 3. SQL Injectionን ለመከላከል "Emulated Prepares" ማጥፋት (True Prepared Statements መጠቀም)
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // ከዳታቤዝ ጋር መገናኘት
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // ማሳሰቢያ፡ በፕሮፌሽናል ሲስተም ላይ ትክክለኛው ስህተት (Error) ለተጠቃሚ አይታይም!
    // ስህተቱን በ log ፋይል ውስጥ መመዝገብ እና ለተጠቃሚው አጠቃላይ መልዕክት ብቻ ማሳየት አለብን።
    error_log($e->getMessage()); // ስህተቱን ለኛ መዝግብልን
    exit('System Error: Database connection failed. Please try again later.');
}
?>