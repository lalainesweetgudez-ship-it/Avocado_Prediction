<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'connection.php';
require_once 'helpers.php';

require_login();

$id = $_GET['id'] ?? 0;

if ($id > 0) {

    $stmt = $conn->prepare("DELETE FROM prediction_history WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: admin_access.php?deleted=1");
        exit;
    } else {
        echo "Delete failed: " . $stmt->error;
    }

    $stmt->close();
} else {
    echo "Invalid ID";
}
?>