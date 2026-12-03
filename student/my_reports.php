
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

require_once __DIR__ . "/../config/database.php";

$userId = (int) $_SESSION["user_id"];

function reportPageEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Fetch this student's reports
$sql = "SELECT
            item_id,
            item_name,
            description,
            category,
            brand,
            color,
            location,
            item_type,
            image_path,
            item_status,
            created_at
        FROM items
        WHERE user_id = ?
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Could not load your reports. Please try again later.");
}

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();

$reports = [];

while ($row = $result->fetch_assoc()) {
    $reports[] = $row;
}

$stmt->close();

// Statistics
$totalReports = count($reports);
$lostCount = 0;
$foundCount = 0;
$openCount = 0;
$completedCount = 0;

foreach ($reports as $report) {
    if ($report["item_type"] === "lost") {
        $lostCount++;
    } elseif ($report["item_type"] === "found") {
        $foundCount++;
    }

    if ($report["item_status"] === "open") {
        $openCount++;
    } else {
        $completedCount++;
    }
}

$studentName = $_SESSION["full_name"] ?? "Student";
$studentInitial = strtoupper(substr($studentName, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Reports | LostLink</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --green: #174D38;
    --green-dark: #103B2A;
    --green-light: #EAF2EC;
    --cream: #F6F7F2;
    --gold: #D6AD59;
    --ink: #263A30;
    --muted: #87948C;
    --border: #E5EAE4;
    --white: #FFFFFF;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: var(--cream);
    color: var(--ink);
    font-family: 'DM Sans', sans-serif;
}

a {
    color: inherit;
    text-decoration: none;
}

/* SIDEBAR */

.sidebar {
    width: 255px;
    background: var(--green-dark);
    color: white;
    position: fixed;
    inset: 0 auto 0 0;
    padding: 28px 19px;
    display: flex;
    flex-direction: column;
    z-index: 50;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 0 10px;
    margin-bottom: 42px;
}

.brand-mark {
    width: 39px;
    height: 39px;
    background: var(--gold);
    color: var(--green-dark);
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 21px;
    font-weight: 800;
}

.brand-name {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 20px;
    font-weight: 800;
}

.brand-name span {
    color: var(--gold);
}

.nav-label {
    color: rgba(255,255,255,.42);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.6px;
    padding: 0 12px;
    margin: 0 0 12px;
}

.nav-menu {
    display: grid;
    gap: 7px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 12px 13px;
    color: rgba(255,255,255,.7);
    border-radius: 11px;
    font-size: 13px;
    font-weight: 600;
    transition: .2s;
}

.nav-link:hover {
    background: rgba(255,255,255,.08);
    color: white;
}

.nav-link.active {
    background: rgba(255,255,255,.13);
    color: white;
    box-shadow: inset 3px 0 var(--gold);
}

.nav-icon {
    width: 21px;
    text-align: center;
    font-size: 17px;
}

.sidebar-bottom {
    margin-top: 35px;
    padding-top: 15px;
}

.sidebar-help {
    background: rgba(255,255,255,.07);
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 14px;
    padding: 16px;
    margin-bottom: 20px;
}

.sidebar-help strong {
    display: block;
    font-size: 12px;
    margin-bottom: 7px;
}

.sidebar-help p {
    color: rgba(255,255,255,.57);
    font-size: 11px;
    line-height: 1.7;
}

.sidebar-user {
    display: flex;
    align-items: center;
    gap: 10px;
    border-top: 1px solid rgba(255,255,255,.12);
    padding: 18px 5px 0;
}

.user-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--gold);
    color: var(--green-dark);
    display: grid;
    place-items: center;
    font-weight: 800;
    font-size: 13px;
}

.user-info strong {
    display: block;
    font-size: 12px;
    max-width: 140px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-info span {
    color: rgba(255,255,255,.48);
    font-size: 10px;
}

/* MAIN */

.main {
    margin-left: 255px;
    min-height: 100vh;
}

.topbar {
    height: 76px;
    background: rgba(255,255,255,.9);
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 4%;
    position: sticky;
    top: 0;
    z-index: 30;
    backdrop-filter: blur(14px);
}

.breadcrumb {
    color: var(--muted);
    font-size: 12px;
}

.breadcrumb strong {
    color: var(--green);
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 16px;
}

.secure-label {
    color: var(--muted);
    font-size: 11px;
}

.top-profile {
    width: 35px;
    height: 35px;
    background: var(--green-light);
    color: var(--green);
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-size: 12px;
    font-weight: 800;
}

.mobile-menu-button {
    display: none;
    width: 37px;
    height: 37px;
    border: 1px solid var(--border);
    background: white;
    color: var(--green);
    border-radius: 9px;
    font-size: 18px;
}

/* CONTENT */

.content {
    max-width: 1450px;
    margin: auto;
    padding: 36px 4% 60px;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 20px;
    margin-bottom: 27px;
}

.eyebrow {
    color: var(--green);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.8px;
    margin-bottom: 10px;
}

.page-heading h1 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: clamp(27px, 3vw, 37px);
    letter-spacing: -1.4px;
    color: var(--green-dark);
    margin-bottom: 9px;
}

.page-heading p {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
}

.new-report-button {
    background: var(--green);
    color: white;
    padding: 13px 18px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
    transition: .2s;
}

.new-report-button:hover {
    background: var(--green-dark);
    transform: translateY(-2px);
}

/* SUMMARY */

.summary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 19px;
    position: relative;
    overflow: hidden;
}

.summary-card::after {
    content: "";
    position: absolute;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--green-light);
    right: -20px;
    top: -20px;
    opacity: .8;
}

.summary-label {
    color: var(--muted);
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 10px;
    position: relative;
    z-index: 1;
}

.summary-number {
    color: var(--green-dark);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 27px;
    font-weight: 800;
    position: relative;
    z-index: 1;
}

.summary-note {
    color: var(--muted);
    font-size: 10px;
    margin-top: 5px;
}

/* TOOLBAR */

.toolbar {
    background: white;
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 17px;
    margin-bottom: 19px;
}

.toolbar-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 16px;
}

.toolbar-top h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--green-dark);
    font-size: 15px;
}

.toolbar-top span {
    color: var(--muted);
    font-size: 10px;
}

.filter-row {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.search-box {
    flex: 1;
    min-width: 200px;
    position: relative;
}

.search-box input {
    width: 100%;
    height: 42px;
    border: 1px solid var(--border);
    border-radius: 9px;
    padding: 0 13px 0 37px;
    outline: none;
    background: #FCFDFB;
    font-size: 11px;
}

.search-box input:focus {
    border-color: var(--green);
}

.search-symbol {
    position: absolute;
    left: 13px;
    top: 11px;
    color: var(--muted);
}

.filter-select {
    height: 42px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: #FCFDFB;
    color: var(--ink);
    padding: 0 12px;
    font-size: 11px;
    outline: none;
}

/* REPORT CARDS */

.report-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.report-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 15px;
    overflow: hidden;
    transition: .25s ease;
}

.report-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 35px rgba(23,77,56,.09);
    border-color: #D4E0D5;
}

.card-top {
    display: flex;
    gap: 15px;
    padding: 19px;
}

.item-image {
    width: 105px;
    height: 105px;
    flex-shrink: 0;
    border-radius: 11px;
    background: #EEF3ED;
    overflow: hidden;
    display: grid;
    place-items: center;
    color: var(--green);
    font-size: 28px;
}

.item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.item-info {
    flex: 1;
    min-width: 0;
}

.item-type {
    display: inline-block;
    padding: 5px 8px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 800;
    margin-bottom: 8px;
}

.type-lost {
    background: #FFF0E7;
    color: #A75C32;
}

.type-found {
    background: #EAF3EB;
    color: #34734A;
}

.item-info h3 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    color: var(--green-dark);
    margin-bottom: 6px;
    overflow-wrap: anywhere;
}

.item-category {
    color: var(--muted);
    font-size: 10px;
}

.card-description {
    padding: 0 19px 15px;
    color: #718078;
    font-size: 11px;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.item-details {
    padding: 13px 19px;
    border-top: 1px solid #EFF1ED;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.detail-label {
    color: var(--muted);
    font-size: 9px;
    margin-bottom: 4px;
}

.detail-value {
    color: var(--ink);
    font-size: 10px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.card-footer {
    background: #FCFDFB;
    border-top: 1px solid var(--border);
    padding: 13px 19px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 20px;
    padding: 6px 9px;
    font-size: 9px;
    font-weight: 800;
}

.status-open {
    background: #EAF3EB;
    color: #34734A;
}

.status-claimed {
    background: #FFF5DF;
    color: #966D20;
}

.status-returned {
    background: #E9EFF9;
    color: #496B9D;
}

.status-unknown {
    background: #F0F1EF;
    color: #66736A;
}

.view-link {
    color: var(--green);
    font-size: 10px;
    font-weight: 800;
}

.view-link:hover {
    text-decoration: underline;
}

.report-date {
    color: var(--muted);
    font-size: 9px;
    margin-top: 6px;
}

/* EMPTY STATE */

.empty-state {
    background: white;
    border: 1px dashed #CCD8CC;
    border-radius: 16px;
    text-align: center;
    padding: 60px 20px;
    grid-column: 1 / -1;
}

.empty-icon {
    width: 65px;
    height: 65px;
    background: var(--green-light);
    color: var(--green);
    border-radius: 20px;
    display: grid;
    place-items: center;
    font-size: 27px;
    margin: 0 auto 18px;
}

.empty-state h3 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--green-dark);
    font-size: 18px;
    margin-bottom: 9px;
}

.empty-state p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
    max-width: 420px;
    margin: 0 auto 20px;
}

.empty-actions {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 10px;
}

.empty-actions a {
    padding: 11px 15px;
    border-radius: 9px;
    background: var(--green);
    color: white;
    font-size: 10px;
    font-weight: 800;
}

.empty-actions a.secondary {
    background: var(--green-light);
    color: var(--green);
}

.no-results {
    display: none;
    grid-column: 1 / -1;
    background: white;
    border: 1px solid var(--border);
    border-radius: 14px;
    text-align: center;
    padding: 35px 20px;
    color: var(--muted);
    font-size: 12px;
}

/* MOBILE */

.sidebar-overlay {
    display: none;
}

@media (max-width: 1100px) {
    .summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .report-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 850px) {
    .sidebar {
        transform: translateX(-100%);
        transition: transform .25s;
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .sidebar-overlay.show {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(10,25,17,.45);
        z-index: 40;
    }

    .main {
        margin-left: 0;
    }

    .mobile-menu-button {
        display: block;
    }

    .topbar-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .topbar {
        padding: 0 18px;
    }
}

@media (max-width: 560px) {
    .content {
        padding: 25px 15px 40px;
    }

    .page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .summary-grid {
        gap: 10px;
    }

    .summary-card {
        padding: 15px;
    }

    .summary-number {
        font-size: 23px;
    }

    .card-top {
        padding: 14px;
        gap: 12px;
    }

    .item-image {
        width: 85px;
        height: 85px;
    }

    .card-description {
        padding-left: 14px;
        padding-right: 14px;
    }

    .item-details {
        padding: 12px 14px;
    }

    .card-footer {
        padding: 12px 14px;
    }

    .secure-label {
        display: none;
    }
}
</style>
</head>

<body>

<aside class="sidebar" id="sidebar">

    <a href="../index.php" class="brand">
        <span class="brand-mark">L</span>
        <span class="brand-name">Lost<span>Link</span></span>
    </a>

    <div class="nav-label">WORKSPACE</div>

    <nav class="nav-menu">
        <a href="dashboard.php" class="nav-link">
            <span class="nav-icon">⌂</span> Dashboard
        </a>

        <a href="browse_lost.php" class="nav-link">
            <span class="nav-icon">⌕</span> Browse Lost Items
        </a>

        <a href="browse_found.php" class="nav-link">
            <span class="nav-icon">◇</span> Browse Found Items
        </a>
    </nav>

    <div class="nav-label" style="margin-top:30px;">REPORTS</div>

    <nav class="nav-menu">
        <a href="report_lost.php" class="nav-link">
            <span class="nav-icon">↗</span> Report Lost Item
        </a>

        <a href="report_found.php" class="nav-link">
            <span class="nav-icon">＋</span> Report Found Item
        </a>

        <a href="my_reports.php" class="nav-link active">
            <span class="nav-icon">▤</span> My Reports
        </a>
    </nav>

    <div class="nav-label" style="margin-top:30px;">ACCOUNT</div>

    <nav class="nav-menu">
        <a href="profile.php" class="nav-link">
            <span class="nav-icon">◎</span> My Profile
        </a>

        <a href="../index.php" class="nav-link">
            <span class="nav-icon">↗</span> Visit Homepage
        </a>
    </nav>

    <div class="sidebar-bottom">

        <div class="sidebar-help">
            <strong>Your reports, in one place.</strong>
            <p>Keep track of the items you have reported to the LostLink community.</p>
        </div>

        <a href="profile.php" class="sidebar-user">
            <span class="user-avatar"><?php echo reportPageEscape($studentInitial); ?></span>
            <span class="user-info">
                <strong><?php echo reportPageEscape($studentName); ?></strong>
                <span>Student account</span>
            </span>
        </a>

    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<main class="main">

    <header class="topbar">

        <div class="topbar-left">
            <button type="button" class="mobile-menu-button" id="menuButton">☰</button>

            <div class="breadcrumb">
                Workspace &nbsp;/&nbsp; <strong>My Reports</strong>
            </div>
        </div>

        <div class="topbar-right">
            <span class="secure-label">Secure student workspace</span>
            <a href="profile.php" class="top-profile">
                <?php echo reportPageEscape($studentInitial); ?>
            </a>
        </div>

    </header>

    <div class="content">

        <div class="page-heading">

            <div>
                <div class="eyebrow">YOUR LOSTLINK ACTIVITY</div>
                <h1>My Reports</h1>
                <p>Manage and keep track of all the lost and found items you have reported.</p>
            </div>

            <a href="report_lost.php" class="new-report-button">
                + Create New Report
            </a>

        </div>

        <!-- STATISTICS -->

        <section class="summary-grid">

            <div class="summary-card">
                <div class="summary-label">TOTAL REPORTS</div>
                <div class="summary-number"><?php echo $totalReports; ?></div>
                <div class="summary-note">All your submissions</div>
            </div>

            <div class="summary-card">
                <div class="summary-label">LOST ITEMS</div>
                <div class="summary-number"><?php echo $lostCount; ?></div>
                <div class="summary-note">Items you reported missing</div>
            </div>

            <div class="summary-card">
                <div class="summary-label">FOUND ITEMS</div>
                <div class="summary-number"><?php echo $foundCount; ?></div>
                <div class="summary-note">Items you reported finding</div>
            </div>

            <div class="summary-card">
                <div class="summary-label">OPEN REPORTS</div>
                <div class="summary-number"><?php echo $openCount; ?></div>
                <div class="summary-note">Reports still marked open</div>
            </div>

        </section>

        <!-- SEARCH AND FILTERS -->

        <section class="toolbar">

            <div class="toolbar-top">
                <h2>All submissions</h2>
                <span id="resultCount">
                    <?php echo $totalReports; ?> reports
                </span>
            </div>

            <div class="filter-row">

                <div class="search-box">
                    <span class="search-symbol">⌕</span>
                    <input
                        type="search"
                        id="searchInput"
                        placeholder="Search item name, location or description..."
                    >
                </div>

                <select id="typeFilter" class="filter-select">
                    <option value="all">All report types</option>
                    <option value="lost">Lost items</option>
                    <option value="found">Found items</option>
                </select>

                <select id="statusFilter" class="filter-select">
                    <option value="all">All statuses</option>
                    <option value="open">Open</option>
                    <option value="claimed">Claimed</option>
                    <option value="returned">Returned</option>
                </select>

            </div>

        </section>

        <!-- REPORT LIST -->

        <section class="report-grid" id="reportGrid">

            <?php if ($totalReports === 0): ?>

                <div class="empty-state">

                    <div class="empty-icon">▤</div>

                    <h3>No reports yet</h3>

                    <p>
                        You haven't submitted any lost or found item reports.
                        Once you create a report, it will appear here so you can keep track of it.
                    </p>

                    <div class="empty-actions">
                        <a href="report_lost.php">Report a Lost Item</a>
                        <a href="report_found.php" class="secondary">Report a Found Item</a>
                    </div>

                </div>

            <?php else: ?>

                <?php foreach ($reports as $report): ?>

                    <?php
                    $itemType = $report["item_type"];
                    $itemStatus = $report["item_status"];

                    $typeLabel = $itemType === "lost" ? "Lost item" : "Found item";
                    $statusLabel = ucfirst($itemStatus);

                    $statusClass = "status-unknown";

                    if ($itemStatus === "open") {
                        $statusClass = "status-open";
                    } elseif ($itemStatus === "claimed") {
                        $statusClass = "status-claimed";
                    } elseif ($itemStatus === "returned") {
                        $statusClass = "status-returned";
                    }

                    $imagePath = "";

                    if (!empty($report["image_path"])) {
                        $imagePath = "../" . ltrim($report["image_path"], "/");
                    }

                    $description = trim($report["description"] ?? "");

                    if (strlen($description) > 145) {
                        $description = substr($description, 0, 145) . "...";
                    }

                    $dateLabel = "Date unavailable";

                    if (!empty($report["created_at"])) {
                        $timestamp = strtotime($report["created_at"]);

                        if ($timestamp !== false) {
                            $dateLabel = date("d M Y", $timestamp);
                        }
                    }
                    ?>

                    <article
                        class="report-card"
                        data-type="<?php echo reportPageEscape($itemType); ?>"
                        data-status="<?php echo reportPageEscape($itemStatus); ?>"
                        data-search="<?php echo reportPageEscape(
                            strtolower(
                                $report["item_name"] . " " .
                                $report["description"] . " " .
                                $report["location"] . " " .
                                $report["category"] . " " .
                                $report["color"]
                            )
                        ); ?>"
                    >

                        <div class="card-top">

                            <div class="item-image">

                                <?php if ($imagePath !== ""): ?>
                                    <img
                                        src="<?php echo reportPageEscape($imagePath); ?>"
                                        alt="<?php echo reportPageEscape($report["item_name"]); ?>"
                                        onerror="this.style.display='none'; this.parentElement.innerHTML='◇';"
                                    >
                                <?php else: ?>
                                    ◇
                                <?php endif; ?>

                            </div>

                            <div class="item-info">

                                <span class="item-type <?php echo $itemType === "lost" ? "type-lost" : "type-found"; ?>">
                                    <?php echo reportPageEscape($typeLabel); ?>
                                </span>

                                <h3><?php echo reportPageEscape($report["item_name"]); ?></h3>

                                <div class="item-category">
                                    <?php echo reportPageEscape($report["category"]); ?>
                                </div>

                                <div class="report-date">
                                    Submitted <?php echo reportPageEscape($dateLabel); ?>
                                </div>

                            </div>

                        </div>

                        <div class="card-description">
                            <?php echo reportPageEscape($description); ?>
                        </div>

                        <div class="item-details">

                            <div>
                                <div class="detail-label">COLOUR</div>
                                <div class="detail-value">
                                    <?php echo reportPageEscape($report["color"]); ?>
                                </div>
                            </div>

                            <div>
                                <div class="detail-label">LOCATION</div>
                                <div class="detail-value">
                                    <?php echo reportPageEscape($report["location"]); ?>
                                </div>
                            </div>

                        </div>

                        <div class="card-footer">

                            <span class="status <?php echo $statusClass; ?>">
                                ● <?php echo reportPageEscape($statusLabel); ?>
                            </span>

                            <a
                                href="item_details.php?id=<?php echo (int)$report["item_id"]; ?>"
                                class="view-link"
                            >
                                View details →
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

                <div class="no-results" id="noResults">
                    No reports match your search. Try changing your filters.
                </div>

            <?php endif; ?>

        </section>

    </div>

</main>

<script>
const menuButton = document.getElementById("menuButton");
const sidebar = document.getElementById("sidebar");
const overlay = document.getElementById("sidebarOverlay");

if (menuButton && sidebar && overlay) {
    menuButton.addEventListener("click", function () {
        sidebar.classList.toggle("open");
        overlay.classList.toggle("show");
    });

    overlay.addEventListener("click", function () {
        sidebar.classList.remove("open");
        overlay.classList.remove("show");
    });
}

// Search and filter reports
const searchInput = document.getElementById("searchInput");
const typeFilter = document.getElementById("typeFilter");
const statusFilter = document.getElementById("statusFilter");

const reportCards = document.querySelectorAll(".report-card");
const resultCount = document.getElementById("resultCount");
const noResults = document.getElementById("noResults");

function filterReports() {

    const search = searchInput.value.toLowerCase().trim();
    const selectedType = typeFilter.value;
    const selectedStatus = statusFilter.value;

    let visibleCount = 0;

    reportCards.forEach(function (card) {

        const cardType = card.dataset.type;
        const cardStatus = card.dataset.status;
        const cardSearch = card.dataset.search;

        const matchesSearch = cardSearch.includes(search);
        const matchesType = selectedType === "all" || cardType === selectedType;
        const matchesStatus = selectedStatus === "all" || cardStatus === selectedStatus;

        const visible = matchesSearch && matchesType && matchesStatus;

        card.style.display = visible ? "" : "none";

        if (visible) {
            visibleCount++;
        }
    });

    if (resultCount) {
        resultCount.textContent = visibleCount + " reports";
    }

    if (noResults) {
        noResults.style.display = visibleCount === 0 ? "block" : "none";
    }
}

if (searchInput && typeFilter && statusFilter) {
    searchInput.addEventListener("input", filterReports);
    typeFilter.addEventListener("change", filterReports);
    statusFilter.addEventListener("change", filterReports);
}
</script>

</body>
<?php include_once __DIR__ . '/../includes/ai_chat_widget.php'; ?>
</html>

<?php
$conn->close();
?>
