<?php

require_once 'helpers.php';
require_once 'connection.php';

header('Content-Type: application/json; charset=UTF-8');

const ALLOWED_COLORS = ['black', 'dark green', 'green', 'purple'];
const ALLOWED_RESULTS = ['Breaking', 'Firm-ripe', 'Hard', 'Pre-conditioned', 'Ripe'];
const NUMERIC_RANGES = [
    'firmness' => [10.3, 98.8],
    'hue' => [1, 329],
    'saturation' => [30, 99],
    'brightness' => [10, 78],
    'sound_db' => [30, 79],
    'weight_g' => [152, 299],
    'size_cm3' => [100, 299],
];

function respond_json(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit();
}

function parse_json_body(): array
{
    $rawBody = file_get_contents('php://input');
    if ($rawBody === false || trim($rawBody) === '') {
        return [];
    }

    $decoded = json_decode($rawBody, true);

    return is_array($decoded) ? $decoded : [];
}

function validate_prediction_payload(array $payload): array
{
    $validated = [];

    foreach (NUMERIC_RANGES as $field => [$min, $max]) {
        if (!isset($payload[$field]) || !is_numeric($payload[$field])) {
            respond_json(422, ['error' => "The {$field} field must be a number."]);
        }

        $value = (float) $payload[$field];
        if ($value < $min || $value > $max) {
            respond_json(422, ['error' => "The {$field} field must be between {$min} and {$max}."]);
        }

        $validated[$field] = $value;
    }

    $colorCategory = strtolower(trim((string) ($payload['color_category'] ?? '')));
    if (!in_array($colorCategory, ALLOWED_COLORS, true)) {
        respond_json(422, ['error' => 'Color category must be black, dark green, green, or purple.']);
    }
    $validated['color_category'] = $colorCategory;

    $predictedResult = trim((string) ($payload['predicted_result'] ?? ''));
    if (!in_array($predictedResult, ALLOWED_RESULTS, true)) {
        respond_json(422, ['error' => 'Prediction result is invalid.']);
    }
    $validated['predicted_result'] = $predictedResult;

    $modelName = trim((string) ($payload['model_name'] ?? ''));
    $validated['model_name'] = $modelName !== '' ? substr($modelName, 0, 120) : null;

    $confidence = $payload['confidence'] ?? null;
    if ($confidence === null || $confidence === '') {
        $validated['confidence'] = null;
    } elseif (!is_numeric($confidence) || (float) $confidence < 0 || (float) $confidence > 1) {
        respond_json(422, ['error' => 'Confidence must be a number between 0 and 1.']);
    } else {
        $validated['confidence'] = round((float) $confidence, 4);
    }

    return $validated;
}

function fetch_prediction_by_id(mysqli $conn, int $predictionId, int $userId): ?array
{
    $stmt = $conn->prepare(
        'SELECT id, firmness, hue, saturation, brightness, color_category, sound_db, weight_g, size_cm3,
                predicted_result, model_name, confidence, created_at, updated_at
         FROM prediction_history
         WHERE id = ? AND user_id = ?'
    );
    $stmt->bind_param('ii', $predictionId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

$userId = current_user_id();
if ($userId === null) {
    respond_json(401, ['error' => 'You must be logged in.']);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $stmt = $conn->prepare(
        'SELECT id, firmness, hue, saturation, brightness, color_category, sound_db, weight_g, size_cm3,
                predicted_result, model_name, confidence, created_at, updated_at
         FROM prediction_history
         WHERE user_id = ?
         ORDER BY created_at DESC, id DESC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $predictions = [];

    while ($row = $result->fetch_assoc()) {
        $predictions[] = $row;
    }

    $stmt->close();
    respond_json(200, ['predictions' => $predictions]);
}

if ($method === 'POST') {
    $payload = validate_prediction_payload(parse_json_body());

    $stmt = $conn->prepare(
        'INSERT INTO prediction_history
            (user_id, firmness, hue, saturation, brightness, color_category, sound_db, weight_g, size_cm3,
             predicted_result, model_name, confidence)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'iddddsdddssd',
        $userId,
        $payload['firmness'],
        $payload['hue'],
        $payload['saturation'],
        $payload['brightness'],
        $payload['color_category'],
        $payload['sound_db'],
        $payload['weight_g'],
        $payload['size_cm3'],
        $payload['predicted_result'],
        $payload['model_name'],
        $payload['confidence']
    );
    $stmt->execute();
    $predictionId = (int) $stmt->insert_id;
    $stmt->close();

    $prediction = fetch_prediction_by_id($conn, $predictionId, $userId);
    respond_json(201, ['message' => 'Prediction saved successfully.', 'prediction' => $prediction]);
}

if ($method === 'PUT') {
    $body = parse_json_body();
    $predictionId = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;

    if ($predictionId <= 0) {
        respond_json(422, ['error' => 'A valid prediction id is required for updates.']);
    }

    $payload = validate_prediction_payload($body);

    $stmt = $conn->prepare(
        'UPDATE prediction_history
         SET firmness = ?, hue = ?, saturation = ?, brightness = ?, color_category = ?, sound_db = ?,
             weight_g = ?, size_cm3 = ?, predicted_result = ?, model_name = ?, confidence = ?
         WHERE id = ? AND user_id = ?'
    );
    $stmt->bind_param(
        'ddddsdddssdii',
        $payload['firmness'],
        $payload['hue'],
        $payload['saturation'],
        $payload['brightness'],
        $payload['color_category'],
        $payload['sound_db'],
        $payload['weight_g'],
        $payload['size_cm3'],
        $payload['predicted_result'],
        $payload['model_name'],
        $payload['confidence'],
        $predictionId,
        $userId
    );
    $stmt->execute();
    $stmt->close();

    $prediction = fetch_prediction_by_id($conn, $predictionId, $userId);
    if ($prediction === null) {
        respond_json(404, ['error' => 'Prediction not found.']);
    }

    respond_json(200, ['message' => 'Prediction updated successfully.', 'prediction' => $prediction]);
}

if ($method === 'DELETE') {
    $body = parse_json_body();
    $predictionId = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;

    if ($predictionId <= 0) {
        respond_json(422, ['error' => 'A valid prediction id is required for deletion.']);
    }

    $stmt = $conn->prepare('DELETE FROM prediction_history WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $predictionId, $userId);
    $stmt->execute();
    $deletedRows = $stmt->affected_rows;
    $stmt->close();

    if ($deletedRows < 1) {
        respond_json(404, ['error' => 'Prediction not found.']);
    }

    respond_json(200, ['message' => 'Prediction deleted successfully.']);
}

respond_json(405, ['error' => 'Method not allowed.']);
