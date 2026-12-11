<?php
include "db.php";

// Categories and status values shown in the dropdown lists
$categories = ["Electronics", "Personal Items", "Books", "University Items"];
$statuses   = ["Available", "Claimed"];

// Show the category name in the same style as the dropdown
function showCategory($category) {
    $map = [
        "electronics"      => "Electronics",
        "personal items"   => "Personal Items",
        "book"             => "Books",
        "books"            => "Books",
        "university items" => "University Items"
    ];
    $key = strtolower(trim($category));
    return isset($map[$key]) ? $map[$key] : $category;
}

$errors   = [];
$message  = "";
$editItem = null;

//  DELETE (POST) 
if (isset($_POST["delete"])) {
    $id = (int) $_POST["id"];

    $stmt = $conn->prepare("DELETE FROM found_items WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: Found-Items.php?msg=deleted");
    exit();
}

//  UPDATE (POST) 
if (isset($_POST["update"])) {
    $id        = (int) $_POST["id"];
    $item_name = trim(strip_tags($_POST["item_name"] ?? ""));
    $category  = $_POST["category"] ?? "";
    $location  = trim(strip_tags($_POST["location_found"] ?? ""));
    $date      = $_POST["date_found"] ?? "";
    $status    = $_POST["status"] ?? "";

    // Server-side validation
    if ($item_name == "") {
        $errors[] = "Please enter the item name.";
    } elseif (strlen($item_name) > 100) {
        $errors[] = "Item name must be 100 characters or less.";
    }

    if (!in_array($category, $categories)) {
        $errors[] = "Please select a valid category.";
    }

    if ($location == "") {
        $errors[] = "Please enter the location.";
    } elseif (strlen($location) > 100) {
        $errors[] = "Location must be 100 characters or less.";
    }

    if ($date == "" || strtotime($date) === false) {
        $errors[] = "Please enter a valid date.";
    } elseif ($date > date("Y-m-d")) {
        $errors[] = "The date cannot be in the future.";
    }

    if (!in_array($status, $statuses)) {
        $errors[] = "Please select a valid status.";
    }

    if (count($errors) == 0) {
        $stmt = $conn->prepare("UPDATE found_items SET item_name = ?, category = ?, location_found = ?, date_found = ?, status = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $item_name, $category, $location, $date, $status, $id);
        $stmt->execute();

        header("Location: Found-Items.php?msg=updated");
        exit();
    }

    // Keep the form open with the user's values if there are errors
    $editItem = [
        "id"             => $id,
        "item_name"      => $item_name,
        "category"       => $category,
        "location_found" => $location,
        "date_found"     => $date,
        "status"         => $status
    ];
}

//  LOAD ITEM TO EDIT (GET) 
if (isset($_GET["edit"]) && $editItem == null) {
    $id = (int) $_GET["edit"];

    $stmt = $conn->prepare("SELECT * FROM found_items WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editItem = $stmt->get_result()->fetch_assoc();
}

//  SEARCH AND SELECT (GET) 
$search = trim(strip_tags($_GET["search"] ?? ""));
$filter = $_GET["category"] ?? "all";
$like   = "%" . $search . "%";

$stmt = $conn->prepare("SELECT * FROM found_items WHERE item_name LIKE ? ORDER BY date_found DESC");
$stmt->bind_param("s", $like);
$stmt->execute();
$result = $stmt->get_result();

// Success messages
if (isset($_GET["msg"])) {
    if ($_GET["msg"] == "added") {
        $message = "Your report was added successfully.";
    } elseif ($_GET["msg"] == "updated") {
        $message = "Item updated successfully.";
    } elseif ($_GET["msg"] == "deleted") {
        $message = "Item deleted successfully.";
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

    <header>
        <nav>
            <a href="HomePage.html">Home</a>
            <a href="Lost-items.php">Lost Items</a>
            <a href="Found-Items.php" class="active">Found Items</a>
            <a href="Report-Items.php">Report Item</a>
        </nav>
    </header>

    <section class="page-header">

        <h1>Found Items</h1>

        <p>Check items that have been found around the university.</p>

        <?php if ($message != "") { ?>
            <p class="success-msg"><?php echo $message; ?></p>
        <?php } ?>

        <?php if (count($errors) > 0) { ?>
            <div class="error-msg">
                <?php foreach ($errors as $error) { ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php } ?>
            </div>
        <?php } ?>

        <!-- Edit form (POST) - only shows after clicking Edit -->
        <?php if ($editItem) { ?>

            <h2>Edit Found Item</h2>

            <form method="POST" action="Found-Items.php" id="edit-form" novalidate>

                <input type="hidden" name="id" value="<?php echo (int) $editItem["id"]; ?>">

                <div class="form-group">
                    <label for="item_name">Item Name</label>
                    <input type="text" id="item_name" name="item_name" maxlength="100"
                           value="<?php echo htmlspecialchars($editItem["item_name"]); ?>">
                </div>

                <div class="form-group">
                    <label for="item_category">Category</label>
                    <select id="item_category" name="category">
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $cat) { ?>
                            <option value="<?php echo $cat; ?>"
                                <?php if (showCategory($editItem["category"]) == $cat) echo "selected"; ?>>
                                <?php echo $cat; ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="item_location">Location Found</label>
                    <input type="text" id="item_location" name="location_found" maxlength="100"
                           value="<?php echo htmlspecialchars($editItem["location_found"]); ?>">
                </div>

                <div class="form-group">
                    <label for="item_date">Date Found</label>
                    <input type="date" id="item_date" name="date_found" max="<?php echo date("Y-m-d"); ?>"
                           value="<?php echo htmlspecialchars($editItem["date_found"]); ?>">
                </div>

                <div class="form-group">
                    <label for="item_status">Status</label>
                    <select id="item_status" name="status">
                        <?php foreach ($statuses as $st) { ?>
                            <option value="<?php echo $st; ?>"
                                <?php if (ucfirst(strtolower($editItem["status"])) == $st) echo "selected"; ?>>
                                <?php echo $st; ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <button type="submit" name="update" class="btn">Save Changes</button>
                <a href="Found-Items.php" class="btn">Cancel</a>

            </form>

        <?php } ?>

        <!-- Search form (GET) -->
        <form method="GET" action="Found-Items.php" class="search-area">

            <div class="form-group">
                <label for="search">Search Item</label>
                <input type="text" id="search" name="search" placeholder="Enter item name..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $cat) { ?>
                        <option value="<?php echo $cat; ?>" <?php if ($filter == $cat) echo "selected"; ?>>
                            <?php echo $cat; ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <button type="submit" class="btn">Search</button>

        </form>

        <div class="table-container">

            <table border="1" class="item-table">

                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Location Found</th>
                        <th>Date Found</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="foundItems">
                    <?php
                    $count = 0;
                    while ($row = $result->fetch_assoc()) {
                        $rowCategory = showCategory($row["category"]);

                        // Category filter
                        if ($filter != "all" && $rowCategory != $filter) {
                            continue;
                        }
                        $count++;
                    ?>
                        <tr data-category="<?php echo $rowCategory; ?>">
                            <td><?php echo htmlspecialchars($row["item_name"]); ?></td>
                            <td><?php echo $rowCategory; ?></td>
                            <td><?php echo htmlspecialchars($row["location_found"]); ?></td>
                            <td><?php echo $row["date_found"]; ?></td>
                            <td><?php echo ucfirst(strtolower($row["status"])); ?></td>
                            <td class="actions">
                                <a href="Found-Items.php?edit=<?php echo $row["id"]; ?>">Edit</a>

                                <form method="POST" action="Found-Items.php" class="inline-form"
                                      onsubmit="return confirm('Are you sure you want to delete this item?');">
                                    <input type="hidden" name="id" value="<?php echo $row["id"]; ?>">
                                    <button type="submit" name="delete">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>

                    <?php if ($count == 0) { ?>
                        <tr>
                            <td colspan="6">No items found.</td>
                        </tr>
                    <?php } ?>
                </tbody>

            </table>

        </div>

        <p>
            <a href="Report-Items.php?type=found" class="btn">Report a Found Item</a>
        </p>

    </section>

    <footer>
        <p>&copy; 2026 FindIt - University Lost &amp; Found</p>
    </footer>

</body>

</html>

