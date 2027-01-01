
<?php
session_start();

require_once "config/db_connect.php";

// Check login and role
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "teacher"
) {
    header("Location: login.html");
    exit();
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$teacherId = (int)$_SESSION["user_id"];
$teacherName = $_SESSION["full_name"] ?? "Teacher";

// 1. Total students under this teacher
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM students
     WHERE teacher_id = ?"
);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$totalStudents = (int)$stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// 2. Applications submitted this month
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM merit_submissions
     WHERE teacher_id = ?
     AND MONTH(submitted_at) = MONTH(CURRENT_DATE())
     AND YEAR(submitted_at) = YEAR(CURRENT_DATE())"
);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$totalThisMonth = (int)$stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// 3. Pending applications
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM merit_submissions
     WHERE teacher_id = ?
     AND status = 'pending'"
);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$totalPending = (int)$stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// 4. Approved merit records
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM merit_records mr
     JOIN merit_submissions ms
        ON mr.submission_id = ms.submission_id
     WHERE ms.teacher_id = ?"
);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$totalApproved = (int)$stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// 5. Latest five submissions
$stmt = $conn->prepare(
    "SELECT
        s.student_name,
        a.activity_name,
        ms.requested_points,
        ms.status
     FROM merit_submissions ms
     LEFT JOIN students s
        ON ms.student_id = s.student_id
     LEFT JOIN activities a
        ON ms.activity_id = a.activity_id
     WHERE ms.teacher_id = ?
     ORDER BY ms.submitted_at DESC
     LIMIT 5"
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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Dashboard Guru | MeritCraft</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div id="wrapper">

    <header>

        <h1>MERITCRAFT: SK LONDAH</h1>

        <p class="date" id="today"></p>

        <nav>
            <a href="teacher-dashboard.php" class="active">Dashboard</a>
            <a href="students.php">Murid</a>
            <a href="submit-merit.php">Hantar Merit</a>
            <a href="my-submissions.php">Status Permohonan</a>
            <a href="reports.php">Laporan</a>
            <a href="logout.php">Log Keluar</a>
        </nav>

        <p class="user">
            Log masuk sebagai
            <b><?= e($teacherName) ?></b>
        </p>

    </header>

    <main>

        <div class="head">
            <div>
                <h1>Papan Pemuka Guru</h1>

                <p class="muted">
                    Ringkasan maklumat murid dan pengurusan permohonan merit anda.
                </p>
            </div>
        </div>

        <!-- Dashboard Statistics -->

        <div class="grid stats">

            <div class="card stat">
                Jumlah murid
                <strong><?= $totalStudents ?></strong>
                <small>Murid di bawah pengurusan</small>
            </div>

            <div class="card stat">
                Permohonan bulan ini
                <strong><?= $totalThisMonth ?></strong>
                <small>Rekod dihantar</small>
            </div>

            <div class="card stat">
                Menunggu semakan
                <strong><?= $totalPending ?></strong>
                <small>Perlu disemak oleh Admin</small>
            </div>

            <div class="card stat">
                Merit diluluskan
                <strong><?= $totalApproved ?></strong>
                <small>Rekod yang telah diluluskan</small>
            </div>

        </div>

        <!-- Latest Merit Applications -->

        <div class="card">

            <h2>Permohonan Merit Terkini</h2>

            <p class="muted">
                Status permohonan merit yang telah dihantar.
            </p>

            <div class="tablewrap">

                <table>

                    <thead>
                        <tr>
                            <th>Murid</th>
                            <th>Aktiviti</th>
                            <th>Mata</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($submissions) > 0): ?>

                            <?php foreach ($submissions as $row): ?>

                                <tr>

                                    <td>
                                        <?= e($row["student_name"] ?? "-") ?>
                                    </td>

                                    <td>
                                        <?= e($row["activity_name"] ?? "-") ?>
                                    </td>

                                    <td>
                                        <?= (int)$row["requested_points"] ?>
                                    </td>

                                    <td>

                                        <?php if ($row["status"] === "approved"): ?>

                                            <span class="pill ok">
                                                Diluluskan
                                            </span>

                                        <?php elseif ($row["status"] === "pending"): ?>

                                            <span class="pill wait">
                                                Menunggu
                                            </span>

                                        <?php else: ?>

                                            <span class="pill rejected">
                                                Ditolak
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" style="text-align:center;">
                                    Anda belum menghantar sebarang permohonan merit.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <p>
                <a href="my-submissions.php" class="btn">
                    Lihat Semua Permohonan
                </a>
            </p>

        </div>

    </main>

    <footer>
        <p>&copy; 2026 MeritCraft, SK Londah</p>
    </footer>

</div>

<script>
document.getElementById("today").textContent =
    new Date().toLocaleDateString("ms-MY", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric"
    });
</script>

</body>
</html>
