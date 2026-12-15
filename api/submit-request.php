<?php

header("Content-Type: application/json; charset=UTF-8");

// Use Philippine time for the request number
date_default_timezone_set("Asia/Manila");

require_once __DIR__ . "/../config/database.php";

// Accept POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "error" => "Method not allowed"
    ]);
    exit;
}

// Receive form information
$first = trim($_POST["first"] ?? "");
$middle = trim($_POST["middle"] ?? "");
$last = trim($_POST["last"] ?? "");
$address = trim($_POST["address"] ?? "");
$purpose = trim($_POST["purpose"] ?? "");
$details = trim($_POST["details"] ?? "");

// Allowed purposes
$allowedPurposes = [
    "Medical assistance",
    "Burial assistance",
    "School / scholarship",
    "Legal assistance",
    "Other"
];

// Validate required fields
if (
    $first === "" ||
    $last === "" ||
    $address === "" ||
    !in_array($purpose, $allowedPurposes, true)
) {
    http_response_code(422);
    echo json_encode([
        "error" => "Please provide valid information."
    ]);
    exit;
}

// Check field lengths
if (
    strlen($first) > 100 ||
    strlen($middle) > 100 ||
    strlen($last) > 100 ||
    strlen($address) > 255 ||
    strlen($details) > 255
) {
    http_response_code(422);
    echo json_encode([
        "error" => "One or more fields are too long."
    ]);
    exit;
}

try {

    // Use Philippine time for the saved date too
    $pdo->exec("SET time_zone = '+08:00'");

    $pdo->beginTransaction();

    // Save the application
    $sql = "INSERT INTO requests
        (first_name, middle_name, last_name,
         address, purpose, details)
        VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $first,
        $middle,
        $last,
        $address,
        $purpose,
        $details
    ]);

    // Generate database-based reference number
    $id = $pdo->lastInsertId();

    $chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
$checkStmt = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE request_number = ? AND id != ?");
do {
    $randCode = "";
    for ($i = 0; $i < 6; $i++) {
        $randCode .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $reference = "IND-" . date("Ymd") . "-" . $randCode;
    $checkStmt->execute([$reference, $id]);
} while ((int)$checkStmt->fetchColumn() > 0);

    // Update the request
    $update = $pdo->prepare(
        "UPDATE requests
         SET request_number = ?
         WHERE id = ?"
    );

    $update->execute([$reference, $id]);

    $pdo->commit();

    // Return successful response
    echo json_encode([
        "success" => true,
        "request_number" => $reference,
        "message" => "Request submitted successfully."
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "error" => "Unable to submit request. Please try again."
    ]);
}
