
<?php
session_start();

require_once "config/db_connect.php";

// Check login and role
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: login.html");
    exit();
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$adminName = $_SESSION["full_name"] ?? "School Admin";

// 1. Total students
$result = $conn->query(
    "SELECT COUNT(*) AS total FROM students"
);
$totalStudents = (int)$result->fetch_assoc()["total"];

// 2. Total active teachers
$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'teacher'"
);
$totalTeachers = (int)$result->fetch_assoc()["total"];

// 3. Active activities
$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM activities
     WHERE status = 'active'"
);
$totalActivities = (int)$result->fetch_assoc()["total"];

// 4. Approved merit records
$result = $conn->query(
    "SELECT COUNT(*) AS total FROM merit_records"
);
$totalApproved = (int)$result->fetch_assoc()["total"];

// 5. Submission status summary
$result = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected
     FROM merit_submissions"
);

$summary = $result->fetch_assoc();

$totalPending = (int)($summary["pending"] ?? 0);
$totalApprovedSubmissions = (int)($summary["approved"] ?? 0);
$totalRejected = (int)($summary["rejected"] ?? 0);

// 6. Latest submissions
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
     ORDER BY ms.submitted_at DESC
     LIMIT 5"
);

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

    <title>Dashboard Admin | MeritCraft</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div id="wrapper">

    <header>

        <h1>MERITCRAFT: SK LONDAH</h1>

        <p class="date" id="today"></p>

        <nav>
            <a href="admin-dashboard.php" class="active">Dashboard</a>
            <a href="students.php">Maklumat Murid</a>
            <a href="activities.php">Aktiviti</a>
            <a href="review-submissions.php">Semak Merit</a>
            <a href="users.php">Pengurusan Guru</a>
            <a href="reports.php">Laporan</a>
            <a href="logout.php">Log Keluar</a>
        </nav>

        <p class="user">
            Log masuk sebagai
            <b><?= e($adminName) ?></b>
        </p>

    </header>

    <main>

        <div class="head">
            <div>
                <h1>Papan Pemuka Admin</h1>

                <p class="muted">
                    Urus maklumat murid, aktiviti, permohonan merit dan laporan sekolah.
                </p>
            </div>
        </div>

        <!-- Dashboard Statistics -->

        <div class="grid stats">

            <div class="card stat">
                Jumlah murid
                <strong><?= $totalStudents ?></strong>
                <small>Rekod murid</small>
            </div>

            <div class="card stat">
                Guru aktif
                <strong><?= $totalTeachers ?></strong>
                <small>Akaun berdaftar</small>
            </div>

            <div class="card stat">
                Aktiviti
                <strong><?= $totalActivities ?></strong>
                <small>Aktiviti tersedia</small>
            </div>

            <div class="card stat">
                Rekod merit diluluskan
                <strong><?= $totalApproved ?></strong>
                <small>Rekod terkumpul</small>
            </div>

        </div>

        <!-- Merit Summary -->

        <div class="card">

            <h2>Ringkasan Merit</h2>

            <p class="muted">
                Ringkasan status semua permohonan merit sekolah.
            </p>

            <div class="tablewrap">

                <table>

                    <thead>
                        <tr>
                            <th>Status Permohonan</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>Menunggu semakan</td>
                            <td><?= $totalPending ?></td>
                        </tr>

                        <tr>
                            <td>Diluluskan</td>
                            <td><?= $totalApprovedSubmissions ?></td>
                        </tr>

                        <tr>
                            <td>Ditolak</td>
                            <td><?= $totalRejected ?></td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- Latest Submissions -->

        <div class="card">

            <h2>Permohonan Terkini</h2>

            <p class="muted">
                Permohonan merit terkini yang dihantar oleh guru.
            </p>

            <div class="tablewrap">

                <table>

                    <thead>
                        <tr>
                            <th>Nama murid</th>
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

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" style="text-align:center;">
                                    Tiada permohonan merit dijumpai.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <p>
                <a class="btn" href="review-submissions.php">
                    Pergi ke Semak Merit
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
