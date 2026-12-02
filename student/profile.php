
<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

require_once __DIR__ . "/../config/database.php";

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

$userId = (int) $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, phone, profile_image, created_at
     FROM users
     WHERE user_id = ? AND role = 'student'"
);

$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$success = $_SESSION["profile_success"] ?? "";
$error = $_SESSION["profile_error"] ?? "";

unset($_SESSION["profile_success"], $_SESSION["profile_error"]);

$initial = strtoupper(substr($user["full_name"], 0, 1));

$imagePath = "";

if (!empty($user["profile_image"])) {
    $imagePath = "../uploads/profiles/" . rawurlencode(
        basename($user["profile_image"])
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Profile | LostLink</title>

<link rel="stylesheet" href="../assets/css/style.css">

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --forest: #174d38;
    --forest-dark: #103b2a;
    --forest-light: #e9f1eb;
    --cream: #f7f7f1;
    --gold: #d6ad59;
    --ink: #263a30;
    --muted: #87948c;
    --border: #e8ece7;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: var(--cream);
    color: var(--ink);
    font-family: 'DM Sans', sans-serif;
}

a {
    text-decoration: none;
    color: inherit;
}

.app-layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 255px;
    flex-shrink: 0;
    background: var(--forest-dark);
    color: white;
    padding: 27px 19px;
    display: flex;
    flex-direction: column;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 5px 9px;
    margin-bottom: 42px;
}

.brand-icon {
    width: 39px;
    height: 39px;
    background: white;
    color: var(--forest);
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 21px;
    font-weight: 800;
}

.brand-name {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 21px;
    font-weight: 800;
}

.brand-name span {
    color: var(--gold);
}

.nav-label {
    color: #91ad9b;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.7px;
    margin: 0 10px 13px;
}

.sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.sidebar-nav a {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 12px;
    border-radius: 9px;
    color: #d4e1d8;
    font-size: 13px;
}

.sidebar-nav a:hover,
.sidebar-nav a.active {
    background: #286247;
    color: white;
}

.sidebar-bottom {
    margin-top: auto;
}

.sidebar-bottom a {
    display: block;
    color: #f0d59b;
    padding: 13px 12px;
    font-size: 13px;
}

.main {
    flex: 1;
    min-width: 0;
    padding: 0 38px 35px;
}

.topbar {
    min-height: 82px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid var(--border);
    margin-bottom: 35px;
}

.topbar h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--forest);
    font-size: 20px;
    margin: 0;
}

.topbar p {
    font-size: 11px;
    color: var(--muted);
    margin: 5px 0 0;
}

.back-link {
    color: var(--forest);
    font-size: 12px;
    font-weight: 700;
}

.profile-container {
    max-width: 950px;
    margin: auto;
}

.page-heading {
    margin-bottom: 25px;
}

.page-heading h1 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 27px;
    color: var(--forest);
    margin: 0 0 8px;
}

.page-heading p {
    color: var(--muted);
    font-size: 13px;
    margin: 0;
}

.profile-grid {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 22px;
    align-items: start;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 27px;
}

.avatar-panel {
    text-align: center;
}

.avatar {
    width: 125px;
    height: 125px;
    border-radius: 50%;
    margin: 10px auto 20px;
    background: var(--forest-light);
    color: var(--forest);
    display: grid;
    place-items: center;
    font-size: 43px;
    font-weight: 800;
    object-fit: cover;
    border: 4px solid #edf3ed;
}

.avatar-name {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 17px;
    font-weight: 800;
    color: var(--forest);
}

.avatar-email {
    font-size: 11px;
    color: var(--muted);
    margin-top: 7px;
    overflow-wrap: anywhere;
}

.account-badge {
    display: inline-block;
    background: var(--forest-light);
    color: var(--forest);
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    margin-top: 18px;
}

.member-info {
    border-top: 1px solid var(--border);
    margin-top: 23px;
    padding-top: 18px;
    text-align: left;
}

.member-info small {
    display: block;
    color: var(--muted);
    font-size: 10px;
    margin-bottom: 6px;
}

.member-info strong {
    font-size: 12px;
}

.panel h3 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--forest);
    font-size: 16px;
    margin: 0 0 8px;
}

.panel-subtitle {
    color: var(--muted);
    font-size: 11px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 9px;
    color: var(--ink);
}

.form-group input {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid var(--border);
    border-radius: 8px;
    outline: none;
    font-family: inherit;
    font-size: 13px;
}

.form-group input:focus {
    border-color: var(--forest);
    box-shadow: 0 0 0 3px rgba(23,77,56,.08);
}

.form-group input:disabled {
    background: #f5f6f3;
    color: #829087;
}

.form-help {
    font-size: 10px;
    color: var(--muted);
    margin-top: 7px;
}

.file-input {
    padding: 10px !important;
    background: #f8faf7;
}

.save-btn {
    width: 100%;
    padding: 14px;
    background: var(--forest);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
    transition: .2s;
}

.save-btn:hover {
    background: var(--forest-dark);
}

.alert {
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 12px;
}

.success {
    color: #276540;
    background: #e5f2e8;
}

.error {
    color: #a83232;
    background: #fdecec;
}

/* Danger Zone */
.danger-panel {
    margin-top: 22px;
    border-color: #f0d5d5;
}

.danger-panel h3 {
    color: #a83232;
}

.danger-description {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
    margin: 12px 0 22px;
}

.confirm-row {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    font-size: 12px;
    margin-bottom: 20px;
    line-height: 1.6;
}

.confirm-row input {
    margin-top: 3px;
}

.delete-btn {
    background: #a83232;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 13px 20px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.delete-btn:hover {
    background: #842525;
}

.footer {
    text-align: center;
    color: #9ba59e;
    font-size: 10px;
    padding: 35px 0 5px;
}

@media(max-width: 850px) {
    .app-layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        padding: 15px 18px;
    }

    .brand {
        margin-bottom: 17px;
    }

    .nav-label {
        display: none;
    }

    .sidebar-nav {
        flex-direction: row;
        flex-wrap: wrap;
    }

    .sidebar-nav a {
        padding: 9px;
        font-size: 11px;
    }

    .sidebar-bottom {
        margin-top: 10px;
    }

    .main {
        padding: 0 20px 25px;
    }
}

@media(max-width: 600px) {
    .profile-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        gap: 10px;
    }

    .panel {
        padding: 21px;
    }
}
</style>
</head>

<body>

<div class="app-layout">

    <aside class="sidebar">

        <a href="../index.php" class="brand">
            <div class="brand-icon">L</div>
            <div class="brand-name">Lost<span>Link</span></div>
        </a>

        <p class="nav-label">WORKSPACE</p>

        <nav class="sidebar-nav">
            <a href="dashboard.php">▦ Dashboard</a>
            <a href="browse_lost.php">⌕ Browse Lost</a>
            <a href="browse_found.php">◈ Browse Found</a>
            <a href="report_lost.php">＋ Report Lost</a>
            <a href="report_found.php">＋ Report Found</a>
        </nav>

        <div style="margin-top:25px;">
            <p class="nav-label">ACCOUNT</p>

            <nav class="sidebar-nav">
                <a href="profile.php" class="active">◎ My Profile</a>
                <a href="../index.php">⌂ Homepage</a>
            </nav>
        </div>

        <div class="sidebar-bottom">
            <a href="logout.php">↪ Sign Out</a>
        </div>

    </aside>

    <main class="main">

        <header class="topbar">
            <div>
                <h2>My Profile</h2>
                <p>Manage your personal information</p>
            </div>

            <a href="dashboard.php" class="back-link">
                ← Back to Dashboard
            </a>
        </header>

        <div class="profile-container">

            <div class="page-heading">
                <h1>Account Settings</h1>
                <p>Keep your LostLink profile information up to date.</p>
            </div>

            <?php if ($success): ?>
                <div class="alert success">
                    <?= e($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <div class="profile-grid">

                <section class="panel avatar-panel">

                    <?php if ($imagePath): ?>
                        <img
                            src="<?= e($imagePath) ?>"
                            alt="Profile picture"
                            class="avatar"
                        >
                    <?php else: ?>
                        <div class="avatar">
                            <?= e($initial) ?>
                        </div>
                    <?php endif; ?>

                    <div class="avatar-name">
                        <?= e($user["full_name"]) ?>
                    </div>

                    <div class="avatar-email">
                        <?= e($user["email"]) ?>
                    </div>

                    <div class="account-badge">
                        STUDENT ACCOUNT
                    </div>

                    <div class="member-info">
                        <small>MEMBER SINCE</small>
                        <strong>
                            <?= e(date("d M Y", strtotime($user["created_at"]))) ?>
                        </strong>
                    </div>

                </section>

                <section class="panel">

                    <h3>Personal Information</h3>

                    <div class="panel-subtitle">
                        Update your name, phone number and profile picture.
                    </div>

                    <form
                        action="update_profile.php"
                        method="POST"
                        enctype="multipart/form-data"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($_SESSION["csrf_token"]) ?>"
                        >

                        <div class="form-group">
                            <label for="full_name">Full Name</label>

                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                value="<?= e($user["full_name"]) ?>"
                                maxlength="100"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>

                            <input
                                type="email"
                                id="email"
                                value="<?= e($user["email"]) ?>"
                                disabled
                            >

                            <div class="form-help">
                                Your registered email address cannot be changed here.
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="<?= e($user["phone"]) ?>"
                                maxlength="20"
                                placeholder="Enter your phone number"
                            >
                        </div>

                        <div class="form-group">
                            <label for="profile_image">Profile Picture</label>

                            <input
                                type="file"
                                id="profile_image"
                                name="profile_image"
                                class="file-input"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            >

                            <div class="form-help">
                                JPG, PNG or WEBP. Maximum file size: 2 MB.
                            </div>
                        </div>

                        <button type="submit" class="save-btn">
                            Save Changes
                        </button>

                    </form>

                </section>

            </div>

            <!-- DANGER ZONE -->
            <section class="panel danger-panel">

                <h3>Danger Zone</h3>

                <p class="danger-description">
                    Deactivate your LostLink account. Your personal
                    information will be anonymized, but your existing
                    lost/found reports and claim history will remain
                    available to preserve important records.
                </p>

                <form
                    action="delete_account.php"
                    method="POST"
                    onsubmit="return confirm('Are you sure you want to deactivate your account? This action cannot be undone.');"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION["csrf_token"]) ?>"
                    >

                    <div class="form-group">
                        <label for="delete_password">
                            Confirm Your Password
                        </label>

                        <input
                            type="password"
                            id="delete_password"
                            name="password"
                            placeholder="Enter your current password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <label class="confirm-row">
                        <input
                            type="checkbox"
                            name="confirm_delete"
                            value="1"
                            required
                        >

                        <span>
                            I understand that my account will be deactivated
                            and I will no longer be able to log in.
                        </span>
                    </label>

                    <button type="submit" class="delete-btn">
                        Delete My Account
                    </button>

                </form>

            </section>

            <footer class="footer">
                © <?= date("Y") ?> LostLink | University Lost & Found
            </footer>

        </div>

    </main>

</div>

<?php include_once __DIR__ . '/../includes/ai_chat_widget.php'; ?>

</body>
</html>
