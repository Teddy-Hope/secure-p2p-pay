<?php
// includes/auth_check.php
session_start();

// ተጠቃሚው ሎጊን ካላደረገ (Session ከሌለ)
if (!isset($_SESSION['user_id'])) {
    // ወደ ሎጊን ገጽ መልሰው!
    header("Location: ../public/login.php");
    exit(); // ኮዱ መቀጠል የለበትም
}
?>