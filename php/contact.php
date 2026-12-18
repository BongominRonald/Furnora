<?php
/**
 * Furnora - AJAX form endpoint.
 * Handles the contact form, newsletter signups and checkout orders.
 *
 * Responds with JSON to AJAX requests and redirects back to the
 * referring page when JavaScript is disabled.
 */

declare(strict_types=1);

require __DIR__ . '/mailer.php';

$config = require __DIR__ . '/config.php';

if (is_file(__DIR__ . '/config.local.php')) {
    $localConfig = require __DIR__ . '/config.local.php';
    if (is_array($localConfig)) {
        $config = array_replace_recursive($config, $localConfig);
    }
}

$isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

function forms_respond(bool $isAjax, bool $success, string $message, int $status = 200, array $errors = [], array $extra = []): void
{
    if ($isAjax) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode(array_merge([
            'status'  => $success ? 'success' : 'error',
            'message' => $message,
            'errors'  => $errors,
        ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $target = $_SERVER['HTTP_REFERER'] ?? 'index.html';
    $fragment = '';
    if (strpos($target, '#') !== false) {
        [$target, $fragment] = explode('#', $target, 2);
        $fragment = '#' . $fragment;
    }
    $separator = strpos($target, '?') === false ? '?' : '&';
    header('Location: ' . $target . $separator . 'form=' . ($success ? 'success' : 'error') . $fragment, true, 303);
    exit;
}

function forms_clean(string $value): string
{
    return trim(strip_tags($value));
}

function forms_email_body(string $siteName, string $title, array $fields, string $itemsHtml = ''): string
{
    $rows = '';
    foreach ($fields as $label => $value) {
        $value = trim((string) $value);
        if ($value === '') {
            continue;
        }
        $rows .= '<tr>'
            . '<th align="left" style="padding:8px 14px;background:#f4f2ec;border:1px solid #e4e0d6;font-weight:600;">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</th>'
            . '<td style="padding:8px 14px;border:1px solid #e4e0d6;">' . nl2br(htmlspecialchars($value, ENT_QUOTES, 'UTF-8')) . '</td>'
            . '</tr>';
    }

    return '<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#f7f4ee;font-family:Arial,Helvetica,sans-serif;color:#242522;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="max-width:680px;margin:0 auto;background:#ffffff;border-collapse:collapse;width:100%;">'
        . '<tr><td style="padding:24px 28px;background:#3f4a3c;color:#ffffff;">'
        . '<h1 style="margin:0;font-size:22px;letter-spacing:1px;">' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . '</h1>'
        . '<p style="margin:6px 0 0;color:#d8ddcf;font-size:13px;text-transform:uppercase;letter-spacing:1px;">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</p>'
        . '</td></tr>'
        . '<tr><td style="padding:24px 28px;">'
        . '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;font-size:14px;">' . $rows . '</table>'
        . $itemsHtml
        . '</td></tr>'
        . '<tr><td style="padding:16px 28px;background:#f7f4ee;font-size:12px;color:#6d6f67;">'
        . 'Sent from the ' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . ' website on ' . date('Y-m-d H:i:s') . '.'
        . '</td></tr></table></body></html>';
}

function forms_order_items_html(array $items, float $subtotal): string
{
    $rows = '';
    foreach ($items as $item) {
        $line = (float) $item['price'] * (int) $item['qty'];
        $rows .= '<tr>'
            . '<td style="padding:8px 14px;border:1px solid #e4e0d6;">' . htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td style="padding:8px 14px;border:1px solid #e4e0d6;text-align:center;">' . (int) $item['qty'] . '</td>'
            . '<td style="padding:8px 14px;border:1px solid #e4e0d6;text-align:right;">$' . number_format((float) $item['price'], 2) . '</td>'
            . '<td style="padding:8px 14px;border:1px solid #e4e0d6;text-align:right;">$' . number_format($line, 2) . '</td>'
            . '</tr>';
    }

    return '<h3 style="margin:24px 0 10px;font-size:15px;text-transform:uppercase;letter-spacing:1px;color:#3f4a3c;">Order items</h3>'
        . '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;font-size:14px;">'
        . '<tr><th align="left" style="padding:8px 14px;background:#3f4a3c;color:#fff;border:1px solid #3f4a3c;">Product</th>'
        . '<th style="padding:8px 14px;background:#3f4a3c;color:#fff;border:1px solid #3f4a3c;">Qty</th>'
        . '<th align="right" style="padding:8px 14px;background:#3f4a3c;color:#fff;border:1px solid #3f4a3c;">Price</th>'
        . '<th align="right" style="padding:8px 14px;background:#3f4a3c;color:#fff;border:1px solid #3f4a3c;">Total</th></tr>'
        . $rows
        . '<tr><td colspan="3" align="right" style="padding:10px 14px;font-weight:700;border:1px solid #e4e0d6;">Subtotal</td>'
        . '<td align="right" style="padding:10px 14px;font-weight:700;border:1px solid #e4e0d6;">$' . number_format($subtotal, 2) . '</td></tr>'
        . '<tr><td colspan="3" align="right" style="padding:10px 14px;font-weight:700;border:1px solid #e4e0d6;">Delivery</td>'
        . '<td align="right" style="padding:10px 14px;font-weight:700;border:1px solid #e4e0d6;">Free</td></tr>'
        . '<tr><td colspan="3" align="right" style="padding:10px 14px;font-weight:700;border:1px solid #e4e0d6;background:#f7f4ee;">Total</td>'
        . '<td align="right" style="padding:10px 14px;font-weight:700;border:1px solid #e4e0d6;background:#f7f4ee;">$' . number_format($subtotal, 2) . '</td></tr>'
        . '</table>';
}

function forms_save_subscriber(array $config, string $email): bool
{
    $path = (string) ($config['newsletter_store'] ?? '');
    if ($path === '') {
        return false;
    }

    $directory = dirname($path);
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        return false;
    }

    $handle = @fopen($path, 'a');
    if ($handle === false) {
        return false;
    }

    $saved = false;
    if (@flock($handle, LOCK_EX)) {
        $saved = fputcsv($handle, [date('c'), $email, $_SERVER['REMOTE_ADDR'] ?? '']) !== false;
        @flock($handle, LOCK_UN);
    }
    fclose($handle);

    return (bool) $saved;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    forms_respond($isAjax, false, 'Method not allowed. Please submit the form.', 405);
}

// Honeypot: real visitors never fill this hidden field.
if (!empty($_POST['website'])) {
    forms_respond($isAjax, true, 'Thank you! Your submission has been received.');
}

// Simple session based rate limit.
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$limit = $config['rate_limit'] ?? ['max' => 5, 'window' => 300];
$max = max(1, (int) ($limit['max'] ?? 5));
$window = max(1, (int) ($limit['window'] ?? 300));
$now = time();
$requests = array_values(array_filter(
    (array) ($_SESSION['furnora_form_requests'] ?? []),
    static function ($timestamp) use ($now, $window): bool {
        return (int) $timestamp > $now - $window;
    }
));

if (count($requests) >= $max) {
    forms_respond($isAjax, false, 'You have submitted the form too many times. Please wait a few minutes and try again.', 429);
}

$requests[] = $now;
$_SESSION['furnora_form_requests'] = $requests;

$formType = strtolower(forms_clean((string) ($_POST['form_type'] ?? 'contact')));
$errors = [];
$email = forms_clean((string) ($_POST['email'] ?? ''));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}

$fields = [];
$subject = '';
$title = '';
$replyName = '';
$extra = [];
$itemsHtml = '';

switch ($formType) {
    case 'newsletter':
        $title = 'Newsletter subscription';
        $subject = '[' . $config['site_name'] . '] New newsletter subscriber';
        $fields = [
            'Email'         => $email,
            'Subscribed at' => date('Y-m-d H:i:s'),
        ];
        break;

    case 'order':
        $firstName = forms_clean((string) ($_POST['first_name'] ?? ''));
        $lastName = forms_clean((string) ($_POST['last_name'] ?? ''));
        $phone = forms_clean((string) ($_POST['phone'] ?? ''));
        $address = forms_clean((string) ($_POST['address'] ?? ''));
        $city = forms_clean((string) ($_POST['city'] ?? ''));
        $postcode = forms_clean((string) ($_POST['postcode'] ?? ''));
        $note = forms_clean((string) ($_POST['note'] ?? ''));
        $payment = forms_clean((string) ($_POST['payment'] ?? ''));

        if ($firstName === '') {
            $errors['first_name'] = 'Please enter your first name.';
        }
        if ($lastName === '') {
            $errors['last_name'] = 'Please enter your last name.';
        }
        if ($phone === '') {
            $errors['phone'] = 'Please enter your phone number.';
        }
        if ($address === '') {
            $errors['address'] = 'Please enter your delivery address.';
        }
        if ($city === '') {
            $errors['city'] = 'Please enter your city.';
        }
        if ($postcode === '') {
            $errors['postcode'] = 'Please enter your postcode.';
        }
        if (!in_array($payment, ['card', 'mobile', 'cod'], true)) {
            $errors['payment'] = 'Please select a payment method.';
        }

        $items = [];
        $rawItems = (string) ($_POST['items'] ?? '');
        $decoded = json_decode($rawItems, true);
        if (!is_array($decoded) || $decoded === []) {
            $errors['items'] = 'Your cart is empty. Please add a product before checking out.';
        } else {
            foreach (array_slice($decoded, 0, 50) as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $name = forms_clean((string) ($item['name'] ?? ''));
                $price = (float) ($item['price'] ?? 0);
                $qty = max(1, (int) ($item['qty'] ?? 1));
                if ($name === '' || $price <= 0) {
                    continue;
                }
                $items[] = [
                    'name'  => function_exists('mb_substr') ? mb_substr($name, 0, 120) : substr($name, 0, 120),
                    'price' => $price,
                    'qty'   => min($qty, 99),
                ];
            }
            if ($items === []) {
                $errors['items'] = 'Your cart items could not be read. Please refresh the page and try again.';
            }
        }

        $subtotal = array_reduce($items, static function (float $sum, array $item): float {
            return $sum + $item['price'] * $item['qty'];
        }, 0.0);

        $orderNumber = 'FRN-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $extra['order_number'] = $orderNumber;
        $replyName = trim($firstName . ' ' . $lastName);
        $title = 'New order ' . $orderNumber;
        $subject = '[' . $config['site_name'] . '] New order ' . $orderNumber . ' from ' . $replyName;
        $fields = [
            'Order number'    => $orderNumber,
            'First name'      => $firstName,
            'Last name'       => $lastName,
            'Email'           => $email,
            'Phone'           => $phone,
            'Address'         => $address,
            'City'            => $city,
            'Postcode'        => $postcode,
            'Order note'      => $note,
            'Payment method'  => $payment,
            'Submitted at'    => date('Y-m-d H:i:s'),
        ];
        $itemsHtml = forms_order_items_html($items, $subtotal);
        break;

    case 'contact':
    default:
        $formType = 'contact';
        $name = forms_clean((string) ($_POST['name'] ?? ''));
        $contactSubject = forms_clean((string) ($_POST['subject'] ?? ''));
        $message = forms_clean((string) ($_POST['message'] ?? ''));

        if ($name === '') {
            $errors['name'] = 'Please enter your name.';
        }
        if ($contactSubject === '') {
            $errors['subject'] = 'Please enter a subject.';
        }
        if (strlen($message) < 10) {
            $errors['message'] = 'Please enter a message of at least 10 characters.';
        }

        $replyName = $name;
        $title = 'Contact message';
        $subject = '[' . $config['site_name'] . '] ' . ($contactSubject !== '' ? $contactSubject : 'New contact message');
        $fields = [
            'Name'    => $name,
            'Email'   => $email,
            'Subject' => $contactSubject,
            'Message' => $message,
            'Sent at' => date('Y-m-d H:i:s'),
        ];
        break;
}

if ($errors !== []) {
    forms_respond($isAjax, false, 'Please correct the highlighted fields and try again.', 422, $errors);
}

$stored = false;
if ($formType === 'newsletter') {
    $stored = forms_save_subscriber($config, $email);
}

$body = forms_email_body((string) $config['site_name'], $title, $fields, $itemsHtml);
[$sent, $info] = furnora_send_mail(
    $config,
    (string) $config['recipient_email'],
    $subject,
    $body,
    $email,
    $replyName
);

if (!$sent && !$stored) {
    error_log('[Furnora forms] ' . $info);
    forms_respond($isAjax, false, 'Sorry, your request could not be sent right now. Please try again later or contact us directly.', 500);
}

if (!$sent) {
    error_log('[Furnora forms] ' . $info);
}

$messages = [
    'contact'    => 'Thank you! Your message has been sent successfully.',
    'newsletter' => 'Thank you for subscribing to our newsletter!',
    'order'      => 'Thank you! Your order has been received. We will contact you shortly to confirm delivery.',
];

forms_respond($isAjax, true, $messages[$formType] ?? 'Thank you! Your submission has been received.', 200, [], $extra);
