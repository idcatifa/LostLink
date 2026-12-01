
<?php
session_start();

require_once "../config/database.php";

// Only admins can access this page
if (!isset($_SESSION["user_id"])) {
    header("Location: ../student/login.php");
    exit();
}

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../student/dashboard.php");
    exit();
}

$adminId = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

// Change user role
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";

    } else {
        $targetId = filter_input(INPUT_POST, "user_id", FILTER_VALIDATE_INT);
        $newRole = $_POST["new_role"] ?? "";

        if (!$targetId || !in_array($newRole, ["student", "admin"], true)) {
            $message = "Invalid user or role.";
            $messageType = "error";

        } elseif ($targetId === $adminId) {
            $message = "You cannot change your own admin role.";
            $messageType = "error";

        } else {
            $check = $conn->prepare(
                "SELECT user_id, role FROM users WHERE user_id = ?"
            );
            $check->bind_param("i", $targetId);
            $check->execute();
            $target = $check->get_result()->fetch_assoc();
            $check->close();

            if (!$target) {
                $message = "User not found.";
                $messageType = "error";

            } elseif ($target["role"] === "admin" && $newRole === "student") {

                $result = $conn->query(
                    "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'"
                );
                $adminCount = (int) $result->fetch_assoc()["total"];

                if ($adminCount <= 1) {
                    $message = "You cannot remove the last administrator.";
                    $messageType = "error";
                } else {
                    $update = $conn->prepare(
                        "UPDATE users SET role = ? WHERE user_id = ?"
                    );
                    $update->bind_param("si", $newRole, $targetId);
                    $update->execute();
                    $update->close();

                    $message = "User role updated successfully.";
                }

            } else {
                $update = $conn->prepare(
                    "UPDATE users SET role = ? WHERE user_id = ?"
                );
                $update->bind_param("si", $newRole, $targetId);
                $update->execute();
                $update->close();

                $message = "User role updated successfully.";
            }
        }
    }
}

// Search users
$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $like = "%" . $search . "%";

    $stmt = $conn->prepare(
        "SELECT user_id, full_name, email, role, created_at
         FROM users
         WHERE full_name LIKE ? OR email LIKE ?
         ORDER BY created_at DESC"
    );

    $stmt->bind_param("ss", $like, $like);
} else {
    $stmt = $conn->prepare(
        "SELECT user_id, full_name, email, role, created_at
         FROM users
         ORDER BY created_at DESC"
    );
}

$stmt->execute();
$users = $stmt->get_result();

$totalResult = $conn->query("SELECT COUNT(*) AS total FROM users");
$totalUsers = (int) $totalResult->fetch_assoc()["total"];

$studentResult = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'student'"
);
$totalStudents = (int) $studentResult->fetch_assoc()["total"];

$adminResult = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'"
);
$totalAdmins = (int) $adminResult->fetch_assoc()["total"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Management | LostLink Admin</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
:root {
    --green: #174D38;
    --green-dark: #103A2B;
    --cream: #F7F5EF;
    --gold: #C6A45C;
    --text: #24352D;
    --muted: #829087;
    --white: #FFFFFF;
    --border: #E8EAE5;
    --red: #B94C4C;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--text);
}

.layout {
    min-height: 100vh;
    display: flex;
}

.sidebar {
    width: 250px;
    background: var(--green-dark);
    color: white;
    padding: 30px 20px;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
}

.brand {
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    font-weight: 700;
    margin-bottom: 8px;
}

.brand span {
    color: var(--gold);
}

.sidebar-subtitle {
    font-size: 11px;
    color: #B8C9BE;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 45px;
}

.nav-label {
    font-size: 10px;
    letter-spacing: 1.8px;
    color: #91A99A;
    margin: 0 0 14px 12px;
}

.nav-link {
    display: block;
    text-decoration: none;
    color: #D3DFD7;
    padding: 13px 14px;
    border-radius: 9px;
    margin-bottom: 7px;
    font-size: 13px;
    transition: .2s;
}

.nav-link:hover,
.nav-link.active {
    background: #286047;
    color: white;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 25px;
    border-top: 1px solid #365746;
}

.main {
    flex: 1;
    min-width: 0;
    padding: 35px 42px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 35px;
}

.breadcrumb {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 8px;
}

h1 {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    color: var(--green-dark);
}

.admin-label {
    background: #E9EFEA;
    color: var(--green);
    border-radius: 30px;
    padding: 10px 16px;
    font-size: 12px;
    font-weight: 700;
}

.intro {
    color: var(--muted);
    font-size: 13px;
    margin-top: 8px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 28px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 23px;
    box-shadow: 0 5px 20px rgba(30, 55, 40, .035);
}

.stat-title {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 12px;
}

.stat-number {
    color: var(--green-dark);
    font-size: 29px;
    font-weight: 700;
}

.stat-note {
    color: var(--muted);
    font-size: 11px;
    margin-top: 5px;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(30, 55, 40, .035);
}

.panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 22px;
}

.panel-heading h2 {
    font-family: 'Playfair Display', serif;
    color: var(--green-dark);
    font-size: 21px;
}

.panel-heading p {
    font-size: 12px;
    color: var(--muted);
    margin-top: 5px;
}

.search-form {
    display: flex;
    gap: 9px;
    max-width: 380px;
    width: 100%;
}

.search-form input {
    flex: 1;
    min-width: 0;
    padding: 11px 13px;
    border: 1px solid var(--border);
    border-radius: 8px;
    outline: none;
    font-family: inherit;
    font-size: 12px;
}

.search-form input:focus {
    border-color: var(--green);
}

.search-btn {
    border: none;
    background: var(--green);
    color: white;
    padding: 0 17px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 720px;
}

th {
    background: #F7F8F5;
    color: #78867D;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    text-align: left;
    padding: 15px 13px;
}

td {
    padding: 17px 13px;
    border-bottom: 1px solid #EEF0EC;
    font-size: 12px;
    vertical-align: middle;
}

tr:last-child td {
    border-bottom: none;
}

.user-name {
    font-weight: 700;
    color: var(--green-dark);
}

.user-email {
    color: var(--muted);
    margin-top: 4px;
    font-size: 11px;
}

.role {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 700;
}

.role.student {
    background: #EDF1F5;
    color: #52677A;
}

.role.admin {
    background: #F6F0E2;
    color: #9B762E;
}

.role-form {
    display: flex;
    align-items: center;
    gap: 7px;
}

.role-form select {
    border: 1px solid var(--border);
    border-radius: 7px;
    padding: 8px;
    font-size: 11px;
    font-family: inherit;
    background: white;
}

.save-btn {
    background: var(--green);
    color: white;
    border: none;
    border-radius: 7px;
    padding: 9px 12px;
    font-size: 10px;
    font-weight: 600;
    cursor: pointer;
}

.save-btn:hover,
.search-btn:hover {
    background: #286047;
}

.you-label {
    color: var(--muted);
    font-size: 10px;
    font-style: italic;
}

.message {
    padding: 13px 16px;
    border-radius: 9px;
    font-size: 12px;
    margin-bottom: 20px;
}

.message.success {
    background: #EAF3EC;
    color: #245D3D;
}

.message.error {
    background: #FBECEC;
    color: var(--red);
}

.empty {
    text-align: center;
    padding: 45px 15px;
    color: var(--muted);
    font-size: 13px;
}

.footer-note {
    color: var(--muted);
    font-size: 11px;
    margin-top: 18px;
}

@media(max-width: 900px) {
    .sidebar {
        width: 205px;
    }

    .main {
        padding: 28px 22px;
    }
}

@media(max-width: 650px) {
    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        padding: 20px;
    }

    .sidebar-subtitle {
        margin-bottom: 20px;
    }

    .nav-label {
        margin-top: 8px;
    }

    .sidebar-bottom {
        margin-top: 15px;
    }

    .main {
        padding: 25px 15px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
    }

    h1 {
        font-size: 27px;
    }

    .panel {
        padding: 17px;
    }
}
</style>
</head>

<body>
<div class="layout">

    <aside class="sidebar">
        <div class="brand">Lost<span>Link</span></div>
        <div class="sidebar-subtitle">Administration</div>

        <div class="nav-label">MAIN MENU</div>

        <a href="dashboard.php" class="nav-link">▦ &nbsp; Dashboard</a>
        <a href="users.php" class="nav-link active">♙ &nbsp; User Management</a>
        <a href="items.php" class="nav-link">⌕ &nbsp; Item Management</a>
        <a href="claims.php" class="nav-link">▤ &nbsp; Claim Management</a>

        <div class="sidebar-bottom">
            <a href="../index.php" class="nav-link">← &nbsp; Back to Website</a>
            <a href="logout.php" class="nav-link">↪ &nbsp; Logout</a>
        </div>
    </aside>

    <main class="main">

        <div class="topbar">
            <div>
                <div class="breadcrumb">Admin / User Management</div>
                <h1>User Management</h1>
                <p class="intro">Manage registered members and administrator access.</p>
            </div>

            <div class="admin-label">ADMINISTRATOR</div>
        </div>

        <?php if ($message !== ""): ?>
            <div class="message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <section class="stats">
            <div class="stat-card">
                <div class="stat-title">TOTAL REGISTERED USERS</div>
                <div class="stat-number"><?= $totalUsers ?></div>
                <div class="stat-note">All platform accounts</div>
            </div>

            <div class="stat-card">
                <div class="stat-title">STUDENT ACCOUNTS</div>
                <div class="stat-number"><?= $totalStudents ?></div>
                <div class="stat-note">Registered students</div>
            </div>

            <div class="stat-card">
                <div class="stat-title">ADMINISTRATORS</div>
                <div class="stat-number"><?= $totalAdmins ?></div>
                <div class="stat-note">Accounts with admin access</div>
            </div>
        </section>

        <section class="panel">

            <div class="panel-heading">
                <div>
                    <h2>All Users</h2>
                    <p>View accounts and manage their roles.</p>
                </div>

                <form method="GET" class="search-form">
                    <input
                        type="text"
                        name="search"
                        placeholder="Search name or email..."
                        value="<?= htmlspecialchars($search) ?>"
                    >
                    <button type="submit" class="search-btn">Search</button>
                </form>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>User ID</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Manage Role</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($users->num_rows > 0): ?>

                        <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="user-name">
                                        <?= htmlspecialchars($user["full_name"]) ?>
                                    </div>
                                    <div class="user-email">
                                        <?= htmlspecialchars($user["email"]) ?>
                                    </div>
                                </td>

                                <td>#<?= (int) $user["user_id"] ?></td>

                                <td>
                                    <span class="role <?= htmlspecialchars($user["role"]) ?>">
                                        <?= strtoupper(htmlspecialchars($user["role"])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= date("d M Y", strtotime($user["created_at"])) ?>
                                </td>

                                <td>
                                    <?php if ((int) $user["user_id"] === $adminId): ?>
                                        <span class="you-label">Your account</span>
                                    <?php else: ?>
                                        <form method="POST" class="role-form">
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= (int) $user["user_id"] ?>"
                                            >

                                            <select name="new_role">
                                                <option value="student"
                                                    <?= $user["role"] === "student" ? "selected" : "" ?>>
                                                    Student
                                                </option>

                                                <option value="admin"
                                                    <?= $user["role"] === "admin" ? "selected" : "" ?>>
                                                    Admin
                                                </option>
                                            </select>

                                            <button type="submit" class="save-btn">
                                                Save
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty">
                                No users found. Try another search.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <p class="footer-note">
                For security, you cannot change your own administrator role or remove the last administrator.
            </p>

        </section>

    </main>
</div>
</body>
</html>

<?php
$stmt->close();
?>
