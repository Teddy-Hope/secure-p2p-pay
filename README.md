🛡️ Secure P2P Payment System (Defense-in-Depth)

An enterprise-grade, highly secure Peer-to-Peer (P2P) financial transfer application built with a Security-First mindset. This project demonstrates the integration of NIST 800-53 standards and OWASP Top 10 mitigations within a robust S-SDLC (Secure Software Development Life Cycle) framework.
📌 Project Overview

In an era of increasing financial cyber-threats, "simple" code is no longer enough. This system was engineered to handle sensitive financial transactions by implementing multiple layers of defense. It allows users to register, manage a digital balance, and transfer funds securely using only an email address, all while protected by advanced cryptographic and logical safeguards.
🚀 Key Security Features (The "Defense-in-Depth" Stack)
1. Advanced Authentication & Identity Protection

    MFA (Multi-Factor Authentication): Implements a 6-digit Time-Based OTP (One-Time Password) required after every login. Even if a password is stolen, the account remains safe.

    Account Lockout (Brute-Force Protection): Automatically locks accounts for 15 minutes after 3 failed login attempts to thwart automated password-guessing scripts.

    Cryptographic Hashing: Utilizes the Bcrypt algorithm for password storage. Each password is salted and hashed, making it computationally impossible to reverse-engineer even if the database is leaked.

    Secure Password Reset: Uses cryptographically secure 64-character tokens with a 1-hour expiration window for safe account recovery.

2. Transaction Integrity & Logic Security

    ACID Database Transactions: All transfers are wrapped in Atomic transactions. If a system failure occurs mid-transfer, the system performs a Rollback, ensuring money is never lost or "stuck" in limbo.

    Pessimistic Row Locking (FOR UPDATE): Prevents Race Conditions and "Double Spend" attacks. The database locks the user's balance row during a transaction so no two transfers can happen at the exact same millisecond.

    Strict Input Validation: Backend checks ensure transaction amounts are positive floats, preventing attackers from using negative numbers to "steal" money from receivers.

3. Web & Network Hardening

    HTTPS/TLS Encryption: Forced encryption for all data in transit, protecting against Man-in-the-Middle (MitM) attacks.

    CSRF Protection: Every state-changing request (Send Money, Register) is protected by a unique, session-bound token to prevent Cross-Site Request Forgery.

    SQL Injection Prevention: 100% reliance on PDO Prepared Statements. No user input is ever directly concatenated into a SQL query.

    XSS Mitigation: All output is escaped using htmlspecialchars to neutralize malicious JavaScript injection.

🛠️ Technology Stack

    Backend: PHP 8.x (Core)

    Database: MySQL / MariaDB (InnoDB Engine for ACID support)

    Frontend: HTML5, CSS3 (Modern UI with Dark/Light mode), JavaScript

    Server: Apache Web Server with SSL/TLS configuration

    Standards: NIST SP 800-53, OWASP Top 10 (2021)

📂 Project Structure
Plaintext

secure-p2p-pay/
├── assets/             # CSS, JS, and Images
├── config/             # Database connection (Hardened)
├── includes/           # Security utilities and Auth gatekeepers
├── public/             # All accessible web pages (Login, Dashboard, OTP)
└── README.md           # This documentation

⚙️ Installation & Setup

    Clone the project to your local Apache directory:
    Bash

sudo cp -r secure-p2p-pay /var/www/html/

Import the Database:
Open MySQL and run the provided SQL schema to create the users and transactions tables.

Configure Permissions:
Ensure the web server has the correct ownership:
Bash

    sudo chown -R www-data:www-data /var/www/html/secure-p2p-pay

    Enable HTTPS:
    Ensure your Apache SSL module is active and browse to:
    https://localhost/secure-p2p-pay/public/index.php

🧪 Testing the Security

To verify the security of this system, you can attempt the following:

    Brute-Force: Try entering a wrong password 4 times. You will be blocked for 15 minutes.

    SQLi: Try entering ' OR 1=1 -- in the login field. The system will treat it as a literal string.

    XSS: Try registering with a name containing <script>. It will be rendered as harmless text.