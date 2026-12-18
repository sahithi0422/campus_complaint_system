<?php
session_start();

include "../config/database.php";

// Allow only staff members
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$staff_id = $_SESSION['user_id'];

// Fetch only complaints assigned to this staff member
$sql = "SELECT 
            c.complaint_id,
            c.title,
            c.description,
            c.priority,
            c.status,
            c.created_at,
            u.name AS student_name,
            cat.category_name,
            d.department_name
        FROM complaint_assignments a
        JOIN complaints c 
            ON a.complaint_id = c.complaint_id
        JOIN users u 
            ON c.user_id = u.user_id
        JOIN categories cat 
            ON c.category_id = cat.category_id
        JOIN departments d 
            ON c.department_id = d.department_id
        WHERE a.staff_id = ?
        ORDER BY a.assigned_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $staff_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Assigned Complaints</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<h1>My Assigned Complaints</h1>

<p>View complaints assigned to you by the administrator.</p>

<a href="dashboard.php">Back to Dashboard</a>

<?php if ($result->num_rows > 0) { ?>

    <?php while ($row = $result->fetch_assoc()) { ?>

        <div class="complaint-card">

            <h2>
                <?php echo htmlspecialchars($row['title']); ?>
            </h2>

            <p><strong>Complaint ID:</strong>
                <?php echo $row['complaint_id']; ?>
            </p>

            <p><strong>Student:</strong>
                <?php echo htmlspecialchars($row['student_name']); ?>
            </p>

            <p><strong>Category:</strong>
                <?php echo htmlspecialchars($row['category_name']); ?>
            </p>

            <p><strong>Department:</strong>
                <?php echo htmlspecialchars($row['department_name']); ?>
            </p>

            <p><strong>Description:</strong>
                <?php echo htmlspecialchars($row['description']); ?>
            </p>

            <p><strong>Priority:</strong>
                <?php echo htmlspecialchars($row['priority']); ?>
            </p>

            <p><strong>Status:</strong>
                <?php echo htmlspecialchars($row['status']); ?>
            </p>

            <p><strong>Submitted On:</strong>
                <?php echo htmlspecialchars($row['created_at']); ?>
            </p>

        </div>

    <?php } ?>

<?php } else { ?>

    <p>No complaints have been assigned to you yet.</p>

<?php } ?>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>