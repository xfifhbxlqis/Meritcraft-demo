
<?php
session_start();

require_once "config/db_connect.php";

// Teacher access only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "teacher") {
    header("Location: login.html");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$teacherId = (int)$_SESSION["user_id"];
$teacherName = $_SESSION["full_name"] ?? "Teacher";

// Get submission summary for this teacher
$stmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'pending'), 0) AS pending,
        COALESCE(SUM(status = 'approved'), 0) AS approved,
        COALESCE(SUM(status = 'rejected'), 0) AS rejected
     FROM merit_submissions
     WHERE teacher_id = ?"
);

$stmt->bind_param("i", $teacherId);
$stmt->execute();

$summary = $stmt->get_result()->fetch_assoc();

$stmt->close();

// Get teacher's submissions
$stmt = $conn->prepare(
    "SELECT
        ms.submission_id,
        ms.activity_date,
        ms.requested_points,
        ms.status,
        ms.rejection_reason,
        ms.remarks,
        s.student_name,
        s.class_name,
        a.activity_name,
        mr.merit_points

     FROM merit_submissions ms

     LEFT JOIN students s
        ON ms.student_id = s.student_id

     LEFT JOIN activities a
        ON ms.activity_id = a.activity_id

     LEFT JOIN merit_records mr
        ON ms.submission_id = mr.submission_id

     WHERE ms.teacher_id = ?

     ORDER BY ms.submitted_at DESC"
);

$stmt->bind_param("i", $teacherId);
$stmt->execute();

$result = $stmt->get_result();

$submissions = [];

while ($row = $result->fetch_assoc()) {
    $submissions[] = $row;
}

$stmt->close();

?>

<!doctype html>
<html lang="ms">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Status Permohonan | MeritCraft</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<div id="wrapper">

    <header>

        <h1>MERITCRAFT: SK LONDAH</h1>

        <p class="date" id="today"></p>

        <nav>
            <a href="teacher-dashboard.php">Dashboard</a>
            <a href="students.php">Murid</a>
            <a href="submit-merit.php">Hantar Merit</a>
            <a href="my-submissions.php">Status Permohonan</a>
            <a href="reports.php">Laporan</a>
            <a href="logout.php">Log Keluar</a>
        </nav>

        <p class="user">
            Log masuk sebagai <b><?= e($teacherName) ?></b>
        </p>

    </header>

    <main>

        <div class="head">
            <div>

                <h1>Status Permohonan Merit</h1>

                <p class="muted">
                    Semak status permohonan merit yang telah dihantar.
                </p>

            </div>
        </div>

        <!-- Summary -->

        <section class="card">

            <h3>Ringkasan Permohonan</h3>

            <div class="grid stats">

                <div class="card stat">
                    Jumlah Permohonan

                    <strong><?= (int)$summary["total"] ?></strong>

                    <small>Semua permohonan</small>
                </div>

                <div class="card stat">
                    Menunggu

                    <strong><?= (int)$summary["pending"] ?></strong>

                    <small>Belum disemak</small>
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

        </section>

        <!-- Submission list -->

        <section class="card">

            <h3>Senarai Permohonan</h3>

            <div class="tools">

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Cari nama murid atau aktiviti..."
                    oninput="searchSubmissions()"
                >

            </div>

            <div class="tablewrap">

                <table id="submissionTable">

                    <thead>

                        <tr>
                            <th>No.</th>
                            <th>Nama Murid</th>
                            <th>Kelas</th>
                            <th>Aktiviti</th>
                            <th>Tarikh</th>
                            <th>Mata Merit</th>
                            <th>Status</th>
                            <th>Catatan Admin</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($submissions) > 0): ?>

                            <?php $number = 1; ?>

                            <?php foreach ($submissions as $row): ?>

                                <tr>

                                    <td><?= $number++ ?></td>

                                    <td>
                                        <?= e($row["student_name"] ?? "-") ?>
                                    </td>

                                    <td>
                                        <?= e($row["class_name"] ?? "-") ?>
                                    </td>

                                    <td>
                                        <?= e($row["activity_name"] ?? "-") ?>
                                    </td>

                                    <td>
                                        <?= $row["activity_date"]
                                            ? date(
                                                "d/m/Y",
                                                strtotime($row["activity_date"])
                                            )
                                            : "-"
                                        ?>
                                    </td>

                                    <td>

                                        <?php if ($row["status"] === "approved"): ?>

                                            <?= (int)$row["merit_points"] ?>

                                        <?php else: ?>

                                            <?= (int)$row["requested_points"] ?>
                                            <small class="muted">(Dipohon)</small>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($row["status"] === "pending"): ?>

                                            <span class="pill wait">
                                                Menunggu
                                            </span>

                                        <?php elseif ($row["status"] === "approved"): ?>

                                            <span class="pill ok">
                                                Diluluskan
                                            </span>

                                        <?php else: ?>

                                            <span class="pill rejected">
                                                Ditolak
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($row["status"] === "pending"): ?>

                                            Menunggu semakan Admin

                                        <?php elseif ($row["status"] === "approved"): ?>

                                            Permohonan diluluskan

                                        <?php else: ?>

                                            <?= e(
                                                $row["rejection_reason"]
                                                ?: "Tiada alasan diberikan."
                                            ) ?>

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

        </section>

        <br>

        <div class="notice">

            <strong>Nota:</strong>

            Status permohonan akan dikemas kini selepas School Admin
            membuat semakan dan keputusan.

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

    const input = document
        .getElementById("searchInput")
        .value.toLowerCase();

    const rows = document.querySelectorAll(
        "#submissionTable tbody tr"
    );

    rows.forEach(row => {

        const text = row.innerText.toLowerCase();

        row.style.display =
            text.includes(input) ? "" : "none";

    });
}

</script>

</body>
</html>
