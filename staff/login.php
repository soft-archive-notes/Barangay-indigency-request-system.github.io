<?php
require __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/ratelimit.php";

if (isset($_SESSION["staff_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_token();
    $rlUser = strtolower(trim((string) ($_POST["username"] ?? "")));
    $blocked = rl_too_many($pdo, "login_user", $rlUser, 5, 900)
        || rl_too_many($pdo, "login_ip", rl_ip(), 20, 900);
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM staff WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$blocked && $user && password_verify($password, $user["password_hash"])) {
        session_regenerate_id(true);
        rl_clear($pdo, "login_user", $rlUser);
        $_SESSION["staff_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];
            $_SESSION["last_activity"] = time();
        header("Location: dashboard.php");
        exit;
    }

    if ($blocked) {
        $error = "Too many attempts. Try again in 15 minutes.";
    } else {
        rl_hit($pdo, "login_user", $rlUser);
        rl_hit($pdo, "login_ip", rl_ip());
        $error = "Wrong username or password.";
    }
}

page_top("Staff Login");
echo '<h2 class="group-title">Sign In</h2>';
if (isset($_GET["timeout"]) && $_GET["timeout"] === "1" && $error === "") {
    $error = "Your session expired after 30 minutes of inactivity. Please log in again.";
}

account_form("Log in", $error);
page_bottom();
