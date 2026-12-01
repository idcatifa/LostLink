
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../student/login.php");
    exit();
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../student/dashboard.php");
    exit();
}

$sql = "
    (SELECT
        'report' AS activity_type,
        i.item_name AS title,
        i.item_type AS detail,
        u.full_name AS person,
        i.created_at AS activity_date,
        i.item_id AS reference_id
     FROM items i
     LEFT JOIN users u ON i.user_id = u.user_id)

    UNION ALL

    (SELECT
        'claim' AS activity_type,
        i.item_name AS title,
        c.claim_status AS detail,
        u.full_name AS person,
        c.created_at AS activity_date,
        c.claim_id AS reference_id
     FROM claims c
     LEFT JOIN items i ON c.item_id = i.item_id
     LEFT JOIN users u ON c.claimant_id = u.user_id)

    ORDER BY activity_date DESC
    LIMIT 50
";

$activities = $conn->query($sql);

$pending = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM claims WHERE claim_status = 'pending'"
)->fetch_assoc()["total"];

$newReports = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM items
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
)->fetch_assoc()["total"];

$totalClaims = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM claims"
)->fetch_assoc()["total"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Activity & Notifications | LostLink</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family:'DM Sans',sans-serif;
    background:#F7F5EF;
    color:#24352D;
}

.layout { display:flex; min-height:100vh; }

.sidebar {
    width:245px;
    background:#103A2B;
    color:white;
    padding:30px 20px;
    display:flex;
    flex-direction:column;
    flex-shrink:0;
}

.brand {
    font-family:'Playfair Display',serif;
    font-size:27px;
    margin-bottom:8px;
}

.brand span { color:#C6A45C; }

.subtitle {
    font-size:11px;
    letter-spacing:2px;
    color:#B8C9BE;
    margin-bottom:45px;
}

.nav-label {
    font-size:10px;
    letter-spacing:1.5px;
    color:#91A99A;
    margin:0 0 14px 12px;
}

.nav-link {
    display:block;
    text-decoration:none;
    color:#D3DFD7;
    padding:13px 14px;
    border-radius:9px;
    margin-bottom:7px;
    font-size:13px;
}

.nav-link:hover,.nav-link.active {
    background:#286047;
    color:white;
}

.bottom {
    margin-top:auto;
    padding-top:20px;
    border-top:1px solid #365746;
}

.main {
    flex:1;
    min-width:0;
    padding:38px 42px;
}

.breadcrumb {
    font-size:12px;
    color:#829087;
    margin-bottom:9px;
}

h1 {
    font-family:'Playfair Display',serif;
    color:#103A2B;
    font-size:32px;
}

.intro {
    color:#829087;
    font-size:13px;
    margin-top:8px;
    margin-bottom:30px;
}

.stats {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:17px;
    margin-bottom:28px;
}

.stat {
    background:white;
    border:1px solid #E8EAE5;
    border-radius:13px;
    padding:22px;
}

.stat-label {
    color:#829087;
    font-size:11px;
    margin-bottom:12px;
}

.stat-number {
    color:#103A2B;
    font-size:29px;
    font-weight:700;
}

.panel {
    background:white;
    border:1px solid #E8EAE5;
    border-radius:14px;
    padding:25px;
}

.panel h2 {
    font-family:'Playfair Display',serif;
    font-size:21px;
    color:#103A2B;
    margin-bottom:6px;
}

.panel-description {
    color:#829087;
    font-size:12px;
    margin-bottom:24px;
}

.activity {
    display:flex;
    gap:15px;
    padding:19px 0;
    border-bottom:1px solid #EEF0EC;
}

.activity:last-child { border-bottom:none; }

.activity-icon {
    width:39px;
    height:39px;
    border-radius:11px;
    background:#EAF1EB;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
    font-size:17px;
}

.activity-content { flex:1; min-width:0; }

.activity-title {
    font-size:13px;
    font-weight:700;
    color:#174D38;
    margin-bottom:5px;
}

.activity-description {
    color:#829087;
    font-size:11px;
    line-height:1.7;
}

.activity-date {
    color:#A0AAA3;
    font-size:10px;
    margin-top:7px;
}

.tag {
    display:inline-block;
    border-radius:20px;
    padding:5px 9px;
    font-size:9px;
    font-weight:700;
    text-transform:uppercase;
    margin-left:5px;
}

.report { background:#EDF1F5; color:#52677A; }
.pending { background:#F6F0E2; color:#9B762E; }
.approved { background:#EAF3EC; color:#286047; }
.rejected { background:#FBECEC; color:#A34A4A; }

.empty {
    text-align:center;
    padding:50px 15px;
    color:#829087;
    font-size:13px;
}

@media(max-width:850px) {
    .sidebar { width:205px; }
    .main { padding:28px 22px; }
}

@media(max-width:650px) {
    .layout { flex-direction:column; }
    .sidebar { width:100%; padding:20px; }
    .subtitle { margin-bottom:20px; }
    .bottom { margin-top:15px; }
    .main { padding:25px 15px; }
    .stats { grid-template-columns:1fr; }
    .panel { padding:17px; }
}
</style>
</head>

<body>
<div class="layout">

<aside class="sidebar">
    <div class="brand">Lost<span>Link</span></div>
    <div class="subtitle">Administration</div>

    <div class="nav-label">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link">▦ &nbsp; Dashboard</a>
    <a href="users.php" class="nav-link">♙ &nbsp; User Management</a>
    <a href="items.php" class="nav-link">⌕ &nbsp; Item Management</a>
    <a href="claims.php" class="nav-link">▤ &nbsp; Claim Management</a>
    <a href="notifications.php" class="nav-link active">♧ &nbsp; Activity & Notifications</a>

    <div class="bottom">
        <a href="../index.php" class="nav-link">← &nbsp; Back to Website</a>
        <a href="logout.php" class="nav-link">↪ &nbsp; Logout</a>
    </div>
</aside>

<main class="main">

    <div class="breadcrumb">Admin / Activity & Notifications</div>
    <h1>Activity & Notifications</h1>
    <p class="intro">
        Stay updated with recent reports and claim activity across LostLink.
    </p>

    <section class="stats">
        <div class="stat">
            <div class="stat-label">PENDING CLAIMS</div>
            <div class="stat-number"><?= $pending ?></div>
        </div>

        <div class="stat">
            <div class="stat-label">REPORTS THIS WEEK</div>
            <div class="stat-number"><?= $newReports ?></div>
        </div>

        <div class="stat">
            <div class="stat-label">TOTAL CLAIMS</div>
            <div class="stat-number"><?= $totalClaims ?></div>
        </div>
    </section>

    <section class="panel">
        <h2>Recent Activity</h2>
        <p class="panel-description">
            Latest 50 reports and claim updates, newest first.
        </p>

        <?php if ($activities && $activities->num_rows > 0): ?>

            <?php while ($activity = $activities->fetch_assoc()): ?>

                <?php
                $isReport = $activity["activity_type"] === "report";
                $status = $isReport ? "report" : $activity["detail"];

                $icon = $isReport
                    ? ($activity["detail"] === "lost" ? "⌕" : "✓")
                    : "▤";
                ?>

                <div class="activity">
                    <div class="activity-icon">
                        <?= $icon ?>
                    </div>

                    <div class="activity-content">
                        <div class="activity-title">
                            <?= $isReport ? "New item report" : "Claim activity" ?>

                            <span class="tag <?= htmlspecialchars($status) ?>">
                                <?= htmlspecialchars($status) ?>
                            </span>
                        </div>

                        <div class="activity-description">
                            <strong><?= htmlspecialchars($activity["title"] ?? "Unknown item") ?></strong>
                            <?php if ($isReport): ?>
                                was reported as a <?= htmlspecialchars($activity["detail"]) ?> item.
                            <?php else: ?>
                                has a claim marked <?= htmlspecialchars($activity["detail"]) ?>.
                            <?php endif; ?>

                            <br>
                            By <?= htmlspecialchars($activity["person"] ?? "Unknown user") ?>
                        </div>

                        <div class="activity-date">
                            <?= date("d M Y, h:i A", strtotime($activity["activity_date"])) ?>
                        </div>
                    </div>
                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty">
                No activity yet. New reports and claims will appear here.
            </div>

        <?php endif; ?>
    </section>

</main>
</div>
</body>
</html>
