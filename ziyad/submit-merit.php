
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

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$teacherId = (int)$_SESSION["user_id"];
$teacherName = $_SESSION["full_name"] ?? "Guru";

$message = "";
$error = "";

// Handle merit submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request.");
    }

    $studentId = (int)($_POST["student_id"] ?? 0);
    $activityId = (int)($_POST["activity_id"] ?? 0);
    $activityDate = $_POST["activity_date"] ?? "";
    $position = trim($_POST["position"] ?? "");
    $achievement = trim($_POST["achievement"] ?? "");
    $level = trim($_POST["level"] ?? "");
    $points = filter_var(
        $_POST["points"] ?? null,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 0]]
    );
    $remarks = trim($_POST["remarks"] ?? "");

    // Verify student belongs to this teacher
    $stmt = $conn->prepare(
        "SELECT student_id FROM students
         WHERE student_id = ? AND teacher_id = ?"
    );

    $stmt->bind_param("ii", $studentId, $teacherId);
    $stmt->execute();
    $studentExists = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    // Verify activity is active
    $stmt = $conn->prepare(
        "SELECT activity_id FROM activities
         WHERE activity_id = ? AND status = 'active'"
    );

    $stmt->bind_param("i", $activityId);
    $stmt->execute();
    $activityExists = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$studentExists) {
        $error = "Sila pilih murid di bawah akaun guru anda.";

    } elseif (!$activityExists) {
        $error = "Sila pilih aktiviti yang sah.";

    } elseif (
        $activityDate === "" ||
        $points === false ||
        $points === null
    ) {
        $error = "Sila lengkapkan tarikh dan mata merit dengan betul.";

    } else {

        $evidencePath = null;

        // Optional evidence upload
        if (
            isset($_FILES["evidence"]) &&
            $_FILES["evidence"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["evidence"]["error"] !== UPLOAD_ERR_OK) {
                $error = "Fail bukti gagal dimuat naik.";

            } elseif ($_FILES["evidence"]["size"] > 5 * 1024 * 1024) {
                $error = "Saiz fail tidak boleh melebihi 5MB.";

            } else {

                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp",
                    "application/pdf" => "pdf"
                ];

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES["evidence"]["tmp_name"]);

                if (!isset($allowedTypes[$mime])) {
                    $error = "Hanya fail JPG, PNG, WEBP dan PDF dibenarkan.";

                } else {

                    $uploadDirectory = __DIR__ . "/uploads/evidence/";

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $fileName = bin2hex(random_bytes(16))
                        . "." . $allowedTypes[$mime];

                    $destination = $uploadDirectory . $fileName;

                    if (
                        move_uploaded_file(
                            $_FILES["evidence"]["tmp_name"],
                            $destination
                        )
                    ) {
                        $evidencePath = "uploads/evidence/" . $fileName;
                    } else {
                        $error = "Bukti penyertaan gagal disimpan.";
                    }
                }
            }
        }

        if ($error === "") {

            $stmt = $conn->prepare(
                "INSERT INTO merit_submissions
                (
                    teacher_id,
                    student_id,
                    activity_id,
                    activity_date,
                    position,
                    achievement,
                    level,
                    requested_points,
                    remarks,
                    evidence_path,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
            );

            $stmt->bind_param(
                "iiissssiss",
                $teacherId,
                $studentId,
                $activityId,
                $activityDate,
                $position,
                $achievement,
                $level,
                $points,
                $remarks,
                $evidencePath
            );

            if ($stmt->execute()) {
                $message = "Permohonan merit berjaya dihantar kepada School Admin untuk semakan.";
            } else {
                $error = "Permohonan gagal dihantar. Sila cuba sekali lagi.";
            }

            $stmt->close();
        }
    }
}

// Get students belonging to logged-in teacher
$stmt = $conn->prepare(
    "SELECT student_id, student_name, class_name
     FROM students
     WHERE teacher_id = ?
     ORDER BY student_name"
);

$stmt->bind_param("i", $teacherId);
$stmt->execute();
$studentResult = $stmt->get_result();

$students = [];

while ($row = $studentResult->fetch_assoc()) {
    $students[] = $row;
}

$stmt->close();

// Get active activities
$activityResult = $conn->query(
    "SELECT activity_id, activity_name, category
     FROM activities
     WHERE status = 'active'
     ORDER BY activity_name"
);

$activities = [];

while ($row = $activityResult->fetch_assoc()) {
    $activities[] = $row;
}
?>

<!doctype html>
<html lang="ms">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Hantar Merit | MeritCraft</title>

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
                <h1>Hantar Merit Murid</h1>

                <p class="muted">
                    Rekod penyertaan dan pencapaian murid dalam aktiviti kokurikulum.
                </p>
            </div>
        </div>

        <p class="notice">
            Lengkapkan maklumat permohonan dengan betul. Permohonan akan dihantar
            kepada School Admin untuk semakan dan kelulusan.
        </p>

        <?php if ($message !== ""): ?>
            <p class="notice"><?= e($message) ?></p>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <p class="notice"><?= e($error) ?></p>
        <?php endif; ?>

        <div class="card">

            <h2>Borang Permohonan Merit</h2>

            <form
                class="formgrid"
                method="POST"
                enctype="multipart/form-data"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION["csrf_token"]) ?>"
                >

                <div class="field">
                    <label for="student">Nama murid</label>

                    <select name="student_id" id="student" required>

                        <option value="">Pilih murid</option>

                        <?php foreach ($students as $student): ?>

                            <option
                                value="<?= (int)$student["student_id"] ?>"
                            >
                                <?= e($student["student_name"]) ?>
                                (<?= e($student["class_name"]) ?>)
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php if (count($students) === 0): ?>
                        <small class="muted">
                            Tiada murid berdaftar di bawah akaun anda.
                            Tambah murid terlebih dahulu di halaman Murid.
                        </small>
                    <?php endif; ?>

                </div>

                <div class="field">
                    <label for="studentClass">Kelas</label>

                    <input
                        type="text"
                        id="studentClass"
                        placeholder="Kelas murid"
                        readonly
                    >
                </div>

                <div class="field">
                    <label for="activity">Nama aktiviti</label>

                    <select
                        name="activity_id"
                        id="activity"
                        required
                    >

                        <option value="">Pilih aktiviti</option>

                        <?php foreach ($activities as $activity): ?>

                            <option
                                value="<?= (int)$activity["activity_id"] ?>"
                                data-category="<?= e($activity["category"]) ?>"
                            >
                                <?= e($activity["activity_name"]) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php if (count($activities) === 0): ?>
                        <small class="muted">
                            Tiada aktiviti aktif. Sila hubungi School Admin.
                        </small>
                    <?php endif; ?>

                </div>

                <div class="field">
                    <label for="unit">Kategori kokurikulum</label>

                    <input
                        type="text"
                        id="unit"
                        placeholder="Kategori aktiviti"
                        readonly
                    >
                </div>

                <div class="field">
                    <label for="date">Tarikh aktiviti</label>

                    <input
                        type="date"
                        name="activity_date"
                        id="date"
                        required
                    >
                </div>

                <div class="field">
                    <label for="position">Jawatan / Peranan</label>

                    <input
                        type="text"
                        name="position"
                        id="position"
                        placeholder="Contoh: Peserta, AJK atau Ketua"
                    >
                </div>

                <div class="field">
                    <label for="achievement">Pencapaian</label>

                    <select name="achievement" id="achievement">

                        <option value="">Pilih pencapaian</option>
                        <option>Penyertaan</option>
                        <option>Tempat Pertama</option>
                        <option>Tempat Kedua</option>
                        <option>Tempat Ketiga</option>
                        <option>Anugerah Khas</option>
                        <option>Tiada pencapaian khusus</option>

                    </select>
                </div>

                <div class="field">
                    <label for="level">Peringkat aktiviti</label>

                    <select name="level" id="level">

                        <option value="">Pilih peringkat</option>
                        <option>Sekolah</option>
                        <option>Daerah / Zon</option>
                        <option>Negeri</option>
                        <option>Kebangsaan</option>
                        <option>Antarabangsa</option>

                    </select>
                </div>

                <div class="field">
                    <label for="points">Mata merit dipohon</label>

                    <input
                        type="number"
                        name="points"
                        id="points"
                        min="0"
                        required
                        placeholder="Masukkan mata merit"
                    >
                </div>

                <div class="field full">
                    <label for="remarks">Catatan / Keterangan</label>

                    <textarea
                        name="remarks"
                        id="remarks"
                        placeholder="Masukkan maklumat tambahan tentang penyertaan murid."
                    ></textarea>
                </div>

                <div class="field full">

                    <label for="evidence">
                        Bukti penyertaan (pilihan)
                    </label>

                    <input
                        type="file"
                        name="evidence"
                        id="evidence"
                        accept="image/jpeg,image/png,image/webp,application/pdf"
                    >

                    <small class="muted">
                        Contoh: Sijil penyertaan, gambar aktiviti atau dokumen berkaitan.
                        Maksimum 5MB.
                    </small>

                </div>

                <div class="field full">

                    <button type="submit" class="btn">
                        Hantar untuk semakan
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

// Display date
document.getElementById("today").textContent =
    new Date().toLocaleDateString("ms-MY", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric"
    });

// Automatically display student class
const studentSelect = document.getElementById("student");

studentSelect.addEventListener("change", function() {

    const selectedText = this.options[this.selectedIndex].text;

    const classField = document.getElementById("studentClass");

    if (this.value !== "") {
        const parts = selectedText.match(/\((.*?)\)/);
        classField.value = parts ? parts[1] : "";
    } else {
        classField.value = "";
    }

});

// Automatically display activity category
const activitySelect = document.getElementById("activity");

activitySelect.addEventListener("change", function() {

    const selectedOption =
        this.options[this.selectedIndex];

    document.getElementById("unit").value =
        selectedOption.dataset.category || "";

});

</script>

</body>
</html>
