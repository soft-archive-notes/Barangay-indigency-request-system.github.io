<?php
// Account helper functions. Safe to include without opening a database
// connection, so the password-policy helpers can be unit tested.

require_once __DIR__ . "/schema.php";

define("PASSWORD_MIN_LENGTH", 10);
define("PASSWORD_MAX_BYTES", 72);
define("PASSWORD_POLICY_HINT", "Use at least 10 characters and at most 72 bytes. A short passphrase is easiest to remember.");

function password_policy_error(string $password, string $username = ""): ?string {
    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        return "New password must be at least " . PASSWORD_MIN_LENGTH . " characters long.";
    }
    if (strlen($password) > PASSWORD_MAX_BYTES) {
        return "New password is too long (maximum " . PASSWORD_MAX_BYTES . " bytes).";
    }
    if (trim($password) === "") {
        return "New password cannot be only spaces.";
    }
    if ($username !== "" && strcasecmp(trim($password), trim($username)) === 0) {
        return "New password must not be the same as the username.";
    }
    if (preg_match('/^(.)\1+$/s', $password)) {
        return "New password is too repetitive. Choose a stronger password.";
    }
    $common = [
        "password12", "password123", "1234567890", "qwertyuiop",
        "barangay123", "admin12345", "letmein123", "iloveyou12",
        "qwerty12345", "password1234", "administrator",
    ];
    if (in_array(strtolower($password), $common, true)) {
        return "Choose a less common password.";
    }
    return null;
}

function valid_staff_username(string $username): bool {
    return (bool) preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username);
}

function count_active_admins(PDO $pdo, int $excludeStaffId = 0): int {
    $columns = db_table_columns($pdo, "staff");
    $sql = "SELECT COUNT(*) FROM staff WHERE role = 'admin'";
    $params = [];
    if (in_array("status", $columns, true)) {
        $sql .= " AND status = 'active'";
    }
    if ($excludeStaffId > 0) {
        $sql .= " AND id != ?";
        $params[] = $excludeStaffId;
    }
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log("Active admin count failed: " . $e->getMessage());
        return 0;
    }
}
