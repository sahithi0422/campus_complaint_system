<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: login.php");
    exit();
}

require_once "../config/database.php";

// Overall complaint statistics
$stats_sql = "SELECT
    COUNT(*) AS total,
    COALESCE(SUM(status IN ('Submitted', 'Under Review', 'Assigned')), 0) AS pending,
    COALESCE(SUM(status = 'In Progress'), 0) AS in_progress,
    COALESCE(SUM(status = 'Resolved'), 0) AS resolved,
    COALESCE(SUM(status = 'Closed'), 0) AS closed,
    COALESCE(SUM(status = 'Rejected'), 0) AS rejected
    FROM complaints";

$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Department-wise report
$department_sql = "SELECT
    d.department_name,
    COUNT(c.complaint_id) AS total
    FROM departments d
    LEFT JOIN complaints c
    ON d.department_id = c.department_id
    GROUP BY d.department_id, d.department_name
    ORDER BY total DESC";

$department_result = $conn->query($department_sql);

// Priority-wise report
$priority_sql = "SELECT priority, COUNT(*) AS total
    FROM complaints
    GROUP BY priority
    ORDER BY CASE priority
        WHEN 'Critical' THEN 1
        WHEN 'High' THEN 2
        WHEN 'Medium' THEN 3
        WHEN 'Low' THEN 4
        ELSE 5
    END";

$priority_result = $conn->query($priority_sql);

// Status-wise report
$status_sql = "SELECT status, COUNT(*) AS total
    FROM complaints
    GROUP BY status
    ORDER BY CASE status
        WHEN 'Submitted' THEN 1
        WHEN 'Under Review' THEN 2
        WHEN 'Assigned' THEN 3
        WHEN 'In Progress' THEN 4
        WHEN 'Resolved' THEN 5
        WHEN 'Closed' THEN 6
        WHEN 'Rejected' THEN 7
        ELSE 8
    END";

$status_result = $conn->query($status_sql);

// Feedback summary
$feedback_sql = "SELECT
    COUNT(*) AS feedback_count,
    COALESCE(AVG(rating), 0) AS average_rating
    FROM complaint_feedback";

$feedback_result = $conn->query($feedback_sql);
$feedback = $feedback_result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Complaint Reports</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 25px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1 {
            color: #263238;
        }

        .links {
            margin-bottom: 25px;
        }

        .links a {
            display: inline-block;
            margin-right: 10px;
            padding: 10px 15px;
            background: #263b80;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }

        .stat-card h3 {
            color: #555;
            font-size: 15px;
            margin-top: 0;
        }

        .stat-card p {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 0;
            color: #263b80;
        }

        .report-section {
            background: white;
            padding: 20px;
            margin-bottom: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #263b80;
            color: white;
        }

        tr:hover {
            background: #f5f5f5;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Complaint Reports</h1>
    <p>View complaint statistics and department-wise performance.</p>

    <div class="links">
        <a href="dashboard.php">Back to Dashboard</a>
        <a href="view_complaints.php">Manage Complaints</a>
        <a href="print_report.php">Download PDF Report</a>
    </div>

    <h2>Overall Complaint Summary</h2>

    <div class="stats">

        <div class="stat-card">
            <h3>Total Complaints</h3>
            <p><?php echo $stats['total']; ?></p>
        </div>

        <div class="stat-card">
            <h3>Pending Complaints</h3>
            <p><?php echo $stats['pending']; ?></p>
        </div>

        <div class="stat-card">
            <h3>In Progress</h3>
            <p><?php echo $stats['in_progress']; ?></p>
        </div>

        <div class="stat-card">
            <h3>Resolved</h3>
            <p><?php echo $stats['resolved']; ?></p>
        </div>

        <div class="stat-card">
            <h3>Closed</h3>
            <p><?php echo $stats['closed']; ?></p>
        </div>

        <div class="stat-card">
            <h3>Rejected</h3>
            <p><?php echo $stats['rejected']; ?></p>
        </div>

    </div>

    <div class="report-section">
        <h2>Department-wise Complaint Report</h2>

        <table>
            <tr>
                <th>Department</th>
                <th>Total Complaints</th>
            </tr>

            <?php while ($row = $department_result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['department_name']); ?></td>
                    <td><?php echo $row['total']; ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <div class="report-section">
        <h2>Priority-wise Complaint Report</h2>

        <table>
            <tr>
                <th>Priority</th>
                <th>Total Complaints</th>
            </tr>

            <?php while ($row = $priority_result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['priority']); ?></td>
                    <td><?php echo $row['total']; ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <div class="report-section">
        <h2>Status-wise Complaint Report</h2>

        <table>
            <tr>
                <th>Status</th>
                <th>Total Complaints</th>
            </tr>

            <?php while ($row = $status_result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['status']); ?></td>
                    <td><?php echo $row['total']; ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <div class="report-section">
        <h2>Student Feedback Summary</h2>

        <p>
            Total Feedback Responses:
            <strong><?php echo $feedback['feedback_count']; ?></strong>
        </p>

        <p>
            Average Rating:
            <strong><?php echo number_format((float)$feedback['average_rating'], 2); ?> / 5</strong>
        </p>
    </div>

</div>

</body>
</html>

<?php
$conn->close();
?>