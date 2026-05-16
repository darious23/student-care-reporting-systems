<?php
session_start();
include "db.php";

$err = '';
$devOtpHint = '';

if ($_POST) {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '') {
        $err = "Please enter your full name.";
    }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = "Invalid email address.";
    }
    elseif (strlen($password) < 6) {
        $err = "Password must be at least 6 characters.";
    }
    else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $err = "This email is already registered. Please login instead.";
        }
        else {
            $otp = sprintf('%06d', random_int(0, 999999));
            $otpHash = password_hash($otp, PASSWORD_DEFAULT);
            $passHash = password_hash($password, PASSWORD_DEFAULT);
            $expires = date('Y-m-d H:i:s', time() + 15 * 60);

            $stmt = $conn->prepare(
                "REPLACE INTO registration_otps (email, otp_hash, name, password_hash, expires_at)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("sssss", $email, $otpHash, $name, $passHash, $expires);
            if ($stmt->execute()) {
                $_SESSION['reg_verify_email'] = $email;
                $subject = 'Student Care — your verification code';
                $msg = "Your verification code is: $otp\n\nIt expires in 15 minutes.\nIf you did not request this, ignore this message.";
                @mail($email, $subject, $msg, "From: student-care@localhost\r\nContent-Type: text/plain; charset=UTF-8");
                $_SESSION['reg_otp_dev'] = $otp;
                header("Location: verify_registration_otp.php");
                exit();
            }
            $err = "Could not start verification. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Student Care</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">

<div class="auth-card card">

    <div class="auth-brand">
        <span class="auth-icon">📋</span>
        <h1>Create Student Account</h1>
        <p>We send a one-time code to your email. Each address can only register once.</p>
    </div>

    <div class="auth-body">

        <?php if (!empty($err)): ?>
            <p class="alert alert-error"><?= htmlspecialchars($err) ?></p>
        <?php endif; ?>

        <form method="POST" class="form-stack">

            <label>Full Name</label>
            <input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">

            <label>Email</label>
            <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

            <label>Password</label>
            <input type="password" name="password" minlength="6" required>

            <button type="submit" class="btn btn-primary btn-block">
                Send verification code
            </button>

        </form>

        <p class="auth-footer">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

    </div>

</div>

</body>
</html>
