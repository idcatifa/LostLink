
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

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

$studentName = e($_SESSION["full_name"] ?? "Student");
$studentEmail = e($_SESSION["email"] ?? "");


// =============================================
// 1. STUDENT PROFILE
// =============================================

$profileStmt = $conn->prepare(
    "SELECT profile_image
     FROM users
     WHERE user_id = ? AND role = 'student'"
);

$profileStmt->bind_param("i", $userId);
$profileStmt->execute();

$profileData = $profileStmt->get_result()->fetch_assoc();

$profileStmt->close();

$profileImage = $profileData["profile_image"] ?? "";


// =============================================
// 2. STUDENT STATISTICS
// =============================================

$statsSql = "SELECT
    COUNT(*) AS total,
    COALESCE(SUM(item_type = 'lost'), 0) AS lost,
    COALESCE(SUM(item_type = 'found'), 0) AS found,
    COALESCE(SUM(item_status = 'open'), 0) AS open_count,
    COALESCE(SUM(item_status <> 'open'), 0) AS closed_count
    FROM items
    WHERE user_id = ?";

$statsStmt = $conn->prepare($statsSql);
$statsStmt->bind_param("i", $userId);
$statsStmt->execute();

$stats = $statsStmt->get_result()->fetch_assoc();

$statsStmt->close();

$total = (int) $stats["total"];
$lost = (int) $stats["lost"];
$found = (int) $stats["found"];
$open = (int) $stats["open_count"];
$closed = (int) $stats["closed_count"];

$lostPercent = $total > 0 ? ($lost / $total) * 100 : 0;
$foundPercent = $total > 0 ? ($found / $total) * 100 : 0;
$openPercent = $total > 0 ? ($open / $total) * 100 : 0;
$closedPercent = $total > 0 ? ($closed / $total) * 100 : 0;


// =============================================
// 3. RECENT PERSONAL REPORTS
// =============================================

$recentSql = "SELECT
    item_id,
    item_name,
    item_type,
    item_status,
    category,
    created_at,
    image_path
    FROM items
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 5";

$recentStmt = $conn->prepare($recentSql);
$recentStmt->bind_param("i", $userId);
$recentStmt->execute();

$recentReports = $recentStmt->get_result();


// =============================================
// 4. RECENT CAMPUS LISTINGS
// =============================================

$listingsSql = "SELECT
    items.item_id,
    items.item_name,
    items.item_type,
    items.category,
    items.location,
    items.image_path,
    items.created_at,
    users.full_name
    FROM items
    INNER JOIN users ON items.user_id = users.user_id
    WHERE items.item_status = 'open'
    ORDER BY items.created_at DESC
    LIMIT 4";

$listingsResult = $conn->query($listingsSql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Portal | LostLink</title>

<link rel="stylesheet" href="../assets/css/style.css">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>

/* =====================================
   GLOBAL DESIGN
===================================== */

:root {
    --forest: #174d38;
    --forest-dark: #103b2a;
    --forest-light: #e9f1eb;
    --sage: #dce9dc;
    --cream: #f7f7f1;
    --gold: #d6ad59;
    --ink: #263a30;
    --muted: #87948c;
    --border: #e8ece7;
    --white: #ffffff;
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

button, input {
    font: inherit;
}


/* =====================================
   MAIN LAYOUT
===================================== */

.app-layout {
    display: flex;
    min-height: 100vh;
}


/* =====================================
   SIDEBAR
===================================== */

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
    font-family: 'Plus Jakarta Sans', sans-serif;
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
    transition: 0.2s;
}

.sidebar-nav a:hover,
.sidebar-nav a.active {
    background: #286247;
    color: white;
}

.nav-icon {
    width: 22px;
    text-align: center;
    font-size: 17px;
}

.sidebar-divider {
    border: none;
    border-top: 1px solid rgba(255,255,255,0.12);
    margin: 25px 5px;
}

.sidebar-bottom {
    margin-top: 35px;
    padding-top: 15px;
}

.sidebar-bottom a {
    display: block;
    color: #f0d59b;
    padding: 13px 12px;
    font-size: 13px;
}


/* =====================================
   MAIN CONTENT
===================================== */

.main {
    flex: 1;
    min-width: 0;
    padding: 0 38px 30px;
}


/* =====================================
   TOPBAR
===================================== */

.topbar {
    min-height: 82px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    border-bottom: 1px solid var(--border);
    margin-bottom: 30px;
}

.topbar-title {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 19px;
    font-weight: 700;
    color: var(--forest);
}

.topbar-subtitle {
    font-size: 11px;
    color: var(--muted);
    margin-top: 4px;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 17px;
}

.search-box {
    background: white;
    border: 1px solid var(--border);
    border-radius: 9px;
    display: flex;
    align-items: center;
    padding: 0 12px;
    width: 245px;
}

.search-box span {
    color: var(--muted);
}

.search-box input {
    width: 100%;
    border: none;
    outline: none;
    padding: 11px 8px;
    font-size: 11px;
    background: transparent;
}

/* Clickable profile */

.profile {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 10px;
    border-radius: 10px;
    cursor: pointer;
    transition: 0.2s;
    text-decoration: none;
}

.profile:hover {
    background: var(--forest-light);
}

.avatar {
    width: 39px;
    height: 39px;
    background: var(--sage);
    color: var(--forest);
    display: grid;
    place-items: center;
    border-radius: 50%;
    font-weight: 800;
    overflow: hidden;
    flex-shrink: 0;
}

.avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
    display: block;
}

.profile-info strong {
    display: block;
    font-size: 12px;
}

.profile-info small {
    display: block;
    color: var(--muted);
    font-size: 10px;
    margin-top: 3px;
}


/* =====================================
   HERO SECTION
===================================== */

.hero {
    background:
        radial-gradient(circle at 90% 20%, rgba(214,173,89,0.18), transparent 30%),
        linear-gradient(115deg, #174d38, #28694a);
    color: white;
    border-radius: 17px;
    padding: 38px 40px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    overflow: hidden;
    position: relative;
    margin-bottom: 30px;
}

.hero-content {
    position: relative;
    z-index: 1;
    max-width: 590px;
}

.hero-label {
    color: #e7c779;
    font-size: 10px;
    letter-spacing: 2px;
    font-weight: 700;
}

.hero h1 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: white;
    font-size: clamp(25px, 3vw, 34px);
    margin: 15px 0 10px;
}

.hero p {
    color: #dbe9df;
    font-size: 13px;
    line-height: 1.8;
    margin: 0;
}

.hero-actions {
    display: flex;
    gap: 10px;
    margin-top: 22px;
    flex-wrap: wrap;
}

.hero-btn {
    padding: 11px 16px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
}

.hero-btn.primary {
    background: #e2bd6d;
    color: #193e2b;
}

.hero-btn.secondary {
    border: 1px solid rgba(255,255,255,0.35);
    color: white;
}

.hero-decoration {
    position: absolute;
    right: 45px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 130px;
    color: rgba(255,255,255,0.08);
    font-weight: 800;
    pointer-events: none;
}


/* =====================================
   SECTION HEADINGS
===================================== */

.section-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 15px;
    margin: 32px 0 17px;
}

.section-head h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--forest);
    font-size: 17px;
    margin: 0;
}

.section-head p {
    color: var(--muted);
    font-size: 11px;
    margin: 6px 0 0;
}

.section-link {
    color: #9b772f;
    font-size: 11px;
    font-weight: 700;
}


/* =====================================
   STATISTICS
===================================== */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 21px;
    position: relative;
    overflow: hidden;
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stat-icon {
    width: 39px;
    height: 39px;
    background: var(--forest-light);
    border-radius: 10px;
    display: grid;
    place-items: center;
    font-size: 18px;
}

.stat-caption {
    color: var(--muted);
    font-size: 10px;
    margin-top: 19px;
}

.stat-number {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--forest);
    font-size: 29px;
    font-weight: 800;
    margin-top: 5px;
}

.stat-note {
    font-size: 10px;
    color: #91a097;
    margin-top: 5px;
}


/* =====================================
   ANALYTICS
===================================== */

.analytics-grid {
    display: grid;
    grid-template-columns: 1.25fr 1fr;
    gap: 17px;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 23px;
    min-width: 0;
}

.panel-title {
    color: var(--forest);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    font-weight: 700;
}

.panel-description {
    color: var(--muted);
    font-size: 10px;
    margin-top: 5px;
}

.chart-area {
    display: flex;
    flex-direction: column;
    gap: 21px;
    margin-top: 28px;
}

.chart-row {
    display: grid;
    grid-template-columns: 90px 1fr 35px;
    gap: 12px;
    align-items: center;
}

.chart-label {
    font-size: 11px;
    color: #64746a;
}

.chart-track {
    height: 11px;
    background: #edf1ed;
    border-radius: 20px;
    overflow: hidden;
}

.chart-fill {
    height: 100%;
    border-radius: 20px;
    background: #28694a;
}

.chart-fill.gold {
    background: #d8b45f;
}

.chart-value {
    text-align: right;
    color: var(--forest);
    font-size: 11px;
    font-weight: 700;
}

.analytics-note {
    color: var(--muted);
    font-size: 10px;
    margin-top: 23px;
    line-height: 1.6;
}

.distribution {
    display: flex;
    flex-direction: column;
    gap: 22px;
    margin-top: 25px;
}

.distribution-row {
    display: flex;
    align-items: center;
    gap: 12px;
}

.distribution-icon {
    width: 39px;
    height: 39px;
    border-radius: 10px;
    background: var(--forest-light);
    display: grid;
    place-items: center;
    font-size: 17px;
}

.distribution-info {
    flex: 1;
}

.distribution-info strong {
    display: block;
    font-size: 11px;
    color: var(--ink);
}

.distribution-info small {
    display: block;
    color: var(--muted);
    font-size: 10px;
    margin-top: 4px;
}

.distribution-number {
    font-size: 18px;
    font-weight: 800;
    color: var(--forest);
}


/* =====================================
   QUICK ACTIONS
===================================== */

.actions-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
}

.action-card {
    background: white;
    border: 1px solid var(--border);
    padding: 21px;
    border-radius: 13px;
    transition: 0.2s;
}

.action-card:hover {
    transform: translateY(-4px);
    border-color: #b6cbb9;
    box-shadow: 0 10px 25px rgba(23,77,56,0.07);
}

.action-icon {
    width: 43px;
    height: 43px;
    background: var(--forest-light);
    display: grid;
    place-items: center;
    border-radius: 11px;
    font-size: 19px;
    margin-bottom: 17px;
}

.action-card h3 {
    color: var(--forest);
    font-size: 12px;
    margin: 0 0 8px;
}

.action-card p {
    color: var(--muted);
    font-size: 10px;
    line-height: 1.7;
    margin: 0;
}

.action-card span {
    display: block;
    color: #a27d36;
    font-size: 10px;
    font-weight: 700;
    margin-top: 15px;
}


/* =====================================
   RECENT REPORTS
===================================== */

.content-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 17px;
    margin-top: 28px;
}

.report-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 15px 0;
    border-bottom: 1px solid #edf0ec;
}

.report-row:last-child {
    border-bottom: none;
}

.report-left {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.report-thumb {
    width: 42px;
    height: 42px;
    border-radius: 9px;
    object-fit: cover;
    background: var(--forest-light);
    flex-shrink: 0;
}

.report-thumb-placeholder {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    background: var(--forest-light);
    border-radius: 9px;
    flex-shrink: 0;
}

.report-name {
    color: var(--ink);
    font-size: 11px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.report-meta {
    color: var(--muted);
    font-size: 10px;
    margin-top: 5px;
}

.status {
    display: inline-block;
    padding: 6px 9px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 700;
    text-transform: capitalize;
    white-space: nowrap;
}

.status-open {
    background: #e5f2e8;
    color: #276540;
}

.status-closed {
    background: #f2eee5;
    color: #8b7040;
}

.empty-state {
    padding: 30px 10px;
    text-align: center;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.8;
}


/* =====================================
   CAMPUS LISTINGS
===================================== */

.listing-card {
    display: flex;
    gap: 12px;
    padding: 13px 0;
    border-bottom: 1px solid #edf0ec;
}

.listing-card:last-child {
    border-bottom: none;
}

.listing-image {
    width: 65px;
    height: 65px;
    border-radius: 9px;
    object-fit: cover;
    background: var(--forest-light);
    flex-shrink: 0;
}

.listing-placeholder {
    width: 65px;
    height: 65px;
    display: grid;
    place-items: center;
    background: var(--forest-light);
    border-radius: 9px;
    font-size: 22px;
    flex-shrink: 0;
}

.listing-info {
    min-width: 0;
}

.listing-info strong {
    display: block;
    font-size: 11px;
    color: var(--ink);
    margin: 3px 0 6px;
}

.listing-info small {
    display: block;
    color: var(--muted);
    font-size: 10px;
    margin-bottom: 6px;
}

.type-label {
    display: inline-block;
    font-size: 9px;
    font-weight: 700;
    padding: 4px 7px;
    border-radius: 5px;
    background: #edf3ed;
    color: var(--forest);
    text-transform: capitalize;
}


/* =====================================
   CAMPUS TIPS
===================================== */

.tips-panel {
    background: #edf3eb;
    border: 1px solid #e0e9df;
    border-radius: 13px;
    padding: 22px;
    margin-top: 22px;
}

.tips-panel h3 {
    color: var(--forest);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px;
    margin: 0 0 13px;
}

.tip-item {
    display: flex;
    gap: 11px;
    padding: 9px 0;
    color: #687b6e;
    font-size: 10px;
    line-height: 1.7;
}

.tip-item span {
    color: #b38b3c;
    font-size: 14px;
}


/* =====================================
   FOOTER
===================================== */

.footer {
    text-align: center;
    color: #9ba59e;
    font-size: 10px;
    padding: 30px 0 5px;
}


/* =====================================
   RESPONSIVE TABLET
===================================== */

@media (max-width: 1150px) {

    .stats-grid,
    .actions-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .main {
        padding-left: 25px;
        padding-right: 25px;
    }

}


/* =====================================
   RESPONSIVE MOBILE
===================================== */

@media (max-width: 850px) {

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

    .nav-label,
    .sidebar-divider,
    .sidebar-bottom {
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

    .main {
        padding: 0 20px 25px;
    }

    .analytics-grid,
    .content-grid {
        grid-template-columns: 1fr;
    }

}


@media (max-width: 550px) {

    .topbar {
        align-items: flex-start;
        flex-direction: column;
        padding: 20px 0;
    }

    .topbar-right {
        width: 100%;
        flex-wrap: wrap;
    }

    .search-box {
        width: 100%;
    }

    .hero {
        padding: 26px 22px;
    }

    .hero-decoration {
        right: 5px;
        font-size: 90px;
    }

    .hero h1 {
        font-size: 24px;
    }

    .stats-grid,
    .actions-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card,
    .action-card {
        padding: 15px;
    }

    .stat-number {
        font-size: 24px;
    }

    .panel {
        padding: 17px;
    }

    .chart-row {
        grid-template-columns: 75px 1fr 25px;
        gap: 7px;
    }

    .profile-info {
        display: none;
    }

}


@media (max-width: 370px) {

    .stats-grid,
    .actions-grid {
        grid-template-columns: 1fr;
    }

}

</style>

</head>

<body>

<div class="app-layout">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <a href="../index.php" class="brand">

            <div class="brand-icon">L</div>

            <div class="brand-name">
                Lost<span>Link</span>
            </div>

        </a>

        <p class="nav-label">WORKSPACE</p>

        <nav class="sidebar-nav">

            <a href="dashboard.php" class="active">
                <span class="nav-icon">▦</span>
                Dashboard
            </a>

            <a href="browse_lost.php">
                <span class="nav-icon">⌕</span>
                Browse Lost
            </a>

            <a href="browse_found.php">
                <span class="nav-icon">◈</span>
                Browse Found
            </a>

            <a href="report_lost.php">
                <span class="nav-icon">＋</span>
                Report Lost
            </a>

            <a href="report_found.php">
                <span class="nav-icon">＋</span>
                Report Found
            </a>

            <a href="#my-reports">
                <span class="nav-icon">▤</span>
                My Reports
            </a>
            <a href="manage_claims.php">
    <span class="nav-icon">✓</span>
    My Item Claims
</a>

        </nav>

        <hr class="sidebar-divider">

        <p class="nav-label">ACCOUNT</p>

        <nav class="sidebar-nav">

            <a href="profile.php">
                <span class="nav-icon">◎</span>
                My Profile
            </a>

            <a href="../index.php">
                <span class="nav-icon">⌂</span>
                Visit Homepage
            </a>

        </nav>

        <div class="sidebar-bottom">

            <a href="logout.php">↪ Sign Out</a>

        </div>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="main">

        <!-- TOPBAR -->

        <header class="topbar">

            <div>

                <div class="topbar-title">
                    Overview
                </div>

                <div class="topbar-subtitle">
                    Your personal LostLink workspace
                </div>

            </div>

            <div class="topbar-right">

                <form class="search-box" action="browse_lost.php" method="GET">

                    <span>⌕</span>

                    <input
                        type="search"
                        name="search"
                        placeholder="Search lost items..."
                        aria-label="Search lost items"
                    >

                </form>

                <!-- CLICKABLE PROFILE -->

                <a
                    href="profile.php"
                    class="profile"
                    title="View and edit your profile"
                >

                    <?php if (!empty($profileImage)): ?>

                        <div class="avatar">

                            <img
                                src="../uploads/profiles/<?php echo e(basename($profileImage)); ?>"
                                alt="Profile picture"
                            >

                        </div>

                    <?php else: ?>

                        <div class="avatar">

                            <?php
                            echo e(
                                strtoupper(
                                    substr($_SESSION["full_name"] ?? "S", 0, 1)
                                )
                            );
                            ?>

                        </div>

                    <?php endif; ?>

                    <div class="profile-info">

                        <strong><?php echo $studentName; ?></strong>

                        <small>Student account · Edit profile ↗</small>

                    </div>

                </a>

            </div>

        </header>


        <!-- WELCOME HERO -->

        <section class="hero">

            <div class="hero-content">

                <span class="hero-label">
                    YOUR CAMPUS. YOUR COMMUNITY.
                </span>

                <h1>
                    Welcome back, <?php echo $studentName; ?>!
                </h1>

                <p>
                    Every lost item has a story. Explore campus reports,
                    share what you find and help reunite belongings
                    with their owners.
                </p>

                <div class="hero-actions">

                    <a href="report_lost.php" class="hero-btn primary">
                        + Report Lost Item
                    </a>

                    <a href="browse_found.php" class="hero-btn secondary">
                        Explore Found Items
                    </a>

                </div>

            </div>

            <div class="hero-decoration">L</div>

        </section>


        <!-- STATISTICS -->

        <section>

            <div class="section-head">

                <div>
                    <h2>Your Activity</h2>
                    <p>A live summary of your submitted reports</p>
                </div>

                <span class="section-link">PERSONAL OVERVIEW</span>

            </div>

            <div class="stats-grid">

                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon">▤</div>
                    </div>

                    <div class="stat-caption">Total Reports</div>

                    <div class="stat-number">
                        <?php echo $total; ?>
                    </div>

                    <div class="stat-note">All your submissions</div>

                </div>


                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon">⌕</div>
                    </div>

                    <div class="stat-caption">Lost Items</div>

                    <div class="stat-number">
                        <?php echo $lost; ?>
                    </div>

                    <div class="stat-note">Items you reported missing</div>

                </div>


                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon">◈</div>
                    </div>

                    <div class="stat-caption">Found Items</div>

                    <div class="stat-number">
                        <?php echo $found; ?>
                    </div>

                    <div class="stat-note">Items you reported found</div>

                </div>


                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon">◷</div>
                    </div>

                    <div class="stat-caption">Open Reports</div>

                    <div class="stat-number">
                        <?php echo $open; ?>
                    </div>

                    <div class="stat-note">Reports currently open</div>

                </div>

            </div>

        </section>


        <!-- ANALYTICS -->

        <section>

            <div class="section-head">

                <div>
                    <h2>Report Analytics</h2>
                    <p>Understand the distribution of your reports</p>
                </div>

            </div>

            <div class="analytics-grid">

                <div class="panel">

                    <div class="panel-title">
                        Report Type Distribution
                    </div>

                    <div class="panel-description">
                        Lost and found reports from your account
                    </div>

                    <div class="chart-area">

                        <div class="chart-row">

                            <span class="chart-label">Lost items</span>

                            <div class="chart-track">

                                <div
                                    class="chart-fill"
                                    style="width: <?php echo $lostPercent; ?>%;"
                                ></div>

                            </div>

                            <span class="chart-value">
                                <?php echo $lost; ?>
                            </span>

                        </div>


                        <div class="chart-row">

                            <span class="chart-label">Found items</span>

                            <div class="chart-track">

                                <div
                                    class="chart-fill gold"
                                    style="width: <?php echo $foundPercent; ?>%;"
                                ></div>

                            </div>

                            <span class="chart-value">
                                <?php echo $found; ?>
                            </span>

                        </div>

                    </div>

                    <p class="analytics-note">
                        Percentages are calculated from your total reports.
                    </p>

                </div>


                <div class="panel">

                    <div class="panel-title">
                        Report Status
                    </div>

                    <div class="panel-description">
                        Current status of your submitted reports
                    </div>

                    <div class="distribution">

                        <div class="distribution-row">

                            <div class="distribution-icon">◷</div>

                            <div class="distribution-info">
                                <strong>Open Reports</strong>
                                <small>
                                    <?php echo round($openPercent); ?>% of your reports
                                </small>
                            </div>

                            <div class="distribution-number">
                                <?php echo $open; ?>
                            </div>

                        </div>


                        <div class="distribution-row">

                            <div class="distribution-icon">✓</div>

                            <div class="distribution-info">
                                <strong>Closed Reports</strong>
                                <small>
                                    <?php echo round($closedPercent); ?>% of your reports
                                </small>
                            </div>

                            <div class="distribution-number">
                                <?php echo $closed; ?>
                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- QUICK ACTIONS -->

        <section>

            <div class="section-head">

                <div>
                    <h2>Quick Actions</h2>
                    <p>Everything you need, just one click away</p>
                </div>

            </div>

            <div class="actions-grid">

                <a href="report_lost.php" class="action-card">

                    <div class="action-icon">⌕</div>

                    <h3>Report Lost</h3>

                    <p>
                        Submit details about belongings you have misplaced.
                    </p>

                    <span>CREATE REPORT →</span>

                </a>


                <a href="report_found.php" class="action-card">

                    <div class="action-icon">◈</div>

                    <h3>Report Found</h3>

                    <p>
                        Help another student recover a missing belonging.
                    </p>

                    <span>CREATE REPORT →</span>

                </a>


                <a href="browse_lost.php" class="action-card">

                    <div class="action-icon">▤</div>

                    <h3>Browse Lost</h3>

                    <p>
                        Discover items that other students have lost.
                    </p>

                    <span>EXPLORE ITEMS →</span>

                </a>


                <a href="browse_found.php" class="action-card">

                    <div class="action-icon">▣</div>

                    <h3>Browse Found</h3>

                    <p>
                        Check whether someone has found your belongings.
                    </p>

                    <span>EXPLORE ITEMS →</span>

                </a>

            </div>

        </section>


        <!-- RECENT REPORTS AND CAMPUS LISTINGS -->

        <section class="content-grid">

            <div class="panel" id="my-reports">

                <div class="section-head" style="margin-top:0;">

                    <div>
                        <h2>My Recent Reports</h2>
                        <p>Your latest five submissions</p>
                    </div>

                    <span class="section-link">MY ACTIVITY</span>

                </div>


                <?php if ($recentReports->num_rows > 0): ?>

                    <?php while ($report = $recentReports->fetch_assoc()): ?>

                        <a
                            href="item_details.php?id=<?php echo (int) $report["item_id"]; ?>"
                            class="report-row"
                        >

                            <div class="report-left">

                                <?php if (!empty($report["image_path"])): ?>

                                    <img
                                        class="report-thumb"
                                        src="../<?php echo e($report["image_path"]); ?>"
                                        alt="<?php echo e($report["item_name"]); ?>"
                                    >

                                <?php else: ?>

                                    <div class="report-thumb-placeholder">
                                        📦
                                    </div>

                                <?php endif; ?>


                                <div>

                                    <div class="report-name">
                                        <?php echo e($report["item_name"]); ?>
                                    </div>

                                    <div class="report-meta">
                                        <?php echo e($report["category"]); ?>
                                        ·
                                        <?php echo date("d M Y", strtotime($report["created_at"])); ?>
                                    </div>

                                    <div class="report-meta">
                                        <?php echo ucfirst(e($report["item_type"])); ?> report
                                    </div>

                                </div>

                            </div>


                            <span class="status <?php echo $report["item_status"] === "open" ? "status-open" : "status-closed"; ?>">
                                <?php echo e($report["item_status"]); ?>
                            </span>

                        </a>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty-state">

                        <div style="font-size:35px;">📭</div>

                        <strong>No reports yet</strong>

                        <p>Your submitted reports will appear here.</p>

                        <a href="report_lost.php" class="section-link">
                            Create your first report →
                        </a>

                    </div>

                <?php endif; ?>

            </div>


            <div class="panel">

                <div class="section-head" style="margin-top:0;">

                    <div>
                        <h2>Latest Campus Reports</h2>
                        <p>Recently submitted open items</p>
                    </div>

                </div>


                <?php if ($listingsResult && $listingsResult->num_rows > 0): ?>

                    <?php while ($listing = $listingsResult->fetch_assoc()): ?>

                        <a
                            href="item_details.php?id=<?php echo (int) $listing["item_id"]; ?>"
                            class="listing-card"
                        >

                            <?php if (!empty($listing["image_path"])): ?>

                                <img
                                    src="../<?php echo e($listing["image_path"]); ?>"
                                    class="listing-image"
                                    alt="<?php echo e($listing["item_name"]); ?>"
                                >

                            <?php else: ?>

                                <div class="listing-placeholder">📦</div>

                            <?php endif; ?>


                            <div class="listing-info">

                                <strong>
                                    <?php echo e($listing["item_name"]); ?>
                                </strong>

                                <small>
                                    <?php echo e($listing["location"]); ?>
                                </small>

                                <span class="type-label">
                                    <?php echo e($listing["item_type"]); ?>
                                </span>

                            </div>

                        </a>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty-state">
                        No open campus reports available yet.
                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- CAMPUS TIPS -->

        <section class="tips-panel">

            <h3>✦ A Little LostLink Reminder</h3>

            <div class="tip-item">
                <span>01</span>
                <div>
                    Provide a clear description and accurate location
                    when submitting a report.
                </div>
            </div>

            <div class="tip-item">
                <span>02</span>
                <div>
                    Avoid publishing sensitive personal information
                    or full identification numbers.
                </div>
            </div>

            <div class="tip-item">
                <span>03</span>
                <div>
                    Check both lost and found listings regularly
                    to improve your chances of recovering belongings.
                </div>
            </div>

        </section>


        <!-- FOOTER -->

        <footer class="footer">

            © <?php echo date("Y"); ?> LostLink
            · University Lost & Found Platform

        </footer>

    </main>

</div>

</body>
<?php include_once __DIR__ . '/../includes/ai_chat_widget.php'; ?>
</html>

<?php

$recentStmt->close();
$conn->close();

?>
