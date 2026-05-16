<?php
session_start();
include "db.php";

if ($_POST) {
    $email = trim($_POST['email']);
    $pass = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();
    $u = $res->fetch_assoc();

    if ($u && password_verify($pass, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = $u;
        $dest = in_array($u['role'], ['admin', 'guidance'], true) ? 'admin_dash.php' : 'student_dash.php';
        header("Location: " . $dest);
        exit();
    }
    $error = "Invalid email or password.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Login - Student Care</title>
</head>
<body class="auth-page">
    <div class="auth-card card">
        <div class="auth-brand">
            <span class="auth-icon">🛡️</span>
            <h1>Student Care Portal</h1>
            <p>Your voice matters. Report concerns safely and confidentially.</p>
        </div>
        <div class="auth-body">
            <h2>Sign In</h2>
            <?php if (!empty($_GET['msg'])): ?>
                <p class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></p>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <p class="alert alert-error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <form method="POST" class="form-stack">
                <label>Email</label>
                <input type="email" name="email" placeholder="" required>
                <label>Password</label>
                <input type="password" name="password" placeholder="" required>
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>
            <p class="auth-footer">
                No account? <a href="registration.php">Create a student account</a>
            </p>
        </div>
    </div>
</body>
</html>
