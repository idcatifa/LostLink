
<?php
session_start();
require_once "../config/database.php";

// Admin authentication
if (!isset($_SESSION["user_id"])) {
    header("Location: ../student/login.php");
    exit();
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../student/dashboard.php");
    exit();
}

$adminName = $_SESSION["full_name"] ?? "Administrator";

// Dashboard statistics
function getCount($conn, $sql) {
    $result = $conn->query($sql);

    if (!$result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return (int)($row["total"] ?? 0);
}

$totalUsers = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM users"
);

$totalItems = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM items"
);

$totalLost = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM items WHERE item_type = 'lost'"
);

$totalFound = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM items WHERE item_type = 'found'"
);

$openItems = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM items WHERE item_status = 'open'"
);

$pendingClaims = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM claims WHERE claim_status = 'pending'"
);

$approvedClaims = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM claims WHERE claim_status = 'approved'"
);

// Recent item reports
$recentItems = $conn->query("
    SELECT
        i.item_id,
        i.item_name,
        i.item_type,
        i.location,
        i.item_status,
        i.created_at,
        u.full_name
    FROM items i
    LEFT JOIN users u ON i.user_id = u.user_id
    ORDER BY i.created_at DESC
    LIMIT 6
");

// Recent claims
$recentClaims = $conn->query("
    SELECT
        c.claim_id,
        c.claim_status,
        c.created_at,
        i.item_name,
        u.full_name
    FROM claims AS c
    LEFT JOIN items AS i
        ON c.item_id = i.item_id
    LEFT JOIN users AS u
        ON c.claimant_id = u.user_id
    ORDER BY c.created_at DESC
    LIMIT 5
");

if (!$recentClaims) {
    die('Recent claims query failed: ' . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard | LostLink</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
:root {
    --green: #103A2B;
    --green-light: #174D38;
    --gold: #C6A45C;
    --cream: #F7F5EF;
    --white: #FFFFFF;
    --text: #24352D;
    --muted: #829087;
    --border: #E8EAE5;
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
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    min-height: 100vh;
    background: var(--green);
    color: white;
    padding: 30px 20px;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
}

.brand {
    font-family: 'Playfair Display', serif;
    font-size: 29px;
    font-weight: 700;
    margin-bottom: 5px;
}

.brand span {
    color: var(--gold);
}

.brand-subtitle {
    color: #AFC2B5;
    font-size: 10px;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 45px;
}

.nav-heading {
    font-size: 10px;
    letter-spacing: 1.7px;
    color: #91A99A;
    margin: 0 0 14px 12px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 14px;
    margin-bottom: 7px;
    border-radius: 9px;
    text-decoration: none;
    color: #D3DFD7;
    font-size: 13px;
    font-weight: 500;
    transition: 0.2s;
}

.nav-link:hover,
.nav-link.active {
    background: #286047;
    color: white;
}

.nav-icon {
    width: 20px;
    text-align: center;
    font-size: 16px;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 20px;
    border-top: 1px solid #365746;
}

/* MAIN */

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
    margin-bottom: 34px;
}

.breadcrumb {
    font-size: 12px;
    color: var(--muted);
    margin-bottom: 9px;
}

.page-title {
    font-family: 'Playfair Display', serif;
    color: var(--green);
    font-size: 32px;
}

.page-subtitle {
    color: var(--muted);
    font-size: 13px;
    margin-top: 8px;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    border: 1px solid var(--border);
    padding: 10px 15px;
    border-radius: 12px;
}

.avatar {
    width: 38px;
    height: 38px;
    background: #EAF1EB;
    color: var(--green);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
}

.admin-name {
    font-size: 12px;
    font-weight: 700;
    color: var(--green);
}

.admin-role {
    color: var(--muted);
    font-size: 10px;
    margin-top: 3px;
}

/* WELCOME */

.welcome {
    background: linear-gradient(115deg, #103A2B, #286047);
    border-radius: 16px;
    padding: 30px 32px;
    color: white;
    margin-bottom: 27px;
    position: relative;
    overflow: hidden;
}

.welcome::after {
    content: "";
    position: absolute;
    width: 200px;
    height: 200px;
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 50%;
    right: 50px;
    top: -95px;
    box-shadow: 0 0 0 25px rgba(255,255,255,0.03),
                0 0 0 50px rgba(255,255,255,0.02);
}

.welcome-label {
    color: #C6D7CB;
    font-size: 11px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.welcome h2 {
    font-family: 'Playfair Display', serif;
    font-size: 26px;
    margin-bottom: 8px;
}

.welcome p {
    font-size: 12px;
    color: #D3DFD7;
    line-height: 1.7;
    max-width: 550px;
}

/* STATISTICS */

.section-heading {
    font-family: 'Playfair Display', serif;
    font-size: 20px;
    color: var(--green);
    margin-bottom: 17px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 22px;
    transition: transform 0.2s, box-shadow 0.2s;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(16,58,43,0.06);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
}

.stat-label {
    font-size: 11px;
    color: var(--muted);
    font-weight: 600;
}

.stat-icon {
    width: 37px;
    height: 37px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
}

.icon-green { background: #EAF1EB; color: #286047; }
.icon-gold { background: #F7F1E4; color: #A17C36; }
.icon-blue { background: #EDF1F5; color: #536E85; }
.icon-red { background: #FBECEC; color: #A34A4A; }

.stat-number {
    font-size: 30px;
    font-weight: 800;
    color: var(--green);
    margin-bottom: 5px;
}

.stat-description {
    color: #A0AAA3;
    font-size: 10px;
}

/* QUICK LINKS */

.quick-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
    margin-bottom: 30px;
}

.quick-link {
    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 18px;
    text-decoration: none;
    transition: 0.2s;
}

.quick-link:hover {
    border-color: var(--gold);
    transform: translateY(-2px);
}

.quick-icon {
    font-size: 20px;
    margin-bottom: 12px;
}

.quick-title {
    font-size: 12px;
    font-weight: 700;
    color: var(--green);
    margin-bottom: 5px;
}

.quick-description {
    color: var(--muted);
    font-size: 10px;
}

/* TABLES */

.content-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 20px;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 23px;
    min-width: 0;
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.panel-title {
    font-family: 'Playfair Display', serif;
    color: var(--green);
    font-size: 19px;
}

.view-all {
    color: #8D713B;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
}

.view-all:hover {
    text-decoration: underline;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    white-space: nowrap;
}

th {
    text-align: left;
    padding: 12px 10px;
    background: #F8F8F5;
    color: var(--muted);
    font-size: 9px;
    text-transform: uppercase;
    letter-spacing: 0.6px;
}

td {
    padding: 14px 10px;
    border-bottom: 1px solid #EEF0EC;
    font-size: 11px;
    color: #526158;
}

td strong {
    color: var(--green);
}

.status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
}

.lost { background: #FBECEC; color: #A34A4A; }
.found { background: #EAF3EC; color: #286047; }
.open { background: #F6F0E2; color: #9B762E; }
.pending { background: #F6F0E2; color: #9B762E; }
.approved { background: #EAF3EC; color: #286047; }
.rejected { background: #FBECEC; color: #A34A4A; }

.empty {
    text-align: center;
    padding: 35px 10px;
    color: var(--muted);
    font-size: 12px;
}

.footer {
    text-align: center;
    color: #A0AAA3;
    font-size: 10px;
    margin-top: 30px;
    padding-bottom: 10px;
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .main { padding: 30px 25px; }
    .content-grid { grid-template-columns: 1fr; }
    .quick-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 800px) {
    .sidebar { width: 210px; }
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 600px) {
    .layout { flex-direction: column; }
    .sidebar {
        width: 100%;
        min-height: auto;
        padding: 20px;
    }
    .brand-subtitle { margin-bottom: 20px; }
    .nav-heading { margin-top: 12px; }
    .sidebar-bottom { margin-top: 15px; }
    .main { padding: 22px 15px; }
    .topbar { align-items: flex-start; flex-direction: column; }
    .page-title { font-size: 27px; }
    .stats-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
    .stat-card { padding: 16px; }
    .stat-number { font-size: 25px; }
    .quick-grid { grid-template-columns: 1fr 1fr; }
    .welcome { padding: 24px 20px; }
    .welcome h2 { font-size: 22px; }
    .panel { padding: 16px; }
}
</style>
</head>

<body>

<div class="layout">

<!-- SIDEBAR -->
<aside class="sidebar">

    <div class="brand">Lost<span>Link</span></div>
    <div class="brand-subtitle">Administration Panel</div>

    <div class="nav-heading">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link active">
        <span class="nav-icon">▦</span> Dashboard
    </a>

    <a href="users.php" class="nav-link">
        <span class="nav-icon">♙</span> User Management
    </a>

    <a href="items.php" class="nav-link">
        <span class="nav-icon">⌕</span> Item Management
    </a>

    <a href="claims.php" class="nav-link">
        <span class="nav-icon">▤</span> Claim Management
    </a>

    <a href="notifications.php" class="nav-link">
        <span class="nav-icon">♧</span> Activity & Notifications
    </a>

    <div class="sidebar-bottom">
        <a href="../index.php" class="nav-link">
            <span class="nav-icon">↗</span> View Website
        </a>

        <a href="logout.php" class="nav-link">
            <span class="nav-icon">↪</span> Logout
        </a>
    </div>

</aside>

<!-- MAIN CONTENT -->
<main class="main">

    <header class="topbar">

        <div>
            <div class="breadcrumb">Administration / Dashboard</div>
            <h1 class="page-title">Dashboard Overview</h1>
            <p class="page-subtitle">
                Monitor and manage your campus lost-and-found platform.
            </p>
        </div>

        <div class="admin-profile">
            <div class="avatar">
                <?= strtoupper(substr($adminName, 0, 1)) ?>
            </div>

            <div>
                <div class="admin-name">
                    <?= htmlspecialchars($adminName) ?>
                </div>
                <div class="admin-role">System Administrator</div>
            </div>
        </div>

    </header>

    <!-- WELCOME -->
    <section class="welcome">
        <div class="welcome-label">ADMINISTRATION PANEL</div>

        <h2>Welcome back, <?= htmlspecialchars($adminName) ?>.</h2>

        <p>
            Here's what's happening on LostLink. Review reports,
            monitor claims and keep your campus community connected.
        </p>
    </section>

    <!-- STATISTICS -->
    <h2 class="section-heading">Platform Overview</h2>

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-label">TOTAL USERS</div>
                <div class="stat-icon icon-green">♙</div>
            </div>
            <div class="stat-number"><?= $totalUsers ?></div>
            <div class="stat-description">Registered platform members</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-label">TOTAL ITEMS</div>
                <div class="stat-icon icon-blue">▤</div>
            </div>
            <div class="stat-number"><?= $totalItems ?></div>
            <div class="stat-description">All reported items</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-label">LOST ITEMS</div>
                <div class="stat-icon icon-red">⌕</div>
            </div>
            <div class="stat-number"><?= $totalLost ?></div>
            <div class="stat-description">Items reported as lost</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-label">FOUND ITEMS</div>
                <div class="stat-icon icon-green">✓</div>
            </div>
            <div class="stat-number"><?= $totalFound ?></div>
            <div class="stat-description">Items reported as found</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-label">OPEN ITEMS</div>
                <div class="stat-icon icon-gold">◷</div>
            </div>
            <div class="stat-number"><?= $openItems ?></div>
            <div class="stat-description">Items with open status</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-label">PENDING CLAIMS</div>
                <div class="stat-icon icon-gold">!</div>
            </div>
            <div class="stat-number"><?= $pendingClaims ?></div>
            <div class="stat-description">
                <a href="claims.php" style="color:#8D713B;text-decoration:none;font-weight:700;">
                    Review pending claims →
                </a>
            </div>
        </div>

    </section>

    <!-- QUICK ACCESS -->
    <h2 class="section-heading">Quick Access</h2>

    <section class="quick-grid">

        <a href="users.php" class="quick-link">
            <div class="quick-icon">♙</div>
            <div class="quick-title">Manage Users</div>
            <div class="quick-description">View and manage accounts</div>
        </a>

        <a href="items.php" class="quick-link">
            <div class="quick-icon">⌕</div>
            <div class="quick-title">Manage Items</div>
            <div class="quick-description">Review reported items</div>
        </a>

        <a href="claims.php" class="quick-link">
            <div class="quick-icon">▤</div>
            <div class="quick-title">Review Claims</div>
            <div class="quick-description">Approve or reject claims</div>
        </a>

        <a href="notifications.php" class="quick-link">
            <div class="quick-icon">♧</div>
            <div class="quick-title">Activity Feed</div>
            <div class="quick-description">See recent platform activity</div>
        </a>

    </section>

    <!-- RECENT ACTIVITY -->
    <section class="content-grid">

        <!-- RECENT ITEMS -->
        <div class="panel">

            <div class="panel-header">
                <h2 class="panel-title">Recent Reports</h2>
                <a href="items.php" class="view-all">View all →</a>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Type</th>
                            <th>Reported By</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($recentItems && $recentItems->num_rows > 0): ?>

                        <?php while ($item = $recentItems->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($item["item_name"]) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="status <?= htmlspecialchars($item["item_type"]) ?>">
                                        <?= htmlspecialchars($item["item_type"]) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item["full_name"] ?? "Unknown") ?>
                                </td>

                                <td>
                                    <span class="status open">
                                        <?= htmlspecialchars($item["item_status"]) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">
                                <div class="empty">No item reports yet.</div>
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </div>

        <!-- RECENT CLAIMS -->
        <div class="panel">

            <div class="panel-header">
                <h2 class="panel-title">Recent Claims</h2>
                <a href="claims.php" class="view-all">View all →</a>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Claimant</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($recentClaims && $recentClaims->num_rows > 0): ?>

                        <?php while ($claim = $recentClaims->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($claim["item_name"] ?? "Unknown item") ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($claim["full_name"] ?? "Unknown") ?>
                                </td>

                                <td>
                                    <span class="status <?= htmlspecialchars($claim["claim_status"]) ?>">
                                        <?= htmlspecialchars($claim["claim_status"]) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3">
                                <div class="empty">No claims submitted yet.</div>
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </div>

    </section>

    <footer class="footer">
        LostLink Administration Panel · Campus Lost & Found Management
    </footer>

</main>
</div>

</body>
</html>
