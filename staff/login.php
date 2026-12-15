<?php
require __DIR__ . "/auth.php";

if (isset($_SESSION["staff_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_token();
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE username = ?");
    $stmt->execute([trim($_POST["username"] ?? "")]);
    $staff = $stmt->fetch();

    if ($staff && password_verify($_POST["password"] ?? "", $staff["password_hash"])) {
        session_regenerate_id(true);
        $_SESSION["staff_id"] = $staff["id"];
        $_SESSION["username"] = $staff["username"];
        $_SESSION["role"] = $staff["role"];
        header("Location: dashboard.php");
        exit;
    }

    sleep(1); // slows down password guessing
    $error = "Wrong username or password.";
}

page_top("Staff login");
account_form("Log in", $error);
page_bottom();
