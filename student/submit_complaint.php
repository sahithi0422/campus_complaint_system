<?php

session_start();

require_once "../config/database.php";

// Check student login
if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: ../login.php");
    exit();
}

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $user_id = $_SESSION["user_id"];
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category_id = (int)($_POST["category_id"] ?? 0);
    $priority = $_POST["priority"] ?? "";

    $allowed_priorities = ["Low", "Medium", "High", "Critical"];

    $evidence_path = null;

    // Validate complaint fields
    if (
        $title === "" ||
        $description === "" ||
        $category_id <= 0 ||
        !in_array($priority, $allowed_priorities, true)
    ) {

        $message = "Please fill in all fields correctly.";
        $message_type = "error";

    } else {

        // Validate uploaded image if provided
        if (
            isset($_FILES["evidence"]) &&
            $_FILES["evidence"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES["evidence"];

            if ($file["error"] !== UPLOAD_ERR_OK) {

                $message = "Image upload failed.";
                $message_type = "error";

            } elseif ($file["size"] > 5 * 1024 * 1024) {

                $message = "Image must be smaller than 5 MB.";
                $message_type = "error";

            } else {

                $allowed_types = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png"
                ];

                $file_info = new finfo(FILEINFO_MIME_TYPE);
                $mime_type = $file_info->file($file["tmp_name"]);

                if (!isset($allowed_types[$mime_type])) {

                    $message = "Only JPG, JPEG and PNG images are allowed.";
                    $message_type = "error";

                } else {

                    $upload_dir = "../uploads/";

                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }

                    $file_name = bin2hex(random_bytes(16))
                               . "." . $allowed_types[$mime_type];

                    $destination = $upload_dir . $file_name;

                    if (move_uploaded_file($file["tmp_name"], $destination)) {
                        $evidence_path = "uploads/" . $file_name;
                    } else {
                        $message = "Unable to save uploaded image.";
                        $message_type = "error";
                    }
                }
            }
        }

        // Continue only if image validation was successful
        if ($message_type !== "error") {

            // Get department linked to selected category
            $category_query = $conn->prepare(
                "SELECT department_id
                 FROM categories
                 WHERE category_id = ?"
            );

            $category_query->bind_param("i", $category_id);
            $category_query->execute();

            $category_result = $category_query->get_result();

            if ($category_result->num_rows !== 1) {

                $message = "Please select a valid category.";
                $message_type = "error";

            } else {

                $category = $category_result->fetch_assoc();
                $department_id = $category["department_id"];

                // Save complaint including evidence path
                $stmt = $conn->prepare(
                    "INSERT INTO complaints
                    (user_id, category_id, department_id,
                     title, description, priority, status, evidence)
                    VALUES (?, ?, ?, ?, ?, ?, 'Submitted', ?)"
                );

                $stmt->bind_param(
                    "iiissss",
                    $user_id,
                    $category_id,
                    $department_id,
                    $title,
                    $description,
                    $priority,
                    $evidence_path
                );

                if ($stmt->execute()) {

                    $complaint_id = $conn->insert_id;

                    // Record initial status
                    $history = $conn->prepare(
                        "INSERT INTO complaint_updates
                        (complaint_id, updated_by, old_status,
                         new_status, remarks)
                        VALUES (?, ?, NULL, 'Submitted',
                                'Complaint submitted by student')"
                    );

                    $history->bind_param(
                        "ii",
                        $complaint_id,
                        $user_id
                    );

                    $history->execute();
                    $history->close();

                    $message = "Complaint submitted successfully! Your Complaint ID is " . $complaint_id;
                    $message_type = "success";

                } else {

                    $message = "Unable to submit complaint. Please try again.";
                    $message_type = "error";
                }

                $stmt->close();
            }

            $category_query->close();
        }
    }
}

// Fetch categories
$categories = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
);

if (!$categories) {
    die("Unable to load complaint categories.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Submit Complaint - CampusCare</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

    <div class="register-container">

        <div class="register-card">

            <h1>Submit Complaint</h1>

            <p class="form-subtitle">
                Tell us about the problem on your campus.
            </p>

            <?php if ($message !== "") { ?>

                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php } ?>

            <form method="POST" action="submit_complaint.php"
            enctype="multipart/form-data">

                <label>Complaint Title</label>

                <input
                    type="text"
                    name="title"
                    maxlength="200"
                    placeholder="Example: Classroom fan not working"
                    required
                >

                <label>Complaint Category</label>

                <select name="category_id" required>

                    <option value="">Select Category</option>

                    <?php while ($category = $categories->fetch_assoc()) { ?>

                        <option value="<?php echo $category['category_id']; ?>">
                            <?php echo htmlspecialchars($category['category_name']); ?>
                        </option>

                    <?php } ?>

                </select>

                <label>Priority Level</label>

                <select name="priority" required>

                    <option value="">Select Priority</option>
                    <option value="Low">Low</option>
                    <option value="Medium">Medium</option>
                    <option value="High">High</option>
                    <option value="Critical">Critical</option>

                </select>

                <label>Complaint Description</label>

                <textarea
                    name="description"
                    rows="5"
                    maxlength="5000"
                    placeholder="Describe your problem in detail..."
                    required
                ></textarea>
                <label>Upload Evidence (Optional):</label>

<input
    type="file"
    name="evidence"
    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
>

<p>Allowed formats: JPG, JPEG, PNG. Maximum size: 5 MB.</p>

                <button type="submit" class="submit-btn">
                    Submit Complaint
                </button>

            </form>

            <p class="form-footer">
                <a href="dashboard.php">Back to Dashboard</a>
            </p>

        </div>

    </div>

</body>
</html>