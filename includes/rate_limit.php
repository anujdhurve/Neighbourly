<?php
// ── includes/rate_limit.php ───────────────────────────
// Simple session-based rate limiter
// Usage: rateLimit('login', 5, 300) — max 5 attempts per 5 minutes

function rateLimit(string $key, int $maxAttempts, int $windowSeconds): void {
    $sessionKey = 'rl_' . $key;
    $now        = time();

    if (!isset($_SESSION[$sessionKey])) {
        $_SESSION[$sessionKey] = ['count' => 0, 'window_start' => $now];
    }

    $rl = &$_SESSION[$sessionKey];

    // Reset window if expired
    if ($now - $rl['window_start'] > $windowSeconds) {
        $rl = ['count' => 0, 'window_start' => $now];
    }

    $rl['count']++;

    if ($rl['count'] > $maxAttempts) {
        $retryAfter = $rl['window_start'] + $windowSeconds - $now;
        header('Content-Type: application/json');
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => "Too many attempts. Please wait {$retryAfter} seconds before trying again.",
            'retry_after' => $retryAfter,
        ]);
        exit();
    }
}

// Clear rate limit after success (e.g. successful login)
function rateLimitClear(string $key): void {
    unset($_SESSION['rl_' . $key]);
}
