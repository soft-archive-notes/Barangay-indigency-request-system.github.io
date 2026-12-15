<?php
session_set_cookie_params([
    "httponly" => true,
    "samesite" => "Lax",
    "secure"   => !empty($_SERVER["HTTPS"])
]);
session_start();

require_once __DIR__ . "/../config/database.php";
$pdo->exec("SET time_zone = '+08:00'");

function make_log_table($pdo) {$pdo->exec("CREATE TABLE IF NOT EXISTS logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL,
        action VARCHAR(100) NOT NULL,
        request_number VARCHAR(50) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

function log_action($pdo, $action,$request = "") {
    make_log_table($pdo);
    $stmt =$pdo->prepare("INSERT INTO logs (username, action, request_number) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION["username"], $action,$request]);
}

function h($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

function csrf_token() {
    if (empty($_SESSION["token"])) {
        $_SESSION["token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["token"];
}

function check_token() {
    if (!hash_equals(csrf_token(), (string) ($_POST["token"] ?? ""))) {
        http_response_code(400);
        exit("Session expired. Go back and reload the page.");
    }
}

function page_top($title) {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>' . h($title) . '</title>
<link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #e8eef6; --card: #ffffff; --surface-soft: #f8fafc; --ink: #10213a;
    --muted: #52627a; --line: #cbd5e1; --line-soft: #e2e8f0; --accent: #143263;
    --accent-mid: #1d4687; --gold: #c68a12; --gold-light: #e5b449; --on: #ffffff;
    --bad: #b91c1c; --bad-bg: #fef2f2; --bad-line: #fecaca;
    --shadow: 0 2px 6px rgba(16, 33, 58, 0.05), 0 12px 28px rgba(16, 33, 58, 0.08);
    color-scheme: light;
  }
  @media (prefers-color-scheme: dark) {
    :root {
      --bg: #0a111e; --card: #131e33; --surface-soft: #1a2740; --ink: #eef3fc;
      --muted: #98abc7; --line: #2d3e5e; --line-soft: #22314d; --accent: #6ea0ff;
      --accent-mid: #4e83eb; --gold: #f5b942; --gold-light: #fcd378; --on: #0a111e;
      --bad: #fca5a5; --bad-bg: rgba(185, 28, 28, 0.2); --bad-line: rgba(252, 165, 165, 0.35);
      --shadow: 0 2px 8px rgba(0, 0, 0, 0.3), 0 14px 30px rgba(0, 0, 0, 0.35);
      color-scheme: dark;
    }
  }
  * { box-sizing: border-box; }
  body { margin: 0; padding: 18px 14px 36px; background: var(--bg); color: var(--ink); font: 15px/1.5 "Public Sans", system-ui, -apple-system, sans-serif; }
  main { max-width: 32rem; margin: 0 auto; }
  .topbar { display: flex; align-items: center; gap: 12px; padding: 12px 16px; margin-bottom: 12px; background: var(--card); border: 1px solid var(--line-soft); border-top: 3px solid var(--gold); border-radius: 14px; box-shadow: var(--shadow); }
  .seal { flex: 0 0 auto; width: 40px; height: 40px; border-radius: 50%; background: radial-gradient(circle at 30% 30%, #fffdf7, #f4ead2); border: 2px solid var(--gold); display: grid; place-items: center; color: var(--accent); }
  .topbar-kicker { display: block; font-size: 0.66rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--gold); }
  .topbar-title { display: block; font-size: 0.94rem; font-weight: 800; line-height: 1.2; }
  .panel { background: var(--card); border: 1px solid var(--line-soft); border-radius: 16px; padding: 20px 18px; box-shadow: var(--shadow); }
  h1 { display: inline-block; margin: 0 0 18px; padding: 7px 16px; border-radius: 10px; background: linear-gradient(180deg, var(--accent-mid), var(--accent)); color: var(--on); font-size: 1.15rem; font-weight: 800; letter-spacing: -0.01em; box-shadow: 0 4px 12px rgba(20, 50, 99, 0.2); }
  label { display: block; font-size: 0.84rem; font-weight: 700; color: var(--ink); margin-bottom: 14px; }
  input, select, button { display: block; width: 100%; margin-top: 6px; padding: 11px 13px; font: inherit; border: 1px solid var(--line); border-radius: 10px; background: var(--surface-soft); color: var(--ink); }
  input:focus, select:focus { outline: none; border-color: var(--accent); background: var(--card); box-shadow: 0 0 0 3px rgba(20, 50, 99, 0.14); }
  button { margin-top: 16px; background: linear-gradient(180deg, var(--accent-mid), var(--accent)); border: 1.5px solid var(--gold-light); color: var(--on); font-weight: 700; cursor: pointer; box-shadow: 0 4px 12px rgba(20, 50, 99, 0.2); }
  button:hover { filter: brightness(1.06); }
  .error { padding: 10px 12px; border-radius: 10px; border: 1px solid var(--bad-line); background: var(--bad-bg); color: var(--bad); font-size: 0.88rem; font-weight: 600; }
  .show { display: flex; align-items: center; gap: 8px; font-weight: 500; color: var(--muted); cursor: pointer; }
  .show input { display: inline; width: auto; margin: 0; }
  article { background: var(--surface-soft); border: 1px solid var(--line-soft); border-left: 3px solid var(--accent); border-radius: 12px; padding: 14px; margin-bottom: 12px; overflow-wrap: anywhere; }
  .link { display: block; margin: 8px 0 14px; padding: 11px 14px; border: 1.5px solid var(--accent); border-radius: 10px; background: var(--surface-soft); color: var(--accent); font-weight: 700; text-align: center; text-decoration: none; }
  .link:hover { background: var(--accent); color: var(--on); }
</style></head><body><main>
  <header class="topbar" aria-label="Staff portal header">
    <div class="seal" aria-hidden="true">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L4 6v6c0 5.25 3.4 9.74 8 11 4.6-1.26 8-5.75 8-11V6l-8-4z"/><circle cx="12" cy="11" r="2.5"/><path d="M8.5 16.5c1-1.3 2.2-2 3.5-2s2.5.7 3.5 2"/></svg>
    </div>
    <div>
      <span class="topbar-kicker">Barangay Service Portal</span>
      <span class="topbar-title">Staff Administration Console</span>
    </div>
  </header>
  <section class="panel"><h1>' . h($title) . '</h1>';
}

function page_bottom() {
    echo '</section></main></body></html>';
}

function account_form($button, $error) {
    if ($error !== "") {
        echo '<p class="error">' . h($error) . '</p>';
    }
    echo '<form method="post">
<input type="hidden" name="token" value="' . h(csrf_token()) . '">
<label>Username <input name="username" maxlength="50" required></label>
<label>Password <input type="password" name="password" autocapitalize="none" spellcheck="false" required></label>
<label class="show"><input type="checkbox" onclick="this.form.password.type = this.checked ? \'text\' : \'password\'"> Show password</label>
<button>' . h($button) . '</button></form>';
}
