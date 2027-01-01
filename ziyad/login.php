
<?php

session_start();

require_once "config/db_connect.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit();
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$selectedRole = $_POST["role"] ?? "";

if ($email === "" || $password === "") {
    header("Location: login.html?error=empty");
    exit();
}

// Find account using email
$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, password_hash, role
     FROM users
     WHERE email = ?
     LIMIT 1"
);

$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 1) {

    $user = $result->fetch_assoc();

    // Verify password and selected role
    if (
        password_verify($password, $user["password_hash"]) &&
        $selectedRole === $user["role"]
    ) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["full_name"] = $user["full_name"];
        $_SESSION["email"] = $user["email"];
        $_SESSION["role"] = $user["role"];

        $stmt->close();
        $conn->close();

        if ($user["role"] === "admin") {
            header("Location: admin-dashboard.php");
            exit();
        }

        if ($user["role"] === "teacher") {
            header("Location: teacher-dashboard.php");
            exit();
        }
    }
}

$stmt->close();
$conn->close();

header("Location: login.html?error=invalid");
exit();

?>
