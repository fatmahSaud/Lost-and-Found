<?php
include "db.php";

$categories = ["Electronics", "Personal Items", "Books", "University Items"];
$errors     = [];

// Default values (empty form)
$name      = "";
$contact   = "";
$item_name = "";
$category  = "";
$location  = "";
$date      = "";
$purpose   = "";

// Report type can come from the link (GET), e.g. Report-Items.php?type=lost
$type = $_GET["type"] ?? "";

// ================= INSERT (POST) =================
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Sanitise the inputs
    $name      = trim(strip_tags($_POST["name"] ?? ""));
    $contact   = trim(strip_tags($_POST["contact"] ?? ""));
    $type      = $_POST["report-type"] ?? "";
    $item_name = trim(strip_tags($_POST["item_name"] ?? ""));
    $category  = $_POST["category"] ?? "";
    $location  = trim(strip_tags($_POST["location"] ?? ""));
    $date      = $_POST["date"] ?? "";
    $purpose   = trim(strip_tags($_POST["purpose"] ?? ""));

    // Server-side validation
    if ($name == "") {
        $errors[] = "Please enter your name.";
    } elseif (strlen($name) > 50) {
        $errors[] = "Name must be 50 characters or less.";
    }

    if ($type != "lost" && $type != "found") {
        $errors[] = "Please select a report type.";
    }

    if ($item_name == "") {
        $errors[] = "Please enter the item name.";
    } elseif (strlen($item_name) > 100) {
        $errors[] = "Item name must be 100 characters or less.";
    }

    if (!in_array($category, $categories)) {
        $errors[] = "Please select a valid category.";
    }

    if ($purpose == "") {
        $errors[] = "Please enter a description of the item.";
    } elseif (strlen($purpose) > 255) {
        $errors[] = "Description must be 255 characters or less.";
    }

    if ($location == "") {
        $errors[] = "Please enter the location.";
    } elseif (strlen($location) > 100) {
        $errors[] = "Location must be 100 characters or less.";
    }

    if ($date == "" || strtotime($date) === false) {
        $errors[] = "Please select a valid date.";
    } elseif ($date > date("Y-m-d")) {
        $errors[] = "The date cannot be in the future.";
    }

    if (!filter_var($contact, FILTER_VALIDATE_EMAIL) && !preg_match("/^[0-9]{10}$/", $contact)) {
        $errors[] = "Please enter a valid email or a 10-digit phone number.";
    }

    // Save the report if there are no errors
    if (count($errors) == 0) {

        if ($type == "lost") {
            $stmt = $conn->prepare("INSERT INTO lost_items (item_name, category, location_lost, date_lost, description, reporter_name, contact) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $item_name, $category, $location, $date, $purpose, $name, $contact);
            $stmt->execute();
            
           

            header("Location: Lost-items.php?msg=added");
            exit();
        } else {
            $status = "Available";
            $stmt = $conn->prepare("INSERT INTO found_items (item_name, category, location_found, date_found, status, reporter_name, contact) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $item_name, $category, $location, $date, $status, $name, $contact);
            $stmt->execute();

            header("Location: Found-Items.php?msg=added");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>University Lost &amp; Found</title>
    <link rel="stylesheet" href="style.css" />
    <script src="PJS.js?v=2" defer></script>
</head>

<body>

    <!-- Header -->
    <header>
        <nav>
            <a href="HomePage.html">Home</a>
            <a href="Lost-items.php">Lost Items</a>
            <a href="Found-Items.php">Found Items</a>
            <a href="Report-Items.php" class="active">Report Item</a>
        </nav>
    </header>

    <!-- Page Header -->
    <section class="page-header">
        <h1>Report Items</h1>
        <p>Report a lost or found item around the University.</p>
    </section>

    <!-- Report Form (POST) -->
    <section class="container">

        <?php if (count($errors) > 0) { ?>
            <div class="error-msg">
                <?php foreach ($errors as $error) { ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php } ?>
            </div>
        <?php } ?>

        <form method="POST" action="Report-Items.php" novalidate>

            <div class="form-group">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" maxlength="50" placeholder="Enter your name"
                       value="<?php echo htmlspecialchars($name); ?>">
            </div>

            <div class="form-group">
                <label for="report-type">Report type:</label>
                <select id="report-type" name="report-type">
                    <option value="">Select report type</option>
                    <option value="lost" <?php if ($type == "lost") echo "selected"; ?>>Lost item</option>
                    <option value="found" <?php if ($type == "found") echo "selected"; ?>>Found item</option>
                </select>
            </div>

            <div class="form-group">
                <label for="item_name">Item Name:</label>
                <input type="text" id="item_name" name="item_name" maxlength="100" placeholder="Enter the item name"
                       value="<?php echo htmlspecialchars($item_name); ?>">
            </div>

            <div class="form-group">
                <label for="item_category">Category:</label>
                <select id="item_category" name="category">
                    <option value="">Select a category</option>
                    <?php foreach ($categories as $cat) { ?>
                        <option value="<?php echo $cat; ?>" <?php if ($category == $cat) echo "selected"; ?>>
                            <?php echo $cat; ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="form-group">
                <label for="purpose">Description:</label>
                <input type="text" id="purpose" name="purpose" maxlength="255"
                       placeholder="Enter the purpose of the report"
                       value="<?php echo htmlspecialchars($purpose); ?>">
            </div>

            <div class="form-group">
                <label for="location">Location:</label>
                <input type="text" id="location" name="location" maxlength="100" placeholder="Enter the location"
                       value="<?php echo htmlspecialchars($location); ?>">
            </div>

            <div class="form-group">
                <label for="date">Date:</label>
                <input type="date" id="date" name="date" max="<?php echo date("Y-m-d"); ?>"
                       value="<?php echo htmlspecialchars($date); ?>">
            </div>

            <div class="form-group">
                <label for="contact">Contact Method:</label>
                <input type="text" id="contact" name="contact" placeholder="Enter your email or phone number"
                       value="<?php echo htmlspecialchars($contact); ?>">
            </div>

            <button type="submit" class="btn">Submit Report</button>

        </form>

    </section>

    <!-- Footer -->
    <footer>
        <p>&copy; 2026 FindIt - University Lost &amp; Found</p>
    </footer>

</body>

</html>