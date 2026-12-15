<?php
require __DIR__ . "/auth.php";

// Only logged-in staff can see this page
if (!isset($_SESSION["staff_id"])) {
    header("Location: login.php");
    exit;
}

// The request number that was scanned or typed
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
            // Only a pending request can be changed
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

echo "<style>
  .actions { display:flex; gap:8px; margin-top:8px; }
  .reject { background:var(--bad); border-color:var(--bad); }
  .link { display:block; margin:8px 0 14px; padding:12px; border:1px solid var(--accent); border-radius:6px; color:var(--accent); font-weight:600; text-align:center; text-decoration:none; }
  #reader { margin:10px 0; }
</style>";

if ($error !== "") {
    echo '<p class="error">' . h($error) . '</p>';
}

if ($ref === "" && ($_SESSION["role"] ?? "") === "admin") {
    echo '<a class="link" href="admin.php">Staff accounts and activity</a>';
}

if ($ref === "") {
    echo '<button type="button" id="scan">Scan QR code</button>
    <div id="reader"></div>
    <form method="get">
        <label>Or type the request number <input name="ref" placeholder="IND-20261213-000001" required></label>
        <button>Find request</button>
    </form><br>';
} else {
    echo '<a class="link" href="dashboard.php">Back to all requests</a>';
}

if (!$requests) {
    echo $ref === "" ? "<p>No requests yet.</p>" : "<p>No request has that number.</p>";
}

foreach ($requests as $r) {
    $name = implode(" ", array_filter([$r["first_name"], $r["middle_name"], $r["last_name"]]));
    $status = $r["status"] ?? "";

    echo "<article>
        <strong>" . h($r["request_number"]) . "</strong><br>
        " . h($name) . "<br>
        " . h($r["address"]) . "<br>
        Purpose: " . h($r["purpose"]) . " " . h($r["details"]) . "<br>
        Status: " . h($status);

    // Approve and Reject appear only after scanning or searching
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

    echo "</article>";
}

echo '<form method="post">
<input type="hidden" name="token" value="' . $token . '">
<button name="action" value="logout">Log out (' . h($_SESSION["username"]) . ')</button></form>';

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
