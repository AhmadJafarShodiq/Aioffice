<?php
/**
 * Telegram Bot Webhook untuk Shared Hosting (cPanel)
 * Setelah upload ke https://domainkamu.com/telegram_webhook.php,
 * buka sekali di browser:
 * https://api.telegram.org/bot<TOKEN_KAMU>/setWebhook?url=https://domainkamu.com/telegram_webhook.php
 */

$cfgFile = __DIR__ . '/data/config.json';
if (!file_exists($cfgFile)) exit;
$cfg = json_decode(file_get_contents($cfgFile), true);
$token = trim($cfg['telegram']['bot_token'] ?? '');
if ($token === '') exit;

$upd = json_decode(file_get_contents('php://input') ?: '{}', true);
$msg = $upd['message'] ?? null;
if (!$msg) exit;

$chatId = strval($msg['chat']['id'] ?? '');
$text = trim($msg['text'] ?? '');
if ($chatId === '' || $text === '') exit;

function tg_reply($token, $chatId, $html) {
    $ch = curl_init("https://api.telegram.org/bot{$token}/sendMessage");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['chat_id' => $chatId, 'text' => $html, 'parse_mode' => 'HTML']));
    curl_exec($ch);
    curl_close($ch);
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

if (strtolower($text) === '/start') {
    tg_reply($token, $chatId, "🏢 <b>AI Agency Web OS aktif!</b>\nKirim perintah biasa saja Bos, misal:\n• <i>Cari dan list dinas di Surabaya</i>\n• <i>Analisa barang Shopee TWS murah</i>\n• <i>Buat naskah YouTube fakta bola</i>");
    exit;
}

// Teruskan perintah ke api.php?action=ceo_command
$ch = curl_init($baseUrl . '/api.php?action=ceo_command');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['command' => $text]));
$res = json_decode(curl_exec($ch) ?: '{}', true);
curl_close($ch);

$reply = $res['plan']['reply'] ?? 'Perintah diterima di kantor AI!';
$tasks = $res['plan']['tasks'] ?? [];
$summary = "👑 <b>{$reply}</b>\n";
foreach ($tasks as $i => $t) {
    $summary .= "\n" . ($i + 1) . ". " . ($t['label'] ?? $t['action']);
}
$summary .= "\n\nBuka dashboard web: {$baseUrl}";
tg_reply($token, $chatId, $summary);
