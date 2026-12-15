<?php
require __DIR__ . "/auth.php";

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
            $error = "Could not add the account. The username may be taken.";
        }
    }
}

page_top("Admin");

echo '<style>
  h2 {
    font-size: 0.96rem;
    font-weight: 800;
    color: var(--ink);
    margin: 22px 0 10px;
    padding-bottom: 6px;
    border-bottom: 1px solid var(--line-soft);
  }
  .account-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .account-name {
    font-weight: 700;
    font-size: 0.96rem;
  }
  .role-badge {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }
  .role-admin {
    background: rgba(198, 138, 18, 0.14);
    color: var(--gold);
    border: 1px solid rgba(198, 138, 18, 0.35);
  }
  .role-staff {
    background: var(--card);
    color: var(--accent);
    border: 1px solid var(--line);
  }
  .log-line {
    font-size: 0.92rem;
    line-height: 1.45;
  }
  .log-ref {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--accent);
  }
  .log-time {
    display: block;
    margin-top: 4px;
    font-size: 0.78rem;
    color: var(--muted);
  }
  .empty {
    text-align: center;
    color: var(--muted);
    font-size: 0.9rem;
    padding: 10px 0;
  }
</style>';

echo '<a class="link" href="dashboard.php">Back to requests</a>';

echo '<h2>Add staff account</h2>';
account_form("Add staff", $error);

echo '<h2>Accounts</h2>';
$accounts = $pdo->query("SELECT username, role FROM staff ORDER BY username")->fetchAll();
if (!$accounts) {
    echo '<p class="empty">No staff accounts found.</p>';
} else {
    foreach ($accounts as $s) {
        $role = $s["role"] ?? "staff";
        $roleClass = $role === "admin" ? "role-admin" : "role-staff";
        echo '<article class="account-row">
            <span class="account-name">' . h($s["username"]) . '</span>
            <span class="role-badge ' . $roleClass . '">' . h($role) . '</span>
        </article>';
    }
}

echo '<h2>Recent activity</h2>';
$logs = $pdo->query("SELECT * FROM logs ORDER BY id DESC LIMIT 50")->fetchAll();
if (!$logs) {
    echo '<p class="empty">No activity logged yet.</p>';
} else {
    foreach ($logs as $log) {
        $reqNum = trim((string) ($log["request_number"] ?? ""));
        echo '<article>
            <div class="log-line">
                <strong>' . h($log["username"]) . '</strong> ' . h($log["action"]) .
                ($reqNum !== "" ? ' <span class="log-ref">' . h($reqNum) . '</span>' : '') . '
            </div>
            <small class="log-time">' . h($log["created_at"]) . '</small>
        </article>';
    }
}

page_bottom();
