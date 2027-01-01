
<?php
session_start();

require_once "config/db_connect.php";

// Admin access only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.html");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

$adminId = (int)$_SESSION["user_id"];

// Handle approval or rejection
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request.");
    }

    $submissionId = (int)($_POST["submission_id"] ?? 0);
    $action = $_POST["action"] ?? "";
    $reason = trim($_POST["rejection_reason"] ?? "");

    if ($submissionId <= 0) {
        $error = "Permohonan tidak sah.";

    } elseif (!in_array($action, ["approve", "reject"], true)) {
        $error = "Tindakan tidak sah.";

    } elseif ($action === "reject" && $reason === "") {
        $error = "Sila masukkan alasan penolakan.";

    } else {

        try {

            $conn->begin_transaction();

            // Lock submission to prevent duplicate approval
            $stmt = $conn->prepare(
                "SELECT student_id, activity_id, requested_points, status
                 FROM merit_submissions
                 WHERE submission_id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $submissionId);
            $stmt->execute();

            $submission = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$submission) {
                throw new Exception("Permohonan tidak dijumpai.");
            }

            if ($submission["status"] !== "pending") {
                throw new Exception("Permohonan ini telah disemak sebelum ini.");
            }

            if ($action === "approve") {

                $points = (int)$submission["requested_points"];

                // Update submission status
                $stmt = $conn->prepare(
                    "UPDATE merit_submissions
                     SET status = 'approved',
                         reviewed_by = ?,
                         reviewed_at = NOW(),
                         rejection_reason = NULL
                     WHERE submission_id = ?"
                );

                $stmt->bind_param("ii", $adminId, $submissionId);
                $stmt->execute();
                $stmt->close();

                // Create approved merit record
                $stmt = $conn->prepare(
                    "INSERT INTO merit_records
                     (submission_id, student_id, activity_id,
                      merit_points, approved_by, approved_at)
                     VALUES (?, ?, ?, ?, ?, NOW())"
                );

                $stmt->bind_param(
                    "iiiii",
                    $submissionId,
                    $submission["student_id"],
                    $submission["activity_id"],
                    $points,
                    $adminId
                );

                $stmt->execute();
                $stmt->close();

                $message = "Permohonan berjaya diluluskan dan rekod merit telah disimpan.";

            } else {

                // Reject submission
                $stmt = $conn->prepare(
                    "UPDATE merit_submissions
                     SET status = 'rejected',
                         reviewed_by = ?,
                         reviewed_at = NOW(),
                         rejection_reason = ?
                     WHERE submission_id = ?"
                );

                $stmt->bind_param(
                    "isi",
                    $adminId,
                    $reason,
                    $submissionId
                );

                $stmt->execute();
                $stmt->close();

                $message = "Permohonan telah ditolak.";
            }

            $conn->commit();

        } catch (Throwable $ex) {

            $conn->rollback();
            $error = $ex->getMessage();
        }
    }
}

// Get summary counts
$summaryResult = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected
     FROM merit_submissions"
);

$summary = $summaryResult->fetch_assoc();

// Get all submissions
$sql = "
    SELECT
        ms.submission_id,
        ms.activity_date,
        ms.requested_points,
        ms.status,
        ms.rejection_reason,
        s.student_name,
        s.class_name,
        a.activity_name,
        u.full_name AS teacher_name

    FROM merit_submissions ms

    LEFT JOIN students s
        ON ms.student_id = s.student_id

    LEFT JOIN activities a
        ON ms.activity_id = a.activity_id

    LEFT JOIN users u
        ON ms.teacher_id = u.user_id

    ORDER BY ms.submitted_at DESC
";

$result = $conn->query($sql);

$submissions = [];

while ($row = $result->fetch_assoc()) {
    $submissions[] = $row;
}

$adminName = $_SESSION["full_name"] ?? "School Admin";
?>

<!doctype html>
<html lang="ms">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Semak Merit | MeritCraft</title>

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
                <h1>Semakan Permohonan Merit</h1>

                <p class="muted">
                    Semak dan urus permohonan merit yang dihantar oleh guru.
                </p>
            </div>
        </div>

        <p class="notice">
            School Admin bertanggungjawab menyemak maklumat dan membuat keputusan
            terhadap setiap permohonan merit.
        </p>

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

        <!-- Summary -->

        <div class="grid stats">

            <div class="card stat">
                Jumlah permohonan
                <strong><?= (int)$summary["total"] ?></strong>
                <small>Semua permohonan</small>
            </div>

            <div class="card stat">
                Menunggu
                <strong><?= (int)$summary["pending"] ?></strong>
                <small>Perlu disemak</small>
            </div>

            <div class="card stat">
                Diluluskan
                <strong><?= (int)$summary["approved"] ?></strong>
                <small>Permohonan lulus</small>
            </div>

            <div class="card stat">
                Ditolak
                <strong><?= (int)$summary["rejected"] ?></strong>
                <small>Permohonan ditolak</small>
            </div>

        </div>

        <!-- Submission table -->

        <div class="card">

            <h2>Senarai Permohonan Merit</h2>

            <div class="tools">

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Cari nama murid atau aktiviti..."
                    oninput="searchSubmissions()"
                >

                <button
                    type="button"
                    class="btn alt"
                    onclick="searchSubmissions()"
                >
                    Tapis
                </button>

            </div>

            <div class="tablewrap">

                <table id="submissionTable">

                    <thead>
                        <tr>
                            <th>Nama Murid</th>
                            <th>Kelas</th>
                            <th>Aktiviti</th>
                            <th>Tarikh</th>
                            <th>Mata Merit</th>
                            <th>Guru</th>
                            <th>Status</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($submissions) > 0): ?>

                            <?php foreach ($submissions as $row): ?>

                                <tr>

                                    <td><?= e($row["student_name"] ?? "-") ?></td>

                                    <td><?= e($row["class_name"] ?? "-") ?></td>

                                    <td><?= e($row["activity_name"] ?? "-") ?></td>

                                    <td>
                                        <?= $row["activity_date"]
                                            ? date("d/m/Y", strtotime($row["activity_date"]))
                                            : "-"
                                        ?>
                                    </td>

                                    <td><?= (int)$row["requested_points"] ?></td>

                                    <td><?= e($row["teacher_name"] ?? "-") ?></td>

                                    <td>

                                        <?php if ($row["status"] === "pending"): ?>

                                            <span class="pill wait status">
                                                Menunggu
                                            </span>

                                        <?php elseif ($row["status"] === "approved"): ?>

                                            <span class="pill ok status">
                                                Diluluskan
                                            </span>

                                        <?php else: ?>

                                            <span class="pill rejected status">
                                                Ditolak
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($row["status"] === "pending"): ?>

                                            <form method="POST" style="display:inline">

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e($_SESSION["csrf_token"]) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="submission_id"
                                                    value="<?= (int)$row["submission_id"] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="approve"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn small"
                                                    onclick="return confirm('Luluskan permohonan merit ini?')"
                                                >
                                                    Luluskan
                                                </button>

                                            </form>

                                            <form
                                                method="POST"
                                                style="display:inline"
                                                onsubmit="return confirmReject(this)"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e($_SESSION["csrf_token"]) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="submission_id"
                                                    value="<?= (int)$row["submission_id"] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="reject"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="rejection_reason"
                                                    value=""
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn alt small"
                                                >
                                                    Tolak
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span class="muted">Selesai</span>

                                            <?php if ($row["status"] === "rejected"): ?>
                                                <br>
                                                <small>
                                                    Alasan: <?= e($row["rejection_reason"]) ?>
                                                </small>
                                            <?php endif; ?>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" style="text-align:center">
                                    Tiada permohonan merit dijumpai.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

    <footer>
        <p>&copy; 2026 MeritCraft, SK Londah</p>
    </footer>

</div>

<script>

// Display date
document.getElementById("today").textContent =
    new Date().toLocaleDateString("ms-MY", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric"
    });

// Search submissions
function searchSubmissions() {

    const query = document
        .getElementById("searchInput")
        .value.toLowerCase();

    document.querySelectorAll(
        "#submissionTable tbody tr"
    ).forEach(row => {

        row.style.display =
            row.innerText.toLowerCase().includes(query)
                ? ""
                : "none";

    });
}

// Ask for rejection reason
function confirmReject(form) {

    const reason = prompt(
        "Sila masukkan alasan penolakan permohonan:"
    );

    if (reason === null) {
        return false;
    }

    if (reason.trim() === "") {
        alert("Alasan penolakan diperlukan.");
        return false;
    }

    form.querySelector(
        '[name="rejection_reason"]'
    ).value = reason.trim();

    return confirm("Adakah anda pasti mahu menolak permohonan ini?");
}

</script>

</body>
</html>
