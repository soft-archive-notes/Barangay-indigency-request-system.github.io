<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/office.php";

try {
    $status = get_office_status($pdo);
    echo json_encode([
        "ok" => true,
        "status" => $status["status"] ?? "open",
        "note" => $status["note"] ?? "",
        "updated_at" => $status["updated_at"] ?? "",
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "Unable to verify live office status right now.",
    ], JSON_UNESCAPED_UNICODE);
}
