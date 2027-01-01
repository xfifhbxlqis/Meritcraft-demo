<?php
session_start();

require_once "config/db_connect.php";

// Admin only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.html");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$adminName = $_SESSION["full_name"] ?? "Pentadbir Sekolah";

// Get teacher summary
$summaryResult = $conn->query(
    "SELECT
        COUNT(DISTINCT u.user_id) AS total_teachers,
        COUNT(ms.submission_id) AS total_submissions,
        COALESCE(SUM(ms.status = 'approved'), 0) AS approved,
        COALESCE(SUM(ms.status = 'pending'), 0) AS pending
     FROM users u
     LEFT JOIN merit_submissions ms
        ON u.user_id = ms.teacher_id
     WHERE u.role = 'teacher'"
);

$summary = $summaryResult->fetch_assoc();

// Get teacher list and submission statistics
$result = $conn->query(
    "SELECT
        u.user_id,
        u.full_name,
        u.email,

        COUNT(ms.submission_id) AS total,
        COALESCE(SUM(ms.status = 'approved'), 0) AS approved,
        COALESCE(SUM(ms.status = 'pending'), 0) AS pending,
        COALESCE(SUM(ms.status = 'rejected'), 0) AS rejected

     FROM users u

     LEFT JOIN merit_submissions ms
        ON u.user_id = ms.teacher_id

     WHERE u.role = 'teacher'

     GROUP BY u.user_id, u.full_name, u.email

     ORDER BY u.full_name"
);

$teachers = [];

while ($row = $result->fetch_assoc()) {
    $teachers[] = $row;
}

?>

<!doctype html>
<html lang="ms">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pengurusan Guru | MeritCraft</title>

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

                <h1>Pengurusan dan Pemantauan Guru</h1>

                <p class="muted">
                    Lihat maklumat guru dan pantau aktiviti penghantaran
                    permohonan merit.
                </p>

            </div>
        </div>

        <!-- Summary -->

        <section class="card">

            <h3>Ringkasan Guru</h3>

            <div class="grid stats">

                <div class="card stat">

                    Jumlah Guru

                    <strong>
                        <?= (int)$summary["total_teachers"] ?>
                    </strong>

                    <small>Akaun guru berdaftar</small>

                </div>

                <div class="card stat">

                    Jumlah Permohonan

                    <strong>
                        <?= (int)$summary["total_submissions"] ?>
                    </strong>

                    <small>Semua permohonan</small>

                </div>

                <div class="card stat">

                    Permohonan Diluluskan

                    <strong>
                        <?= (int)$summary["approved"] ?>
                    </strong>

                    <small>Permohonan lulus</small>

                </div>

                <div class="card stat">

                    Menunggu Semakan

                    <strong>
                        <?= (int)$summary["pending"] ?>
                    </strong>

                    <small>Belum disemak</small>

                </div>

            </div>

        </section>

        <!-- teacher list -->

        <section class="card">

            <h3>Senarai Guru</h3>

            <div class="tools">

                <input
                    type="text"
                    id="searchUser"
                    placeholder="Cari nama atau email guru..."
                    oninput="searchUsers()"
                >

            </div>

            <div class="tablewrap">

                <table id="usersTable">

                    <thead>

                        <tr>
                            <th>No.</th>
                            <th>ID Guru</th>
                            <th>Nama Guru</th>
                            <th>Jumlah Permohonan</th>
                            <th>Diluluskan</th>
                            <th>Menunggu</th>
                            <th>Ditolak</th>
                            <th>Tindakan</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($teachers) > 0): ?>

                            <?php $number = 1; ?>

                            <?php foreach ($teachers as $teacher): ?>

                                <tr>

                                    <td><?= $number++ ?></td>

                                    <td>
                                        G<?= str_pad(
                                            (string)$teacher["user_id"],
                                            3,
                                            "0",
                                            STR_PAD_LEFT
                                        ) ?>
                                    </td>

                                    <td><?= e($teacher["full_name"]) ?></td>

                                    <td><?= (int)$teacher["total"] ?></td>

                                    <td><?= (int)$teacher["approved"] ?></td>

                                    <td><?= (int)$teacher["pending"] ?></td>

                                    <td><?= (int)$teacher["rejected"] ?></td>

                                    <td>

                                        <button
                                            type="button"
                                            class="btn small"
                                            onclick="viewTeacher(this)"
                                        >
                                            Lihat Butiran
                                        </button>

                                        <div
                                            class="teacher-data"
                                            hidden
                                            data-name="<?= e($teacher["full_name"]) ?>"
                                            data-id="G<?= str_pad((string)$teacher["user_id"], 3, "0", STR_PAD_LEFT) ?>"
                                            data-email="<?= e($teacher["email"]) ?>"
                                            data-total="<?= (int)$teacher["total"] ?>"
                                            data-approved="<?= (int)$teacher["approved"] ?>"
                                            data-pending="<?= (int)$teacher["pending"] ?>"
                                            data-rejected="<?= (int)$teacher["rejected"] ?>"
                                        ></div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" style="text-align:center">
                                    Tiada akaun guru dijumpai.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- Teacher details -->

        <section
            class="card"
            id="teacherDetails"
            style="display:none;"
        >

            <h3>Butiran Permohonan Guru</h3>

            <div class="notice">

                <p>
                    <strong>Nama Guru:</strong>
                    <span id="detailName"></span>
                </p>

                <p>
                    <strong>ID Guru:</strong>
                    <span id="detailId"></span>
                </p>

                <p>
                    <strong>Email:</strong>
                    <span id="detailEmail"></span>
                </p>

                <p>
                    <strong>Jumlah Permohonan:</strong>
                    <span id="detailTotal"></span>
                </p>

                <p>
                    <strong>Permohonan Diluluskan:</strong>
                    <span id="detailApproved"></span>
                </p>

                <p>
                    <strong>Menunggu Semakan:</strong>
                    <span id="detailPending"></span>
                </p>

                <p>
                    <strong>Permohonan Ditolak:</strong>
                    <span id="detailRejected"></span>
                </p>

            </div>

            <button
                type="button"
                class="btn"
                onclick="closeDetails()"
            >
                Tutup Butiran
            </button>

        </section>

        <br>

        <div class="notice">

            <strong>Makluman:</strong>

            Halaman ini membolehkan Pentadbir Sekolah melihat
            maklumat guru serta memantau jumlah dan status
            permohonan merit yang dihantar oleh setiap guru.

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

// Search teachers
function searchUsers() {

    const input = document
        .getElementById("searchUser")
        .value.toLowerCase();

    document.querySelectorAll(
        "#usersTable tbody tr"
    ).forEach(row => {

        row.style.display =
            row.innerText.toLowerCase().includes(input)
                ? ""
                : "none";

    });
}

// View teacher details
function viewTeacher(button) {

    const data = button.nextElementSibling;

    document.getElementById("detailName").textContent =
        data.dataset.name;

    document.getElementById("detailId").textContent =
        data.dataset.id;

    document.getElementById("detailEmail").textContent =
        data.dataset.email;

    document.getElementById("detailTotal").textContent =
        data.dataset.total;

    document.getElementById("detailApproved").textContent =
        data.dataset.approved;

    document.getElementById("detailPending").textContent =
        data.dataset.pending;

    document.getElementById("detailRejected").textContent =
        data.dataset.rejected;

    const details = document.getElementById("teacherDetails");

    details.style.display = "block";

    details.scrollIntoView({
        behavior: "smooth"
    });

}

// Close teacher details
function closeDetails() {

    document.getElementById("teacherDetails").style.display =
        "none";

}

</script>

</body>
</html>
