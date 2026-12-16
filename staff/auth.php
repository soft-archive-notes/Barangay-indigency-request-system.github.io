<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set("session.use_strict_mode", "1");
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => true,
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    session_start();
}

require_once __DIR__ . "/../config/database.php";

define("SESSION_IDLE_TIMEOUT", 1800);

function enforce_session_timeout(): void {
    if (!isset($_SESSION["staff_id"])) {
        return;
    }
    $now = time();
    $last = (int) ($_SESSION["last_activity"] ?? $now);
    if (($now - $last) >= SESSION_IDLE_TIMEOUT) {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                "",
                $now - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
        header("Location: login.php?timeout=1");
        exit;
    }
    $_SESSION["last_activity"] = $now;
}

function h(?string $s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES, "UTF-8");
}

function csrf_token(): string {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function check_token(): void {
    $posted = (string) ($_POST["token"] ?? "");
    $session = (string) ($_SESSION["csrf"] ?? "");
    if ($session === "" || !hash_equals($session, $posted)) {
        http_response_code(403);
        exit("Invalid session token. Reload the page and try again.");
    }
}

function make_log_table(PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            staff_id INT UNSIGNED NOT NULL,
            username VARCHAR(50) NOT NULL,
            action VARCHAR(100) NOT NULL,
            request_number VARCHAR(32) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function log_action(PDO $pdo, string $action, string $ref = ""): void {
    try {
        make_log_table($pdo);
        $stmt = $pdo->prepare(
            "INSERT INTO logs (staff_id, username, action, request_number) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            (int) ($_SESSION["staff_id"] ?? 0),
            (string) ($_SESSION["username"] ?? ""),
            $action,
            $ref
        ]);
    } catch (Throwable $e) {
        error_log("Activity log failed: " . $e->getMessage());
    }
}

function account_form(string $buttonLabel, string $error = ""): void {
    $token = h(csrf_token());
    echo '<section class="group-card">';
    if ($error !== "") {
        echo '<p class="error">' . h($error) . '</p>';
    }
    echo '<form method="post">
        <input type="hidden" name="token" value="' . $token . '">
        <div class="grid-2">
          <label>
            <span class="field-label">Username</span>
            <input name="username" required autocomplete="username">
          </label>
          <label>
            <span class="field-label">Password</span>
            <input type="password" id="pw" name="password" required autocomplete="current-password">
          </label>
        </div>
        <label class="check-row">
          <input type="checkbox" onclick="document.getElementById(\'pw\').type = this.checked ? \'text\' : \'password\'">
          <span>Show password</span>
        </label>
        <div class="actions-row">
          <button>' . h($buttonLabel) . '</button>
        </div>
    </form>
    </section>';
}

function page_top(string $title): void {
    echo '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>' . h($title) . ' — Barangay Staff</title>
  <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f3f5f8;
      --card: #ffffff;
      --surface-soft: #f8fafc;
      --ink: #1e293b;
      --muted: #94a3b8;
      --label: #64748b;
      --line: #cbd5e1;
      --line-soft: #e2e8f0;
      --accent: #143263;
      --accent-2: #1e427d;
      --gold: #c68a12;
      --on: #ffffff;
      --bad: #b91c1c;
      --bad-bg: #fef2f2;
      --bad-line: #fecaca;
      --shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 24px 16px 56px;
      background: var(--bg);
      color: var(--ink);
      font: 15px/1.5 "Public Sans", system-ui, -apple-system, sans-serif;
      overflow-x: hidden;
    }
    .wrap { max-width: 860px; margin: 0 auto; }
    .top-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 18px;
    }
    .brand-kicker {
      font-size: 0.72rem;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--gold);
    }
    h1 {
      margin: 2px 0 0;
      font-size: 1.45rem;
      font-weight: 700;
      color: var(--accent);
      letter-spacing: -0.02em;
    }
    .nav-actions { display: flex; gap: 10px; flex-wrap: wrap; }
    .nav-btn {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--accent);
      text-decoration: none;
      padding: 8px 14px;
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 8px;
      box-shadow: var(--shadow);
      white-space: nowrap;
    }
    .nav-btn:hover { border-color: var(--accent); background: var(--surface-soft); }
    .group-card {
      background: var(--card);
      border: 1px solid var(--line-soft);
      border-radius: 12px;
      padding: 20px 22px;
      box-shadow: var(--shadow);
      margin-bottom: 16px;
    }
    @media (max-width: 600px) {
      .group-card { padding: 16px; }
    }
    .group-title {
      margin: 0 0 14px;
      font-size: 1rem;
      font-weight: 700;
      color: var(--ink);
    }
    .grid-2 {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px 16px;
    }
    @media (max-width: 640px) {
      .grid-2 { grid-template-columns: 1fr; }
    }
    label { display: block; }
    .field-label {
      display: block;
      font-size: 0.82rem;
      font-weight: 500;
      color: var(--label);
      margin-bottom: 6px;
    }
    input, select {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid var(--line);
      border-radius: 8px;
      background: var(--card);
      color: var(--ink);
      font: 0.95rem/1.35 inherit;
    }
    input::placeholder { color: var(--muted); }
    input:focus, select:focus {
      outline: none;
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(20, 50, 99, 0.1);
    }
    .check-row {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-top: 12px;
      font-size: 0.86rem;
      color: var(--label);
      cursor: pointer;
    }
    .check-row input[type="checkbox"] {
      width: auto;
      margin: 0;
    }
    .actions-row {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 14px;
      flex-wrap: wrap;
    }
    button {
      padding: 10px 18px;
      border: 0;
      border-radius: 8px;
      background: var(--accent);
      color: var(--on);
      font: 600 0.92rem/1.2 inherit;
      cursor: pointer;
    }
    button:hover { background: var(--accent-2); }
    button:disabled { opacity: 0.55; cursor: not-allowed; }
    .error {
      margin: 0 0 14px;
      padding: 10px 12px;
      border-radius: 8px;
      background: var(--bad-bg);
      color: var(--bad);
      border: 1px solid var(--bad-line);
      font-size: 0.88rem;
    }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="top-bar">
      <div>
        <div class="brand-kicker">Barangay Service Portal</div>
        <h1>' . h($title) . '</h1>
      </div>
      <div class="nav-actions">
        <a class="nav-btn" href="../index.html">Public Form</a>
      </div>
    </div>';
}

function page_bottom(): void {
    echo '  </div>
</body>
</html>';
}


function get_office_status(PDO $pdo): array {
    $stmt = $pdo->query("SELECT status, note, updated_by, updated_at FROM office_status ORDER BY id DESC LIMIT 1");
    $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    return $row ?: ["status" => "open", "note" => "", "updated_by" => "", "updated_at" => ""];
}

function set_office_status(PDO $pdo, string $status, string $note, string $actor): void {
    $status = strtolower(trim($status));
    if (!preg_match('/^[a-z_]{1,20}$/', $status)) {
        $status = "open";
    }
    $note = mb_substr(trim($note), 0, 255);
    $id = $pdo->query("SELECT id FROM office_status ORDER BY id DESC LIMIT 1")->fetchColumn();
    if ($id) {
        $stmt = $pdo->prepare("UPDATE office_status SET status = ?, note = ?, updated_by = ? WHERE id = ?");
        $stmt->execute([$status, $note, $actor, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO office_status (status, note, updated_by) VALUES (?, ?, ?)");
        $stmt->execute([$status, $note, $actor]);
    }
}
