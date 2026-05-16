<?php
session_start();
include "db.php";

$email = $_SESSION['reg_verify_email'] ?? '';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: registration.php');
    exit();
}

$err = '';
$devOtp = $_SESSION['reg_otp_dev'] ?? '';

if ($_POST) {
    $code = preg_replace('/\D/', '', $_POST['otp'] ?? '');
    $q = $conn->prepare('SELECT otp_hash, name, password_hash, expires_at FROM registration_otps WHERE email = ?');
    $q->bind_param('s', $email);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();

    if (!$row) {
        $err = 'Verification expired or not found. Register again.';
    }
    elseif (strtotime($row['expires_at']) < time()) {
        $d = $conn->prepare('DELETE FROM registration_otps WHERE email = ?');
        $d->bind_param('s', $email);
        $d->execute();
        $err = 'Code expired. Please register again.';
        unset($_SESSION['reg_verify_email'], $_SESSION['reg_otp_dev']);
    }
    elseif (strlen($code) !== 6 || !password_verify($code, $row['otp_hash'])) {
        $err = 'Invalid code. Try again.';
    }
    else {
        $dup = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $dup->bind_param('s', $email);
        $dup->execute();
        if ($dup->get_result()->num_rows > 0) {
            $err = 'That email is already registered.';
        }
        else {
            $role = 'student';
            $ins = $conn->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
            $ins->bind_param('ssss', $row['name'], $email, $row['password_hash'], $role);
            if ($ins->execute()) {
                $del = $conn->prepare('DELETE FROM registration_otps WHERE email = ?');
                $del->bind_param('s', $email);
                $del->execute();
                unset($_SESSION['reg_verify_email'], $_SESSION['reg_otp_dev']);
                header('Location: login.php?msg=Account verified! Please sign in.');
                exit();
            }
            $err = 'Registration failed at the last step.';
        }
    }
}

$masked = preg_replace('/(^.).*(@.*$)/', '$1***$2', $email);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify email - Student Care</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
<div class="auth-card card">
    <div class="auth-brand">
        <span class="auth-icon">✉️</span>
        <h1>Check your email</h1>
        <p>Enter the 6-digit code we sent to <strong><?= htmlspecialchars($masked) ?></strong>.</p>
    </div>
    <div class="auth-body">
        <?php if ($devOtp !== ''): ?>
            <p class="alert alert-success" style="font-size:0.9rem;">
                <strong>Local dev:</strong> if mail is not configured, your code is <code><?= htmlspecialchars($devOtp) ?></code>
            </p>
        <?php endif; ?>
        <?php if ($err): ?>
            <p class="alert alert-error"><?= htmlspecialchars($err) ?></p>
        <?php endif; ?>
        <form method="POST" class="form-stack">
            <label>Verification code</label>
            <input type="text" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="000000" autocomplete="one-time-code">
            <button type="submit" class="btn btn-primary btn-block">Verify and create account</button>
        </form>
        <p class="auth-footer"><a href="registration.php">Start over</a> · <a href="login.php">Login</a></p>
    </div>
</div>
</body>
</html>
