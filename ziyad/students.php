
<?php
session_start();
require_once "config/db_connect.php";

// Login and role protection
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    !in_array($_SESSION["role"], ["teacher", "admin"], true)
) {
    header("Location: login.html");
    exit();
}

$userID = (int)$_SESSION["user_id"];
$userRole = $_SESSION["role"];
$userName = $_SESSION["full_name"] ?? "Pengguna";
$isTeacher = ($userRole === "teacher");

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Handle POST actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    // Only teachers can add, edit and delete students
    if (!$isTeacher) {
        http_response_code(403);
        die("You are not allowed to perform this action.");
    }

    $action = $_POST["action"] ?? "";

    // ADD STUDENT
    if ($action === "add") {

        $studentCode = trim($_POST["student_code"] ?? "");
        $studentName = trim($_POST["student_name"] ?? "");
        $className = trim($_POST["class_name"] ?? "");

        if ($studentCode === "" || $studentName === "" || $className === "") {
            header("Location: students.php?status=empty");
            exit();
        }

        // Check duplicate student ID
        $check = $conn->prepare(
            "SELECT student_id FROM students WHERE student_code = ?"
        );
        $check->bind_param("s", $studentCode);
        $check->execute();
        $duplicateID = $check->get_result()->num_rows > 0;
        $check->close();

        // Check duplicate name and class
        $check = $conn->prepare(
            "SELECT student_id
             FROM students
             WHERE LOWER(student_name) = LOWER(?)
             AND LOWER(class_name) = LOWER(?)"
        );
        $check->bind_param("ss", $studentName, $className);
        $check->execute();
        $duplicateName = $check->get_result()->num_rows > 0;
        $check->close();

        if ($duplicateID) {
            header("Location: students.php?status=duplicate_id");
            exit();
        }

        if ($duplicateName) {
            header("Location: students.php?status=duplicate_name");
            exit();
        }

        $stmt = $conn->prepare(
            "INSERT INTO students
             (student_code, student_name, class_name, teacher_id)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "sssi",
            $studentCode,
            $studentName,
            $className,
            $userID
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: students.php?status=added");
            exit();
        }

        $stmt->close();
        header("Location: students.php?status=error");
        exit();
    }

    // EDIT STUDENT
    if ($action === "edit") {

        $studentID = (int)($_POST["student_id"] ?? 0);
        $studentCode = trim($_POST["student_code"] ?? "");
        $studentName = trim($_POST["student_name"] ?? "");
        $className = trim($_POST["class_name"] ?? "");

        if (
            $studentID <= 0 ||
            $studentCode === "" ||
            $studentName === "" ||
            $className === ""
        ) {
            header("Location: students.php?status=empty");
            exit();
        }

        // Confirm ownership
        $check = $conn->prepare(
            "SELECT student_id FROM students
             WHERE student_id = ? AND teacher_id = ?"
        );
        $check->bind_param("ii", $studentID, $userID);
        $check->execute();
        $ownsStudent = $check->get_result()->num_rows === 1;
        $check->close();

        if (!$ownsStudent) {
            http_response_code(403);
            die("You cannot edit this student record.");
        }

        // Check duplicate ID
        $check = $conn->prepare(
            "SELECT student_id FROM students
             WHERE student_code = ? AND student_id != ?"
        );
        $check->bind_param("si", $studentCode, $studentID);
        $check->execute();
        $duplicateID = $check->get_result()->num_rows > 0;
        $check->close();

        // Check duplicate name and class
        $check = $conn->prepare(
            "SELECT student_id FROM students
             WHERE LOWER(student_name) = LOWER(?)
             AND LOWER(class_name) = LOWER(?)
             AND student_id != ?"
        );
        $check->bind_param("ssi", $studentName, $className, $studentID);
        $check->execute();
        $duplicateName = $check->get_result()->num_rows > 0;
        $check->close();

        if ($duplicateID) {
            header("Location: students.php?status=duplicate_id");
            exit();
        }

        if ($duplicateName) {
            header("Location: students.php?status=duplicate_name");
            exit();
        }

        $stmt = $conn->prepare(
            "UPDATE students
             SET student_code = ?, student_name = ?, class_name = ?
             WHERE student_id = ? AND teacher_id = ?"
        );

        $stmt->bind_param(
            "sssii",
            $studentCode,
            $studentName,
            $className,
            $studentID,
            $userID
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: students.php?status=updated");
            exit();
        }

        $stmt->close();
        header("Location: students.php?status=error");
        exit();
    }

    // DELETE STUDENT
    if ($action === "delete") {

        $studentID = (int)($_POST["student_id"] ?? 0);

        if ($studentID <= 0) {
            header("Location: students.php?status=error");
            exit();
        }

        // Confirm student belongs to logged-in teacher
        $check = $conn->prepare(
            "SELECT student_id
             FROM students
             WHERE student_id = ? AND teacher_id = ?"
        );

        $check->bind_param("ii", $studentID, $userID);
        $check->execute();

        $ownsStudent = $check->get_result()->num_rows === 1;
        $check->close();

        if (!$ownsStudent) {
            http_response_code(403);
            die("You cannot delete this student record.");
        }

        // Check existing merit submissions
        $check = $conn->prepare(
            "SELECT submission_id
             FROM merit_submissions
             WHERE student_id = ?
             LIMIT 1"
        );

        $check->bind_param("i", $studentID);
        $check->execute();

        $hasSubmissions = $check->get_result()->num_rows > 0;
        $check->close();

        if ($hasSubmissions) {
            header("Location: students.php?status=has_merits");
            exit();
        }

        // Delete only if no merit history exists
        $stmt = $conn->prepare(
            "DELETE FROM students
             WHERE student_id = ? AND teacher_id = ?"
        );

        $stmt->bind_param("ii", $studentID, $userID);

        if ($stmt->execute() && $stmt->affected_rows === 1) {
            $stmt->close();
            header("Location: students.php?status=deleted");
            exit();
        }

        $stmt->close();
        header("Location: students.php?status=error");
        exit();
    }
}

// GET STUDENT RECORDS
if ($isTeacher) {

    $stmt = $conn->prepare(
        "SELECT s.student_id, s.student_code, s.student_name,
                s.class_name, u.full_name AS teacher_name
         FROM students s
         LEFT JOIN users u ON s.teacher_id = u.user_id
         WHERE s.teacher_id = ?
         ORDER BY s.student_code ASC"
    );

    $stmt->bind_param("i", $userID);

} else {

    $stmt = $conn->prepare(
        "SELECT s.student_id, s.student_code, s.student_name,
                s.class_name, u.full_name AS teacher_name
         FROM students s
         LEFT JOIN users u ON s.teacher_id = u.user_id
         ORDER BY s.student_code ASC"
    );
}

$stmt->execute();
$result = $stmt->get_result();

$students = [];

while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}

$stmt->close();

// Messages
$status = $_GET["status"] ?? "";

$messages = [
    "added" => "Maklumat murid berjaya ditambah!",
    "updated" => "Maklumat murid berjaya dikemaskini!",
    "deleted" => "Maklumat murid berjaya dipadam!",
    "has_merits" => "Murid ini tidak boleh dipadam kerana sudah mempunyai rekod permohonan merit. Sejarah merit perlu dikekalkan.",
    "duplicate_id" => "ID murid ini telah digunakan. Sila masukkan ID yang lain.",
    "duplicate_name" => "Nama dan kelas murid ini telah wujud dalam sistem.",
    "empty" => "Sila lengkapkan semua maklumat murid.",
    "error" => "Tindakan tidak berjaya. Sila cuba sekali lagi."
];

$successStatuses = ["added", "updated", "deleted"];

?>

<!doctype html>
<html lang="ms">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Maklumat Murid | MeritCraft</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .custom-modal {
            display: none;
            position: fixed;
            z-index: 99999;
            inset: 0;
            background: rgba(0, 0, 0, 0.55);
            justify-content: center;
            align-items: center;
            padding: 20px;
            box-sizing: border-box;
        }

        .custom-modal-box {
            background: #ffffff;
            width: 100%;
            max-width: 420px;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
            box-sizing: border-box;
        }

        .popup-icon {
            width: 55px;
            height: 55px;
            margin: 0 auto 15px;
            border-radius: 50%;
            background: #fff0d6;
            color: #b87513;
            font-size: 35px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .popup-icon.success {
            background: #d9f2df;
            color: #216b36;
        }

        .popup-icon.danger {
            background: #ffe1e1;
            color: #b52d2d;
        }

        .custom-modal-box h2 {
            color: #267653;
            margin-bottom: 12px;
        }

        .custom-modal-box p {
            color: #555555;
            line-height: 1.6;
        }

        .popup-actions {
            margin-top: 22px;
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-button {
            border: none;
            padding: 8px 13px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        .view-button {
            background: #287653;
            color: white;
        }

        .edit-button {
            background: #e0a12b;
            color: white;
        }

        .delete-button {
            background: #c0392b;
            color: white;
        }

        .cancel-button {
            background: #777777;
            color: white;
        }

        .action-button:hover {
            opacity: 0.85;
        }

        .details-list {
            text-align: left;
            line-height: 1.9;
            margin-top: 15px;
        }

        .message-box {
            padding: 12px 15px;
            margin-bottom: 15px;
            border-radius: 6px;
            background: #e4f4e9;
            color: #216b36;
        }

        .message-box.error {
            background: #ffe8e8;
            color: #a52b2b;
        }
    </style>
</head>

<body>

<div id="wrapper">

    <header>

        <h1>MERITCRAFT: SK LONDAH</h1>
        <p class="date" id="today"></p>

        <nav>

            <?php if ($isTeacher): ?>

                <a href="teacher-dashboard.php">Dashboard</a>
                <a href="students.php" class="active">Murid</a>
                <a href="submit-merit.php">Hantar Merit</a>
                <a href="my-submissions.php">Status Permohonan</a>
                <a href="reports.php">Laporan</a>
                <a href="logout.php">Log Keluar</a>

            <?php else: ?>

                <a href="admin-dashboard.php">Dashboard</a>
                <a href="students.php" class="active">Maklumat Murid</a>
                <a href="activities.php">Aktiviti</a>
                <a href="review-submissions.php">Semak Merit</a>
                <a href="users.php">Pengurusan Guru</a>
                <a href="reports.php">Laporan</a>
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
                <h1>Maklumat Murid</h1>
                <p class="muted">Lihat dan urus maklumat murid.</p>
            </div>
        </div>

        <!-- STATUS MESSAGE -->
        <?php if (isset($messages[$status])): ?>

            <div class="message-box <?= in_array($status, $successStatuses, true) ? '' : 'error' ?>">
                <?= e($messages[$status]) ?>
            </div>

        <?php endif; ?>

        <!-- STUDENT TABLE -->
        <div class="card">

            <div class="tools">

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Cari murid..."
                    oninput="searchStudents()"
                >

            </div>

            <div class="tablewrap">

                <table id="studentTable">

                    <thead>
                        <tr>
                            <th>ID Murid</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Guru</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($students) > 0): ?>

                            <?php foreach ($students as $student): ?>

                                <tr
                                    data-id="<?= (int)$student["student_id"] ?>"
                                    data-code="<?= e($student["student_code"]) ?>"
                                    data-name="<?= e($student["student_name"]) ?>"
                                    data-class="<?= e($student["class_name"]) ?>"
                                    data-teacher="<?= e($student["teacher_name"] ?? "Belum ditetapkan") ?>"
                                >

                                    <td><?= e($student["student_code"]) ?></td>
                                    <td><?= e($student["student_name"]) ?></td>
                                    <td><?= e($student["class_name"]) ?></td>

                                    <td>
                                        <?= e($student["teacher_name"] ?? "Belum ditetapkan") ?>
                                    </td>

                                    <td>

                                        <button
                                            type="button"
                                            class="action-button view-button"
                                            onclick="viewStudent(this)"
                                        >
                                            Lihat
                                        </button>

                                        <?php if ($isTeacher): ?>

                                            <button
                                                type="button"
                                                class="action-button edit-button"
                                                onclick="editStudent(this)"
                                            >
                                                Edit
                                            </button>

                                            <button
                                                type="button"
                                                class="action-button delete-button"
                                                onclick="openDeletePopup(this)"
                                            >
                                                Padam
                                            </button>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" style="text-align:center;">
                                    Tiada rekod murid dijumpai.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- ADD STUDENT: TEACHER ONLY -->
        <?php if ($isTeacher): ?>

            <div class="card" id="addStudentCard">

                <h2>Tambah murid</h2>

                <form class="formgrid" method="POST" action="students.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION["csrf_token"]) ?>"
                    >

                    <input type="hidden" name="action" value="add">

                    <div class="field">

                        <label for="studentCode">ID murid</label>

                        <input
                            type="text"
                            id="studentCode"
                            name="student_code"
                            placeholder="Contoh: STU004"
                            required
                        >

                    </div>

                    <div class="field">

                        <label for="studentName">Nama penuh</label>

                        <input
                            type="text"
                            id="studentName"
                            name="student_name"
                            placeholder="Masukkan nama murid"
                            required
                        >

                    </div>

                    <div class="field">

                        <label for="studentClass">Kelas</label>

                        <input
                            type="text"
                            id="studentClass"
                            name="class_name"
                            placeholder="Contoh: 4 Bestari"
                            required
                        >

                    </div>

                    <div class="field">

                        <label>Guru</label>

                        <input
                            type="text"
                            value="<?= e($userName) ?>"
                            readonly
                        >

                    </div>

                    <div class="field full">

                        <button type="submit" class="btn">
                            Simpan
                        </button>

                    </div>

                </form>

            </div>

        <?php endif; ?>

    </main>

    <footer>
        <p>&copy; 2027 MeritCraft, SK Londah</p>
    </footer>

</div>

<!-- VIEW STUDENT POPUP -->
<div id="viewModal" class="custom-modal">

    <div class="custom-modal-box">

        <h2>Maklumat Murid</h2>

        <div class="details-list">
            <p><b>ID Murid:</b> <span id="viewID"></span></p>
            <p><b>Nama:</b> <span id="viewName"></span></p>
            <p><b>Kelas:</b> <span id="viewClass"></span></p>
            <p><b>Guru:</b> <span id="viewTeacher"></span></p>
        </div>

        <div class="popup-actions">

            <button
                type="button"
                class="btn"
                onclick="closeModal('viewModal')"
            >
                Tutup
            </button>

        </div>

    </div>

</div>

<?php if ($isTeacher): ?>

    <!-- EDIT STUDENT POPUP -->
    <div id="editModal" class="custom-modal">

        <div class="custom-modal-box">

            <h2>Edit Maklumat Murid</h2>

            <form method="POST" action="students.php" class="formgrid">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION["csrf_token"]) ?>"
                >

                <input type="hidden" name="action" value="edit">

                <input type="hidden" name="student_id" id="editStudentID">

                <div class="field">

                    <label for="editCode">ID Murid</label>

                    <input
                        type="text"
                        name="student_code"
                        id="editCode"
                        required
                    >

                </div>

                <div class="field">

                    <label for="editName">Nama Penuh</label>

                    <input
                        type="text"
                        name="student_name"
                        id="editName"
                        required
                    >

                </div>

                <div class="field">

                    <label for="editClass">Kelas</label>

                    <input
                        type="text"
                        name="class_name"
                        id="editClass"
                        required
                    >

                </div>

                <div class="popup-actions">

                    <button
                        type="button"
                        class="action-button cancel-button"
                        onclick="closeModal('editModal')"
                    >
                        Batal
                    </button>

                    <button type="submit" class="btn">
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- DELETE CONFIRMATION POPUP -->
    <div id="deleteModal" class="custom-modal">

        <div class="custom-modal-box">

            <div class="popup-icon danger">!</div>

            <h2>Padam Maklumat Murid?</h2>

            <p id="deleteMessage"></p>

            <form method="POST" action="students.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION["csrf_token"]) ?>"
                >

                <input type="hidden" name="action" value="delete">

                <input
                    type="hidden"
                    name="student_id"
                    id="deleteStudentID"
                >

                <div class="popup-actions">

                    <button
                        type="button"
                        class="action-button cancel-button"
                        onclick="closeModal('deleteModal')"
                    >
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="action-button delete-button"
                    >
                        Ya, Padam
                    </button>

                </div>

            </form>

        </div>

    </div>

<?php endif; ?>

<script>

// VIEW STUDENT
function viewStudent(button) {

    const row = button.closest("tr");

    document.getElementById("viewID").textContent = row.dataset.code;
    document.getElementById("viewName").textContent = row.dataset.name;
    document.getElementById("viewClass").textContent = row.dataset.class;
    document.getElementById("viewTeacher").textContent = row.dataset.teacher;

    document.getElementById("viewModal").style.display = "flex";
}

// EDIT STUDENT
function editStudent(button) {

    const row = button.closest("tr");

    document.getElementById("editStudentID").value = row.dataset.id;
    document.getElementById("editCode").value = row.dataset.code;
    document.getElementById("editName").value = row.dataset.name;
    document.getElementById("editClass").value = row.dataset.class;

    document.getElementById("editModal").style.display = "flex";
}

// DELETE STUDENT
function openDeletePopup(button) {

    const row = button.closest("tr");

    document.getElementById("deleteStudentID").value = row.dataset.id;

    document.getElementById("deleteMessage").textContent =
        "Adakah anda pasti mahu memadam maklumat " +
        row.dataset.name + "?";

    document.getElementById("deleteModal").style.display = "flex";
}

// CLOSE POPUP
function closeModal(modalID) {
    document.getElementById(modalID).style.display = "none";
}

// SEARCH STUDENTS
function searchStudents() {

    const searchValue = document.getElementById("searchInput")
        .value.toLowerCase();

    document.querySelectorAll("#studentTable tbody tr").forEach(row => {

        row.style.display =
            row.textContent.toLowerCase().includes(searchValue) ? "" : "none";

    });
}

// STATUS MESSAGES
const status = new URLSearchParams(window.location.search).get("status");

const statusMessages = {
    added: "Maklumat murid berjaya ditambah!",
    updated: "Maklumat murid berjaya dikemaskini!",
    deleted: "Maklumat murid berjaya dipadam!",
    has_merits: "Murid ini tidak boleh dipadam kerana sudah mempunyai rekod permohonan merit. Sejarah merit perlu dikekalkan.",
    duplicate_id: "ID murid ini telah digunakan. Sila semak semula.",
    duplicate_name: "Nama dan kelas murid ini telah wujud dalam sistem.",
    empty: "Sila lengkapkan semua maklumat murid.",
    error: "Tindakan tidak berjaya. Sila cuba lagi."
};

if (status && statusMessages[status]) {

    alert(statusMessages[status]);

    window.history.replaceState({}, document.title, "students.php");

}

// DISPLAY CURRENT DATE
const todayElement = document.getElementById("today");

if (todayElement) {

    todayElement.textContent = new Date().toLocaleDateString("ms-MY", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric"
    });

}

</script>

</body>
</html>
