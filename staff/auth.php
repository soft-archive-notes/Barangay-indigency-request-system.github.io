<?php
// Shared by all staff pages: session, database, helpers, page design

session_set_cookie_params([
    "httponly" => true,
    "samesite" => "Lax",
    "secure"   => !empty($_SERVER["HTTPS"])
]);
session_start();

require_once __DIR__ . "/../config/database.php";
$pdo->exec("SET time_zone = '+08:00'"); // Philippine time

// Creates the activity log table the first time it is needed
function make_log_table($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL,
        action VARCHAR(100) NOT NULL,
        request_number VARCHAR(50) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

// Records who did what
function log_action($pdo, $action, $request = "") {
    make_log_table($pdo);
    $stmt = $pdo->prepare("INSERT INTO logs (username, action, request_number) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION["username"], $action, $request]);
}

// Makes text safe to show on a page
function h($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

// Token that stops other websites from submitting our forms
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
<style>
  :root { --bg:#e9eef3; --card:#fff; --ink:#14233b; --line:#b9c4d4; --accent:#1f4fa3; --on:#fff; --bad:#b3261e; color-scheme:light; }
  @media (prefers-color-scheme: dark) {
    :root { --bg:#0f1624; --card:#18223a; --ink:#e8eefb; --line:#34425f; --accent:#8fb4ff; --on:#0f1624; --bad:#ffb4ab; color-scheme:dark; }
  }
  * { box-sizing:border-box; }
  body { margin:0; padding:20px 16px; background:var(--bg); color:var(--ink); font:16px/1.45 system-ui,sans-serif; }
  main { max-width:30rem; margin:0 auto; }
  h1 { font-size:1.5rem; margin:0 0 16px; }
  label { display:block; font-weight:600; margin-bottom:14px; }
  input, button { display:block; width:100%; margin-top:6px; padding:12px; font:inherit; border:1px solid var(--line); border-radius:6px; background:var(--card); color:var(--ink); }
  button { background:var(--accent); border-color:var(--accent); color:var(--on); font-weight:600; }
  .error { color:var(--bad); font-weight:600; }
  .show input { display:inline; width:auto; margin:0 8px 0 0; }
  article { background:var(--card); border:1px solid var(--line); border-radius:8px; padding:14px; margin-bottom:12px; overflow-wrap:anywhere; }
  .link { display:block; margin:8px 0 14px; padding:12px; border:1px solid var(--accent); border-radius:6px; color:var(--accent); font-weight:600; text-align:center; text-decoration:none; }
</style></head><body><main><h1>' . h($title) . '</h1>';
}

function page_bottom() {
    echo '</main></body></html>';
}

// Username and password form, used by setup.php and login.php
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
