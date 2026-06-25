<?php
require_once '../includes/config.php';

if (isAdminLoggedIn()) redirect('../admin/index.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['adminId']   = $admin['adminId'];
        $_SESSION['adminName'] = $admin['username'];
        $_SESSION['adminRole'] = $admin['role'];

        $conn->query("UPDATE admins SET lastLogin=NOW() WHERE adminId={$admin['adminId']}");
        redirect('../admin/index.php');
    } else {
        $error = 'Incorrect username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Kasi Connect</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;background:var(--secondary)">

    <div style="background:#fff;border-radius:var(--radius-lg);padding:36px;width:100%;max-width:400px;box-shadow:var(--shadow-lg)">
        <div style="text-align:center;margin-bottom:28px">
            <div style="font-size:2.5rem;margin-bottom:8px">🏪</div>
            <h2 style="color:var(--primary)">Kasi Connect</h2>
            <p style="color:var(--muted);font-size:.875rem">Admin Panel</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" class="validate">
            <div class="form-group">
                <label>Username or Email *</label>
                <input type="text" name="username" class="form-control" required
                       placeholder="admin username" data-label="Username">
            </div>
            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" class="form-control" required
                       placeholder="Admin password" data-label="Password">
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">Login to Admin</button>
        </form>

        <p style="text-align:center;margin-top:20px;font-size:.82rem">
            <a href="../index.php" style="color:var(--muted)">← Back to Main Site</a>
        </p>
        <p style="text-align:center;font-size:.75rem;color:var(--muted);margin-top:10px">
            Default login: <strong>superadmin</strong> / <strong>password</strong>
        </p>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>