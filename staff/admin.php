<?php
require __DIR__ . "/auth.php";

if (!isset($_SESSION["staff_id"])) {
    header("Location: login.php");
    exit;
}

// Role check: only admins can open this page
if (($_SESSION["role"] ?? "") !== "admin") {
    http_response_code(403);
    exit("Admins only.");
}

make_log_table($pdo);
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_token();
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || strlen($username) > 50 || strlen($password) < 8) {
        $error = "Enter a username and a password of at least 8 characters.";
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO staff (username, password_hash, role) VALUES (?, ?, 'staff')"
            );
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
            log_action($pdo, "added staff " . $username);
            header("Location: admin.php");
            exit;
        } catch (PDOException $e) {
            $error = "Could not add the account. The username may be taken.";
        }
    }
}

page_top("Admin");
echo '<a class="link" href="dashboard.php">Back to requests</a>';

echo "<h2>Add staff account</h2>";
account_form("Add staff", $error);

echo "<h2>Accounts</h2>";
foreach ($pdo->query("SELECT username, role FROM staff ORDER BY username") as $s) {
    echo "<article>" . h($s["username"]) . " (" . h($s["role"]) . ")</article>";
}

echo "<h2>Recent activity</h2>";
foreach ($pdo->query("SELECT * FROM logs ORDER BY id DESC LIMIT 50") as $log) {
    echo "<article><strong>" . h($log["username"]) . "</strong> " . h($log["action"]) . " "
        . h($log["request_number"]) . "<br><small>" . h($log["created_at"]) . "</small></article>";
}

page_bottom();
