<?php
session_start();

// Check whether student is logged in
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: ../login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard - CampusCare</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7fc;
            color: #263238;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 7%;
            background: #263b80;
            color: white;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
        }

        .logout-btn {
            background: white;
            color: #263b80;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        .welcome-section {
            margin: 35px auto;
            max-width: 1100px;
            padding: 40px;
            background: linear-gradient(120deg, #263b80, #4267bd);
            color: white;
            border-radius: 12px;
        }

        .welcome-section h1 {
            margin-top: 0;
            font-size: 30px;
        }

        .welcome-section p {
            line-height: 1.7;
            font-size: 16px;
        }

        .dashboard-section {
            max-width: 1100px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .dashboard-section h2 {
            color: #263b80;
            margin-bottom: 25px;
        }

        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 22px;
        }

        .dashboard-card {
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
            border-top: 4px solid #4267bd;
            transition: transform 0.2s;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
        }

        .card-icon {
            font-size: 35px;
            margin-bottom: 15px;
        }

        .dashboard-card h3 {
            color: #263b80;
            font-size: 20px;
        }

        .dashboard-card p {
            color: #666;
            line-height: 1.6;
            min-height: 48px;
        }

        .card-btn {
            display: inline-block;
            background: #263b80;
            color: white;
            padding: 11px 18px;
            border-radius: 6px;
            text-decoration: none;
            margin-top: 10px;
        }

        .card-btn:hover {
            background: #4267bd;
        }

        .dashboard-footer {
            text-align: center;
            padding: 25px;
            margin-top: 50px;
            background: #e9eef9;
            color: #555;
        }

        @media (max-width: 600px) {
            .welcome-section {
                margin: 20px 15px;
                padding: 25px;
            }

            .welcome-section h1 {
                font-size: 24px;
            }

            .navbar {
                padding: 15px 5%;
            }
        }
    </style>
</head>

<body>

    <header>
        <nav class="navbar">
            <div class="logo">CampusCare</div>

            <a href="../logout.php" class="logout-btn">
                Logout
            </a>
        </nav>
    </header>

    <section class="welcome-section">

        <h1>
            Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?>!
        </h1>

        <p>
            Welcome to your CampusCare student dashboard.
            Report campus problems, monitor complaint progress
            and share your feedback to help improve campus facilities.
        </p>

    </section>

    <section class="dashboard-section">

        <h2>Student Dashboard</h2>

        <div class="dashboard-cards">

            <div class="dashboard-card">
                <div class="card-icon">📝</div>

                <h3>Submit Complaint</h3>

                <p>
                    Report campus problems related to maintenance,
                    internet, hostel, library and other facilities.
                </p>

                <a href="submit_complaint.php" class="card-btn">
                    Submit Now
                </a>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">📋</div>

                <h3>My Complaints</h3>

                <p>
                    View your submitted complaints and track
                    their current status and updates.
                </p>

                <a href="my_complaints.php" class="card-btn">
                    View Complaints
                </a>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">⭐</div>

                <h3>Feedback</h3>

                <p>
                    Share your experience and rate the resolution
                    after your complaint has been resolved.
                </p>

                <a href="my_complaints.php" class="card-btn">
                    Give Feedback
                </a>
            </div>

        </div>

    </section>

    <footer class="dashboard-footer">
        <p>CampusCare © 2026 | Making Campus Better Together</p>
    </footer>

</body>
</html>