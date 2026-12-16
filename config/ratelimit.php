<?php
// Simple rate limiting kept in the database. If the database fails, it lets people through.

function rl_ip(): string {
    foreach (["HTTP_CF_CONNECTING_IP", "HTTP_X_FORWARDED_FOR", "REMOTE_ADDR"] as $name) {
        $value = trim(explode(",", (string) ($_SERVER[$name] ?? ""))[0]);
        if ($value !== "" && filter_var($value, FILTER_VALIDATE_IP)) {
            return $value;
        }
    }
    return "unknown";
}

function rl_key(string $key): string {
    return substr(hash("sha256", strtolower($key)), 0, 40);
}

function rl_table(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limits (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        bucket VARCHAR(30) NOT NULL,
        hit_key VARCHAR(40) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX lookup (bucket, hit_key, created_at)
    )");
}

function rl_too_many(PDO $pdo, string $bucket, string $key, int $max, int $seconds): bool {
    try {
        rl_table($pdo);
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND hit_key = ?
             AND created_at > (NOW() - INTERVAL " . (int) $seconds . " SECOND)"
        );
        $stmt->execute([$bucket, rl_key($key)]);
        return (int) $stmt->fetchColumn() >= $max;
    } catch (Throwable $e) {
        error_log("Rate limit check failed: " . $e->getMessage());
        return false;
    }
}

function rl_hit(PDO $pdo, string $bucket, string $key): void {
    try {
        rl_table($pdo);
        $pdo->prepare("INSERT INTO rate_limits (bucket, hit_key) VALUES (?, ?)")
            ->execute([$bucket, rl_key($key)]);
        if (random_int(1, 50) === 1) {
            $pdo->exec("DELETE FROM rate_limits WHERE created_at < (NOW() - INTERVAL 1 DAY)");
        }
    } catch (Throwable $e) {
        error_log("Rate limit write failed: " . $e->getMessage());
    }
}

function rl_clear(PDO $pdo, string $bucket, string $key): void {
    try {
        $pdo->prepare("DELETE FROM rate_limits WHERE bucket = ? AND hit_key = ?")
            ->execute([$bucket, rl_key($key)]);
    } catch (Throwable $e) {
        error_log("Rate limit clear failed: " . $e->getMessage());
    }
}
