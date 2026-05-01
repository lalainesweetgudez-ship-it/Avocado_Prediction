<?php
require_once 'connection.php';
require_once 'helpers.php';

require_login();

if (($_SESSION['role'] ?? '') !== 'admin') {
    redirect('home.php');
}

$result = $conn->query("
    SELECT p.*, u.firstname, u.lastname
    FROM prediction_history p
    JOIN user_signin u ON p.user_id = u.id
    ORDER BY p.id DESC
");

if (!$result) {
    die("SQL Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - All Predictions</title>
    <link rel="shortcut icon" href="images/favicon.png" type="image/x-icon">
    <link rel="stylesheet" href="css/admin_access.css">
</head>


<body>
<div class="page-header">
    <div class="title-section">
        <h2>All User Predictions</h2>
        <p>Centralized management view of all users-submitted avocado ripeness <br>
        prediction records for monitoring and administrative control</p>
    </div>

    <div class="header-links">
        <a href="home.php" class="buttons">Home</a>
        <a href="dashboard.php" class="buttons">Prediction</a>
    </div>

</div>

<table class="prediction-table">
    <thead>
        <tr>
            <th>Name</th>
            <th>Saved At</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td>
                <?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?>
            </td>

            <td>
                <?= htmlspecialchars($row['created_at'] ?? '--') ?>
            </td>

            <td>
                <button type="button" 
                class="action-btn edit-btn" 
                onclick='openEditModal(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>)'>
            Edit</button>
            
                <button type="button" 
                class="action-btn delete-btn" 
                onclick="if(confirm('Delete this record?')) window.location.href='delete_prediction.php?id=<?=$row['id'] ?>'">Delete</button>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<!-- 🔥 EDIT MODAL -->
<div id="editModal" class="modal">
    <div class="modal-content">

        <span class="close" onclick="closeModal()">&times;</span>

        <h3>Edit Prediction</h3>

        <form id="editForm">

            <input type="hidden" id="edit_id">

            <label>Firmness</label>
            <input type="number" id="edit_firmness">

            <label>Hue</label>
            <input type="number" id="edit_hue">

            <label>Saturation</label>
            <input type="number" id="edit_saturation">

            <label>Brightness</label>
            <input type="number" id="edit_brightness">

            <label>Color</label>
            <input type="text" id="edit_color">

            <label>Sound</label>
            <input type="number" id="edit_sound">

            <label>Weight</label>
            <input type="number" id="edit_weight">

            <label>Size</label>
            <input type="text" id="edit_size">

            <button type="submit">Update</button>

        </form>

    </div>
</div>

<script>

// OPEN MODAL + FILL DATA
function openEditModal(data) {
    document.getElementById("edit_id").value = data.id;
    document.getElementById("edit_firmness").value = data.firmness;
    document.getElementById("edit_hue").value = data.hue;
    document.getElementById("edit_saturation").value = data.saturation;
    document.getElementById("edit_brightness").value = data.brightness;
    document.getElementById("edit_color").value = data.color_category;
    document.getElementById("edit_sound").value = data.sound_db;
    document.getElementById("edit_weight").value = data.weight_g;
    document.getElementById("edit_size").value = data.size_cm3;
    document.getElementById("editModal").style.display = "block";
}

// CLOSE MODAL
function closeModal() {
    document.getElementById("editModal").style.display = "none";
}

// UPDATE SUBMIT
document.getElementById("editForm").addEventListener("submit", function(e) {
    e.preventDefault();

    fetch("update_prediction.php", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify({
            id: document.getElementById("edit_id").value,
            firmness: document.getElementById("edit_firmness").value,
            hue: document.getElementById("edit_hue").value,
            saturation: document.getElementById("edit_saturation").value,
            brightness: document.getElementById("edit_brightness").value,
            color_category: document.getElementById("edit_color").value,
            sound_db: document.getElementById("edit_sound").value,
            weight_g: document.getElementById("edit_weight").value,
            size_cm3: document.getElementById("edit_size").value
        })
    })
    .then(res => res.json())
    .then(data => {
    if (data.success) {
        alert("Updated successfully");
        location.reload(); // 🔥 THIS IS IMPORTANT
    } else {
        alert("Update failed: " + data.error);
    }
});
     })
</script>

</body>
</html>