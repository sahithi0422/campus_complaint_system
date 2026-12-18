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

// Overall statistics
$stats_sql = "SELECT
    COUNT(*) AS total,
    COALESCE(SUM(status IN ('Submitted', 'Under Review', 'Assigned')), 0) AS pending,
    COALESCE(SUM(status = 'In Progress'), 0) AS in_progress,
    COALESCE(SUM(status = 'Resolved'), 0) AS resolved,
    COALESCE(SUM(status = 'Closed'), 0) AS closed,
    COALESCE(SUM(status = 'Rejected'), 0) AS rejected
    FROM complaints";

$stats = $conn->query($stats_sql)->fetch_assoc();

// Department report
$department_sql = "SELECT
    d.department_name,
    COUNT(c.complaint_id) AS total
    FROM departments d
    LEFT JOIN complaints c
    ON d.department_id = c.department_id
    GROUP BY d.department_id, d.department_name
    ORDER BY total DESC";

$department_result = $conn->query($department_sql);

// Priority report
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

// Status report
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

// Feedback report
$feedback_sql = "SELECT
    COUNT(*) AS feedback_count,
    COALESCE(AVG(rating), 0) AS average_rating
    FROM complaint_feedback";

$feedback = $conn->query($feedback_sql)->fetch_assoc();

$report_date = date("d-m-Y h:i A");
?>

<!DOCTYPE html>
<html>
<head>
    <title>CampusCare Complaint Report</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            color: #222;
        }

        h1, h2 {
            color: #263b80;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #263b80;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .date {
            text-align: right;
            font-size: 13px;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 25px;
        }

        .box {
            border: 1px solid #ccc;
            padding: 15px;
            text-align: center;
        }

        .box h3 {
            font-size: 14px;
            margin: 0 0 10px;
        }

        .box p {
            font-size: 23px;
            font-weight: bold;
            margin: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        th, td {
            border: 1px solid #bbb;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #e8ecf8;
        }

        .feedback {
            border: 1px solid #bbb;
            padding: 15px;
        }

        .actions {
            margin-bottom: 25px;
        }

        button, a {
            display: inline-block;
            padding: 10px 16px;
            background: #263b80;
            color: white;
            border: none;
            text-decoration: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 8px;
        }

        @media print {
            body {
                margin: 12mm;
            }

            .actions {
                display: none;
            }

            .summary {
                grid-template-columns: repeat(3, 1fr);
            }

            .report-section {
                break-inside: avoid;
            }
        }

        @media screen and (max-width: 600px) {
            body {
                margin: 12px;
            }

            .summary {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>

<body>

<div class="actions">
    <button onclick="window.print()">Download / Save as PDF</button>
    <a href="reports.php">Back to Reports</a>
</div>

<div class="header">
    <h1>CampusCare</h1>
    <h2>Campus Complaint Management System</h2>
    <h3>Complaint Summary Report</h3>
</div>

<p class="date">
    <strong>Report Generated:</strong>
    <?php echo htmlspecialchars($report_date); ?>
</p>

<div class="report-section">
    <h2>1. Overall Complaint Summary</h2>

    <div class="summary">

        <div class="box">
            <h3>Total Complaints</h3>
            <p><?php echo $stats['total']; ?></p>
        </div>

        <div class="box">
            <h3>Pending</h3>
            <p><?php echo $stats['pending']; ?></p>
        </div>

        <div class="box">
            <h3>In Progress</h3>
            <p><?php echo $stats['in_progress']; ?></p>
        </div>

        <div class="box">
            <h3>Resolved</h3>
            <p><?php echo $stats['resolved']; ?></p>
        </div>

        <div class="box">
            <h3>Closed</h3>
            <p><?php echo $stats['closed']; ?></p>
        </div>

        <div class="box">
            <h3>Rejected</h3>
            <p><?php echo $stats['rejected']; ?></p>
        </div>

    </div>
</div>

<div class="report-section">
    <h2>2. Department-wise Complaint Report</h2>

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
    <h2>3. Priority-wise Complaint Report</h2>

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
    <h2>4. Status-wise Complaint Report</h2>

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
    <h2>5. Student Feedback Summary</h2>

    <div class="feedback">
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

<p style="text-align:center; margin-top:40px;">
    <strong>CampusCare - Making Campus Better Together</strong>
</p>

</body>
</html>

<?php
$conn->close();
?>