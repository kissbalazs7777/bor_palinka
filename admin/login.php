<?php
require_once 'config.php';

if ($_POST) {
    if ($_POST['username'] === $admin_username && 
        password_verify($_POST['password'], $admin_password_hash)) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: dashboard.php');
        exit;
    } else {
        $error = "Hibás felhasználónév vagy jelszó!";
    }
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <title>Admin Belépés</title>
    <style>body{font-family:Arial;padding:50px;background:#f0f0f0;text-align:center}</style>
</head>
<body>
    <h2>Admin Belépés</h2>
    <?php if(isset($error)) echo "<p style='color:red'>$error</p>"; ?>
    <form method="post">
        Felhasználónév: <br><input type="text" name="username" value="admin" required><br><br>
        Jelszó: <br><input type="password" name="password" value="admin123" required><br><br>
        <button type="submit">Belépés</button>
    </form>
</body>
</html>