<?php
/**
 * WhatsApp Cloud API Webhook (Official Meta & Third-Party Gateway Ready)
 * Menerima perintah dari WhatsApp CEO Ahmad -> Diteruskan ke Karyawan AI -> Balasan dikirim ke WhatsApp
 */

header('Content-Type: application/json; charset=utf-8');
define('IN_WEBHOOK', true);

define('DATA_DIR', __DIR__ . '/data');
$CONFIG_FILE = DATA_DIR . '/config.json';
$LOGS_FILE   = DATA_DIR . '/logs.json';

function get_config() {
    global $CONFIG_FILE;
    if (file_exists($CONFIG_FILE)) {
        $c = json_decode(file_get_contents($CONFIG_FILE), true);
        if (is_array($c)) return $c;
    }
    return [
        'wa' => [
            'verify_token'    => 'ahmad_agency_secret_2026',
            'phone_number_id' => '',
            'access_token'    => '',
            'ceo_phone'       => '', // misal: 628123456789
        ]
    ];
}

function save_config($cfg) {
    global $CONFIG_FILE;
    @file_put_contents($CONFIG_FILE, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function write_log($msg) {
    global $LOGS_FILE;
    $logs = [];
    if (file_exists($LOGS_FILE)) {
        $logs = json_decode(file_get_contents($LOGS_FILE), true) ?: [];
    }
    $logs[] = '[' . date('H:i:s') . '] [WA] ' . $msg;
    if (count($logs) > 60) $logs = array_slice($logs, -60);
    @file_put_contents($LOGS_FILE, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$cfg = get_config();
$verifyToken = $cfg['wa']['verify_token'] ?? 'ahmad_agency_secret_2026';

// -------------------------------------------------------------
// 1. Verifikasi Webhook Meta (GET Request dari Meta Server)
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET' && empty($_GET['message'])) {
    $mode      = $_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '';
    $token     = $_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '';
    $challenge = $_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '';

    if ($mode === 'subscribe' && $token === $verifyToken) {
        http_response_code(200);
        header('Content-Type: text/plain');
        echo $challenge;
        write_log("Verifikasi Webhook Meta BERHASIL!");
        exit;
    }

    // Jika diakses manual di browser untuk cek status
    echo json_encode([
        'status' => 'online',
        'service' => 'WhatsApp Webhook Meta Ready',
        'verify_token' => $verifyToken,
        'info' => 'Gunakan token ini di dashboard Meta Developers saat set webhook URL.'
    ], JSON_PRETTY_PRINT);
    exit;
}

// -------------------------------------------------------------
// 2. Menerima Pesan Masuk dari WhatsApp (POST Request)
// -------------------------------------------------------------
$rawInput = file_get_contents('php://input');
$payload  = json_decode($rawInput, true) ?: $_POST;

// Jika masih kosong, coba ambil dari $_GET untuk kemudahan testing
if (empty($payload) && !empty($_GET['message'])) {
    $payload = ['sender' => $_GET['sender'] ?? '628123456789', 'message' => $_GET['message']];
}

if (!$payload) {
    echo json_encode(['status' => 'no_payload']);
    exit;
}

// Ekstraksi data pesan Meta WhatsApp Cloud API
$senderPhone = '';
$messageText = '';

if (isset($payload['entry'][0]['changes'][0]['value']['messages'][0])) {
    $msgData     = $payload['entry'][0]['changes'][0]['value']['messages'][0];
    $senderPhone = $msgData['from'] ?? '';
    if (($msgData['type'] ?? '') === 'text') {
        $messageText = trim($msgData['text']['body'] ?? '');
    }
} elseif (isset($payload['sender']) && isset($payload['message'])) {
    // Format pihak ketiga (Fonnte / Wablas)
    $senderPhone = $payload['sender'];
    $messageText = trim($payload['message']);
}

if (!$messageText) {
    echo json_encode(['status' => 'not_a_text_message']);
    exit;
}

write_log("Pesan Masuk dari +$senderPhone: $messageText");

// Simpan nomor WA CEO otomatis jika belum diset
if (empty($cfg['wa']['ceo_phone']) && !empty($senderPhone)) {
    $cfg['wa']['ceo_phone'] = $senderPhone;
    save_config($cfg);
}

// Verifikasi pengirim (Hanya Bos Ahmad yang dilayani jika nomor sudah diset)
if (!empty($cfg['wa']['ceo_phone']) && $senderPhone !== $cfg['wa']['ceo_phone']) {
    write_log("Diabaikan: Nomor +$senderPhone bukan nomor CEO Ahmad (+{$cfg['wa']['ceo_phone']})");
    echo json_encode(['status' => 'unauthorized_sender']);
    exit;
}

// -------------------------------------------------------------
// 3. Proses Pesan & Perintah CEO Secara Dinamis 100% Menggunakan AI
// -------------------------------------------------------------
require_once __DIR__ . '/api.php';

$res = route_ceo_command($messageText);
$replyText = $res['reply_wa'] ?? "Siap Bos Ahmad! Pesan Anda sudah diterima.";

// -------------------------------------------------------------
// 4. Kirim Balasan ke WhatsApp Bos Ahmad
// -------------------------------------------------------------
send_whatsapp_message($senderPhone, $replyText, $cfg['wa']);

echo json_encode(['status' => 'success', 'reply' => $replyText]);

/**
 * Fungsi Kirim Pesan ke WhatsApp (Meta Cloud API)
 */
function send_whatsapp_message($to, $text, $waCfg) {
    $phoneId     = $waCfg['phone_number_id'] ?? '';
    $accessToken = $waCfg['access_token'] ?? '';

    if (empty($phoneId) || empty($accessToken)) {
        write_log("Peringatan: Token Meta WA belum diisi. Balasan tersimpan di log: $text");
        return false;
    }

    $url = "https://graph.facebook.com/v21.0/{$phoneId}/messages";
    $body = json_encode([
        'messaging_product' => 'whatsapp',
        'recipient_type'    => 'individual',
        'to'                => $to,
        'type'              => 'text',
        'text'              => ['preview_url' => true, 'body' => $text]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        "Authorization: Bearer $accessToken"
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    write_log("Balasan terkirim ke +$to (HTTP $code)");
    return $code === 200;
}
