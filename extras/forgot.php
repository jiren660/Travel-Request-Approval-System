<?php
require_once "../classes/database.php";
require_once "../phpmailer/src/PHPMailer.php";
require_once "../phpmailer/src/SMTP.php";
require_once "../phpmailer/src/Exception.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);

    if (!$email) {
        $error = "Please enter your email.";
    } else {
        try {
            $db = new Database();
            $conn = $db->connect();

            // Check user
            $stmt = $conn->prepare("SELECT id, email FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $error = "Email not found.";
            } else {
                // Generate token
                $token = bin2hex(random_bytes(32));
                $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

                // Save token
                $stmt = $conn->prepare("
                    INSERT INTO password_resets (user_id, token, expires_at)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$user["id"], $token, $expires]);

                // Send email
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = "smtp.gmail.com";
                $mail->SMTPAuth = true;
                $mail->Username = 'travelrequest.noreply@gmail.com'; // your Gmail
                $mail->Password = 'lwulpqozujbkrmtm'; // your App Password
                $mail->SMTPSecure = "tls";
                $mail->Port = 587;

                $mail->setFrom("YOUR_EMAIL@gmail.com", "Travel Request System");
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = "Password Reset Request";

                $resetLink = "http://localhost/normaltravel/travel/extras/reset_password.php?token=$token";

                $mail->Body = "
                    <p>You requested a password reset.</p>
                    <p><a href='$resetLink'>Click here to reset your password</a></p>
                    <p>This link expires in 1 hour.</p>
                ";

                $mail->send();
                $message = "Password reset link sent to your email.";
            }
        } catch (Exception $e) {
            $error = "Mailer Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Forgot Password</title>
    <style>
        body {
            font-family: Poppins, sans-serif;
            background: #650909;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .box {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            width: 320px;
        }

        h2 {
            text-align: center;
            color: #5b0a0a;
        }

        input {
            width: 100%;
            padding: 10px;
            border-radius: 20px;
            border: none;
            background: #e4e4e4;
        }

        button {
            width: 100%;
            padding: 10px;
            background: #5b0a0a;
            color: #fff;
            border: none;
            border-radius: 20px;
            margin-top: 15px;
        }

        .msg {
            color: green;
            font-size: 13px;
        }

        .err {
            color: red;
            font-size: 13px;
        }
    </style>
</head>

<body>

    <div class="box">
        <h2>Forgot Password</h2>
        <?php if ($message): ?><div class="msg"><?= $message ?></div><?php endif; ?>
        <?php if ($error): ?><div class="err"><?= $error ?></div><?php endif; ?>

        <form method="POST">
            <input type="email" name="email" placeholder="Enter your email" required>
            <button type="submit">Send Reset Link</button>
        </form>
    </div>

</body>

</html>