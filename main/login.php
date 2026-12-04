<?php
session_start();
require_once "../classes/database.php";

$error = "";
$isDemoMode = Database::isDemoMode();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isDemoMode && isset($_POST['demo_role'])) {
    $demoRole = $_POST['demo_role'] === 'admin' ? 'admin' : 'user';
    try {
        $db = new Database();
        $conn = $db->connect();
        $stmt = $conn->prepare("
            SELECT u.*, r.name AS role_name, d.name AS department_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN departments d ON u.department_id = d.id
            WHERE LOWER(r.name) = :role
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $stmt->execute([':role' => $demoRole]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_role'] = $user['role_name'];
            $_SESSION['department_name'] = $user['department_name'];

            header('Location: ' . ($demoRole === 'admin' ? '../admin/admin.php' : '../user/home.php'));
            exit;
        }
    } catch (PDOException $e) {
        $error = "Demo login error: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['demo_role'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!$email || !$password) {
        $error = "Please fill all required fields.";
    } else {
        try {
            $db = new Database();
            $conn = $db->connect();

            // Get user with role and department info
            $stmt = $conn->prepare("
                SELECT u.*, r.name AS role_name, d.name AS department_name
                FROM users u
                JOIN roles r ON u.role_id = r.id
                LEFT JOIN departments d ON u.department_id = d.id
                WHERE u.email = :email
                LIMIT 1
            ");
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_role'] = $user['role_name'];
                $_SESSION['department_name'] = $user['department_name'];

                // Redirect based on role
                if (strtolower($user['role_name']) === 'admin') {
                    header("Location: ../admin/admin.php");
                } else {
                    header("Location: ../user/home.php");
                }
                exit;
            } else {
                $error = "Incorrect email or password.";
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Travel Request Approval System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
        }

        body {
            background-color: #650909;
            display: flex;
            align-items: center;
            height: 100vh;
        }

        .logo {
            margin-left: 100px;
        }

        .logo img {
            width: 300px;
            height: auto;
        }

        .login-container {
            background-color: #ffffff;
            border-radius: 20px;
            padding: 40px;
            width: 340px;
            text-align: center;
            margin: 0 99px;
            position: relative;
        }

        .login-container img {
            width: 90px;
            margin-bottom: 15px;
        }

        .login-container h2 {
            color: #5b0a0a;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 25px;
        }

        .error-message {
            color: red;
            font-size: 13px;
            margin-bottom: 10px;
            animation: shake 0.3s ease;
            display: <?php echo $error ? 'block' : 'none'; ?>;
        }

        @keyframes shake {
            0% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-4px);
            }

            50% {
                transform: translateX(4px);
            }

            75% {
                transform: translateX(-4px);
            }

            100% {
                transform: translateX(0);
            }
        }

        .form-group {
            text-align: left;
            margin-bottom: 18px;
        }

        label {
            color: #5b0a0a;
            font-weight: 500;
            display: block;
            margin-bottom: 5px;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 10px 15px;
            border: none;
            outline: none;
            border-radius: 25px;
            background-color: #e4e4e4;
            font-size: 14px;
        }

        .btn-login {
            width: 100%;
            padding: 12px 0;
            background-color: #5b0a0a;
            color: #fff;
            border: none;
            border-radius: 25px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 5px;
            transition: 0.3s;
        }

        .btn-login:hover {
            background-color: #7a1111;
        }

        .forgot {
            text-align: right;
            margin-top: 10px;
        }

        .forgot a {
            color: #5b0a0a;
            font-size: 12px;
            text-decoration: none;
            transition: 0.3s;
        }

        .create-account {
            text-align: left;
            margin-top: 10px;
        }

        .create-account a {
            color: #5b0a0a;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
        }

        .forgot a:hover,
        .create-account a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            body {
                flex-direction: column;
                justify-content: center;
            }

            .logo {
                margin: 0;
            }

            .logo img {
                width: 200px;
            }

            .login-container {
                margin-top: 20px;
            }
        }
    </style>
</head>

<body>

    <div class="logo">
        <img src="../assets/logo.png" alt="Travel Request Approval System Logo">
    </div>

    <div class="login-container">
        <img src="../assets/wmsulogo.png" alt="WMSU Logo">
        <h2>LOGIN</h2>

        <div id="error" class="error-message">
            <?php echo htmlspecialchars($error, ENT_QUOTES); ?>
        </div>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES); ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required>
            </div>

            <!-- <div class="forgot">
                <a href="../extras/forgot.php">Forgot Password?</a>
            </div> -->

            <button type="submit" class="btn-login">Login</button>

            <div class="create-account">
                <a href="register.php">Create an Account</a>
            </div>
        </form>

        <?php if ($isDemoMode): ?>
            <form method="POST" style="margin-top: 18px; padding-top: 14px; border-top: 1px dashed #d1d5db;">
                <div style="font-size: 12px; color: #6b7280; margin-bottom: 10px; text-align: center;">
                    <strong>UI/UX Demo Mode</strong> (no external DB)
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="submit" name="demo_role" value="admin" style="flex: 1; padding: 9px 10px; border: 1px solid #800000; border-radius: 6px; background: #fff5f5; color: #800000; font-weight: 600; font-size: 12px; cursor: pointer;">
                        Demo Admin
                    </button>
                    <button type="submit" name="demo_role" value="user" style="flex: 1; padding: 9px 10px; border: 1px solid #374151; border-radius: 6px; background: #f9fafb; color: #111827; font-weight: 600; font-size: 12px; cursor: pointer;">
                        Demo Employee
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script>
        <?php if ($error): ?>
            document.getElementById('password').focus();
        <?php endif; ?>
    </script>

</body>

</html>