
<?php

session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "student") {
    header("Location: login.php");
    exit();
}

$studentName = htmlspecialchars($_SESSION["full_name"]);
$studentEmail = htmlspecialchars($_SESSION["email"]);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | LostLink</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .dashboard {
            max-width: 1100px;
            margin: 60px auto;
            padding: 20px;
        }

        .welcome-card {
            background: #f0f7f3;
            padding: 35px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .welcome-card h1 {
            color: #245b43;
            margin-bottom: 10px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }

        .dashboard-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #e5e5e5;
        }

        .dashboard-card h3 {
            color: #245b43;
            margin-bottom: 10px;
        }

        .dashboard-card p {
            color: #666;
            line-height: 1.6;
        }

        .logout-btn {
            display: inline-block;
            background: #245b43;
            color: white;
            padding: 12px 22px;
            border-radius: 7px;
            text-decoration: none;
            margin-top: 20px;
        }

        .logout-btn:hover {
            background: #183e2e;
        }
    </style>

</head>

<body>

    <main class="dashboard">

        <section class="welcome-card">

            <h1>Welcome, <?php echo $studentName; ?>!</h1>

            <p>
                Welcome to your LostLink student dashboard.
                Manage your lost and found reports from here.
            </p>

            <p>
                <strong>Email:</strong>
                <?php echo $studentEmail; ?>
            </p>

            <a href="logout.php" class="logout-btn">
                Logout
            </a>

        </section>


        <section>

            <h2>Your Dashboard</h2>

            <p>
                Choose an action to get started with LostLink.
            </p>

            <div class="dashboard-grid">

                <div class="dashboard-card">

                    <h3>🔎 Report Lost Item</h3>

                    <p>
                        Report belongings you have lost
                        around your university campus.
                    </p>

                    <strong>Coming Soon</strong>

                </div>


                <div class="dashboard-card">

                    <h3>🎒 Report Found Item</h3>

                    <p>
                        Help someone recover their belongings
                        by reporting an item you found.
                    </p>

                    <strong>Coming Soon</strong>

                </div>


                <div class="dashboard-card">

                    <h3>📋 Browse Items</h3>

                    <p>
                        Explore lost and found reports
                        submitted by other students.
                    </p>

                    <strong>Coming Soon</strong>

                </div>


                <div class="dashboard-card">

                    <h3>📦 My Reports</h3>

                    <p>
                        Keep track of the items you
                        have reported.
                    </p>

                    <strong>Coming Soon</strong>

                </div>

            </div>

        </section>

    </main>

</body>

</html>
