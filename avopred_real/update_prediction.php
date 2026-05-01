<?php
require_once 'connection.php';
require_once 'helpers.php';

require_login();

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$id = $data['id'] ?? 0;

if ($id > 0) {

    $stmt = $conn->prepare("
        UPDATE prediction_history
        SET firmness = ?,
            hue = ?,
            saturation = ?,
            brightness = ?,
            color_category = ?,
            sound_db = ?,
            weight_g = ?,
            size_cm3 = ?
        WHERE id = ?
    ");

    $stmt->bind_param(
        "ddddsdddi",
        $data['firmness'],
        $data['hue'],
        $data['saturation'],
        $data['brightness'],
        $data['color_category'],
        $data['sound_db'],
        $data['weight_g'],
        $data['size_cm3'],
        $id
    );

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }

    $stmt->close();
}