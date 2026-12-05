<?php
/**
 * cPanel 24/7 Autopilot Cron Job Script
 * Jalankan di cPanel Cron Jobs:
 *   php -q /home/username/public_html/cron.php
 * atau setiap 30 menit:
 *   * /30 * * * * php -q /home/username/public_html/cron.php
 */

header('Content-Type: application/json; charset=utf-8');

define('DATA_DIR', __DIR__ . '/data');
require_once __DIR__ . '/api.php';

$nowHour = (int)date('H');
$nowMin  = (int)date('i');
$cfg     = get_full_config();
$waCfg   = $cfg['wa'] ?? [];

add_log("[CRON] Menjalankan pengecekan rutin latar belakang pada jam " . date('H:i'));

$response = [
    'status'    => 'success',
    'timestamp' => date('Y-m-d H:i:s'),
    'actions'   => []
];

// 1. Notifikasi Pagi ke WhatsApp Ahmad (Jam 08:00)
if ($nowHour === 8 && $nowMin < 30) {
    $lastSent = $cfg['last_cron_morning'] ?? '';
    $today = date('Y-m-d');
    if ($lastSent !== $today) {
        $maps = read_json(DATA_DIR . '/maps_list.json', []);
        $noWeb = array_values(array_filter($maps, fn($m) => ($m['website_status'] ?? '') === 'Belum Ada Web'));
        
        $msg = "☀️ *SELAMAT PAGI, CEO AHMAD!*\n\n"
             . "Kantor AI 2 Lantai sudah aktif 24 jam.\n"
             . "📌 Prospek Maps: Ada *" . count($noWeb) . " bisnis di Bondowoso/Surabaya* yang terdata *BELUM punya website*.\n"
             . "💡 Rekomendasi: Kirim penawaran jasa website ke 3 kontak hari ini via dashboard!\n\n"
             . "Buka Dashboard: http://127.0.0.1:8910/index.html";
        
        if (!empty($waCfg['ceo_phone'])) {
            require_once __DIR__ . '/webhook_wa.php';
            send_whatsapp_message($waCfg['ceo_phone'], $msg, $waCfg);
            $response['actions'][] = 'Notifikasi pagi terkirim ke WhatsApp';
        }
        $cfg['last_cron_morning'] = $today;
        save_json(DATA_DIR . '/config.json', $cfg);
    }
}

// 2. Patroli Mandiri 24 Jam Shopee & TikTok Affiliate (Dina & Gilang)
// Berpatroli sesuai Kuota Harian (daily_target) dan Niche yang diatur Bos Ahmad
$today = date('Y-m-d');
$affSet = $cfg['affiliate_settings'] ?? [
    'enabled' => true,
    'daily_target' => 5,
    'researched_today' => 0,
    'last_date' => $today,
    'niche' => 'Campuran Viral (Gadget, Kos, Dapur, Fashion)',
    'notify_wa' => true,
    'interval_hours' => 2
];

if (($affSet['last_date'] ?? '') !== $today) {
    $affSet['last_date'] = $today;
    $affSet['researched_today'] = 0;
    $cfg['affiliate_settings'] = $affSet;
    save_json(DATA_DIR . '/config.json', $cfg);
}

$dailyTarget = (int)($affSet['daily_target'] ?? 5);
$researchedToday = (int)($affSet['researched_today'] ?? 0);
$isAutoEnabled = !empty($affSet['enabled']);

if ($isAutoEnabled && $researchedToday < $dailyTarget) {
    $prods = read_json(DATA_DIR . '/products.json', []);
    $remaining = $dailyTarget - $researchedToday;
    $batchCount = min(2, $remaining); // Proses hingga 2 paket video per eksekusi cron agar cepat dan stabil
    $lastProd = null;

    for ($i = 0; $i < $batchCount; $i++) {
        $newProd = generate_affiliate_candidate($affSet['niche'] ?? 'viral');
        array_unshift($prods, $newProd);
        $researchedToday++;
        $lastProd = $newProd;
        add_log("[CRON] ⚡ Autopilot AI menyiapkan paket video: \"{$newProd['name']}\" | Toko: {$newProd['store_name']} ({$researchedToday}/{$dailyTarget})");
        $response['actions'][] = "Auto-patroli menyiapkan video: {$newProd['name']} ({$researchedToday}/{$dailyTarget})";
    }

    save_json(DATA_DIR . '/products.json', array_slice($prods, 0, 50));
    $affSet['researched_today'] = $researchedToday;
    $cfg['affiliate_settings'] = $affSet;
    save_json(DATA_DIR . '/config.json', $cfg);

    // Kirim notifikasi WA ke CEO jika notifikasi aktif
    if ($lastProd && !empty($affSet['notify_wa']) && !empty($waCfg['ceo_phone'])) {
        require_once __DIR__ . '/webhook_wa.php';
        $waAlert = "🛍️ *PAKET VIDEO AFFILIATE SIAP ACC*\n\n"
                 . "📦 *{$lastProd['name']}*\n"
                 . "🏪 *Toko:* {$lastProd['store_name']} ({$lastProd['store_badge']} • {$lastProd['store_rating']})\n"
                 . "💰 *Harga:* {$lastProd['price']} | *Komisi:* {$lastProd['commission']}\n"
                 . "🎬 *Video:* 20 Detik (4 Scene HD + Musik) siap diputar\n"
                 . "📊 *Progres Hari Ini:* {$researchedToday} dari target {$dailyTarget} video.\n\n"
                 . "👉 Balas *ACC* di WA ini untuk langsung menyetujui, atau buka Dashboard!";
        send_whatsapp_message($waCfg['ceo_phone'], $waAlert, $waCfg);
    }
} else {
    $response['actions'][] = "Kuota riset & video harian sudah terpenuhi ({$researchedToday}/{$dailyTarget})";
}

// 2B. Patroli Mandiri 24 Jam YouTube Shorts (Maya, Ardi, Raka, Kiki) - Target 5 Shorts/Hari
$ytSet = $cfg['youtube_settings'] ?? [
    'enabled' => true,
    'daily_target' => 5,
    'produced_today' => 0,
    'last_date' => $today,
    'niche' => 'Campuran (Sepak Bola & Anak-Anak)',
    'notify_wa' => true
];
if (($ytSet['last_date'] ?? '') !== $today) {
    $ytSet['last_date'] = $today;
    $ytSet['produced_today'] = 0;
    $cfg['youtube_settings'] = $ytSet;
    save_json(DATA_DIR . '/config.json', $cfg);
}
$ytTarget = (int)($ytSet['daily_target'] ?? 5);
$ytToday = (int)($ytSet['produced_today'] ?? 0);
if (!empty($ytSet['enabled']) && $ytToday < $ytTarget) {
    $ytItems = read_json(DATA_DIR . '/youtube_shorts.json', []);
    $ytBatch = min(2, $ytTarget - $ytToday);
    $lastYt = null;
    for ($i = 0; $i < $ytBatch; $i++) {
        $newYt = generate_youtube_shorts_candidate($ytSet['niche'] ?? 'Campuran (Sepak Bola & Anak-Anak)');
        array_unshift($ytItems, $newYt);
        $ytToday++;
        $lastYt = $newYt;
        add_log("[CRON] 🎬 Maya & Ardi menyiapkan YouTube Shorts: \"{$newYt['title']}\" ({$newYt['niche']}) [{$ytToday}/{$ytTarget}]");
        $response['actions'][] = "Auto-patroli YouTube Shorts: {$newYt['title']} ({$ytToday}/{$ytTarget})";
    }
    save_json(DATA_DIR . '/youtube_shorts.json', array_slice($ytItems, 0, 50));
    $ytSet['produced_today'] = $ytToday;
    $cfg['youtube_settings'] = $ytSet;
    save_json(DATA_DIR . '/config.json', $cfg);

    if ($lastYt && !empty($ytSet['notify_wa']) && !empty($waCfg['ceo_phone'])) {
        require_once __DIR__ . '/webhook_wa.php';
        $coppaTag = !empty($lastYt['made_for_kids']) ? 'Made for Kids (Anak)' : 'Umum (Sepak Bola)';
        $waYt = "🎬 *YOUTUBE SHORTS SIAP ACC*\n\n"
              . "📌 *{$lastYt['title']}*\n"
              . "🏷️ *Niche:* {$lastYt['niche']} ({$coppaTag})\n"
              . "⏱️ *Video:* 30 Detik + Voiceover + Musik\n"
              . "📊 *Progres Hari Ini:* {$ytToday} dari target {$ytTarget} Shorts.\n\n"
              . "👉 Buka Dashboard Tab 4 untuk putar & ACC Final!";
        send_whatsapp_message($waCfg['ceo_phone'], $waYt, $waCfg);
    }
} else {
    $response['actions'][] = "Kuota YouTube Shorts harian terpenuhi ({$ytToday}/{$ytTarget})";
}

// 2C. Patroli Mandiri Prospek Maps & Penawaran Jasa (Bima & Fajar)
$mapsSet = $cfg['maps_settings'] ?? [
    'enabled' => true,
    'daily_target' => 5,
    'researched_today' => 0,
    'last_date' => $today,
    'target_city' => 'Bondowoso',
    'target_category' => 'cafe',
    'notify_wa' => true
];
if (($mapsSet['last_date'] ?? '') !== $today) {
    $mapsSet['last_date'] = $today;
    $mapsSet['researched_today'] = 0;
    $cfg['maps_settings'] = $mapsSet;
    save_json(DATA_DIR . '/config.json', $cfg);
}
if (!empty($mapsSet['enabled']) && (int)($mapsSet['researched_today'] ?? 0) < (int)($mapsSet['daily_target'] ?? 5)) {
    $mapsList = read_json(DATA_DIR . '/maps_list.json', []);
    $pendingMaps = array_values(array_filter($mapsList, fn($m) => ($m['wa_status'] ?? 'pending_acc') === 'pending_acc' && !empty($m['phone'])));
    if (!empty($waCfg['ceo_phone']) && !empty($mapsSet['notify_wa']) && count($pendingMaps) > 0) {
        require_once __DIR__ . '/webhook_wa.php';
        $waMaps = "📍 *PROSPEK JASA WEB & PERBAIKAN MAPS*\n\n"
                . "Bima & Fajar mendata *" . count($pendingMaps) . " bisnis* di {$mapsSet['target_city']} yang memiliki nomor WA & siap dikirimi penawaran (Jasa Website / Optimasi Maps).\n\n"
                . "👉 Buka Dashboard Tab 2 untuk review & ACC kirim chat WA sesuai template Anda!";
        send_whatsapp_message($waCfg['ceo_phone'], $waMaps, $waCfg);
        $mapsSet['researched_today'] = (int)($mapsSet['daily_target'] ?? 5);
        $cfg['maps_settings'] = $mapsSet;
        save_json(DATA_DIR . '/config.json', $cfg);
        $response['actions'][] = 'Laporan prospek Maps siap ACC terkirim ke WhatsApp CEO';
    }
}

// 2D. AI Auto-Trading Scanner & Risk Manager (24 Jam)
$trRes = run_trading_cycle(true);
if (!empty($trRes['events'])) {
    foreach ($trRes['events'] as $ev) {
        $response['actions'][] = '[Trading] ' . $ev;
    }
    if (!empty($trRes['trading']['settings']['notify_wa']) && !empty($waCfg['ceo_phone'])) {
        require_once __DIR__ . '/webhook_wa.php';
        $waTr = "📈 *LAPORAN AI AUTO-TRADING*\n\n" . implode("\n", $trRes['events']) . "\n\n💰 *Saldo Virtual:* Rp " . number_format($trRes['trading']['settings']['balance_idr'] ?? 0, 0, ',', '.');
        send_whatsapp_message($waCfg['ceo_phone'], $waTr, $waCfg);
    }
} else {
    $response['actions'][] = 'Trading scan selesai (belum ada sinyal baru / menunggu posisi)';
}

// 3. Pembersihan Log Lama agar Ringan
$logs = read_json(DATA_DIR . '/logs.json', []);
if (count($logs) > 100) {
    $logs = array_slice($logs, -60);
    save_json(DATA_DIR . '/logs.json', $logs);
    $response['actions'][] = 'Rotasi log lama selesai';
}

echo json_encode($response, JSON_PRETTY_PRINT);
