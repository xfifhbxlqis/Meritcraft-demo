<?php
session_start();

require_once "config/db_connect.php";

// Only School Admin can manage activities
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.html");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request.");
    }

    $action = $_POST["action"] ?? "";

    // Add or edit activity
    if ($action === "save") {

        $activityId = (int)($_POST["activity_id"] ?? 0);
        $name = trim($_POST["activity_name"] ?? "");
        $category = $_POST["category"] ?? "";
        $date = $_POST["activity_date"] ?? "";
        $coordinator = trim($_POST["coordinator"] ?? "");

        $allowedCategories = [
            "Kelab dan Persatuan",
            "Unit Beruniform",
            "Sukan dan Permainan"
        ];

        if (
            $name === "" ||
            $date === "" ||
            $coordinator === "" ||
            !in_array($category, $allowedCategories, true)
        ) {
            $error = "Sila lengkapkan semua maklumat aktiviti.";
        } else {

            if ($activityId > 0) {

                $stmt = $conn->prepare(
                    "UPDATE activities
                     SET activity_name = ?,
                         category = ?,
                         activity_date = ?,
                         coordinator = ?
                     WHERE activity_id = ?"
                );

                $stmt->bind_param(
                    "ssssi",
                    $name,
                    $category,
                    $date,
                    $coordinator,
                    $activityId
                );

                if ($stmt->execute()) {
                    $message = "Maklumat aktiviti berjaya dikemas kini.";
                } else {
                    $error = "Aktiviti gagal dikemas kini.";
                }

                $stmt->close();

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO activities
                     (activity_name, category, activity_date, coordinator, status)
                     VALUES (?, ?, ?, ?, 'active')"
                );

                $stmt->bind_param(
                    "ssss",
                    $name,
                    $category,
                    $date,
                    $coordinator
                );

                if ($stmt->execute()) {
                    $message = "Aktiviti berjaya ditambah.";
                } else {
                    $error = "Aktiviti gagal ditambah.";
                }

                $stmt->close();
            }
        }
    }

    // Deactivate activity instead of permanently deleting it
    if ($action === "delete") {

        $activityId = (int)($_POST["activity_id"] ?? 0);

        $stmt = $conn->prepare(
            "UPDATE activities SET status = 'inactive'
             WHERE activity_id = ?"
        );

        $stmt->bind_param("i", $activityId);

        if ($stmt->execute()) {
            $message = "Aktiviti berjaya dibuang daripada senarai aktif.";
        } else {
            $error = "Aktiviti gagal dibuang.";
        }

        $stmt->close();
    }
}

// Get active activities
$result = $conn->query(
    "SELECT * FROM activities
     WHERE status = 'active'
     ORDER BY activity_id DESC"
);

$activities = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $activities[] = $row;
    }
}

$adminName = $_SESSION["full_name"] ?? "School Admin";
?>

<!doctype html>
<html lang="ms">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Aktiviti Kokurikulum | MeritCraft</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div id="wrapper">

    <header>
        <h1>MERITCRAFT: SK LONDAH</h1>

        <p class="date" id="today"></p>

      <nav>
    <a href="admin-dashboard.php">Dashboard</a>
    <a href="students.php">Maklumat Murid</a>
    <a href="activities.php">Aktiviti</a>
    <a href="review-submissions.php">Semak Merit</a>
    <a href="users.php">Pengurusan Guru</a>
    <a href="reports.php">Laporan</a>
    <a href="logout.php">Log Keluar</a>
</nav>

        <p class="user">
            Log masuk sebagai <b><?= e($adminName) ?></b>
        </p>
    </header>

    <main>

        <div class="head">
            <div>
                <h1>Aktiviti Kokurikulum</h1>
                <p class="muted">Urus dan rekod aktiviti sekolah.</p>
            </div>
        </div>

        <?php if ($message !== ""): ?>
            <div class="notice">
                <?= e($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="notice">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- Activity list -->
        <div class="card">

            <div class="tools">
                <input
                    type="text"
                    id="searchActivity"
                    placeholder="Cari aktiviti..."
                    oninput="searchActivities()"
                >

                <button
                    type="button"
                    class="btn alt"
                    onclick="searchActivities()"
                >
                    Tapis
                </button>
            </div>

            <div class="tablewrap">

                <table id="activityTable">

                    <thead>
                        <tr>
                            <th>Aktiviti</th>
                            <th>Kategori</th>
                            <th>Tarikh</th>
                            <th>Penyelaras</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>

                    <tbody id="activityList">

                        <?php if (count($activities) > 0): ?>

                            <?php foreach ($activities as $activity): ?>

                                <tr
                                    data-id="<?= (int)$activity["activity_id"] ?>"
                                    data-name="<?= e($activity["activity_name"]) ?>"
                                    data-category="<?= e($activity["category"]) ?>"
                                    data-date="<?= e($activity["activity_date"]) ?>"
                                    data-coordinator="<?= e($activity["coordinator"]) ?>"
                                >

                                    <td><?= e($activity["activity_name"]) ?></td>

                                    <td><?= e($activity["category"]) ?></td>

                                    <td>
                                        <?= $activity["activity_date"]
                                            ? date(
                                                "d/m/Y",
                                                strtotime($activity["activity_date"])
                                            )
                                            : "-"
                                        ?>
                                    </td>

                                    <td><?= e($activity["coordinator"]) ?></td>

                                    <td>

                                        <button
                                            type="button"
                                            class="btn small"
                                            onclick="editActivity(this)"
                                        >
                                            Edit
                                        </button>

                                        <form
                                            method="POST"
                                            style="display:inline"
                                            onsubmit="return confirm('Adakah anda pasti mahu membuang aktiviti ini?')"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION["csrf_token"]) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="activity_id"
                                                value="<?= (int)$activity["activity_id"] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn alt small"
                                            >
                                                Buang
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" style="text-align:center">
                                    Tiada rekod aktiviti dijumpai.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- Activity form -->
        <div class="card">

            <h2 id="formTitle">Tambah aktiviti</h2>

            <form
                class="formgrid"
                id="activityForm"
                method="POST"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION["csrf_token"]) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="save"
                >

                <input
                    type="hidden"
                    name="activity_id"
                    id="activityId"
                    value="0"
                >

                <div class="field full">
                    <label>Nama aktiviti</label>

                    <input
                        type="text"
                        name="activity_name"
                        id="activityName"
                        placeholder="Masukkan nama aktiviti"
                        required
                    >
                </div>

                <div class="field full">
                    <label>Kategori</label>

                    <select
                        name="category"
                        id="activityCategory"
                        required
                    >

                        <option value="Kelab dan Persatuan">
                            Kelab dan Persatuan
                        </option>

                        <option value="Unit Beruniform">
                            Unit Beruniform
                        </option>

                        <option value="Sukan dan Permainan">
                            Sukan dan Permainan
                        </option>

                    </select>
                </div>

                <div class="field full">
                    <label>Tarikh</label>

                    <input
                        type="date"
                        name="activity_date"
                        id="activityDate"
                        required
                    >
                </div>

                <div class="field full">
                    <label>Penyelaras</label>

                    <input
                        type="text"
                        name="coordinator"
                        id="activityCoordinator"
                        placeholder="Masukkan nama penyelaras"
                        required
                    >
                </div>

                <div class="field full">

                    <button
                        type="submit"
                        class="btn"
                        id="saveButton"
                    >
                        Simpan aktiviti
                    </button>

                    <button
                        type="button"
                        class="btn alt"
                        id="cancelButton"
                        onclick="cancelEdit()"
                        style="display:none;"
                    >
                        Batal
                    </button>

                </div>

            </form>

        </div>

    </main>

    <footer>
        <p>&copy; 2026 MeritCraft, SK Londah</p>
    </footer>

</div>

<script>

// Display current date
document.getElementById("today").textContent =
    new Date().toLocaleDateString("ms-MY", {
        day: "numeric",
        month: "long",
        year: "numeric"
    });

// Edit activity
function editActivity(button) {

    const row = button.closest("tr");

    document.getElementById("activityId").value =
        row.dataset.id;

    document.getElementById("activityName").value =
        row.dataset.name;

    document.getElementById("activityCategory").value =
        row.dataset.category;

    document.getElementById("activityDate").value =
        row.dataset.date;

    document.getElementById("activityCoordinator").value =
        row.dataset.coordinator;

    document.getElementById("formTitle").textContent =
        "Edit aktiviti";

    document.getElementById("saveButton").textContent =
        "Simpan perubahan";

    document.getElementById("cancelButton").style.display =
        "inline-block";

    document.getElementById("activityForm").scrollIntoView({
        behavior: "smooth"
    });
}

// Cancel edit
function cancelEdit() {

    document.getElementById("activityForm").reset();

    document.getElementById("activityId").value = "0";

    document.getElementById("formTitle").textContent =
        "Tambah aktiviti";

    document.getElementById("saveButton").textContent =
        "Simpan aktiviti";

    document.getElementById("cancelButton").style.display =
        "none";
}

// Search activities
function searchActivities() {

    const query = document
        .getElementById("searchActivity")
        .value.toLowerCase();

    document.querySelectorAll("#activityList tr").forEach(row => {

        row.style.display =
            row.innerText.toLowerCase().includes(query)
                ? ""
                : "none";

    });
}

</script>

</body>
</html>
