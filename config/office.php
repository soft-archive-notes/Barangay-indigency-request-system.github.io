<?php
// Shared office availability helpers. Safe to include without starting a session.

function office_status_values(): array {
    return ["open", "limited", "closed"];
}

function normalize_office_status(string $status): string {
    $status = strtolower(trim($status));
    return in_array($status, office_status_values(), true) ? $status : "open";
}

function get_office_status(PDO $pdo): array {
    $stmt = $pdo->query("SELECT status, note, updated_by, updated_at FROM office_status ORDER BY id DESC LIMIT 1");
    $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    if (!$row) {
        return ["status" => "open", "note" => "", "updated_by" => "", "updated_at" => ""];
    }
    $row["status"] = normalize_office_status((string) ($row["status"] ?? "open"));
    $row["note"] = (string) ($row["note"] ?? "");
    $row["updated_by"] = (string) ($row["updated_by"] ?? "");
    $row["updated_at"] = (string) ($row["updated_at"] ?? "");
    return $row;
}

function set_office_status(PDO $pdo, string $status, string $note, string $actor): void {
    $status = normalize_office_status($status);
    $note = mb_substr(trim($note), 0, 255);
    $actor = mb_substr(trim($actor), 0, 50);
    $id = $pdo->query("SELECT id FROM office_status ORDER BY id DESC LIMIT 1")->fetchColumn();
    if ($id) {
        $stmt = $pdo->prepare("UPDATE office_status SET status = ?, note = ?, updated_by = ? WHERE id = ?");
        $stmt->execute([$status, $note, $actor, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO office_status (status, note, updated_by) VALUES (?, ?, ?)");
        $stmt->execute([$status, $note, $actor]);
    }
}
