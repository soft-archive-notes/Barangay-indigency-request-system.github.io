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
  .actions { display:flex; gap:10px; margin-top:12px; }
  .actions button { margin-top:0; }
  .reject { background:var(--bad); border-color:var(--bad); color:#fff; }
  .btn-scan { background:var(--surface-soft); color:var(--accent); border:1.5px solid var(--accent); box-shadow:none; margin-top:0; }
  .btn-scan:hover { background:var(--accent); color:var(--on); filter:none; }
  .btn-logout { background:transparent; color:var(--muted); border:1px solid var(--line); box-shadow:none; margin-top:20px; }
  .btn-logout:hover { border-color:var(--bad); color:var(--bad); background:var(--bad-bg); filter:none; }
  .divider { border:0; border-top:1px solid var(--line-soft); margin:16px 0; }
  .req-head { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px; }
  .req-num { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:0.95rem; color:var(--accent); }
  .badge { display:inline-block; padding:2px 9px; border-radius:999px; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; }
  .badge-pending { background:rgba(198,138,18,0.14); color:var(--gold); border:1px solid rgba(198,138,18,0.35); }
  .badge-approved { background:rgba(22,163,74,0.14); color:#15803d; border:1px solid rgba(22,163,74,0.35); }
  .badge-rejected { background:var(--bad-bg); color:var(--bad); border:1px solid var(--bad-line); }
  .req-name { font-weight:700; font-size:1rem; margin-bottom:2px; }
  .req-meta { font-size:0.86rem; color:var(--muted); line-height:1.45; }
  .empty { text-align:center; color:var(--muted); padding:16px 0; }
  #reader { margin:10px 0; border-radius:12px; overflow:hidden; }
</style>';

if ($error !== "") {
    echo '<p class="error">' . h($error) . '</p>';
}

if ($ref === "" && ($_SESSION["role"] ?? "") === "admin") {
    echo '<a class="link" href="admin.php">Staff accounts and activity</a>';
}

if ($ref === "") {
    echo '<button type="button" id="scan" class="btn-scan">Scan QR code</button>
    <div id="reader"></div>
    <form method="get">
        <label>Or type the request number <input name="ref" placeholder="IND-20261213-000001" required></label>
        <button>Find request</button>
    </form>
    <hr class="divider">';
} else {
    echo '<a class="link" href="dashboard.php">Back to all requests</a>';
}

if (!$requests) {
    echo $ref === "" ? '<p class="empty">No requests yet.</p>' : '<p class="empty">No request has that number.</p>';
}

foreach ($requests as $r) {
    $name = implode(" ", array_filter([$r["first_name"], $r["middle_name"], $r["last_name"]]));
    $status = $r["status"] ?? "";
    $badgeClass = in_array($status, ["pending", "approved", "rejected"], true) ? "badge-" . $status : "badge-pending";
    $purposeLine = trim($r["purpose"] . ($r["details"] !== "" ? " — " . $r["details"] : ""));

    echo '<article>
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
        echo '<a class="link" href="certificate.php?id=' . (int) $r["id"] . '">Print certificate</a>';
    }

    echo '</article>';
}

echo '<form method="post">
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
        location.href = "dashboard.php?ref=" + encodeURIComponent(text);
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
