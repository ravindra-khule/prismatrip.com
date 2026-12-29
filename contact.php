<?php
// contact.php - receives the product-page contact form and mails it to
// info@prismatrip.com. Prefers authenticated SMTP (mail-config.php) so the
// message is DKIM-signed; falls back to PHP mail() with an error_log entry.
// Upload alongside index.html on Hostinger.

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Accept JSON fetch() body or a classic form POST (strip any UTF-8 BOM first)
$raw = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents('php://input'));
$in = json_decode($raw, true);
if (!is_array($in)) $in = $_POST;

$name    = trim($in['name'] ?? '');
$email   = trim($in['email'] ?? '');
$message = trim($in['message'] ?? '');

// Honeypot - pretend success so bots think it worked
if (!empty($in['_honey'])) {
    echo json_encode(['success' => true]);
    exit;
}

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || mb_strlen($name) > 120 || mb_strlen($message) > 5000) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please fill in all fields with a valid email.']);
    exit;
}

// Never allow newlines into header-bound values (header-injection guard)
$safe = fn($s) => str_replace(["\r", "\n"], ' ', $s);
$esc  = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

$when = date('j M Y, g:i a');
$ip   = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

$to        = 'info@prismatrip.com';
$fromAddr  = 'info@prismatrip.com';
$fromName  = 'PrismaTrip Website';
$cfgFile   = __DIR__ . '/mail-config.php';
$cfg       = is_file($cfgFile) ? require $cfgFile : null;
$cfgOk     = is_array($cfg)
          && !empty($cfg['host']) && !empty($cfg['user'])
          && !empty($cfg['pass']) && !empty($cfg['from']);
if ($cfgOk) {
    // A separate sender mailbox (e.g. noreply@) avoids the self-send spam flag
    // that triggers when From: and To: are the same address.
    $fromAddr = $cfg['from'];
    $fromName = $cfg['from_name'] ?? $fromName;
}
$subject = mb_encode_mimeheader('PrismaTrip Enquiry: ' . $safe($name), 'UTF-8');

// ---------- plain-text version ----------
$text = "New enquiry from the PrismaTrip product page\n"
      . "----------------------------------------------\n"
      . "Name:  {$name}\n"
      . "Email: {$email}\n\n"
      . "Message:\n{$message}\n\n"
      . "--\nSubmitted {$when} · IP {$ip}\n"
      . "Hit Reply to write back to the visitor directly.\n";

// ---------- HTML version ----------
$eName = $esc($name); $eEmail = $esc($email); $eMsg = nl2br($esc($message));
$html = <<<HTML
<!DOCTYPE html>
<html><body style="margin:0;padding:0;background:#eef1f6;">
<div style="max-width:560px;margin:24px auto;font-family:Arial,Helvetica,sans-serif;background:#ffffff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">
  <div style="background:#0d2038;padding:16px 24px;color:#ffffff;font-size:15px;font-weight:bold;">
    New enquiry &mdash; <span style="color:#22b573;">PrismaTrip</span> product page
  </div>
  <div style="padding:24px;">
    <table style="width:100%;border-collapse:collapse;font-size:14px;color:#16233f;">
      <tr>
        <td style="padding:10px 12px;width:90px;color:#64748b;font-weight:bold;vertical-align:top;border-bottom:1px solid #eef1f6;">Name</td>
        <td style="padding:10px 12px;border-bottom:1px solid #eef1f6;">{$eName}</td>
      </tr>
      <tr>
        <td style="padding:10px 12px;color:#64748b;font-weight:bold;vertical-align:top;border-bottom:1px solid #eef1f6;">Email</td>
        <td style="padding:10px 12px;border-bottom:1px solid #eef1f6;"><a href="mailto:{$eEmail}" style="color:#1faa5f;">{$eEmail}</a></td>
      </tr>
      <tr>
        <td style="padding:10px 12px;color:#64748b;font-weight:bold;vertical-align:top;">Message</td>
        <td style="padding:10px 12px;line-height:1.6;">{$eMsg}</td>
      </tr>
    </table>
  </div>
  <div style="padding:12px 24px;background:#f8fafc;color:#94a3b8;font-size:12px;">
    Submitted {$when} &middot; IP {$ip} &middot; Hit <b>Reply</b> to write back to the visitor directly.
  </div>
</div>
</body></html>
HTML;

// RFC 5321: CRLF line endings on the wire, not bare LF
$text = preg_replace('/\r?\n/', "\r\n", $text);
$html = preg_replace('/\r?\n/', "\r\n", $html);

// ---------- multipart message (text + html) ----------
$boundary = '=_PT_' . md5(uniqid('', true));
$body  = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n{$text}\r\n";
$body .= "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n{$html}\r\n";
$body .= "--{$boundary}--";

// A dot-leading line would prematurely end SMTP DATA - dot-stuff it
$body = preg_replace('/^\./m', '..', $body);

$fromDomain  = substr(strrchr($fromAddr, '@'), 1) ?: 'prismatrip.com';
$messageId   = '<' . bin2hex(random_bytes(12)) . '@' . $fromDomain . '>';
$replyName   = mb_encode_mimeheader(str_replace(['"', '\\'], '', $safe($name)), 'UTF-8');
$dateHdr     = date('r'); // RFC 2822 Date header

$headers = "Date: {$dateHdr}\r\n" .
           "Message-ID: {$messageId}\r\n" .
           "From: {$fromName} <{$fromAddr}>\r\n" .
           "Reply-To: \"{$replyName}\" <{$safe($email)}>\r\n" .
           "MIME-Version: 1.0\r\n" .
           "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n" .
           "X-Mailer: PrismaTrip-Contact/1.1\r\n";

// ---------- send: authenticated SMTP if configured, else PHP mail() ----------
function smtp_send($cfg, $to, $subject, $body, $headers, &$err) {
    $conn = @fsockopen($cfg['host'], $cfg['port'] ?? 587, $errno, $errstr, 10);
    if (!$conn) { $err = "connect failed: {$errstr} ({$errno})"; return false; }
    $cmd = function ($c) use ($conn) {
        fwrite($conn, $c . "\r\n");
        do { $line = fgets($conn, 512); } while ($line !== false && preg_match('/^\d{3}-/', $line));
        return $line;
    };
    $greet = fgets($conn, 512);
    if (!$greet || strpos($greet, '220') !== 0) { $err = 'bad greeting'; fclose($conn); return false; }
    $ehlo = 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'prismatrip.com');
    if (strpos($cmd($ehlo), '250') !== 0) { $err = 'EHLO refused'; fclose($conn); return false; }
    if (strpos($cmd('STARTTLS'), '220') !== 0) { $err = 'STARTTLS refused'; fclose($conn); return false; }
    if (!@stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { $err = 'TLS failed'; fclose($conn); return false; }
    $cmd($ehlo);
    if (strpos($cmd('AUTH LOGIN'), '334') !== 0) { $err = 'AUTH refused'; fclose($conn); return false; }
    $cmd(base64_encode($cfg['user']));
    $auth = $cmd(base64_encode($cfg['pass']));
    if (!$auth || strpos($auth, '235') !== 0) { $err = 'auth failed (check mailbox password)'; fclose($conn); return false; }
    if (strpos($cmd('MAIL FROM:<' . $cfg['from'] . '>'), '250') !== 0) { $err = 'MAIL FROM refused (From must be a real Hostinger mailbox)'; fclose($conn); return false; }
    if (strpos($cmd('RCPT TO:<' . $to . '>'), '250') !== 0) { $err = 'RCPT TO refused'; fclose($conn); return false; }
    if (strpos($cmd('DATA'), '354') !== 0) { $err = 'DATA refused'; fclose($conn); return false; }
    // To: header lives in DATA here (mail() adds it itself in the fallback path)
    fwrite($conn, "To: <{$to}>\r\n" . $headers . "Subject: {$subject}\r\n\r\n{$body}\r\n.\r\n");
    $done = fgets($conn, 512);
    $cmd('QUIT');
    fclose($conn);
    if (!$done || strpos($done, '250') !== 0) { $err = 'message not accepted after DATA'; return false; }
    return true;
}

$ok = false;
if ($cfgOk) {
    $err = '';
    $ok = smtp_send($cfg, $to, $subject, $body, $headers, $err);
    if (!$ok) error_log('PrismaTrip contact.php: SMTP send failed - ' . $err);
} elseif ($cfg) {
    error_log('PrismaTrip contact.php: mail-config.php present but incomplete (needs host, port, user, pass, from) - falling back to unsigned mail()');
} else {
    error_log('PrismaTrip contact.php: no mail-config.php - sending via unsigned mail(); messages may land in spam');
}

if (!$ok) {
    // '-f' sets the envelope sender - Hostinger often requires it for delivery
    $ok = @mail($to, $subject, $body, $headers, "-f{$fromAddr}");
    if (!$ok) error_log('PrismaTrip contact.php: mail() fallback also failed');
}

echo json_encode($ok
    ? ['success' => true]
    : ['success' => false, 'message' => 'Mail could not be sent.']);
