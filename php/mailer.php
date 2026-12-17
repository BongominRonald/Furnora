<?php
/**
 * Furnora - Mail transport.
 *
 * Supports PHP's native mail() function and authenticated SMTP
 * (STARTTLS, SSL or unencrypted) without any external dependency.
 */

/**
 * Strip line breaks so user input can never inject extra mail headers.
 */
function furnora_header_value(string $value): string
{
    return trim(preg_replace('/[\r\n]+/', ' ', $value));
}

/**
 * Encode a header value when it contains non-ASCII characters.
 */
function furnora_encode_header(string $value): string
{
    $value = furnora_header_value($value);

    return preg_match('/[\x80-\xFF]/', $value)
        ? '=?UTF-8?B?' . base64_encode($value) . '?='
        : $value;
}

/**
 * Send an HTML email using the configured transport.
 *
 * @return array{0: bool, 1: string} Success flag and diagnostic message.
 */
function furnora_send_mail(
    array $config,
    string $to,
    string $subject,
    string $html,
    string $replyTo = '',
    string $replyName = ''
): array {
    $fromEmail = (string) ($config['from_email'] ?? '');
    $fromName = (string) ($config['from_name'] ?? '');
    $method = strtolower((string) ($config['mail_method'] ?? 'mail'));

    if ($method === 'smtp') {
        return furnora_smtp_send($config['smtp'] ?? [], $fromEmail, $fromName, $to, $subject, $html, $replyTo, $replyName);
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . furnora_encode_header($fromName) . ' <' . $fromEmail . '>',
        'X-Mailer: PHP/' . phpversion(),
    ];

    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . ($replyName !== '' ? furnora_encode_header($replyName) . ' ' : '') . '<' . $replyTo . '>';
    }

    $sent = @mail($to, furnora_encode_header($subject), $html, implode("\r\n", $headers));

    return $sent
        ? [true, 'Message accepted for delivery by mail().']
        : [false, 'The mail() function failed. Configure SMTP in php/config.php or check the server mail settings.'];
}

/**
 * Minimal SMTP client.
 *
 * @return array{0: bool, 1: string} Success flag and diagnostic message.
 */
function furnora_smtp_send(
    array $smtp,
    string $fromEmail,
    string $fromName,
    string $to,
    string $subject,
    string $html,
    string $replyTo = '',
    string $replyName = ''
): array {
    $host = trim((string) ($smtp['host'] ?? ''));
    $port = (int) ($smtp['port'] ?? 587);
    $encryption = strtolower((string) ($smtp['encryption'] ?? 'tls'));
    $timeout = max(5, (int) ($smtp['timeout'] ?? 15));

    if ($host === '') {
        return [false, 'SMTP host is not configured in php/config.php.'];
    }

    $remote = ($encryption === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($remote, $errno, $errstr, $timeout);

    if ($socket === false) {
        return [false, 'Could not connect to the SMTP server: ' . $errstr . ' (' . $errno . ').'];
    }

    stream_set_timeout($socket, $timeout);

    $read = static function () use ($socket): array {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (!isset($line[3]) || $line[3] === ' ') {
                break;
            }
        }

        return [(int) substr($response, 0, 3), trim($response)];
    };

    $write = static function (string $command) use ($socket): void {
        fwrite($socket, $command . "\r\n");
    };

    $expect = static function (array $codes, string $step) use ($read): ?array {
        [$code, $text] = $read();
        if (!in_array($code, $codes, true)) {
            return [false, $step . ' failed: ' . ($text !== '' ? $text : 'no response from server')];
        }

        return null;
    };

    [$code, $text] = $read();
    if ($code !== 220) {
        fclose($socket);
        return [false, 'SMTP greeting failed: ' . ($text !== '' ? $text : 'no response from server')];
    }

    $hostname = $_SERVER['SERVER_NAME'] ?? 'localhost';

    $write('EHLO ' . $hostname);
    if (($error = $expect([250], 'EHLO')) !== null) {
        fclose($socket);
        return $error;
    }

    if ($encryption === 'tls') {
        $write('STARTTLS');
        if (($error = $expect([220], 'STARTTLS')) !== null) {
            fclose($socket);
            return $error;
        }

        $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        }
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
            $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        }

        if (!@stream_socket_enable_crypto($socket, true, $crypto)) {
            fclose($socket);
            return [false, 'Unable to negotiate TLS encryption with the SMTP server.'];
        }

        $write('EHLO ' . $hostname);
        if (($error = $expect([250], 'EHLO after STARTTLS')) !== null) {
            fclose($socket);
            return $error;
        }
    }

    $username = (string) ($smtp['username'] ?? '');
    $password = (string) ($smtp['password'] ?? '');

    if ($username !== '') {
        $write('AUTH LOGIN');
        if (($error = $expect([334], 'AUTH LOGIN')) !== null) {
            fclose($socket);
            return $error;
        }

        $write(base64_encode($username));
        if (($error = $expect([334], 'SMTP username')) !== null) {
            fclose($socket);
            return $error;
        }

        $write(base64_encode($password));
        if (($error = $expect([235], 'SMTP authentication')) !== null) {
            fclose($socket);
            return $error;
        }
    }

    $write('MAIL FROM:<' . $fromEmail . '>');
    if (($error = $expect([250], 'MAIL FROM')) !== null) {
        fclose($socket);
        return $error;
    }

    $write('RCPT TO:<' . $to . '>');
    if (($error = $expect([250, 251], 'RCPT TO')) !== null) {
        fclose($socket);
        return $error;
    }

    $write('DATA');
    if (($error = $expect([354], 'DATA')) !== null) {
        fclose($socket);
        return $error;
    }

    $headers = [
        'Date: ' . date('r'),
        'From: ' . furnora_encode_header($fromName) . ' <' . $fromEmail . '>',
        'To: <' . $to . '>',
        'Subject: ' . furnora_encode_header($subject),
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $hostname . '>',
    ];

    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . ($replyName !== '' ? furnora_encode_header($replyName) . ' ' : '') . '<' . $replyTo . '>';
    }

    $body = implode("\r\n", $headers) . "\r\n\r\n" . $html;
    $body = preg_replace('/^\./m', '..', $body);
    $body = str_replace(["\r\n", "\r"], "\n", $body);
    $body = str_replace("\n", "\r\n", $body);

    $write($body . "\r\n.");
    if (($error = $expect([250], 'Message body')) !== null) {
        fclose($socket);
        return $error;
    }

    $write('QUIT');
    fclose($socket);

    return [true, 'Message sent successfully via SMTP.'];
}
