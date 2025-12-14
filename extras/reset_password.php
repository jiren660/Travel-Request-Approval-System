<?php
require_once "../classes/database.php";

$error = "";
$message = "";
$token = $_GET["token"] ?? "";

if (!$token) {
    die("Invalid token.");
}

$db = new Database();
$conn = $db->connect();

// Verify token
$stmt = $conn->prepare("
    SELECT pr.user_id
    FROM password_resets pr
    WHERE pr.token = ? AND pr.expires_at > NOW()
    LIMIT 1
");
$stmt->execute([$token]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Token expired or invalid.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $password = $_POST["password"];
    $confirm = $_POST["confirm"];

    if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Update password
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $data["user_id"]]);

        // Delete token
        $stmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
        $stmt->execute([$token]);

        $message = "Password updated successfully.";
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Reset Password</title>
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
            margin-bottom: 10px;
        }

        button {
            width: 100%;
            padding: 10px;
            background: #5b0a0a;
            color: #fff;
            border: none;
            border-radius: 20px;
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
        <h2>Reset Password</h2>

        <?php if ($message): ?>
            <div class="msg"><?= $message ?></div>
            <a href="../main/login.php">Back to Login</a>
        <?php else: ?>
            <?php if ($error): ?><div class="err"><?= $error ?></div><?php endif; ?>

            <form method="POST">
                <input type="password" name="password" placeholder="New password" required>
                <input type="password" name="confirm" placeholder="Confirm password" required>
                <button type="submit">Reset Password</button>
            </form>
        <?php endif; ?>
    </div>

</body>

</html>