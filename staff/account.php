<?php
require __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/ratelimit.php";
require_once __DIR__ . "/../config/accounts.php";

enforce_session_timeout($pdo);

if (!isset($_SESSION["staff_id"])) {
    header("Location: login.php");
    exit;
}

$staffId = (int) $_SESSION["staff_id"];
$me = auth_load_account($pdo, $staffId);
if (!$me) {
    auth_destroy_session();
    header("Location: login.php?revoked=1");
    exit;
}

$error = "";
$mustChange = !empty($me["must_change_password"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_token();
    $action = (string) ($_POST["action"] ?? "");

    if ($action === "logout") {
        log_action($pdo, "logout");
        auth_destroy_session();
        header("Location: login.php");
        exit;
    }

    $current = (string) ($_POST["current_password"] ?? "");
    $new = (string) ($_POST["new_password"] ?? "");
    $confirm = (string) ($_POST["confirm_password"] ?? "");
    $rlUserKey = "staff-" . $staffId;

    if (rl_too_many($pdo, "pwchange_user", $rlUserKey, 5, 900)
        || rl_too_many($pdo, "pwchange_ip", rl_ip(), 10, 900)) {
        $error = "Too many password attempts. Please wait 15 minutes and try again.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT password_hash FROM staff WHERE id = ?");
            $stmt->execute([$staffId]);
            $currentHash = (string) $stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log("Password change lookup failed: " . $e->getMessage());
            $currentHash = "";
        }

        if ($current === "" || $new === "" || $confirm === "") {
            $error = "Please fill in your current password, new password, and confirmation.";
        } elseif (!password_verify($current, $currentHash)) {
            $error = "Your current password is incorrect.";
        } elseif ($new !== $confirm) {
            $error = "The new password and confirmation do not match.";
        } elseif (hash_equals($current, $new)) {
            $error = "The new password must be different from your current password.";
        } else {
            $policyError = password_policy_error($new, $me["username"]);
            if ($policyError !== null) {
                $error = $policyError;
            }
        }

        if ($error !== "") {
            rl_hit($pdo, "pwchange_user", $rlUserKey);
            rl_hit($pdo, "pwchange_ip", rl_ip());
        } else {
            try {
                $columns = db_table_columns($pdo, "staff");
                $sets = ["password_hash = ?"];
                $params = [password_hash($new, PASSWORD_DEFAULT)];
                if (in_array("must_change_password", $columns, true)) {
                    $sets[] = "must_change_password = 0";
                }
                if (in_array("session_version", $columns, true)) {
                    $sets[] = "session_version = session_version + 1";
                }
                if (in_array("password_changed_at", $columns, true)) {
                    $sets[] = "password_changed_at = NOW()";
                }
                $params[] = $staffId;
                $pdo->prepare("UPDATE staff SET " . implode(", ", $sets) . " WHERE id = ?")
                    ->execute($params);

                $updated = auth_load_account($pdo, $staffId);
                if ($updated && $updated["session_version"] !== null) {
                    $_SESSION["session_version"] = $updated["session_version"];
                }
                session_regenerate_id(true);
                unset($_SESSION["csrf"]);
                $_SESSION["last_activity"] = time();
                rl_clear($pdo, "pwchange_user", $rlUserKey);
                log_action($pdo, "changed own password");
                header("Location: account.php?updated=1");
                exit;
            } catch (Throwable $e) {
                error_log("Password change failed: " . $e->getMessage());
                $error = "Could not update your password right now. Please try again.";
            }
        }
    }
}

page_top("My Account");
?>
<style>
  .account-note {
    margin: 0 0 14px;
    padding: 10px 12px;
    border-radius: 8px;
    background: #fff6e0;
    color: #8a5300;
    border: 1px solid #f2d18b;
    font-size: 0.88rem;
  }
  .account-ok {
    margin: 0 0 14px;
    padding: 10px 12px;
    border-radius: 8px;
    background: #e7f6ec;
    color: #156936;
    border: 1px solid #b7e0c4;
    font-size: 0.88rem;
  }
  .hint-text { display: block; margin-top: 5px; font-size: 0.78rem; color: var(--label); }
  .top-links { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 14px; }
</style>

<div class="top-links">
  <?php if (!$mustChange): ?><a class="nav-btn" href="dashboard.php">&larr; Back to requests</a><?php endif; ?>
  <span class="nav-btn" style="pointer-events:none; background:var(--surface-soft);">Signed in as <?= h($me["username"]) ?></span>
</div>

<section class="group-card">
  <h2 class="group-title">Change Password</h2>
  <?php if ($mustChange): ?>
    <p class="account-note">Your administrator asked you to choose a new password before you continue using the staff pages.</p>
  <?php elseif (isset($_GET["updated"]) && $_GET["updated"] === "1" && $error === ""): ?>
    <p class="account-ok">Your password has been changed. Other sessions for this account were signed out.</p>
  <?php endif; ?>
  <?php if ($error !== ""): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

  <form method="post">
    <input type="hidden" name="token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="change_password">
    <div class="grid-2">
      <label>
        <span class="field-label">Current password</span>
        <input type="password" name="current_password" required autocomplete="current-password">
      </label>
      <span></span>
      <label>
        <span class="field-label">New password</span>
        <input type="password" name="new_password" required autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>">
        <span class="hint-text"><?= h(PASSWORD_POLICY_HINT) ?></span>
      </label>
      <label>
        <span class="field-label">Confirm new password</span>
        <input type="password" name="confirm_password" required autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>">
      </label>
    </div>
    <div class="actions-row">
      <button type="submit">Update password</button>
    </div>
  </form>
</section>

<section class="group-card">
  <h2 class="group-title">Session</h2>
  <form method="post">
    <input type="hidden" name="token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="logout">
    <button type="submit" class="nav-btn" style="cursor:pointer;">Log out</button>
  </form>
</section>
<?php
page_bottom();
