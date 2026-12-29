<?php
// Mail configuration for contact.php   SMTP AUTH via the real mailbox so the
// message is DKIM-signed and lands in the inbox instead of spam.
//
// SETUP: copy this file to "mail-config.php" ON THE SERVER (Hostinger File
// Manager or SFTP), fill in the mailbox password, done.
// mail-config.php is gitignored   NEVER commit it (it holds the password).

return [
    'host'      => 'smtp.hostinger.com',    // Hostinger SMTP
    'port'      => 587,                     // STARTTLS
    'user'      => 'noreply@prismatrip.com', // SMTP login = the sender mailbox
    'pass'      => 'PASTE_MAILBOX_PASSWORD_HERE',
    // IMPORTANT: use a DEDICATED sender mailbox (e.g. noreply@). Sending
    // From: info@ To: info@ gets flagged as self-send spoofing → spam.
    'from'      => 'noreply@prismatrip.com',
    'from_name' => 'PrismaTrip Website',
];
