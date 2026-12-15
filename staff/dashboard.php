<?php
require __DIR__ . "/auth.php";

if (!isset($_SESSION["staff_id"])) {
    header("Location: login.php");
    exit;
}

$ref = strtoupper(trim((string) ($_POST["ref"] ?? $_GET["ref"] ?? "")));
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_token();
    $action = (string) ($_POST["action"] ?? "");

    if ($action === "logout") {
        $_SESSION = [];
        session_destroy();
        header("Location: login.php");
        exit;
    }

    $statuses = ["approve" => "approved", "reject" => "rejected"];

    if (isset($statuses[$action])) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE requests SET status = ? WHERE id = ? AND status = 'pending'"
            );
            $stmt->execute([$statuses[$action], (int) ($_POST["id"] ?? 0)]);
            if ($stmt->rowCount() > 0) {
                log_action($pdo, $statuses[$action], $ref);
            }
            header("Location: dashboard.php?ref=" . rawurlencode($ref));
            exit;
        } catch (PDOException $e) {
            $error = "Could not update: " . $e->getMessage();
        }
    }
}

if ($ref !== "") {
    $stmt = $pdo->prepare("SELECT * FROM requests WHERE request_number = ?");
    $stmt->execute([$ref]);
    $requests = $stmt->fetchAll();
} else {
    $requests = $pdo->query("SELECT * FROM requests ORDER BY id DESC LIMIT 50")->fetchAll();
}

$token = h(csrf_token());

page_top($ref === "" ? "Requests" : "Request");

echo '<style>
  .req-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
  @media (min-width: 720px) {
    .req-grid.multi { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }
  .req-card {
    background: var(--card);
    border: 1px solid var(--line-soft);
    border-radius: 12px;
    padding: 18px 20px;
    box-shadow: var(--shadow);
  }
  .req-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
  }
  .req-num {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--accent);
    white-space: nowrap;
  }
  .badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    white-space: nowrap;
    flex-shrink: 0;
  }
  .badge-pending { background: rgba(198,138,18,0.14); color: var(--gold); border: 1px solid rgba(198,138,18,0.35); }
  .badge-approved { background: rgba(22,163,74,0.14); color: #15803d; border: 1px solid rgba(22,163,74,0.35); }
  .badge-rejected { background: var(--bad-bg); color: var(--bad); border: 1px solid var(--bad-line); }
  .req-name { font-weight: 700; font-size: 1rem; margin-bottom: 3px; overflow-wrap: anywhere; }
  .req-meta { font-size: 0.86rem; color: var(--label); line-height: 1.45; overflow-wrap: anywhere; }
  .actions { display: flex; gap: 10px; margin-top: 14px; }
  .actions button { flex: 1; }
  .reject { background: var(--bad); color: #fff; }
  .reject:hover { background: #991b1b; }
  .btn-scan { background: var(--surface-soft); color: var(--accent); border: 1px solid var(--line); }
  .btn-scan:hover { background: var(--card); border-color: var(--accent); }
  .btn-outline {
    display: inline-block;
    margin-top: 12px;
    padding: 8px 14px;
    border-radius: 8px;
    border: 1px solid var(--line);
    color: var(--accent);
    text-decoration: none;
    font-size: 0.86rem;
    font-weight: 600;
  }
  .btn-outline:hover { border-color: var(--accent); background: var(--surface-soft); }
  .logout-bar {
    display: flex;
    justify-content: flex-end;
    margin-top: 20px;
  }
  .btn-logout {
    background: var(--card);
    color: var(--label);
    border: 1px solid var(--line);
  }
  .btn-logout:hover { border-color: var(--bad); color: var(--bad); background: var(--bad-bg); }
  .empty { text-align: center; color: var(--label); padding: 12px 0; margin: 0; }
  #reader { margin-top: 12px; border-radius: 10px; overflow: hidden; }
</style>';

if ($error !== "") {
    echo '<p class="error">' . h($error) . '</p>';
}

if ($ref === "") {
    if (($_SESSION["role"] ?? "") === "admin") {
        echo '<div style="margin-bottom:14px;"><a class="nav-btn" href="admin.php">Staff Accounts &amp; Activity</a></div>';
    }

    echo '<section class="group-card">
      <h2 class="group-title">Lookup Request</h2>
      <div class="grid-2">
        <div>
          <span class="field-label">Claim Stub QR Code</span>
          <button type="button" id="scan" class="btn-scan" style="width:100%;">Scan QR code</button>
          <div id="reader"></div>
        </div>
        <form method="get">
          <label>
            <span class="field-label">Or enter request number</span>
            <input name="ref" placeholder="IND-20261213-000001" required>
          </label>
          <div class="actions-row">
            <button>Find request</button>
          </div>
        </form>
      </div>
    </section>';
} else {
    echo '<div style="margin-bottom:14px;"><a class="nav-btn" href="dashboard.php">&larr; Back to all requests</a></div>';
}

echo '<section class="group-card">';
echo '<h2 class="group-title">' . ($ref === "" ? "Recent Requests" : "Matching Request") . '</h2>';

if (!$requests) {
    echo $ref === "" ? '<p class="empty">No requests yet.</p>' : '<p class="empty">No request has that number.</p>';
} else {
    $gridClass = ($ref === "" && count($requests) > 1) ? "req-grid multi" : "req-grid";
    echo '<div class="' . $gridClass . '">';
    foreach ($requests as $r) {
        $name = implode(" ", array_filter([$r["first_name"], $r["middle_name"], $r["last_name"]]));
        $status = strtolower((string) ($r["status"] ?? "pending"));
        $badgeClass = in_array($status, ["pending", "approved", "rejected"], true) ? "badge-" . $status : "badge-pending";
        $details = trim((string) ($r["details"] ?? ""));
        $purposeLine = trim((string) ($r["purpose"] ?? "")) . ($details !== "" ? " — " . $details : "");

        echo '<article class="req-card">
            <div class="req-head">
                <strong class="req-num">' . h($r["request_number"]) . '</strong>
                <span class="badge ' . $badgeClass . '">' . h($status) . '</span>
            </div>
            <div class="req-name">' . h($name) . '</div>
            <div class="req-meta">' . h($r["address"]) . '<br>Purpose: ' . h($purposeLine) . '</div>';

        if ($ref !== "" && $status === "pending") {
            echo '<form method="post" class="actions">
                <input type="hidden" name="token" value="' . $token . '">
                <input type="hidden" name="id" value="' . (int) $r["id"] . '">
                <input type="hidden" name="ref" value="' . h($ref) . '">
                <button name="action" value="approve" onclick="return confirm(\'Approve this request?\')">Approve</button>
                <button name="action" value="reject" class="reject" onclick="return confirm(\'Reject this request?\')">Reject</button>
            </form>';
        }

        if ($status === "approved") {
            echo '<a class="btn-outline" href="certificate.php?id=' . (int) $r["id"] . '">Print certificate</a>';
        }

        echo '</article>';
    }
    echo '</div>';
}
echo '</section>';

echo '<form method="post" class="logout-bar">
<input type="hidden" name="token" value="' . $token . '">
<button name="action" value="logout" class="btn-logout">Log out (' . h($_SESSION["username"]) . ')</button></form>';

if ($ref === "") {
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
  const button = document.getElementById("scan");

  button.onclick = () => {
    if (!window.Html5Qrcode) {
      alert("The scanner did not load. Check your internet.");
      return;
    }
    button.disabled = true;
    let done = false;

    new Html5Qrcode("reader").start(
      { facingMode: "environment" },
      { fps: 10, qrbox: 220 },
      text => {
        if (done) return;
        done = true;
        location.href = "dashboard.php?ref=" + encodeURIComponent(text.trim());
      }
    ).catch(() => {
      button.disabled = false;
      alert("Could not open the camera. Use https:// and allow camera access.");
    });
  };
</script>
<?php
}

page_bottom();
