<?php

require_once 'helpers.php';

require_login();

if ($_SESSION['role'] != 'admin') {
    redirect("home.php");
}
$flashMessages = consume_flash_messages();
$userName = $_SESSION['user_name'] ?? 'Researcher';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AVOPRED | Prediction</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="shortcut icon" href="images/favicon.png" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <main class="container">
        <div class="page-header">
            <div>
                <h2>Admin Dashboard, <?php echo e($userName); ?>.</h2>
                <p class="subtitle">Run avocado ripeness predictions, save them to MySQL, and review the full history.</p>
            </div>

            <div class="header-links">
                <a href="home.php" class="buttons">Home</a>
                <a href="profile.php" class="buttons">Profile</a>
                <a href="logout.php" class="buttons secondary-btn">Logout</a>
            </div>
        </div>

        <?php foreach ($flashMessages as $message): ?>
            <div class="alert alert-<?php echo e($message['type']); ?>">
                <?php echo e($message['message']); ?>
            </div>
        <?php endforeach; ?>

        <div class="top-sections">
            <section class="card">
                <h3>Avocado Ripeness Prediction</h3>
                <p class="helper-text">Use the same parameter ranges as the training dataset for the most reliable result.</p>

                <form class="detection-form" id="predictionForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="firmness">Firmness (10.3 - 98.8 N)</label>
                            <input type="number" id="firmness" name="firmness" min="10.3" max="98.8" step="0.1" required>
                        </div>

                        <div class="form-group">
                            <label for="hue">Hue (1 - 329&deg;)</label>
                            <input type="number" id="hue" name="hue" min="1" max="329" step="0.1" required>
                        </div>

                        <div class="form-group">
                            <label for="saturation">Saturation (30 - 99)</label>
                            <input type="number" id="saturation" name="saturation" min="30" max="99" step="0.1" required>
                        </div>

                        <div class="form-group">
                            <label for="brightness">Brightness (10 - 78)</label>
                            <input type="number" id="brightness" name="brightness" min="10" max="78" step="0.1" required>
                        </div>

                        <div class="form-group">
                            <label for="color_category">Color Category</label>
                            <select id="color_category" name="color_category" required>
                                <option value="" disabled selected>Select a color</option>
                                <option value="black">Black</option>
                                <option value="dark green">Dark Green</option>
                                <option value="green">Green</option>
                                <option value="purple">Purple</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="sound_db">Sound (30 - 79 dB)</label>
                            <input type="number" id="sound_db" name="sound_db" min="30" max="79" step="0.1" required>
                        </div>

                        <div class="form-group">
                            <label for="weight_g">Weight (152 - 299 g)</label>
                            <input type="number" id="weight_g" name="weight_g" min="152" max="299" step="0.1" required>
                        </div>

                        <div class="form-group">
                            <label for="size_cm3">Size (100 - 299 cm&sup3;)</label>
                            <input type="number" id="size_cm3" name="size_cm3" min="100" max="299" step="0.1" required>
                        </div>
                    </div>

                    <div class="action-row">
                        <button type="submit" class="detect-btn" id="submitButton">Predict &amp; Save</button>
                        <button type="button" class="buttons secondary-btn" id="cancelEditButton" hidden>Cancel Edit</button>
                    </div>
                </form>

                <div class="result-box">
                    <h4>Prediction Result</h4>
                    <p class="result-text" id="resultText">Waiting for input...</p>
                    <p class="metric" id="modelText">Model: not used yet</p>
                    <p class="metric" id="confidenceText">Confidence: --</p>
                    <p class="status-message" id="statusMessage"></p>
                </div>
            </section>

            <section class="card">
                <h3>Ripeness Distribution</h3>
                <div class="chart-container">
                    <canvas id="ripenessChart"></canvas>
                </div>
            </section>
        </div>

        <section class="card">
            <h3>Prediction History</h3>

            <table>
                <thead>
                    <tr>
                        <th>Firmness</th>
                        <th>Hue</th>
                        <th>Saturation</th>
                        <th>Brightness</th>
                        <th>Color</th>
                        <th>Sound (dB)</th>
                        <th>Weight (g)</th>
                        <th>Size (cm&sup3;)</th>
                        <th>Result</th>
                        <th>Saved At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="historyTableBody">
                    <tr>
                        <td colspan="11" class="empty-state">Loading prediction history...</td>
                    </tr>
                </tbody>
            </table>
        </section>
    </main>

<script>
const AI_API_URL = "http://127.0.0.1:5000/predict";
const RESULT_LABELS = ["Hard", "Pre-conditioned", "Breaking", "Firm-ripe", "Ripe"];
const form = document.getElementById("predictionForm");
const submitButton = document.getElementById("submitButton");
const cancelEditButton = document.getElementById("cancelEditButton");
const historyTableBody = document.getElementById("historyTableBody");
const resultText = document.getElementById("resultText");
const modelText = document.getElementById("modelText");
const confidenceText = document.getElementById("confidenceText");
const statusMessage = document.getElementById("statusMessage");
const chartCanvas = document.getElementById("ripenessChart");

let predictions = [];
let editingId = null;

const chart = window.Chart ? new Chart(chartCanvas, {
    type: "pie",
    data: {
        labels: RESULT_LABELS,
        datasets: [{
            data: RESULT_LABELS.map(() => 0),
            backgroundColor: ["#1b4332", "#2d6a4f", "#40916c", "#74c69d", "#b7e4c7"]
        }]
    },
    options: {
        plugins: {
            legend: {
                position: "bottom"
            }
        }
    }
}) : null;

if (!chart) {
    chartCanvas.parentElement.innerHTML = '<p class="chart-fallback">Chart.js is unavailable right now, but prediction history and saved records still work.</p>';
}

function escapeHtml(value) {
    return String(value)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}

function formatNumber(value) {
    const parsed = Number.parseFloat(value);
    return Number.isFinite(parsed) ? parsed.toFixed(1) : "--";
}

function formatTimestamp(value) {
    if (!value) {
        return "--";
    }

    const timestamp = new Date(String(value).replace(" ", "T"));
    return Number.isNaN(timestamp.getTime()) ? value : timestamp.toLocaleString();
}

function setStatus(message, isError = false) {
    statusMessage.textContent = message;
    statusMessage.classList.toggle("error", isError);
    statusMessage.classList.toggle("success", !isError && message !== "");
}

function updateSummary(prediction = null, apiData = null) {
    if (!prediction || !apiData) {
        resultText.textContent = "Waiting for input...";
        modelText.textContent = "Model: not used yet";
        confidenceText.textContent = "Confidence: --";
        return;
    }

    resultText.textContent = prediction.predicted_result;
    modelText.textContent = `Model: ${apiData.model_name || prediction.model_name || "Unknown"}`;

    if (apiData.confidence === null || apiData.confidence === undefined || Number.isNaN(Number(apiData.confidence))) {
        confidenceText.textContent = "Confidence: --";
    } else {
        confidenceText.textContent = `Confidence: ${(Number(apiData.confidence) * 100).toFixed(2)}%`;
    }
}

function updateChart() {
    if (!chart) {
        return;
    }

    chart.data.datasets[0].data = RESULT_LABELS.map(
        (label) => predictions.filter((prediction) => prediction.predicted_result === label).length
    );
    chart.update();
}

function renderHistory() {
    if (!predictions.length) {
        historyTableBody.innerHTML = '<tr><td colspan="11" class="empty-state">No saved predictions yet.</td></tr>';
        return;
    }

    historyTableBody.innerHTML = predictions.map((prediction) => `
        <tr>
            <td>${formatNumber(prediction.firmness)}</td>
            <td>${formatNumber(prediction.hue)}</td>
            <td>${formatNumber(prediction.saturation)}</td>
            <td>${formatNumber(prediction.brightness)}</td>
            <td>${escapeHtml(prediction.color_category)}</td>
            <td>${formatNumber(prediction.sound_db)}</td>
            <td>${formatNumber(prediction.weight_g)}</td>
            <td>${formatNumber(prediction.size_cm3)}</td>
            <td>${escapeHtml(prediction.predicted_result)}</td>
            <td>${escapeHtml(formatTimestamp(prediction.created_at))}</td>
            <td class="table-actions">
                <button type="button" class="edit-btn" data-action="edit" data-id="${prediction.id}">Edit</button>
                <button type="button" class="delete-btn" data-action="delete" data-id="${prediction.id}">Delete</button>
            </td>
        </tr>
    `).join("");
}

function sortPredictions() {
    predictions.sort((left, right) => {
        const leftTimestamp = new Date(String(left.created_at).replace(" ", "T")).getTime();
        const rightTimestamp = new Date(String(right.created_at).replace(" ", "T")).getTime();

        if (Number.isFinite(rightTimestamp) && Number.isFinite(leftTimestamp) && rightTimestamp !== leftTimestamp) {
            return rightTimestamp - leftTimestamp;
        }

        return Number(right.id) - Number(left.id);
    });
}

function getPayloadFromForm() {
    const formData = new FormData(form);

    return {
        firmness: Number(formData.get("firmness")),
        hue: Number(formData.get("hue")),
        saturation: Number(formData.get("saturation")),
        brightness: Number(formData.get("brightness")),
        color_category: String(formData.get("color_category") || "").trim().toLowerCase(),
        sound_db: Number(formData.get("sound_db")),
        weight_g: Number(formData.get("weight_g")),
        size_cm3: Number(formData.get("size_cm3"))
    };
}

function resetForm() {
    form.reset();
    editingId = null;
    submitButton.textContent = "Predict & Save";
    cancelEditButton.hidden = true;
}

async function loadHistory() {
    const response = await fetch("predictions.php");
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(data.error || "Could not load saved predictions.");
    }

    predictions = Array.isArray(data.predictions) ? data.predictions : [];
    sortPredictions();
    renderHistory();
    updateChart();
}

async function requestPrediction(payload) {
    const response = await fetch(AI_API_URL, {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(payload)
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(data.error || "The Python prediction service is unavailable. Start apps.py and try again.");
    }

    return data;
}

async function savePrediction(payload, apiData) {
    const body = {
        ...payload,
        predicted_result: apiData.result,
        model_name: apiData.model_name || "",
        confidence: apiData.confidence ?? null
    };

    let method = "POST";
    if (editingId !== null) {
        body.id = editingId;
        method = "PUT";
    }

    const response = await fetch("predictions.php", {
        method,
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(body)
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(data.error || "The prediction could not be saved.");
    }

    return data;
}

function upsertPrediction(prediction) {
    const predictionId = Number(prediction.id);
    const existingIndex = predictions.findIndex((item) => Number(item.id) === predictionId);

    if (existingIndex === -1) {
        predictions.unshift(prediction);
    } else {
        predictions[existingIndex] = prediction;
    }

    sortPredictions();
}

function populateForm(prediction) {
    document.getElementById("firmness").value = prediction.firmness;
    document.getElementById("hue").value = prediction.hue;
    document.getElementById("saturation").value = prediction.saturation;
    document.getElementById("brightness").value = prediction.brightness;
    document.getElementById("color_category").value = prediction.color_category;
    document.getElementById("sound_db").value = prediction.sound_db;
    document.getElementById("weight_g").value = prediction.weight_g;
    document.getElementById("size_cm3").value = prediction.size_cm3;
}

async function handleDelete(predictionId) {
    const confirmed = window.confirm("Delete this saved prediction?");
    if (!confirmed) {
        return;
    }

    const response = await fetch("predictions.php", {
        method: "DELETE",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({ id: predictionId })
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(data.error || "The prediction could not be deleted.");
    }

    predictions = predictions.filter((prediction) => Number(prediction.id) !== Number(predictionId));
    renderHistory();
    updateChart();

    if (editingId === Number(predictionId)) {
        resetForm();
    }
}

form.addEventListener("submit", async (event) => {
    event.preventDefault();

    const payload = getPayloadFromForm();
    const wasEditing = editingId !== null;

    submitButton.disabled = true;
    setStatus("Running the AI model and saving the prediction...", false);

    try {
        const apiData = await requestPrediction(payload);
        const saveData = await savePrediction(payload, apiData);
        const savedPrediction = saveData.prediction;

        upsertPrediction(savedPrediction);
        renderHistory();
        updateChart();
        resetForm();
        updateSummary(savedPrediction, apiData);
        setStatus(wasEditing ? "Prediction updated successfully." : "Prediction saved successfully.", false);
    } catch (error) {
        setStatus(error.message || "Something went wrong while saving the prediction.", true);
    } finally {
        submitButton.disabled = false;
    }
});

cancelEditButton.addEventListener("click", () => {
    resetForm();
    updateSummary();
    setStatus("Edit mode cancelled.", false);
});

historyTableBody.addEventListener("click", async (event) => {
    const button = event.target.closest("button[data-action]");
    if (!button) {
        return;
    }

    const predictionId = Number(button.dataset.id);
    const prediction = predictions.find((item) => Number(item.id) === predictionId);

    if (button.dataset.action === "edit" && prediction) {
        editingId = predictionId;
        populateForm(prediction);
        submitButton.textContent = "Re-run & Update";
        cancelEditButton.hidden = false;
        setStatus("Edit mode enabled. Submit the form to refresh the AI result and update this saved record.", false);
        window.scrollTo({ top: 0, behavior: "smooth" });
    }

    if (button.dataset.action === "delete") {
        try {
            await handleDelete(predictionId);
            setStatus("Prediction deleted successfully.", false);
        } catch (error) {
            setStatus(error.message || "Something went wrong while deleting the prediction.", true);
        }
    }
});

loadHistory()
    .then(() => setStatus("History loaded successfully.", false))
    .catch((error) => setStatus(error.message || "Could not load saved predictions.", true));
</script>
</body>
</html>
