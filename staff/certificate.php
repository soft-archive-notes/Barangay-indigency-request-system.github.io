<?php
require __DIR__ . "/auth.php";

if (!isset($_SESSION["staff_id"])) {
    header("Location: login.php");
    exit;
}

$id = (int) ($_GET["id"] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM requests WHERE id = ?");
$stmt->execute([$id]);
$req = $stmt->fetch();

if (!$req) {
    http_response_code(404);
    exit("Request not found.");
}

if (($req["status"] ?? "") !== "approved") {
    http_response_code(403);
    exit("Only approved requests have a printable certificate.");
}

$fullName = trim(implode(" ", array_filter([
    $req["first_name"] ?? "",
    $req["middle_name"] ?? "",
    $req["last_name"] ?? ""
])));
$refNo = (string) ($req["request_number"] ?? "");
$address = (string) ($req["address"] ?? "");
$purpose = (string) ($req["purpose"] ?? "");
$details = trim((string) ($req["details"] ?? ""));
$purposeText = $purpose . ($details !== "" ? " — " . $details : "");
$issuedDate = date("F j, Y");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Certificate of Indigency — <?= h($refNo) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #e8eef6;
      --paper: #ffffff;
      --surface-soft: #f8fafc;
      --ink: #10213a;
      --muted: #52627a;
      --line: #cbd5e1;
      --line-soft: #e2e8f0;
      --navy: #143263;
      --navy-mid: #1d4687;
      --gold: #c68a12;
      --gold-soft: #fdf8ec;
      --on: #ffffff;
      --shadow: 0 2px 6px rgba(16, 33, 58, 0.05), 0 14px 32px rgba(16, 33, 58, 0.09);
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      padding: 20px 14px 40px;
      background: var(--bg);
      color: var(--ink);
      font: 15px/1.6 "Public Sans", system-ui, -apple-system, sans-serif;
    }

    .toolbar {
      max-width: 46rem;
      margin: 0 auto 14px;
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      justify-content: space-between;
      align-items: center;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 10px 16px;
      border-radius: 10px;
      font: 700 0.9rem/1.2 "Public Sans", sans-serif;
      text-decoration: none;
      cursor: pointer;
    }

    .btn-back {
      background: var(--paper);
      color: var(--navy);
      border: 1.5px solid var(--navy);
    }

    .btn-back:hover {
      background: var(--navy);
      color: var(--on);
    }

    .btn-print {
      background: linear-gradient(180deg, var(--navy-mid), var(--navy));
      color: var(--on);
      border: 1.5px solid var(--gold);
      box-shadow: 0 4px 12px rgba(20, 50, 99, 0.2);
    }

    .btn-print:hover {
      filter: brightness(1.06);
    }

    .cert {
      max-width: 46rem;
      margin: 0 auto;
      background: var(--paper);
      border: 1px solid var(--line);
      border-top: 5px solid var(--navy);
      border-bottom: 5px solid var(--gold);
      border-radius: 16px;
      padding: 28px 24px;
      box-shadow: var(--shadow);
    }

    .cert-header {
      display: flex;
      align-items: center;
      gap: 14px;
      padding-bottom: 18px;
      border-bottom: 1.5px solid var(--line-soft);
    }

    .seal {
      flex: 0 0 auto;
      width: 52px;
      height: 52px;
      border-radius: 50%;
      background: radial-gradient(circle at 30% 30%, #fffdf7, var(--gold-soft));
      border: 2px solid var(--gold);
      display: grid;
      place-items: center;
      color: var(--navy);
    }

    .kicker {
      display: block;
      font-size: 0.72rem;
      font-weight: 800;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: var(--gold);
    }

    .office {
      display: block;
      font-size: 1rem;
      font-weight: 800;
      color: var(--navy);
    }

    .suboffice {
      display: block;
      font-size: 0.82rem;
      color: var(--muted);
    }

    .title-wrap {
      text-align: center;
      margin: 22px 0 18px;
    }

    .cert-title {
      display: inline-block;
      margin: 0;
      padding: 8px 20px;
      border-radius: 999px;
      background: var(--gold-soft);
      border: 1.5px solid var(--gold);
      color: var(--navy);
      font-size: 1.15rem;
      font-weight: 800;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .ref-line {
      margin-top: 8px;
      font-size: 0.84rem;
      color: var(--muted);
    }

    .ref-code {
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      font-weight: 700;
      color: var(--navy);
    }

    .body-copy p {
      margin: 0 0 14px;
      text-align: justify;
    }

    .applicant-box {
      margin: 18px 0;
      padding: 14px 16px;
      border-radius: 12px;
      background: var(--surface-soft);
      border: 1px solid var(--line-soft);
      border-left: 4px solid var(--navy);
    }

    .applicant-name {
      font-size: 1.12rem;
      font-weight: 800;
      color: var(--navy);
      text-transform: uppercase;
      letter-spacing: 0.02em;
    }

    .applicant-meta {
      margin-top: 4px;
      font-size: 0.9rem;
      color: var(--muted);
    }

    .cert-footer {
      margin-top: 28px;
      padding-top: 18px;
      border-top: 1px solid var(--line-soft);
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: flex-end;
      gap: 24px;
    }

    .issued-meta {
      font-size: 0.85rem;
      color: var(--muted);
    }

    .signatory {
      min-width: 14rem;
      text-align: center;
    }

    .sig-line {
      border-top: 1.5px solid var(--ink);
      padding-top: 6px;
      font-size: 0.88rem;
      font-weight: 700;
      color: var(--ink);
    }

    .sig-role {
      font-size: 0.78rem;
      color: var(--muted);
    }

    @media print {
      body {
        background: #ffffff;
        padding: 0;
      }
      .toolbar {
        display: none !important;
      }
      .cert {
        max-width: none;
        border: 1px solid #cbd5e1;
        border-top: 4px solid #143263;
        border-bottom: 4px solid #c68a12;
        box-shadow: none;
        border-radius: 8px;
        padding: 24px;
      }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <a class="btn btn-back" href="dashboard.php?ref=<?= rawurlencode($refNo) ?>">&larr; Back to Request</a>
    <button type="button" class="btn btn-print" onclick="window.print()">Print Certificate</button>
  </div>

  <article class="cert" aria-label="Certificate of Indigency">
    <header class="cert-header">
      <div class="seal" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 2L4 6v6c0 5.25 3.4 9.74 8 11 4.6-1.26 8-5.75 8-11V6l-8-4z"/>
          <circle cx="12" cy="11" r="2.5"/>
          <path d="M8.5 16.5c1-1.3 2.2-2 3.5-2s2.5.7 3.5 2"/>
        </svg>
      </div>
      <div>
        <span class="kicker">Official Barangay Record</span>
        <span class="office">Office of the Barangay Captain</span>
        <span class="suboffice">Barangay Indigency Request &amp; Verification System</span>
      </div>
    </header>

    <div class="title-wrap">
      <h1 class="cert-title">Certificate of Indigency</h1>
      <div class="ref-line">Reference No.: <span class="ref-code"><?= h($refNo) ?></span></div>
    </div>

    <div class="body-copy">
      <p>To Whom It May Concern:</p>

      <div class="applicant-box">
        <div class="applicant-name"><?= h($fullName) ?></div>
        <div class="applicant-meta"><strong>Address:</strong> <?= h($address) ?></div>
        <div class="applicant-meta"><strong>Purpose:</strong> <?= h($purposeText) ?></div>
      </div>

      <p>
        This certifies that the individual named above is a bona fide resident of the address stated and belongs to an indigent family in this barangay based on verified record submission.
      </p>

      <p>
        This certification is issued upon request for <strong><?= h($purposeText) ?></strong> and for whatever lawful purpose it may serve.
      </p>
    </div>

    <footer class="cert-footer">
      <div class="issued-meta">
        <div><strong>Date Issued:</strong> <?= h($issuedDate) ?></div>
        <div><strong>Processed By:</strong> <?= h($_SESSION["username"] ?? "Authorized Staff") ?></div>
      </div>

      <div class="signatory">
        <div class="sig-line">Punong Barangay / Authorized Signatory</div>
        <div class="sig-role">Barangay Council</div>
      </div>
    </footer>
  </article>
</body>
</html>
