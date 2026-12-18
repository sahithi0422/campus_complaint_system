<?php

session_start();

// Check admin login
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

require_once "../config/database.php";

// Fetch all complaints with student and department details
$sql = "SELECT
            c.complaint_id,
            c.title,
            c.description,
            c.evidence,
            c.priority,
            c.status,
            c.created_at,
            u.name AS student_name,
            u.email AS student_email,
            cat.category_name,
            d.department_name
        FROM complaints c
        JOIN users u ON c.user_id = u.user_id
        JOIN categories cat ON c.category_id = cat.category_id
        JOIN departments d ON c.department_id = d.department_id";

// Get selected priority
$selected_priority = $_GET['priority'] ?? '';

// Apply priority filter
if (in_array($selected_priority, ['Low', 'Medium', 'High', 'Critical'])) {

    $sql .= " WHERE c.priority = ? ORDER BY c.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $selected_priority);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $sql .= " ORDER BY c.created_at DESC";

    $result = $conn->query($sql);
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Complaints - CampusCare</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="dashboard-container">

    <h1>Manage Complaints</h1>

    <p>View all complaints submitted by students.</p>

    <a href="dashboard.php" class="register-btn">
        Back to Dashboard
    </a>
    <!-- Priority Filter -->
<form method="GET" action="view_complaints.php" style="margin: 25px 0;">

    <label for="priority"><strong>Filter by Priority:</strong></label>

    <select name="priority" id="priority" onchange="this.form.submit()">

        <option value="">All Priorities</option>

        <option value="Low" <?php if ($selected_priority == "Low") echo "selected"; ?>>
            Low
        </option>

        <option value="Medium" <?php if ($selected_priority == "Medium") echo "selected"; ?>>
            Medium
        </option>

        <option value="High" <?php if ($selected_priority == "High") echo "selected"; ?>>
            High
        </option>

        <option value="Critical" <?php if ($selected_priority == "Critical") echo "selected"; ?>>
            Critical
        </option>

    </select>

    <div class="complaint-list">

        <?php if ($result && $result->num_rows > 0) { ?>

            <?php while ($row = $result->fetch_assoc()) { ?>

                <div class="complaint-card">

                    <h3>
                        <?php echo htmlspecialchars($row["title"]); ?>
                    </h3>

                    <p>
                        <strong>Complaint ID:</strong>
                        <?php echo $row["complaint_id"]; ?>
                    </p>

                    <p>
                        <strong>Student Name:</strong>
                        <?php echo htmlspecialchars($row["student_name"]); ?>
                    </p>

                    <p>
                        <strong>Student Email:</strong>
                        <?php echo htmlspecialchars($row["student_email"]); ?>
                    </p>

                    <p>
                        <strong>Category:</strong>
                        <?php echo htmlspecialchars($row["category_name"]); ?>
                    </p>

                    <p>
                        <strong>Department:</strong>
                        <?php echo htmlspecialchars($row["department_name"]); ?>
                    </p>

                    <p>
                        <strong>Priority:</strong>
                        <?php echo htmlspecialchars($row["priority"]); ?>
                    </p>

                    <p>
                        <strong>Status:</strong>
                        <?php echo htmlspecialchars($row["status"]); ?>
                    </p>

                    <p>
                        <strong>Description:</strong>
                        <?php echo nl2br(htmlspecialchars($row["description"])); ?>
                    </p>
                    <!-- Uploaded Evidence -->
<p><strong>Uploaded Evidence:</strong></p>

<?php if (!empty($row["evidence"])) { ?>

    <img
        src="../<?php echo htmlspecialchars($row["evidence"]); ?>"
        alt="Complaint Evidence"
        style="width:250px; max-width:100%; border-radius:10px; margin-top:10px;"
    >

<?php } else { ?>

    <p>No image uploaded.</p>

<?php } ?>

                    <p>
                        <strong>Submitted On:</strong>
                        <?php echo htmlspecialchars($row["created_at"]); ?>
                    </p>

                </div>

            <?php } ?>

        <?php } else { ?>

            <p>No complaints have been submitted yet.</p>

        <?php } ?>

    </div>

</div>

</body>
</html>

<?php
$conn->close();
?>