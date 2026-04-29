<?php
// includes/security_utils.php

// 1. XSS (Cross-Site Scripting) መከላከያ
// ተጠቃሚዎች የሚያስገቡትን መረጃ አጽድቶ (Sanitize አድርጎ) የሚያወጣ ፈንክሽን
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// 2. CSRF (Cross-Site Request Forgery) Token መፍጠሪያ
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// 3. CSRF Token ትክክለኛ መሆኑን ማረጋገጫ
function verify_csrf_token($token) {
    if (isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
        return true;
    }
    return false;
}
?>