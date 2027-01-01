<?php
session_start();
require_once "config/db_connect.php";

// Check login
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"])) {
    header("Location: login.html");
    exit;
}

$role = $_SESSION["role"];

if (!in_array($role, ["admin", "teacher"], true)) {
    header("Location: login.html");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$userId = (int)$_SESSION["user_id"];
$userName = $_SESSION["full_name"] ?? "User";

// Get available report years
$yearSql = "
    SELECT DISTINCT YEAR(ms.activity_date) AS report_year
    FROM merit_records mr
    JOIN merit_submissions ms
        ON mr.submission_id = ms.submission_id
";

if ($role === "teacher") {
    $yearSql .= " WHERE ms.teacher_id = ?";
}

$yearSql .= " ORDER BY report_year DESC";

$yearStmt = $conn->prepare($yearSql);

if ($role === "teacher") {
    $yearStmt->bind_param("i", $userId);
}

$yearStmt->execute();
$yearResult = $yearStmt->get_result();

$years = [];

while ($row = $yearResult->fetch_assoc()) {
    if ($row["report_year"]) {
        $years[] = (int)$row["report_year"];
    }
}

$yearStmt->close();

// Default year
$currentYear = (int)date("Y");
$selectedYear = isset($_GET["year"])
    ? (int)$_GET["year"]
    : ($years[0] ?? $currentYear);

if (!in_array($selectedYear, $years, true) && count($years) > 0) {
    $selectedYear = $years[0];
}

// Report type
$reportType = $_GET["report_type"] ?? "student";

$allowedTypes = ["student", "class", "activity"];

if (!in_array($reportType, $allowedTypes, true)) {
    $reportType = "student";
}

// Export format
$format = $_GET["format"] ?? "view";

if (!in_array($format, ["view", "excel", "pdf"], true)) {
    $format = "view";
}

// Retrieve approved merit records
$sql = "
    SELECT
        mr.merit_record_id,
        mr.merit_points,
        mr.approved_at,
        ms.activity_date,
        s.student_id,
        s.student_code,
        s.student_name,
        s.class_name,
        a.activity_name,
        a.category,
        u.full_name AS teacher_name

    FROM merit_records mr

    JOIN merit_submissions ms
        ON mr.submission_id = ms.submission_id

    JOIN students s
        ON mr.student_id = s.student_id

    JOIN activities a
        ON mr.activity_id = a.activity_id

    JOIN users u
        ON ms.teacher_id = u.user_id

    WHERE YEAR(ms.activity_date) = ?
";

if ($role === "teacher") {
    $sql .= " AND ms.teacher_id = ?";
}

$sql .= " ORDER BY s.class_name, s.student_name, ms.activity_date";

$stmt = $conn->prepare($sql);

if ($role === "teacher") {
    $stmt->bind_param("ii", $selectedYear, $userId);
} else {
    $stmt->bind_param("i", $selectedYear);
}

$stmt->execute();
$result = $stmt->get_result();

$records = [];

while ($row = $result->fetch_assoc()) {
    $records[] = $row;
}

$stmt->close();

// Summary calculations
$totalRecords = count($records);
$totalPoints = 0;
$studentIds = [];

foreach ($records as $record) {
    $totalPoints += (int)$record["merit_points"];
    $studentIds[$record["student_id"]] = true;
}

$totalStudents = count($studentIds);

// Group report data
$reportRows = [];

if ($reportType === "student") {

    foreach ($records as $record) {
        $id = $record["student_id"];

        if (!isset($reportRows[$id])) {
            $reportRows[$id] = [
                "student_code" => $record["student_code"],
                "student_name" => $record["student_name"],
                "class_name" => $record["class_name"],
                "total_records" => 0,
                "total_points" => 0
            ];
        }

        $reportRows[$id]["total_records"]++;
        $reportRows[$id]["total_points"] += (int)$record["merit_points"];
    }

} elseif ($reportType === "class") {

    foreach ($records as $record) {
        $class = $record["class_name"];

        if (!isset($reportRows[$class])) {
            $reportRows[$class] = [
                "class_name" => $class,
                "total_records" => 0,
                "student_ids" => [],
                "total_points" => 0
            ];
        }

        $reportRows[$class]["total_records"]++;
        $reportRows[$class]["student_ids"][$record["student_id"]] = true;
        $reportRows[$class]["total_points"] += (int)$record["merit_points"];
    }

} else {

    foreach ($records as $record) {
        $activity = $record["activity_name"];

        if (!isset($reportRows[$activity])) {
            $reportRows[$activity] = [
                "activity_name" => $activity,
                "category" => $record["category"],
                "total_records" => 0,
                "total_points" => 0
            ];
        }

        $reportRows[$activity]["total_records"]++;
        $reportRows[$activity]["total_points"] += (int)$record["merit_points"];
    }
}

// Excel export
if ($format === "excel") {

    $filename = "MeritCraft_Report_" . $selectedYear . ".csv";

    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"" . $filename . "\"");

    $output = fopen("php://output", "w");

    // Excel UTF-8 support
    fwrite($output, "\xEF\xBB\xBF");

    if ($reportType === "student") {
        fputcsv($output, [
            "ID Murid",
            "Nama Murid",
            "Kelas",
            "Jumlah Rekod",
            "Jumlah Mata Merit"
        ]);

        foreach ($reportRows as $row) {
            fputcsv($output, [
                $row["student_code"],
                $row["student_name"],
                $row["class_name"],
                $row["total_records"],
                $row["total_points"]
            ]);
        }

    } elseif ($reportType === "class") {

        fputcsv($output, [
            "Kelas",
            "Jumlah Murid",
            "Jumlah Rekod",
            "Jumlah Mata Merit"
        ]);

        foreach ($reportRows as $row) {
            fputcsv($output, [
                $row["class_name"],
                count($row["student_ids"]),
                $row["total_records"],
                $row["total_points"]
            ]);
        }

    } else {

        fputcsv($output, [
            "Nama Aktiviti",
            "Kategori",
            "Jumlah Rekod",
            "Jumlah Mata Merit"
        ]);

        foreach ($reportRows as $row) {
            fputcsv($output, [
                $row["activity_name"],
                $row["category"],
                $row["total_records"],
                $row["total_points"]
            ]);
        }
    }

    fclose($output);
    exit;
}

$isPrint = ($format === "pdf");
?>

<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Laporan | MeritCraft</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        @media print {
            nav, footer, .no-print, button {
                display: none !important;
            }

            body {
                background: white !important;
            }

            #wrapper {
                width: 100%;
                margin: 0;
            }

            .card {
                box-shadow: none !important;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>

<body>

<div id="wrapper">

    <header>
        <h1>MERITCRAFT: SK LONDAH</h1>
        <p class="date" id="today"></p>

        <nav class="no-print">

            <?php if ($role === "admin"): ?>

                <a href="admin-dashboard.php">Dashboard</a>
                <a href="students.php">Maklumat Murid</a>
                <a href="activities.php">Aktiviti</a>
                <a href="review-submissions.php">Semak Merit</a>
                <a href="users.php">Pengurusan Guru</a>
                <a href="reports.php" class="active">Laporan</a>
                <a href="logout.php">Log Keluar</a>

            <?php else: ?>

                <a href="teacher-dashboard.php">Dashboard</a>
                <a href="students.php">Murid</a>
                <a href="submit-merit.php">Hantar Merit</a>
                <a href="my-submissions.php">Status Permohonan</a>
                <a href="reports.php" class="active">Laporan</a>
                <a href="logout.php">Log Keluar</a>

            <?php endif; ?>

        </nav>

        <p class="user">
            Log masuk sebagai <b><?= e($userName) ?></b>
        </p>
    </header>

    <main>

        <div class="head">
            <div>
                <h1>Laporan Merit</h1>
                <p class="muted">
                    Jana ringkasan rekod merit sekolah.
                </p>
            </div>
        </div>

        <div class="grid stats">

            <div class="card stat">
                Rekod diluluskan
                <strong><?= $totalRecords ?></strong>
            </div>

            <div class="card stat">
                Jumlah mata
                <strong><?= $totalPoints ?></strong>
            </div>

            <div class="card stat">
                Jumlah murid
                <strong><?= $totalStudents ?></strong>
            </div>

            <div class="card stat">
                Tahun
                <strong><?= $selectedYear ?></strong>
            </div>

        </div>

        <div class="card no-print">

            <h2>Jana laporan</h2>

            <form class="formgrid" method="GET" action="reports.php">

                <div class="field">

                    <label>Jenis laporan</label>

                    <select name="report_type">

                        <option value="student"
                            <?= $reportType === "student" ? "selected" : "" ?>>
                            Ringkasan merit murid
                        </option>

                        <option value="class"
                            <?= $reportType === "class" ? "selected" : "" ?>>
                            Rekod mengikut kelas
                        </option>

                        <option value="activity"
                            <?= $reportType === "activity" ? "selected" : "" ?>>
                            Rekod aktiviti
                        </option>

                    </select>

                </div>

                <div class="field">

                    <label>Tahun</label>

                    <select name="year">

                        <?php if (count($years) > 0): ?>

                            <?php foreach ($years as $year): ?>

                                <option value="<?= $year ?>"
                                    <?= $selectedYear === $year ? "selected" : "" ?>>
                                    <?= $year ?>
                                </option>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <option value="<?= $currentYear ?>">
                                <?= $currentYear ?>
                            </option>

                        <?php endif; ?>

                    </select>

                </div>

                <div class="field">

                    <label>Format</label>

                    <select name="format">

                        <option value="view">Paparan</option>
                        <option value="pdf">PDF / Cetak</option>
                        <option value="excel">Excel</option>

                    </select>

                </div>

                <div class="field">

                    <button type="submit" class="btn">
                        Jana laporan
                    </button>

                </div>

            </form>

        </div>

        <div class="card">

            <h2>
                <?php
                if ($reportType === "student") {
                    echo "Ringkasan Merit Murid";
                } elseif ($reportType === "class") {
                    echo "Rekod Mengikut Kelas";
                } else {
                    echo "Rekod Aktiviti";
                }
                ?>
            </h2>

            <p class="muted">
                Tahun <?= $selectedYear ?>
            </p>

            <div class="tablewrap">

                <table>

                    <thead>

                        <?php if ($reportType === "student"): ?>

                            <tr>
                                <th>ID Murid</th>
                                <th>Nama Murid</th>
                                <th>Kelas</th>
                                <th>Jumlah Rekod</th>
                                <th>Jumlah Mata Merit</th>
                            </tr>

                        <?php elseif ($reportType === "class"): ?>

                            <tr>
                                <th>Kelas</th>
                                <th>Jumlah Murid</th>
                                <th>Jumlah Rekod</th>
                                <th>Jumlah Mata Merit</th>
                            </tr>

                        <?php else: ?>

                            <tr>
                                <th>Nama Aktiviti</th>
                                <th>Kategori</th>
                                <th>Jumlah Rekod</th>
                                <th>Jumlah Mata Merit</th>
                            </tr>

                        <?php endif; ?>

                    </thead>

                    <tbody>

                        <?php if (count($reportRows) > 0): ?>

                            <?php foreach ($reportRows as $row): ?>

                                <tr>

                                    <?php if ($reportType === "student"): ?>

                                        <td><?= e($row["student_code"]) ?></td>
                                        <td><?= e($row["student_name"]) ?></td>
                                        <td><?= e($row["class_name"]) ?></td>
                                        <td><?= $row["total_records"] ?></td>
                                        <td><?= $row["total_points"] ?></td>

                                    <?php elseif ($reportType === "class"): ?>

                                        <td><?= e($row["class_name"]) ?></td>
                                        <td><?= count($row["student_ids"]) ?></td>
                                        <td><?= $row["total_records"] ?></td>
                                        <td><?= $row["total_points"] ?></td>

                                    <?php else: ?>

                                        <td><?= e($row["activity_name"]) ?></td>
                                        <td><?= e($row["category"]) ?></td>
                                        <td><?= $row["total_records"] ?></td>
                                        <td><?= $row["total_points"] ?></td>

                                    <?php endif; ?>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" style="text-align:center;">
                                    Tiada rekod merit diluluskan untuk tahun ini.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <?php if ($isPrint): ?>

            <script>
                window.addEventListener("load", function() {
                    window.print();
                });
            </script>

        <?php endif; ?>

    </main>

    <footer>
        <p>&copy; 2026 MeritCraft, SK Londah</p>
    </footer>

</div>

<script>
document.getElementById("today").textContent =
    new Date().toLocaleDateString("ms-MY", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric"
    });
</script>

</body>
</html>
