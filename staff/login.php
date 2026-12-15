<?php
require __DIR__ . "/auth.php";

if (isset($_SESSION["staff_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_token();
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM staff WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password_hash"])) {
        session_regenerate_id(true);
        $_SESSION["staff_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];
            $_SESSION["last_activity"] = time();
        header("Location: dashboard.php");
        exit;
    }

    $error = "Wrong username or password.";
}

page_top("Staff Login");
echo '<h2 class="group-title">Sign In</h2>';
if (isset($_GET["timeout"]) && $_GET["timeout"] === "1" && $error === "") {
    $error = "Your session expired after 30 minutes of inactivity. Please log in again.";
}

account_form("Log in", $error);
page_bottom();
