
<?php
$pageTitle = "LostLink | University Lost & Found";
$currentYear = date("Y");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo $pageTitle; ?></title>

    <meta name="description"
          content="LostLink helps university students report lost items, find belongings and reconnect people with their possessions.">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <!-- Navigation Bar -->
    <header class="navbar">
        <div class="container nav-container">

            <a href="index.php" class="logo">
                <span class="logo-icon">L</span>
                <span>Lost<span class="logo-highlight">Link</span></span>
            </a>

            <nav class="nav-links">
                <a href="index.php" class="active">Home</a>
                <a href="#how-it-works">How It Works</a>
                <a href="#lost-items">Lost Items</a>
                <a href="#found-items">Found Items</a>
            </nav>

            <div class="nav-buttons">
                <a href="student/login.php" class="login-btn">Login</a>
                <a href="student/register.php" class="register-btn">
                    Get Started
                </a>
            </div>

        </div>
    </header>


    <!-- Hero Section -->
    <main>

        <section class="hero">
            <div class="container hero-container">

                <div class="hero-content">

                    <span class="hero-tag">
                        UNIVERSITY LOST & FOUND PLATFORM
                    </span>

                    <h1>
                        Lost something?
                        <span>Let's find it together.</span>
                    </h1>

                    <p>
                        LostLink connects university students who have
                        lost their belongings with those who have found
                        them. A smarter, safer way to reunite people
                        with their possessions.
                    </p>

                    <div class="hero-buttons">
                        <a href="student/login.php" class="primary-btn">
                            Report Lost Item →
                        </a>

                        <a href="#found-items" class="secondary-btn">
                            Browse Found Items
                        </a>
                    </div>

                    <div class="hero-note">
                        <span>✓</span>
                        Built for our university community
                    </div>

                </div>

                <div class="hero-visual">

                    <div class="visual-card main-visual-card">
                        <div class="visual-icon">🔍</div>

                        <h3>Lost something?</h3>

                        <p>
                            Your belongings might be closer
                            than you think.
                        </p>

                        <div class="visual-divider"></div>

                        <div class="visual-status">
                            <span class="status-dot"></span>
                            Helping students reconnect
                        </div>
                    </div>

                    <div class="floating-card floating-top">
                        <span>🎒</span>
                        <div>
                            <strong>Lost & Found</strong>
                            <small>One connected community</small>
                        </div>
                    </div>

                    <div class="floating-card floating-bottom">
                        <span>🤝</span>
                        <div>
                            <strong>Return with trust</strong>
                            <small>Every belonging matters</small>
                        </div>
                    </div>

                </div>

            </div>
        </section>


        <!-- Introduction Section -->
        <section class="intro-section">
            <div class="container intro-container">

                <div>
                    <span class="section-tag">ABOUT LOSTLINK</span>
                    <h2>A little help can make a big difference.</h2>
                </div>

                <p>
                    LostLink provides a centralized platform for
                    university students to report missing belongings,
                    share found items and verify ownership before
                    reclaiming their possessions.
                </p>

            </div>
        </section>


        <!-- Lost and Found Cards -->
        <section class="items-section" id="lost-items">

            <div class="container">

                <div class="section-heading">
                    <span class="section-tag">GET STARTED</span>
                    <h2>How can we help you?</h2>
                    <p>
                        Choose what you need and let LostLink
                        help you take the next step.
                    </p>
                </div>

                <div class="items-grid">

                    <div class="item-card">
                        <div class="item-icon lost-icon">🔎</div>

                        <h3>I Lost Something</h3>

                        <p>
                            Missing your belongings?
                            Submit a lost item report and
                            help others identify what you lost.
                        </p>

                        <a href="student/login.php" class="card-link">
                            Report Lost Item →
                        </a>
                    </div>


                    <div class="item-card" id="found-items">
                        <div class="item-icon found-icon">🎒</div>

                        <h3>I Found Something</h3>

                        <p>
                            Found something on campus?
                            Report it so its rightful owner
                            can have a chance to recover it.
                        </p>

                        <a href="student/login.php" class="card-link">
                            Report Found Item →
                        </a>
                    </div>


                    <div class="item-card">
                        <div class="item-icon search-icon">📋</div>

                        <h3>Browse Items</h3>

                        <p>
                            Explore reported belongings
                            and check whether someone has
                            found your missing item.
                        </p>

                        <a href="student/login.php" class="card-link">
                            Explore Items →
                        </a>
                    </div>

                </div>

            </div>
        </section>


        <!-- How It Works -->
        <section class="how-section" id="how-it-works">

            <div class="container">

                <div class="section-heading">
                    <span class="section-tag">SIMPLE PROCESS</span>
                    <h2>How LostLink works</h2>
                    <p>
                        Reconnecting people with their belongings
                        in three simple steps.
                    </p>
                </div>

                <div class="steps-grid">

                    <div class="step-card">
                        <span class="step-number">01</span>
                        <h3>Report</h3>
                        <p>
                            Submit details about the item
                            you lost or found.
                        </p>
                    </div>

                    <div class="step-card">
                        <span class="step-number">02</span>
                        <h3>Connect</h3>
                        <p>
                            Search reported items and
                            identify potential matches.
                        </p>
                    </div>

                    <div class="step-card">
                        <span class="step-number">03</span>
                        <h3>Verify & Reclaim</h3>
                        <p>
                            Answer ownership verification
                            questions and recover your item.
                        </p>
                    </div>

                </div>

            </div>
        </section>


        <!-- Call To Action -->
        <section class="cta-section" id="report">

            <div class="container cta-container">

                <div>
                    <span class="cta-tag">BE PART OF THE COMMUNITY</span>

                    <h2>
                        Help someone find what they lost.
                    </h2>

                    <p>
                        One small act of honesty can make someone's day.
                        Let's build a more responsible campus together.
                    </p>
                </div>

                <a href="student/register.php" class="cta-button">
                    Join LostLink →
                </a>

            </div>

        </section>

    </main>


    <!-- Footer -->
    <footer class="footer">

        <div class="container footer-container">

            <a href="index.php" class="logo footer-logo">
                <span class="logo-icon">L</span>
                <span>Lost<span class="logo-highlight">Link</span></span>
            </a>

            <p>
                Reconnecting people with their belongings.
            </p>

            <div class="footer-bottom">
                <span>
                    © <?php echo $currentYear; ?> LostLink.
                    All rights reserved.
                </span>

                <span>Made for our university community.</span>
            </div>

        </div>

    </footer>

</body>
</html>
