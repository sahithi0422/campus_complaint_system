<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "staff") {
    header("Location: login.php");
    exit();
}

require_once "../config/database.php";

$department_id = $_SESSION["department_id"];

$stmt = $conn->prepare(
    "SELECT department_name
     FROM departments
     WHERE department_id = ?"
);

$stmt->bind_param("i", $department_id);
$stmt->execute();

$result = $stmt->get_result();
$department = $result->fetch_assoc();

$department_name = $department
    ? $department["department_name"]
    : "Not assigned";

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard | CampusCare</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f5fb;
            color: #1e293b;
        }

        .navbar {
            background: #1746a2;
            color: white;
            padding: 17px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 23px;
            font-weight: bold;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            background: #ffffff22;
            padding: 10px 18px;
            border-radius: 7px;
            font-size: 14px;
        }

        .navbar a:hover {
            background: #ffffff38;
        }

        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .welcome-card {
            background: linear-gradient(120deg, #1746a2, #3478d4);
            color: white;
            padding: 35px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 8px 22px rgba(23, 70, 162, 0.15);
        }

        .welcome-card h1 {
            font-size: 27px;
            margin-bottom: 12px;
        }

        .welcome-card p {
            font-size: 15px;
            line-height: 1.6;
            color: #e4edff;
        }

        .department {
            display: inline-block;
            margin-top: 17px;
            padding: 8px 13px;
            background: #ffffff25;
            border-radius: 20px;
            font-size: 13px;
        }

        .section-title {
            font-size: 21px;
            margin-bottom: 18px;
            color: #173b75;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .feature-card {
            background: white;
            padding: 27px;
            border-radius: 13px;
            box-shadow: 0 5px 18px rgba(15, 40, 80, 0.06);
            border: 1px solid #e5eaf2;
        }

        .card-icon {
            width: 48px;
            height: 48px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #e8f0ff;
            color: #1746a2;
            border-radius: 12px;
            font-size: 23px;
            margin-bottom: 17px;
        }

        .feature-card h3 {
            color: #1e3a68;
            font-size: 19px;
            margin-bottom: 11px;
        }

        .feature-card p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .feature-card a {
            display: inline-block;
            background: #1746a2;
            color: white;
            padding: 11px 17px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .feature-card a:hover {
            background: #12377f;
        }

        .footer {
            text-align: center;
            padding: 25px 15px;
            color: #64748b;
            font-size: 13px;
        }

        @media (max-width: 650px) {
            .navbar {
                padding: 16px 20px;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .welcome-card {
                padding: 25px;
            }

            .welcome-card h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="logo">CampusCare</div>
    <a href="logout.php">Logout</a>
</nav>

<main class="container">

    <section class="welcome-card">
        <h1>
            Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?>!
        </h1>

        <p>
            Welcome to your CampusCare Staff Dashboard.
            Manage and track the complaints assigned to you.
        </p>

        <div class="department">
            Department: <?php echo htmlspecialchars($department_name); ?>
        </div>
    </section>

    <h2 class="section-title">Staff Workspace</h2>

    <section class="cards">

        <div class="feature-card">
            <div class="card-icon">📋</div>

            <h3>My Assigned Complaints</h3>

            <p>
                View the complaints assigned specifically to you
                and monitor their current progress.
            </p>

            <a href="my_assigned_complaints.php">
                View Complaints
            </a>
        </div>

        <div class="feature-card">
            <div class="card-icon">🔄</div>

            <h3>Update Complaint Status</h3>

            <p>
                Update the progress of complaints assigned to you
                and record your remarks.
            </p>

            <a href="update_complaint.php">
                Update Status
            </a>
        </div>

    </section>

</main>

<footer class="footer">
    © 2026 CampusCare. All rights reserved.
</footer>

</body>
</html>