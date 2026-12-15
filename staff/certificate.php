<?php
require __DIR__ . "/auth.php";

if (!isset($_SESSION["staff_id"])) {
    header("Location: login.php");
    exit;
}

date_default_timezone_set("Asia/Manila");

$stmt = $pdo->prepare("SELECT * FROM requests WHERE id = ? AND status = 'approved'");
$stmt->execute([(int) ($_GET["id"] ?? 0)]);
$r = $stmt->fetch();

if (!$r) {
    http_response_code(404);
    exit("Only approved requests can be printed.");
}

log_action($pdo, "opened certificate", $r["request_number"]);

// Sample names only. Add the real ones if the barangay approves the system
$captain   = "HON. JUAN DELA CRUZ";
$members   = ["SAMPLE MEMBER 1", "SAMPLE MEMBER 2", "SAMPLE MEMBER 3",
              "SAMPLE MEMBER 4", "SAMPLE MEMBER 5", "SAMPLE MEMBER 6",
              "SAMPLE MEMBER 7"];
$sk        = "HON. SAMPLE SK CHAIRMAN";
$secretary = "SAMPLE SECRETARY";
$treasurer = "SAMPLE TREASURER";

$name = mb_strtoupper(implode(" ", array_filter(
    [$r["first_name"], $r["middle_name"], $r["last_name"]]
)), "UTF-8");
$address = $r["address"];
$purpose = ($r["purpose"] === "Other" && $r["details"] !== "") ? $r["details"] : $r["purpose"];

// Shows a logo if the image file is in this folder, or an empty circle if not
function logo($file, $label) {
    if (file_exists(__DIR__ . "/" . $file)) {
        return '<img class="logo" src="' . $file . '" alt="' . $label . '">';
    }
    return '<div class="logo empty">' . $label . '</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=850">
<title>Certificate <?= h($r["request_number"]) ?></title>
<style>
  @page { size: 8.5in 13in; margin: 0; }
  * { box-sizing: border-box; }
  body { margin: 0; background: #888; color: #000; font-family: "Times New Roman", serif;
         -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .page { position: relative; overflow: hidden; width: 8.5in; height: 12.9in; margin: 0 auto; padding: .45in; background: #fff; }
  header { display: flex; align-items: center; justify-content: space-between; text-align: center;
           border-bottom: 5px double #5f8a3c; padding-bottom: 10px; }
  header h2 { margin: 2px 0; font-size: 18px; }
  .logo { width: 1.15in; height: 1.15in; object-fit: contain; }
  .empty { border: 1px dashed #999; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #777; }
  .motto { font: bold 22px Arial, sans-serif; }
  .body { display: flex; }
  aside { width: 2.05in; flex: none; border-right: 5px double #5f8a3c; padding: 8px 8px 0 0; font-size: 12px; min-height: 9.6in; }
  aside p { margin: 0 0 9px; }
  section { flex: 1; padding: 12px 0 0 .22in; font-size: 16px; line-height: 1.6; }
  h1 { text-align: center; font-size: 27px; margin: 0 0 6px; }
  .for { border: 1px solid #000; border-radius: 8px; padding: 4px 10px; text-align: center; font-weight: bold; text-transform: uppercase; }
  .text { text-indent: .5in; text-align: justify; }
  .blank { display: inline-block; text-indent: 0; min-width: 1in; padding: 0 8px; border-bottom: 1px solid #000; text-align: center; font-weight: bold; }
  .sign { width: 3.2in; border-top: 1px solid #000; margin-top: .55in; line-height: 1.3; }
  .captain { margin: .6in 0 0 auto; width: 3.1in; text-align: center; line-height: 1.3; }
  .sample { position: absolute; top: 45%; left: 0; width: 100%; text-align: center; transform: rotate(-35deg);
            font: bold 64px Arial, sans-serif; color: rgba(200,0,0,.18); pointer-events: none; }
  .print { display: block; width: 8.5in; margin: 0 auto; padding: 22px; font-size: 28px; }
  @media print { body { background: #fff; } .print { display: none; } }
</style>
</head>
<body>
<button class="print" onclick="window.print()">Print</button>
<div class="page">
  <!-- Keep this mark while the system is only a school demo -->
  <div class="sample">SAMPLE - NOT VALID</div>

  <header>
    <div><?= logo("seal.png", "Barangay seal") ?><div class="motto">ASENSO ESTEFANIA!</div></div>
    <div>
      <div>Republic of the Philippines</div>
      <h2>TANGGAPAN NG SANGGUNIANG BARANGAY</h2>
      <b>Barangay Estefania, Bacolod City 6100, Philippines<br>034 - 433 - 5108; 034 - 707 - 0817</b>
    </div>
    <?= logo("bagong.png", "Bagong Pilipinas") ?>
  </header>

  <div class="body">
    <aside>
      <p><u>Punong Barangay</u></p>
      <p><b><?= h($captain) ?></b></p>
      <p><u>Members, Sangguniang Barangay</u></p>
      <?php foreach ($members as $m): ?><p><b>HON. <?= h($m) ?></b></p><?php endforeach; ?>
      <p><b><?= h($sk) ?></b><br>SK Chairman</p>
      <p><b><?= h($secretary) ?></b><br>Barangay Secretary</p>
      <p><b><?= h($treasurer) ?></b><br>Barangay Treasurer</p>
    </aside>

    <section>
      <h1>CERTIFICATE OF INDIGENCY</h1>
      <div class="for">*For &nbsp; <?= h($purpose) ?></div>
      <p><b><i>TO WHOM IT MAY CONCERN:</i></b></p>
      <p class="text">This is to certify that <span class="blank"><?= h($name) ?></span>,
        of legal age, male/female, Filipino Citizen is a bona fide resident of
        <span class="blank"><?= h($address) ?></span>, Barangay Estefania, Bacolod City.</p>
      <p class="text">This is to further certify that the above-named person per confirmation of the
        undersigned Purok/HOA President is an indigent.</p>
      <p class="text">This certification is being issued upon the request of the above-named person for
        <span class="blank"><?= h($purpose) ?></span> and for whatever legal purpose this may serve him/her best.</p>
      <p class="text">Issued this <span class="blank"><?= date("jS") ?></span> day of
        <span class="blank"><?= date("F") ?></span>, <?= date("Y") ?> at Barangay Estefania, Bacolod City, Philippines.</p>
      <p>I am attesting to the fact that I have<br>personally confirmed the indigency<br>status of the above named resident<br>
        of <span class="blank"><?= h($address) ?></span><br>this Barangay.</p>
      <div class="sign">Purok President / HOA President / Monitoring<br><small>Name &amp; Signature</small></div>
      <p>Date: ______________________</p>
      <div class="captain"><b><u><?= h($captain) ?></u></b><br>Punong Barangay</div>
    </section>
  </div>
</div>
</body>
</html>
