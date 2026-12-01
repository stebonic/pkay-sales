<?php
require_once __DIR__ . '/../includes/header.php';

// Contact form rate limit: 3 attempts per 5 minutes per plan fix #7
$msgSent = false;
$msgErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!rate_limit('contact', 3, 300)) {
        $msgErr = 'Too many messages. Please wait a few minutes before trying again.';
    } else {
        verify_csrf();
        $name   = mb_substr(trim($_POST['name'] ?? ''), 0, 100);
        $phone  = mb_substr(trim($_POST['phone'] ?? ''), 0, 50);
        $topic  = mb_substr(trim($_POST['topic'] ?? ''), 0, 100);
        $message = mb_substr(trim($_POST['message'] ?? ''), 0, 1000);
        if ($name && $message) {
            createMessage($pdo, compact('name', 'phone', 'topic', 'message'));
            $msgSent = true;
        } else {
            $msgErr = 'Please complete your name and message.';
        }
    }
}
?>
<h1 class="text-3xl font-extrabold">Help & FAQ</h1>
<div class="card mt-4 space-y-2">
<b>Delivery time?</b><p>Kumasi same-day, Nationwide 1-3 working days after WhatsApp confirmation.</p>
<b>Payment?</b><p>Cash on Delivery, MTN MoMo, Telecel Cash, Bank Transfer, Card.</p>
<b>Returns?</b><p>48 hours.</p>
<b>Wholesale?</b><p>MOQ+ gets wholesale price, cartons save more.</p>
<b>Pickup?</b><p>Free in Kumasi.</p>
</div>

<?php if ($msgErr): ?>
<div class="bg-red-100 p-3 rounded mt-3 text-red-700"><?= e($msgErr) ?></div>
<?php elseif ($msgSent): ?>
<div class="bg-green-100 p-3 rounded mt-3 text-green-700">✅ Message sent — we will reply on WhatsApp within a few hours.</div>
<?php else: ?>
<form method="post" class="card mt-4 space-y-2">
<?= csrf_field() ?>
<input name="name" required placeholder="Name" class="input">
<input name="phone" placeholder="Phone" class="input">
<input name="topic" placeholder="Topic" class="input">
<textarea name="message" required placeholder="Message" class="input"></textarea>
<button class="btn-primary">Send Message</button>
</form>
<?php endif; ?>
