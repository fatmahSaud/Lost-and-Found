<?php
include "db.php";

// Categories shown in the dropdown lists
$categories = ["University Items", "Electronics", "Personal Items", "Books"];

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

// ================= DELETE (POST) =================
if (isset($_POST["delete"])) {
    $id = (int) $_POST["id"];

    $stmt = $conn->prepare("DELETE FROM lost_items WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: Lost-items.php?msg=deleted");
    exit();
}

// ================= UPDATE (POST) =================
if (isset($_POST["update"])) {
    $id          = (int) $_POST["id"];
    $item_name   = trim(strip_tags($_POST["item_name"] ?? ""));
    $category    = $_POST["category"] ?? "";
    $location    = trim(strip_tags($_POST["location_lost"] ?? ""));
    $date        = $_POST["date_lost"] ?? "";
    $description = trim(strip_tags($_POST["description"] ?? ""));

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

    if ($description == "") {
        $errors[] = "Please enter a description.";
    } elseif (strlen($description) > 255) {
        $errors[] = "Description must be 255 characters or less.";
    }

    if (count($errors) == 0) {
        $stmt = $conn->prepare("UPDATE lost_items SET item_name = ?, category = ?, location_lost = ?, date_lost = ?, description = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $item_name, $category, $location, $date, $description, $id);
        $stmt->execute();

        header("Location: Lost-items.php?msg=updated");
        exit();
    }

    // Keep the form open with the user's values if there are errors
    $editItem = [
        "id"            => $id,
        "item_name"     => $item_name,
        "category"      => $category,
        "location_lost" => $location,
        "date_lost"     => $date,
        "description"   => $description
    ];
}

// ================= LOAD ITEM TO EDIT (GET) =================
if (isset($_GET["edit"]) && $editItem == null) {
    $id = (int) $_GET["edit"];

    $stmt = $conn->prepare("SELECT * FROM lost_items WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editItem = $stmt->get_result()->fetch_assoc();
}

// ================= SEARCH AND SELECT (GET) =================
$search = trim(strip_tags($_GET["search"] ?? ""));
$filter = $_GET["category"] ?? "all";
$like   = "%" . $search . "%";

$stmt = $conn->prepare("SELECT * FROM lost_items WHERE item_name LIKE ? ORDER BY date_lost DESC");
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
            <a href="Lost-items.php" class="active">Lost Items</a>
            <a href="Found-Items.php">Found Items</a>
            <a href="Report-Items.php">Report Item</a>
        </nav>
    </header>

    <section class="page-header">

        <h1>Lost Items</h1>

        <p>Check items that have been lost around the university.</p>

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

            <h2>Edit Lost Item</h2>

            <form method="POST" action="Lost-items.php" id="edit-form" novalidate>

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
                    <label for="item_location">Location Lost</label>
                    <input type="text" id="item_location" name="location_lost" maxlength="100"
                           value="<?php echo htmlspecialchars($editItem["location_lost"]); ?>">
                </div>

                <div class="form-group">
                    <label for="item_date">Date Lost</label>
                    <input type="date" id="item_date" name="date_lost" max="<?php echo date("Y-m-d"); ?>"
                           value="<?php echo htmlspecialchars($editItem["date_lost"]); ?>">
                </div>

                <div class="form-group">
                    <label for="item_description">Description</label>
                    <textarea id="item_description" name="description" maxlength="255"><?php echo htmlspecialchars($editItem["description"]); ?></textarea>
                </div>

                <button type="submit" name="update" class="btn">Save Changes</button>
                <a href="Lost-items.php" class="btn">Cancel</a>

            </form>

        <?php } ?>

        <!-- Search form (GET) -->
        <form method="GET" action="Lost-items.php" class="search-area">

            <div class="form-group">
                <label for="lostSearch">Search Item</label>
                <input type="text" id="lostSearch" name="search" placeholder="Enter item name..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <div class="form-group">
                <label for="lostCategory">Category</label>
                <select id="lostCategory" name="category">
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
                        <th>Location Lost</th>
                        <th>Date Lost</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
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
                            <td><?php echo htmlspecialchars($row["location_lost"]); ?></td>
                            <td><?php echo $row["date_lost"]; ?></td>
                            <td><?php echo htmlspecialchars($row["description"]); ?></td>
                            <td class="actions">
                                <a href="Lost-items.php?edit=<?php echo $row["id"]; ?>">Edit</a>

                                <form method="POST" action="Lost-items.php" class="inline-form"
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
            Did you lose an item?
            <a href="Report-Items.php?type=lost" class="btn">Report a Lost Item</a>
        </p>

    </section>

    <footer>
        <p>&copy; 2026 FindIt - University Lost &amp; Found</p>
    </footer>

</body>

</html>