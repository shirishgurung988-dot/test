<?php
session_start();

// Database configuration (Replace with your actual DB connection file)
// require_once 'db_connection.php'; 
$host = 'localhost';
$dbname = 'inventra_db';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Ensure it's a POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Get the submitted data (from your 'Enter New Password' form)
    $email = $_POST['email'];
    $new_password = $_POST['new_password'];
    $submitted_token = $_POST['reset_token']; // Or OTP
    
    try {
        // Start a Database Transaction to ensure all or nothing executes
        $pdo->beginTransaction();

        // 2. Verify the Token/OTP is still valid and matches the email
        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND token = ? LIMIT 1");
        $stmt->execute([$email, $submitted_token]);
        $reset_record = $stmt->fetch();

        if (!$reset_record) {
            throw new Exception("Invalid or expired token. Please request a new password reset.");
        }

        // 3. Hash the new password securely
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // 4. Update the user's password in the database
        $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $updateStmt->execute([$hashed_password, $email]);

        // AC Met: OTP entry is deleted / Ensure no reuse of OTP or token is possible
        // 5. Delete the token so it CANNOT be used again
        $deleteTokenStmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
        $deleteTokenStmt->execute([$email]);

        // AC Met: Log password reset activity (for audit/security)
        // 6. Insert an audit log entry
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $logStmt = $pdo->prepare("INSERT INTO security_logs (user_email, action, ip_address, created_at) VALUES (?, 'PASSWORD_RESET_SUCCESS', ?, NOW())");
        $logStmt->execute([$email, $ip_address]);

        // Commit the transaction since everything succeeded
        $pdo->commit();

        // AC Met (Optional): Send confirmation email
        // 7. Send the notification email
        $subject = "Inventra: Your Password Was Changed";
        $message = "Hello,\n\nYour password has been successfully updated. If you did not make this change, please contact the system administrator immediately.";
        $headers = "From: no-reply@inventra.com\r\n";
        
        // Use PHP's mail function (Requires a configured mail server in php.ini like XAMPP Sendmail)
        @mail($email, $subject, $message, $headers);

        // 8. Invalidate any active sessions (Force them to log in fresh)
        session_unset();
        session_destroy();

        // 9. Redirect to the beautiful Success Page you built
        header("Location: PasswordSuccess.php");
        exit();

    } catch (Exception $e) {
        // If anything fails, rollback the database changes
        $pdo->rollBack();
        
        // Log the failure attempt for security
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $failLogStmt = $pdo->prepare("INSERT INTO security_logs (user_email, action, ip_address, created_at) VALUES (?, 'PASSWORD_RESET_FAILED', ?, NOW())");
        $failLogStmt->execute([$email, $ip_address]);

        // Redirect back with an error message
        header("Location: set_new_password.php?error=" . urlencode($e->getMessage()));
        exit();
    }
} else {
    // If someone tries to access this file directly via URL
    header("Location: ../login/login.php");
    exit();
}
?>