<?php

session_start();

// Admin session protection
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: login.php");
    exit();
}

require_once "../config/database.php";

// Total complaints
$total_result = $conn->query(
    "SELECT COUNT(*) AS total FROM complaints"
);
$total_complaints = $total_result->fetch_assoc()["total"];

// Pending complaints
$pending_result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM complaints
     WHERE status IN ('Submitted', 'Under Review', 'Assigned')"
);
$pending_complaints = $pending_result->fetch_assoc()["total"];

// In-progress complaints
$progress_result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM complaints
     WHERE status = 'In Progress'"
);
$in_progress = $progress_result->fetch_assoc()["total"];

// Resolved complaints
$resolved_result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM complaints
     WHERE status = 'Resolved'"
);
$resolved = $resolved_result->fetch_assoc()["total"];

// Department-wise statistics
$department_stats = $conn->query(
    "SELECT
        d.department_name,
        COUNT(c.complaint_id) AS total
     FROM departments d
     LEFT JOIN complaints c
        ON d.department_id = c.department_id
     GROUP BY d.department_id, d.department_name
     ORDER BY total DESC"
);

// Priority-wise statistics
$priority_stats = $conn->query(
    "SELECT priority, COUNT(*) AS total
     FROM complaints
     GROUP BY priority
     ORDER BY total DESC"
);

// Student feedback rating
$rating_result = $conn->query(
    "SELECT AVG(rating) AS average_rating,
            COUNT(*) AS total_feedback
     FROM complaint_feedback"
);

$rating_data = $rating_result->fetch_assoc();

$average_rating = $rating_data["average_rating"] !== null
    ? number_format((float)$rating_data["average_rating"], 1)
    : "Not rated";

$total_feedback = $rating_data["total_feedback"];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - CampusCare</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7fc;
            color: #263238;
        }

        /* Navigation */

        .navbar {
            background: #263b80;
            padding: 18px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .admin-label {
            font-size: 14px;
        }

        .logout-btn {
            background: white;
            color: #263b80;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        /* Main Container */

        .container {
            max-width: 1200px;
            margin: auto;
            padding: 30px 20px;
        }

        /* Welcome Banner */

        .welcome-section {
            background: linear-gradient(120deg, #263b80, #5277c9);
            color: white;
            padding: 35px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .welcome-section h1 {
            margin: 0 0 12px;
            font-size: 30px;
        }

        .welcome-section p {
            margin: 0;
            line-height: 1.7;
        }

        /* Analytics */

        .section-title {
            color: #263b80;
            margin: 30px 0 20px;
            font-size: 23px;
        }

        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 20px;
        }

        .stat-card {
            background: white;
            padding: 23px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            border-left: 5px solid #4267bd;
        }

        .stat-icon {
            font-size: 28px;
        }

        .stat-card h3 {
            color: #666;
            font-size: 15px;
            margin: 12px 0 8px;
        }

        .stat-card h2 {
            color: #263b80;
            font-size: 30px;
            margin: 0;
        }

        .stat-card p {
            color: #777;
            font-size: 13px;
            margin-bottom: 0;
        }

        /* Report Tables */

        .report-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
            margin-top: 20px;
        }

        .report-section {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            overflow-x: auto;
        }

        .report-section h3 {
            color: #263b80;
            margin-top: 0;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .report-table th,
        .report-table td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #e5e8ef;
        }

        .report-table th {
            background: #edf1fa;
            color: #263b80;
        }

        /* Administration Features */

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
        }

        .feature-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            transition: transform 0.2s;
            border-top: 4px solid #4267bd;
        }

        .feature-card:hover {
            transform: translateY(-4px);
        }

        .feature-icon {
            font-size: 32px;
        }

        .feature-card h3 {
            color: #263b80;
            margin: 15px 0 10px;
        }

        .feature-card p {
            color: #666;
            line-height: 1.6;
            min-height: 48px;
        }

        .feature-btn {
            display: inline-block;
            background: #263b80;
            color: white;
            padding: 11px 17px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 10px;
        }

        .feature-btn:hover {
            background: #4267bd;
        }

        /* Footer */

        .footer {
            text-align: center;
            padding: 22px;
            margin-top: 40px;
            background: #e9eef9;
            color: #555;
        }

        /* Mobile */

        @media (max-width: 750px) {

            .report-grid {
                grid-template-columns: 1fr;
            }

            .welcome-section {
                padding: 25px;
            }

            .welcome-section h1 {
                font-size: 24px;
            }

            .navbar {
                padding: 15px 5%;
            }

            .logo {
                font-size: 21px;
            }

            .admin-label {
                display: none;
            }
        }

    </style>

</head>

<body>

<!-- Navigation -->

<header class="navbar">

    <div class="logo">CampusCare</div>

    <div class="nav-right">

        <span class="admin-label">Administrator Panel</span>

        <a href="../logout.php" class="logout-btn">
            Logout
        </a>

    </div>

</header>


<main class="container">

    <!-- Welcome Section -->

    <section class="welcome-section">

        <h1>Welcome, Admin! 👋</h1>

        <p>
            Manage campus complaints, monitor staff activities,
            track resolution progress and improve campus facilities
            through CampusCare.
        </p>

    </section>


    <!-- Analytics -->

    <h2 class="section-title">Complaint Analytics</h2>

    <div class="analytics-grid">

        <div class="stat-card">

            <div class="stat-icon">📋</div>

            <h3>Total Complaints</h3>

            <h2><?php echo $total_complaints; ?></h2>

        </div>


        <div class="stat-card">

            <div class="stat-icon">⏳</div>

            <h3>Pending Complaints</h3>

            <h2><?php echo $pending_complaints; ?></h2>

        </div>


        <div class="stat-card">

            <div class="stat-icon">🔄</div>

            <h3>In Progress</h3>

            <h2><?php echo $in_progress; ?></h2>

        </div>


        <div class="stat-card">

            <div class="stat-icon">✅</div>

            <h3>Resolved Complaints</h3>

            <h2><?php echo $resolved; ?></h2>

        </div>


        <div class="stat-card">

            <div class="stat-icon">⭐</div>

            <h3>Average Rating</h3>

            <h2><?php echo htmlspecialchars((string)$average_rating); ?></h2>

            <p>
                <?php echo $total_feedback; ?> feedback entries
            </p>

        </div>

    </div>


    <!-- Reports -->

    <h2 class="section-title">Complaint Reports</h2>

    <div class="report-grid">

        <!-- Department Report -->

        <div class="report-section">

            <h3>🏢 Department-wise Complaints</h3>

            <table class="report-table">

                <tr>
                    <th>Department</th>
                    <th>Total</th>
                </tr>

                <?php while ($row = $department_stats->fetch_assoc()) { ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($row["department_name"]); ?>
                        </td>

                        <td>
                            <?php echo $row["total"]; ?>
                        </td>

                    </tr>

                <?php } ?>

            </table>

        </div>


        <!-- Priority Report -->

        <div class="report-section">

            <h3>⚡ Priority-wise Complaints</h3>

            <table class="report-table">

                <tr>
                    <th>Priority</th>
                    <th>Total</th>
                </tr>

                <?php while ($row = $priority_stats->fetch_assoc()) { ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($row["priority"]); ?>
                        </td>

                        <td>
                            <?php echo $row["total"]; ?>
                        </td>

                    </tr>

                <?php } ?>

            </table>

        </div>

    </div>


    <!-- Administration Features -->

    <h2 class="section-title">Administration Features</h2>

    <div class="feature-grid">


        <div class="feature-card">

            <div class="feature-icon">📋</div>

            <h3>Manage Complaints</h3>

            <p>
                View all complaints submitted by students
                and monitor their details.
            </p>

            <a href="view_complaints.php" class="feature-btn">
                View All Complaints
            </a>

        </div>


        <div class="feature-card">

            <div class="feature-icon">👥</div>

            <h3>Manage Staff</h3>

            <p>
                Create staff accounts and manage
                their department information.
            </p>

            <a href="manage_staff.php" class="feature-btn">
                Add Staff Members
            </a>

        </div>


        <div class="feature-card">

            <div class="feature-icon">📌</div>

            <h3>Assign Complaints</h3>

            <p>
                Assign complaints to appropriate staff
                members based on their departments.
            </p>

            <a href="assign_complaint.php" class="feature-btn">
                Assign Now
            </a>

        </div>


        <div class="feature-card">

            <div class="feature-icon">📊</div>

            <h3>Complaint Reports</h3>

            <p>
                Monitor complaint statistics and
                download detailed complaint reports.
            </p>

            <a href="reports.php" class="feature-btn">
                View Reports
            </a>

        </div>

    </div>

</main>


<footer class="footer">

    <p>CampusCare © 2026 | Making Campus Better Together</p>

</footer>

</body>
</html>

<?php
$conn->close();
?>