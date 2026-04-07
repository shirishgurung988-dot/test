<!DOCTYPE html>
<html>
<body>
    <h2>Simulate: Enter New Password</h2>
    <form action="../PasswordSuccess/process_password_reset.php" method="POST">
        <label>Email:</label><br>
        <input type="email" name="email" value="test@example.com" readonly><br><br>
        
        <label>OTP/Token:</label><br>
        <input type="text" name="reset_token" value="123456" readonly><br><br>
        
        <label>New Password:</label><br>
        <input type="password" name="new_password" placeholder="Enter new password" required><br><br>
        
        <button type="submit">Submit New Password</button>
    </form>
</body>
</html>