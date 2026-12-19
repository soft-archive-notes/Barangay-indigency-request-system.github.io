<?php
// Simple rate limiting kept in the database. If the database fails, it lets people through.

function rl_client_ip_from_header(string $name): string {
    $value = (string) ($_SERVER[$name] ?? "");
    foreach (explode(",", $value) as $part) {
        $ip = trim($part);
        if ($ip !== "" && filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return "";
}

function rl_ip_in_cidr(string $ip, string $cidr): bool {
    $parts = explode("/", trim($cidr), 2);
    $subnet = $parts[0] ?? "";
    $bits = $parts[1] ?? null;
    $ipBin = @inet_pton($ip);
    $netBin = @inet_pton($subnet);
    if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) {
        return false;
    }
    $max = strlen($ipBin) * 8;
    if ($bits === null) {
        return $ipBin === $netBin;
    }
    if (!ctype_digit($bits) || (int) $bits > $max) {
        return false;
    }
    $bits = (int) $bits;
    $bytes = intdiv($bits, 8);
    $rem = $bits % 8;
    if ($bytes > 0 && substr($ipBin, 0, $bytes) !== substr($netBin, 0, $bytes)) {
        return false;
    }
    if ($rem === 0) {
        return true;
    }
    $mask = (0xFF << (8 - $rem)) & 0xFF;
    return (ord($ipBin[$bytes]) & $mask) === (ord($netBin[$bytes]) & $mask);
}

function rl_is_cloudflare_ip(string $ip): bool {
    // https://www.cloudflare.com/ips-v4 and https://www.cloudflare.com/ips-v6
    $ranges = [
        "173.245.48.0/20", "103.21.244.0/22", "103.22.200.0/22", "103.31.4.0/22",
        "141.101.64.0/18", "108.162.192.0/18", "190.93.240.0/20", "188.114.96.0/20",
        "197.234.240.0/22", "198.41.128.0/17", "162.158.0.0/15", "104.16.0.0/13",
        "104.24.0.0/14", "172.64.0.0/13", "131.0.72.0/22",
        "2400:cb00::/32", "2606:4700::/32", "2803:f800::/32", "2405:b500::/32",
        "2405:8100::/32", "2a06:98c0::/29", "2c0f:f248::/32",
    ];
    foreach ($ranges as $cidr) {
        if (rl_ip_in_cidr($ip, $cidr)) {
            return true;
        }
    }
    return false;
}

function rl_ip(): string {
    $remote = trim((string) ($_SERVER["REMOTE_ADDR"] ?? ""));
    if (!filter_var($remote, FILTER_VALIDATE_IP)) {
        return "unknown";
    }

    // Only trust forwarded headers from a proxy you explicitly configure
    // with RL_TRUSTED_PROXIES, or from Cloudflare's published IP ranges.
    $trusted = trim((string) getenv("RL_TRUSTED_PROXIES"));
    if ($trusted !== "") {
        foreach (explode(",", $trusted) as $cidr) {
            $cidr = trim($cidr);
            if ($cidr !== "" && rl_ip_in_cidr($remote, $cidr)) {
                $cf = rl_client_ip_from_header("HTTP_CF_CONNECTING_IP");
                if ($cf !== "") {
                    return $cf;
                }
                $forwarded = rl_client_ip_from_header("HTTP_X_FORWARDED_FOR");
                if ($forwarded !== "") {
                    return $forwarded;
                }
                break;
            }
        }
    }

    if (rl_is_cloudflare_ip($remote)) {
        $cf = rl_client_ip_from_header("HTTP_CF_CONNECTING_IP");
        if ($cf !== "") {
            return $cf;
        }
    }

    return $remote;
}

function rl_key(string $key): string {
    return substr(hash("sha256", strtolower($key)), 0, 40);
}

function rl_table(PDO $pdo): void {
    static $ready = false;
    if ($ready) {
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limits (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        bucket VARCHAR(30) NOT NULL,
        hit_key VARCHAR(40) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX lookup (bucket, hit_key, created_at)
    )");
    $ready = true;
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
