<?php
require_once "../extras/layout2.php";
require_once "../classes/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../main/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();

/* =======================
   CHECK IF ADMIN
======================= */
$stmt = $conn->prepare("
    SELECT r.name 
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    WHERE u.id = :id
");
$stmt->execute([":id" => $_SESSION['user_id']]);
$role = $stmt->fetchColumn();

if ($role !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

/* =======================
   ADMIN ROLE ID
======================= */
$adminRoleId = $conn->query("SELECT id FROM roles WHERE name='admin'")->fetchColumn();

$error = $success = "";

/* =======================
   EDIT MODE
======================= */
$editAdmin = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("
        SELECT id, first_name, last_name, email, username
        FROM users WHERE id = :id AND role_id = :role
    ");
    $stmt->execute([
        ":id" => $_GET['edit'],
        ":role" => $adminRoleId
    ]);
    $editAdmin = $stmt->fetch(PDO::FETCH_ASSOC);
}

/* =======================
   ADD / UPDATE ADMIN
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);

    if (!$first || !$last || !$email || !$username) {
        $error = "All fields are required.";
    } else {
        // UPDATE
        if (isset($_POST['admin_id'])) {
            $stmt = $conn->prepare("
                UPDATE users 
                SET first_name=:fn, last_name=:ln, email=:em, username=:un
                WHERE id=:id AND role_id=:role
            ");
            $stmt->execute([
                ":fn" => $first,
                ":ln" => $last,
                ":em" => $email,
                ":un" => $username,
                ":id" => $_POST['admin_id'],
                ":role" => $adminRoleId
            ]);
            $success = "Admin updated successfully.";

            // Redirect to clear ?edit
            header("Location: manage_admin.php");
            exit;
        }
        // ADD
        else {
            $password = $_POST['password'] ?? '';
            if (!$password) {
                $error = "Password is required.";
            } else {
                try {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $conn->prepare("
                        INSERT INTO users (first_name,last_name,email,username,password,role_id)
                        VALUES (:fn,:ln,:em,:un,:pw,:role)
                    ");
                    $stmt->execute([
                        ":fn"=>$first, ":ln"=>$last, ":em"=>$email,
                        ":un"=>$username, ":pw"=>$hash,
                        ":role"=>$adminRoleId
                    ]);
                    $success = "New admin added successfully.";
                } catch (PDOException $e) {
                    $error = "Email or username already exists.";
                }
            }
        }
    }
}

/* =======================
   DELETE ADMIN
======================= */
if (isset($_GET['delete']) && $_GET['delete'] != $_SESSION['user_id']) {
    $stmt = $conn->prepare("
        DELETE FROM users WHERE id=:id AND role_id=:role
    ");
    $stmt->execute([
        ":id" => $_GET['delete'],
        ":role" => $adminRoleId
    ]);
    header("Location: manage_admin.php");
    exit;
}

/* =======================
   FETCH ADMINS
======================= */
$stmt = $conn->prepare("
    SELECT id, first_name, last_name, email, username
    FROM users WHERE role_id = :role
");
$stmt->execute([":role"=>$adminRoleId]);
$admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

ob_start();
?>

<style>
.container{max-width:900px;margin:20px auto;background:#fff;padding: 0 10px;border-radius:1rem;box-shadow:0 4px 20px rgba(0,0,0,.1);font-family:Poppins}
.admin-grid{display:grid;grid-template-columns:1.3fr .7fr;gap:2rem}
.card{border:1px solid #e5e7eb;border-radius:1rem;padding:1.5rem}
..admin-list {
    max-height: 400px; /* Adjust as needed */
    overflow-y: auto;
    overflow-x: hidden;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
}

.admin-list table {
    width: 100%;
    border-collapse: collapse;
}

.admin-list th, .admin-list td {
    padding: 12px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
}

.admin-list th {
    background: #f1f5f9;
    position: sticky;
    top: 0;
    z-index: 10;
}

table{width:100%;border-collapse:collapse}
th,td{padding:12px;border-bottom:1px solid #e5e7eb}
th{background:#f1f5f9;position:sticky;top:0}
.actions a{margin-right:8px;text-decoration:none;font-weight:600}
.edit{color:#2563eb}
.delete{color:#dc2626}
input{width:100%;padding:10px;border-radius:.5rem;border:1px solid #cbd5e1;margin-bottom:1rem}
.btn{background:#800000;color:#fff;border:none;padding:.6rem 1.4rem;border-radius:.5rem;cursor:pointer}
.cancel-btn{background:#475569;color:#fff;padding:.5rem 1rem;border-radius:.5rem;text-decoration:none}
.alert{margin-bottom:1rem;padding:.8rem;border-radius:.5rem}
.error{background:#fee2e2;color:#7f1d1d}
.success{background:#dcfce7;color:#14532d}
</style>

<div class="container">
<h2 style="margin-top:20px; display:flex; align-items:center; justify-content:center; position:relative;">
    <a href="admin.php" style="position:absolute; left:0; margin-left:20px; font-size:0.85rem; color:#475569; text-decoration:none;"> < Back</a>
    Manage Admins
</h2>


    <?php if ($error): ?><div class="alert error"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert success"><?= $success ?></div><?php endif; ?>

    <div class="admin-grid">

        <!-- LEFT -->
        <div class="card">
            <h3>Admin List</h3>
            <div class="admin-list">
                <table>
                    <tr><th>Name</th><th>Username</th><th>Actions</th></tr>
                    <?php foreach($admins as $a): ?>
                    <tr>
                        <td><?= $a['first_name']." ".$a['last_name'] ?></td>
                        <td><?= $a['username'] ?></td>
                        <td class="actions">
                            <a class="edit" href="?edit=<?= $a['id'] ?>">Edit</a>
                            <?php if ($a['id'] != $_SESSION['user_id']): ?>
                            <a class="delete" href="?delete=<?= $a['id'] ?>" onclick="return confirm('Are you sure you want to delete this admin?')">Delete</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>

        <!-- RIGHT -->
        <div class="card">
            <h3><?= $editAdmin ? 'Edit Admin' : 'Add New Admin' ?></h3>

            <form method="POST">
                <?php if ($editAdmin): ?>
                <input type="hidden" name="admin_id" value="<?= $editAdmin['id'] ?>">
                <?php endif; ?>

                <input name="first_name" placeholder="First Name" required value="<?= $editAdmin['first_name'] ?? '' ?>">
                <input name="last_name" placeholder="Last Name" required value="<?= $editAdmin['last_name'] ?? '' ?>">
                <input name="email" placeholder="Email" required value="<?= $editAdmin['email'] ?? '' ?>">
                <input name="username" placeholder="Username" required value="<?= $editAdmin['username'] ?? '' ?>">

                <?php if (!$editAdmin): ?>
                <input type="password" name="password" placeholder="Password" required>
                <?php endif; ?>

                <div style="display:flex; justify-content:<?= $editAdmin ? 'flex-start' : 'center' ?>; align-items:center; gap:10px; margin-top:10px;">
                    <button class="btn"><?= $editAdmin ? 'Update Admin' : 'Add Admin' ?></button>
                    <?php if ($editAdmin): ?>
                    <a href="manage_admin.php" class="cancel-btn">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

    </div>
</div>

<?php
$content = ob_get_clean();
renderLayout("Manage Admins", $content);
?>
