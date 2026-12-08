<?php
/**
 * Email & Password Token Helpers
 * Supports real SMTP delivery via environment variables with a safe local outbox fallback.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/functions.php';

/**
 * Resolve full external base URL for email links.
 */
function get_app_origin_url(): string
{
    $envUrl = getenv('EMS_APP_URL');
    if ($envUrl !== false && trim($envUrl) !== '') {
        return rtrim(trim($envUrl), '/');
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8085';

    return $scheme . '://' . $host . BASE_URL;
}

/**
 * Create a cryptographically secure single-use expiring token in password_tokens.
 * Invalidates prior unused tokens of the same type for this user.
 */
function create_password_token(PDO $pdo, int $userId, string $tokenType, int $ttlMinutes = 60): string
{
    $invalidate = $pdo->prepare(
        'UPDATE password_tokens SET used_at = NOW() WHERE user_id = ? AND token_type = ? AND used_at IS NULL'
    );
    $invalidate->execute([$userId, $tokenType]);

    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = date('Y-m-d H:i:s', time() + ($ttlMinutes * 60));

    $ins = $pdo->prepare(
        'INSERT INTO password_tokens (user_id, token_hash, token_type, expires_at) VALUES (?, ?, ?, ?)'
    );
    $ins->execute([$userId, $tokenHash, $tokenType, $expiresAt]);

    return $rawToken;
}

/**
 * Send an email using SMTP (when EMS_SMTP_HOST is set) or log cleanly to local storage outbox.
 */
function send_system_email(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody): array
{
    $smtpHost = trim((string) (getenv('EMS_SMTP_HOST') ?: ''));
    $smtpPort = (int) (getenv('EMS_SMTP_PORT') ?: 587);
    $smtpSecure = strtolower(trim((string) (getenv('EMS_SMTP_SECURE') ?: 'tls'))); // tls | ssl | none
    $smtpUser = trim((string) (getenv('EMS_SMTP_USER') ?: ''));
    $smtpPass = (string) (getenv('EMS_SMTP_PASS') !== false ? getenv('EMS_SMTP_PASS') : '');
    $fromEmail = trim((string) (getenv('EMS_MAIL_FROM') ?: 'noreply@workpulse.local'));
    $fromName = trim((string) (getenv('EMS_MAIL_FROM_NAME') ?: APP_SHORT_NAME));

    if ($smtpHost !== '') {
        $smtpResult = smtp_send_mail(
            $smtpHost,
            $smtpPort,
            $smtpSecure,
            $smtpUser,
            $smtpPass,
            $fromEmail,
            $fromName,
            $toEmail,
            $toName,
            $subject,
            $htmlBody,
            $textBody
        );

        if ($smtpResult['sent']) {
            return ['sent' => true, 'driver' => 'smtp', 'error' => null];
        }

        // Log failure for diagnostics and fall back to outbox log
        log_local_mail_outbox($toEmail, $toName, $subject, $textBody, 'SMTP Error: ' . $smtpResult['error']);
        return ['sent' => false, 'driver' => 'smtp_failed', 'error' => $smtpResult['error']];
    }

    log_local_mail_outbox($toEmail, $toName, $subject, $textBody, 'Local preview (EMS_SMTP_HOST not configured)');
    return ['sent' => true, 'driver' => 'local_outbox', 'error' => null];
}

/**
 * Record outgoing email preview in storage/mail_outbox.log for local development/testing.
 */
function log_local_mail_outbox(string $toEmail, string $toName, string $subject, string $textBody, string $note): void
{
    $dir = APP_ROOT . '/storage';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $entry = sprintf(
        "[%s] (%s)\nTo: %s <%s>\nSubject: %s\n%s\n%s\n\n",
        date('Y-m-d H:i:s'),
        $note,
        $toName,
        $toEmail,
        $subject,
        $textBody,
        str_repeat('-', 72)
    );
    @file_put_contents($dir . '/mail_outbox.log', $entry, FILE_APPEND | LOCK_EX);
}

/**
 * Lightweight pure-PHP SMTP socket mailer supporting STARTTLS / SSL / AUTH LOGIN.
 */
function smtp_send_mail(
    string $host,
    int $port,
    string $secure,
    string $user,
    string $pass,
    string $fromEmail,
    string $fromName,
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $textBody
): array {
    $transport = ($secure === 'ssl') ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($transport, $errno, $errstr, 15);

    if (!$socket) {
        return ['sent' => false, 'error' => "Connection failed: {$errstr} ({$errno})"];
    }

    stream_set_timeout($socket, 15);

    $readResp = function () use ($socket): array {
        $data = '';
        while (($line = fgets($socket, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($data, 0, 3);
        return [$code, trim($data)];
    };

    $sendCmd = function (string $cmd, array $expectedCodes) use ($socket, $readResp): ?string {
        fwrite($socket, $cmd . "\r\n");
        [$code, $resp] = $readResp();
        if (!in_array($code, $expectedCodes, true)) {
            return $resp ?: "Unexpected SMTP code {$code}";
        }
        return null;
    };

    [$code, $banner] = $readResp();
    if ($code !== 220) {
        fclose($socket);
        return ['sent' => false, 'error' => "SMTP greeting failed: {$banner}"];
    }

    $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
    if ($err = $sendCmd("EHLO {$ehloHost}", [250])) {
        fclose($socket);
        return ['sent' => false, 'error' => $err];
    }

    if ($secure === 'tls') {
        if ($err = $sendCmd('STARTTLS', [220])) {
            fclose($socket);
            return ['sent' => false, 'error' => $err];
        }
        if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            return ['sent' => false, 'error' => 'Failed to enable STARTTLS encryption.'];
        }
        if ($err = $sendCmd("EHLO {$ehloHost}", [250])) {
            fclose($socket);
            return ['sent' => false, 'error' => $err];
        }
    }

    if ($user !== '') {
        if ($err = $sendCmd('AUTH LOGIN', [334])) {
            fclose($socket);
            return ['sent' => false, 'error' => $err];
        }
        if ($err = $sendCmd(base64_encode($user), [334])) {
            fclose($socket);
            return ['sent' => false, 'error' => $err];
        }
        if ($err = $sendCmd(base64_encode($pass), [235])) {
            fclose($socket);
            return ['sent' => false, 'error' => $err];
        }
    }

    if ($err = $sendCmd("MAIL FROM:<{$fromEmail}>", [250])) {
        fclose($socket);
        return ['sent' => false, 'error' => $err];
    }
    if ($err = $sendCmd("RCPT TO:<{$toEmail}>", [250, 251])) {
        fclose($socket);
        return ['sent' => false, 'error' => $err];
    }
    if ($err = $sendCmd('DATA', [354])) {
        fclose($socket);
        return ['sent' => false, 'error' => $err];
    }

    $boundary = 'wp_' . bin2hex(random_bytes(8));
    $safeSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $safeFromName = str_replace(['"', "\r", "\n"], '', $fromName);
    $safeToName = str_replace(['"', "\r", "\n"], '', $toName);

    $headers = [
        "From: \"{$safeFromName}\" <{$fromEmail}>",
        "To: \"{$safeToName}\" <{$toEmail}>",
        "Subject: {$safeSubject}",
        'MIME-Version: 1.0',
        "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
    ];

    $body = implode("\r\n", $headers) . "\r\n\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
        . str_replace("\n.", "\n..", $textBody) . "\r\n\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n\r\n"
        . str_replace("\n.", "\n..", $htmlBody) . "\r\n\r\n"
        . "--{$boundary}--\r\n.";

    if ($err = $sendCmd($body, [250])) {
        fclose($socket);
        return ['sent' => false, 'error' => $err];
    }

    $sendCmd('QUIT', [221, 250]);
    fclose($socket);

    return ['sent' => true, 'error' => null];
}

/**
 * Send password setup email after Admin approves a registration request.
 */
function send_password_setup_email(string $email, string $fullName, string $roleLabel, string $rawToken): array
{
    $link = get_app_origin_url() . '/reset-password.php?token=' . urlencode($rawToken);
    $subject = APP_SHORT_NAME . ' — Your Account Was Approved (Set Your Password)';

    $text = "Hello {$fullName},\n\n"
        . "Your {$roleLabel} registration request on " . APP_NAME . " has been approved by an administrator.\n\n"
        . "Please create your password using the secure single-use link below (expires in 24 hours):\n"
        . "{$link}\n\n"
        . "Once you set your password, your account will become Active and you can sign in.\n";

    $safeName = e($fullName);
    $safeRole = e($roleLabel);
    $safeLink = e($link);

    $html = "<div style=\"font-family:Arial,sans-serif;max-width:560px;margin:0 auto;color:#0f172a;\">"
        . "<h2>Account Approved — Set Your Password</h2>"
        . "<p>Hello <strong>{$safeName}</strong>,</p>"
        . "<p>Your <strong>{$safeRole}</strong> registration request has been approved by the administrator.</p>"
        . "<p>Click the button below to create your password and activate your account (valid for 24 hours, single-use):</p>"
        . "<p style=\"margin:24px 0;\"><a href=\"{$safeLink}\" style=\"background:#2563eb;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;font-weight:bold;\">Create My Password</a></p>"
        . "<p style=\"font-size:12px;color:#475569;\">Or copy this link into your browser:<br>{$safeLink}</p>"
        . "</div>";

    $result = send_system_email($email, $fullName, $subject, $html, $text);
    $result['link'] = $link;
    return $result;
}

/**
 * Send forgot-password reset email.
 */
function send_password_reset_email(string $email, string $fullName, string $rawToken): array
{
    $link = get_app_origin_url() . '/reset-password.php?token=' . urlencode($rawToken);
    $subject = APP_SHORT_NAME . ' — Password Reset Request';

    $text = "Hello {$fullName},\n\n"
        . "We received a request to reset your password for " . APP_NAME . ".\n\n"
        . "Use the secure single-use link below within 60 minutes to reset your password:\n"
        . "{$link}\n\n"
        . "If you did not request this, you can safely ignore this email.\n";

    $safeName = e($fullName);
    $safeLink = e($link);

    $html = "<div style=\"font-family:Arial,sans-serif;max-width:560px;margin:0 auto;color:#0f172a;\">"
        . "<h2>Reset Your Password</h2>"
        . "<p>Hello <strong>{$safeName}</strong>,</p>"
        . "<p>We received a request to reset your password. Click below to choose a new password (expires in 60 minutes, single-use):</p>"
        . "<p style=\"margin:24px 0;\"><a href=\"{$safeLink}\" style=\"background:#2563eb;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;font-weight:bold;\">Reset Password</a></p>"
        . "<p style=\"font-size:12px;color:#475569;\">Or copy this link into your browser:<br>{$safeLink}</p>"
        . "<p style=\"font-size:12px;color:#64748b;\">If you did not request a password reset, please ignore this message.</p>"
        . "</div>";

    $result = send_system_email($email, $fullName, $subject, $html, $text);
    $result['link'] = $link;
    return $result;
}
