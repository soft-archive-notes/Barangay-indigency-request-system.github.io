<?php
// Unit checks that do not need a database connection.
require __DIR__ . "/../config/ratelimit.php";
require __DIR__ . "/../config/office.php";

$failures = [];
function check(string $name, bool $ok): void {
    global $failures;
    if (!$ok) {
        $failures[] = $name;
        fwrite(STDERR, "FAIL: $name\n");
    } else {
        echo "ok: $name\n";
    }
}

// Rate limit key normalization.
check("rl_key is 40 hex characters", (bool) preg_match('/^[0-9a-f]{40}$/', rl_key("Example")));
check("rl_key is case-insensitive", rl_key("Example") === rl_key("example"));
check("rl_key trims nothing implicitly", rl_key(" example") !== rl_key("example"));

// IP selection: forwarded headers from untrusted clients are ignored.
$_SERVER["REMOTE_ADDR"] = "203.0.113.10";
$_SERVER["HTTP_CF_CONNECTING_IP"] = "198.51.100.20";
$_SERVER["HTTP_X_FORWARDED_FOR"] = "198.51.100.21, 10.0.0.1";
putenv("RL_TRUSTED_PROXIES");
check("untrusted client cannot spoof CF header", rl_ip() === "203.0.113.10");
check("untrusted client cannot spoof X-Forwarded-For", rl_ip() === "203.0.113.10");

// Cloudflare's own edge IP is allowed to supply CF-Connecting-IP.
$_SERVER["REMOTE_ADDR"] = "173.245.48.10";
check("Cloudflare edge uses CF-Connecting-IP", rl_ip() === "198.51.100.20");

// Explicitly configured trusted proxies may supply X-Forwarded-For.
$_SERVER["REMOTE_ADDR"] = "10.1.2.3";
unset($_SERVER["HTTP_CF_CONNECTING_IP"]);
putenv("RL_TRUSTED_PROXIES=10.0.0.0/8");
check("configured trusted proxy uses X-Forwarded-For", rl_ip() === "198.51.100.21");
putenv("RL_TRUSTED_PROXIES");

// CIDR helper checks.
check("IPv4 CIDR match", rl_ip_in_cidr("192.168.1.55", "192.168.1.0/24"));
check("IPv4 CIDR mismatch", !rl_ip_in_cidr("192.168.2.55", "192.168.1.0/24"));
check("IPv6 CIDR match", rl_ip_in_cidr("2606:4700:10::1", "2606:4700::/32"));
check("IPv6 CIDR mismatch", !rl_ip_in_cidr("2606:4701:10::1", "2606:4700::/32"));

// Office status whitelist.
check("office status open", normalize_office_status("OPEN") === "open");
check("office status limited", normalize_office_status(" limited ") === "limited");
check("office status closed", normalize_office_status("closed") === "closed");
check("office status rejects unknown values", normalize_office_status("maintenance") === "open");

if ($failures) {
    fwrite(STDERR, count($failures) . " check(s) failed.\n");
    exit(1);
}
echo "All unit checks passed.\n";
