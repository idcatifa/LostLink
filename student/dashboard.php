
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Protect the student dashboard
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: login.php");
    exit();
}

$userId = (int) $_SESSION["user_id"];

$fullName = htmlspecialchars($_SESSION["full_name"], ENT_QUOTES, "UTF-8");
$email = htmlspecialchars($_SESSION["email"], ENT_QUOTES, "UTF-8");

// Get the student's lost and found item counts
$lostCount = 0;
$foundCount = 0;
$totalCount = 0;

$stmt = $conn->prepare(
    "SELECT item_type, COUNT(*) AS total
     FROM items
     WHERE user_id = ?
     GROUP BY item_type"
);

if ($stmt) {
    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        if ($row["item_type"] === "lost") {
            $lostCount = (int) $row["total"];
        } elseif ($row["item_type"] === "found") {
            $foundCount = (int) $row["total"];
        }
    }

    $stmt->close();
}

$totalCount = $lostCount + $foundCount;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | LostLink</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: var(--cream);
            min-height: 100vh;
        }

        .dashboard-navbar {
            background: white;
            border-bottom: 1px solid var(--border);
        }

        .dashboard-nav-content {
            min-height: 78px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .dashboard-nav-links {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .dashboard-nav-links a {
            font-size: 14px;
            font-weight: 600;
            color: var(--gray);
        }

        .dashboard-nav-links a:hover {
            color: var(--primary);
        }

        .logout-btn {
            padding: 10px 18px;
            border: 1px solid var(--border);
            border-radius: 7px;
            color: var(--primary);
            font-size: 13px;
            font-weight: 700;
        }

        .logout-btn:hover {
            background: var(--primary-light);
        }

        .dashboard-main {
            padding: 50px 0 70px;
        }

        .welcome-section {
            background: var(--primary);
            color: white;
            padding: 38px;
            border-radius: 15px;
            margin-bottom: 35px;
        }

        .welcome-section .section-tag {
            color: #D9C18C;
        }

        .welcome-section h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 30px;
            margin-bottom: 8px;
        }

        .welcome-section p {
            color: #D4E2D8;
            font-size: 14px;
        }

        .dashboard-heading {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 23px;
            color: var(--primary);
            margin-bottom: 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            padding: 25px;
            border-radius: 12px;
        }

        .stat-card span {
            font-size: 13px;
            color: var(--gray);
        }

        .stat-card h2 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--primary);
            font-size: 32px;
            margin-top: 8px;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .action-card {
            background: white;
            padding: 27px;
            border: 1px solid var(--border);
            border-radius: 12px;
        }

        .action-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
            margin-bottom: 17px;
        }

        .action-card h3 {
            color: var(--primary);
            font-size: 17px;
            margin-bottom: 8px;
        }

        .action-card p {
            color: var(--gray);
            font-size: 13px;
            line-height: 1.7;
        }

        .coming-soon {
            display: inline-block;
            margin-top: 17px;
            color: var(--gold);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .profile-card {
            margin-top: 35px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 25px;
        }

        .profile-card h3 {
            color: var(--primary);
            margin-bottom: 15px;
        }

        .profile-card p {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 8px;
        }

        .dashboard-footer {
            text-align: center;
            padding: 22px;
            color: var(--gray);
            font-size: 12px;
        }

        @media (max-width: 750px) {
            .stats-grid,
            .action-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-nav-content {
                flex-wrap: wrap;
                padding: 15px 0;
            }

            .dashboard-nav-links {
                gap: 12px;
            }

            .welcome-section {
                padding: 27px;
            }

            .welcome-section h1 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<header class="dashboard-navbar">
    <div class="container dashboard-nav-content">

        <a href="../index.php" class="logo">
            <span class="logo-icon">L</span>
            Lost<span class="logo-highlight">Link</span>
        </a>

        <nav class="dashboard-nav-links">
            <a href="../index.php">Home</a>
            <a href="logout.php" class="logout-btn">Logout ↗</a>
        </nav>

    </div>
</header>

<main class="container dashboard-main">

    <section class="welcome-section">

        <span class="section-tag">STUDENT DASHBOARD</span>

        <h1>Welcome, <?php echo $fullName; ?>!</h1>

        <p>
            Manage your lost and found reports and help reunite
            belongings with their owners.
        </p>

    </section>

    <h2 class="dashboard-heading">Your Activity</h2>

    <section class="stats-grid">

        <div class="stat-card">
            <span>Total Reports</span>
            <h2><?php echo $totalCount; ?></h2>
        </div>

        <div class="stat-card">
            <span>Lost Items Reported</span>
            <h2><?php echo $lostCount; ?></h2>
        </div>

        <div class="stat-card">
            <span>Found Items Reported</span>
            <h2><?php echo $foundCount; ?></h2>
        </div>

    </section>

    <h2 class="dashboard-heading">Quick Actions</h2>

    <section class="action-grid">

        <!-- Report Lost Item -->
        <div class="action-card">

            <div class="action-icon">🔍</div>

            <h3>Report Lost Item</h3>

            <p>
                Report something you have lost on campus
                so others can help you find it.
            </p>

            <a href="report_lost.php" class="card-link">
                Report an Item →
            </a>

        </div>

        <!-- Report Found Item -->
        <div class="action-card">

            <div class="action-icon">📦</div>

            <h3>Report Found Item</h3>

            <p>
                Help another student by reporting an
                item you have found.
            </p>

            <a href="report_found.php" class="card-link">
                Report Found Item →
            </a>

        </div>

        <!-- Browse Lost Items -->
        <div class="action-card">

            <div class="action-icon">📋</div>

            <h3>Browse Lost Items</h3>

            <p>
                Explore lost items reported by other
                students and search for missing belongings.
            </p>

            <a href="browse_lost.php" class="card-link">
                Browse Items →
            </a>

        </div>

    </section>

    <section class="profile-card">

        <h3>Your Account</h3>

        <p><strong>Name:</strong> <?php echo $fullName; ?></p>

        <p><strong>Email:</strong> <?php echo $email; ?></p>

        <p><strong>Account Type:</strong> Student</p>

    </section>

</main>

<footer class="dashboard-footer">
    © <?php echo date("Y"); ?> LostLink | University Lost & Found
</footer>

</body>
</html>
