<?php
require __DIR__ . "/auth.php";

enforce_session_timeout();

if (!isset($_SESSION["staff_id"])) {
    header("Location: login.php");
    exit;
}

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
            error_log("Admin add staff failed: " . $e->getMessage());
            $error = "Could not add the account. The username may already be taken.";
        }
    }
}

page_top("Admin");

echo '<style>
  @media (min-width: 720px) {
    .admin-top { display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 16px; align-items: start; }
  }
  .account-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid var(--line-soft);
  }
  .account-row:last-child { border-bottom: 0; padding-bottom: 0; }
  .account-name { font-weight: 600; font-size: 0.94rem; overflow-wrap: anywhere; }
  .role-badge {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    white-space: nowrap;
    flex-shrink: 0;
  }
  .role-admin { background: rgba(198,138,18,0.14); color: var(--gold); border: 1px solid rgba(198,138,18,0.35); }
  .role-staff { background: var(--surface-soft); color: var(--accent); border: 1px solid var(--line); }
  .log-row {
    padding: 10px 0;
    border-bottom: 1px solid var(--line-soft);
  }
  .log-row:last-child { border-bottom: 0; padding-bottom: 0; }
  .log-line { font-size: 0.9rem; line-height: 1.45; overflow-wrap: anywhere; }
  .log-ref {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.84rem;
    font-weight: 700;
    color: var(--accent);
  }
  .log-time { display: block; margin-top: 3px; font-size: 0.76rem; color: var(--label); }
  .empty { text-align: center; color: var(--label); font-size: 0.9rem; padding: 10px 0; margin: 0; }
</style>';

echo '<div style="margin-bottom:14px;"><a class="nav-btn" href="dashboard.php">&larr; Back to requests</a></div>';

echo '<div class="admin-top">';
echo '<div><h2 class="group-title">Add Staff Account</h2>';
account_form("Add staff", $error);
echo '</div>';

echo '<section class="group-card"><h2 class="group-title">Accounts</h2>';
$accounts = $pdo->query("SELECT username, role FROM staff ORDER BY username")->fetchAll();
if (!$accounts) {
    echo '<p class="empty">No staff accounts found.</p>';
} else {
    foreach ($accounts as $s) {
        $role = $s["role"] ?? "staff";
        $roleClass = $role === "admin" ? "role-admin" : "role-staff";
        echo '<div class="account-row">
            <span class="account-name">' . h($s["username"]) . '</span>
            <span class="role-badge ' . $roleClass . '">' . h($role) . '</span>
        </div>';
    }
}
echo '</section>';
echo '</div>';

echo '<section class="group-card"><h2 class="group-title">Recent Activity</h2>';
$logs = $pdo->query("SELECT * FROM logs ORDER BY id DESC LIMIT 50")->fetchAll();
if (!$logs) {
    echo '<p class="empty">No activity logged yet.</p>';
} else {
    foreach ($logs as $log) {
        $reqNum = trim((string) ($log["request_number"] ?? ""));
        echo '<div class="log-row">
            <div class="log-line">
                <strong>' . h($log["username"]) . '</strong> ' . h($log["action"]) .
                ($reqNum !== "" ? ' <span class="log-ref">' . h($reqNum) . '</span>' : '') . '
            </div>
            <small class="log-time">' . h($log["created_at"]) . '</small>
        </div>';
    }
}
echo '</section>';

page_bottom();
