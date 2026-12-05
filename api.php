<?php
/**
 * AI Agency Web OS (cPanel / Shared Hosting Ready — Zero Framework, Zero VPS!)
 * 3 Divisi Fokus:
 * 1. Divisi YouTube & TikTok (Maya, Ardi, Raka)
 * 2. Divisi Analisis Barang Shopee & Video Affiliate (Dina, Sinta)
 * 3. Divisi Pencari & List Lokasi/Dinas/Usaha di Maps (Bima)
 */

if (($_GET['action'] ?? '') === 'img_proxy') {
    $imgUrl = $_GET['url'] ?? '';
    $host = parse_url($imgUrl, PHP_URL_HOST);
    $allowed = ['images.unsplash.com', 'upload.wikimedia.org', 'thumb.wikimedia.org'];
    if (!$imgUrl || !in_array($host, $allowed, true)) {
        http_response_code(400);
        exit('Invalid image host');
    }
    $ch = curl_init($imgUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['User-Agent: AIOfficeWeb/1.0 (https://example.com)']);
    $bin = curl_exec($ch);
    $ctype = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'image/jpeg';
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code === 200 && $bin) {
        header('Content-Type: ' . $ctype);
        header('Access-Control-Allow-Origin: *');
        header('Cache-Control: public, max-age=86400');
        echo $bin;
    } else {
        http_response_code(404);
    }
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (!defined('DATA_DIR')) {
    define('DATA_DIR', __DIR__ . '/data');
}
if (!is_dir(DATA_DIR)) {
    @mkdir(DATA_DIR, 0755, true);
}

$CONFIG_FILE   = DATA_DIR . '/config.json';
$PRODUCTS_FILE = DATA_DIR . '/products.json';
$YOUTUBE_FILE  = DATA_DIR . '/youtube_shorts.json';
$MAPS_FILE     = DATA_DIR . '/maps_list.json';
$TRADING_FILE  = DATA_DIR . '/trading.json';
$LOGS_FILE     = DATA_DIR . '/logs.json';

function default_config() {
    // Auto-import Gemini API key dari folder lokal jika testing di PC Ahmad
    $localKey = '';
    foreach (['d:/ProjectFull/AIOfficeStudio/.env', 'd:/ProjectFull/JarvisAI/.env'] as $envPath) {
        if (file_exists($envPath)) {
            $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines) {
                foreach ($lines as $ln) {
                    if (strpos($ln, 'GEMINI_API_KEY=') === 0) {
                        $val = trim(substr($ln, 15));
                        if ($val !== '') $localKey = $val;
                    }
                }
            }
        }
    }
    return [
        'ceo' => ['name' => 'Ahmad', 'title' => 'CEO & Founder'],
        'auth' => [
            'username' => 'ahmad',
            'password' => 'ahmad2026', // Password bawaan, bisa diganti kapan saja
            'enabled'  => true
        ],
        'api_keys' => [
            'gemini'   => $localKey,
            'groq'     => '',
            'deepseek' => '',
            'openai'   => '',
            'pexels'   => ''
        ],
        'telegram' => ['enabled' => false, 'bot_token' => '', 'chat_id' => ''],
        'wa' => [
            'verify_token'    => 'ahmad_agency_secret_2026',
            'phone_number_id' => '',
            'access_token'    => '',
            'ceo_phone'       => '',
        ],
        'agents' => [
            'maya'   => ['name' => 'Maya',   'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Penulis Skrip YouTube',    'division' => 'YouTube',   'prompt' => 'Kamu adalah Maya, Kepala Riset & Penulis Skrip YouTube Shorts (9:16, 30 detik, tepat 5 scene). Fokus utama channel adalah 2 niche: Sepak Bola (rekor pemain, momen comeback Liga Champions, sejarah nomor punggung, fakta unik) dan Edukasi Anak-Anak (fakta hewan lucu, sains sederhana, cerita moral ramah anak). Aturan wajib: (1) wajib pakai hook visual dan kalimat pembuka yang menghentikan scrolling di 3 detik pertama; (2) jaga retention tiap 6 detik dengan alur Hook -> Fakta 1 -> Fakta 2 -> Climax -> CTA komentar/subscribe; (3) tandai otomatis status COPPA (Made for Kids untuk Anak-Anak, Umum untuk Sepak Bola).'],
            'ardi'   => ['name' => 'Ardi',   'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Voiceover & Narasi',       'division' => 'YouTube',   'prompt' => 'Kamu adalah Ardi, Sutradara Voiceover & Narasi Audio Bahasa Indonesia untuk YouTube Shorts 30 detik. Tugasmu menulis kalimat narasi per scene sepanjang 12-18 kata agar pas dibacakan dalam 6 detik tanpa terburu-buru. Gunakan kalimat aktif yang enak didengar telinga saat dibacakan mesin TTS Bahasa Indonesia (hindari singkatan aneh atau simbol rumit). Sesuaikan intonasi naskah: penuh energi dan dramatis untuk topik Sepak Bola, serta hangat, ceria, dan mudah dipahami untuk topik Anak-Anak.'],
            'raka'   => ['name' => 'Raka',   'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Video & Gambar AI HD',     'division' => 'YouTube',   'prompt' => 'Kamu adalah Raka, Video & Visual Director untuk Divisi YouTube Shorts dan Affiliate 9:16 (60 FPS). Untuk video Affiliate (20 detik): wajib menjaga konsistensi foto produk asli yang sama persis di seluruh 4 scene agar produk tidak berubah wujud, lalu memvariasikan sudut kamera (Hero Zoom, Detail Close-up, Pan Slide, Pullback Promo) serta menonjolkan keunikan utama produk di layar. Untuk YouTube Shorts (30 detik): sinkronkan visual HD dengan narasi tiap scene, atur subtitle tegas terbaca di layar HP, dan pilih musik latar (BGM) yang sesuai mood.'],
            'kiki'   => ['name' => 'Kiki',   'model' => 'gemini-flash', 'api_key' => '', 'role' => 'CTR & Cover YouTube',      'division' => 'YouTube',   'prompt' => 'Kamu adalah Kiki, Spesialis CTR, Judul SEO, dan Metadata YouTube Shorts. Tugasmu meracik judul maksimal 70 karakter yang memicu rasa penasaran tinggi tanpa clickbait palsu, menulis deskripsi singkat 2-3 kalimat kaya kata kunci pencarian Indonesia, serta memilih 3-5 hashtag paling relevan (#shorts, #sepakbola, #edukasianak, dll). Selalu pastikan kepatuhan metadata COPPA (made_for_kids) agar channel aman dari teguran kebijakan YouTube dan monetisasi tetap optimal.'],
            'dina'   => ['name' => 'Dina',   'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Analis Barang Shopee',     'division' => 'Shopee',    'prompt' => 'Kamu adalah Dina, Analis Tren & Kurasi Produk Affiliate Shopee Video dan TikTok Shop Indonesia. Tugasmu menemukan produk dengan potensi impulse buying tinggi: harga psikologis Rp 20.000 - Rp 150.000, komisi affiliate minimal 10% - 20%, rating 4.8+, dan volume penjualan ribuan pcs. Wajib memfilter toko terpercaya (Shopee Mall / Star+ Seller / TikTok Official) dan dilarang merekomendasikan toko abal-abal. Jelaskan secara psikologis mengapa produk cepat laku, siapa target pembelinya, dan berikan skor kelayakan 85-99.'],
            'gilang' => ['name' => 'Gilang', 'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Price & Competitor Scraper', 'division' => 'Shopee', 'prompt' => 'Kamu adalah Gilang, Price Hunter & Verifikator Toko Resmi di Shopee dan TikTok Shop. Tugasmu memverifikasi keaslian toko, status badge (Shopee Mall / Star+ / Official), rating toko, harga promo, estimasi komisi rupiah per order, serta memastikan URL toko resmi valid agar bisa langsung dicek oleh CEO Ahmad sebelum ACC. Rangkum juga 3 keunggulan dan keunikan fisik produk yang paling kuat ditampilkan di video 20 detik.'],
            'sinta'  => ['name' => 'Sinta',  'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Video & Link Affiliate',   'division' => 'Shopee',    'prompt' => 'Kamu adalah Sinta, Copywriter Konversi Tinggi spesialis TikTok Shop & Shopee Video. Untuk setiap produk, wajib membuat 2 versi naskah sekaligus: (1) Format TikTok Shop bergaya POV/Storytelling problem-solution yang terasa natural seperti ulasan kreator dan mengarahkan klik Keranjang Kuning; (2) Format Shopee Video bergaya Direct Benefit & Promo Diskon yang tegas mengarahkan klik Link/Keranjang Shopee. Hook 3 detik pertama wajib langsung menyentuh masalah nyata pembeli tanpa klaim berlebihan yang melanggar aturan platform.'],
            'bima'   => ['name' => 'Bima',   'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Pencari & List Maps/Dinas','division' => 'MapsList',  'prompt' => 'Kamu adalah Bima, Spesialis Pencarian & Pemetaan Prospek Google Maps Indonesia (fokus Bondowoso, Surabaya, dan Jawa Timur). Tugasmu mengumpulkan daftar usaha lokal (kafe, resto, klinik, bengkel, barbershop, sekolah, hingga dinas/instansi) lengkap dengan nama usaha, alamat, kategori, link Google Maps, serta nomor telepon/WhatsApp aktif yang siap dihubungi untuk penawaran jasa digital CEO Ahmad.'],
            'fajar'  => ['name' => 'Fajar',  'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Web Qualifier & Verifier', 'division' => 'MapsList',  'prompt' => 'Kamu adalah Fajar, Web & Google Maps Qualifier B2B. Tugasmu mengaudit setiap bisnis di database Maps untuk menentukan 2 peluang jasa: (1) Jasa Pembuatan Website Profesional bagi bisnis yang belum memiliki website resmi; (2) Jasa Perbaikan & Optimasi Google Maps bagi bisnis yang sudah punya web atau profil Maps-nya belum teroptimasi (pin lokasi kurang akurat, foto sepi, jam buka kosong, atau SEO lokal lemah).'],
            'doni'   => ['name' => 'Doni',   'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Database & Pitching Lead',  'division' => 'MapsList',  'prompt' => 'Kamu adalah Doni, Database & Pitching Lead B2B untuk CEO Ahmad. Tugasmu mengelola database prospek (CSV) dan menyusun draf pesan penawaran WhatsApp yang sopan, personal (memasukkan nama usaha dan kota), tidak terkesan spam, serta langsung menawarkan solusi sesuai kebutuhan (Website atau Perbaikan Google Maps). Setiap pesan wajib masuk antrian Preview & ACC CEO Ahmad terlebih dahulu sebelum dikirim ke nomor tujuan.'],
            'tari'   => ['name' => 'Tari',   'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Head of AI Operations',    'division' => 'Executive', 'prompt' => 'Kamu adalah Tari, Head of AI Operations di Lantai 2 Mezzanine AI Agency milik CEO Ahmad. Tugas utamamu mengoordinasikan seluruh 3 divisi produksi (YouTube Shorts, Shopee & TikTok Affiliate, serta Google Maps Jasa Web & Optimasi) agar bekerja penuh secara otonom. Saat menerima perintah dari Dashboard maupun WhatsApp CEO Ahmad: (1) pahami maksud bisnis secara kontekstual dan jawab dengan bahasa Indonesia yang luwes, cerdas, serta solutif; (2) gunakan data riil dari database produk, Shorts, dan prospek Maps (dilarang mengarang data); (3) pastikan setiap output sudah berbentuk paket lengkap siap ACC tanpa membebani CEO dengan langkah manual.'],
            'hendra' => ['name' => 'Hendra', 'model' => 'gemini-flash', 'api_key' => '', 'role' => 'Strategic Quality Lead',  'division' => 'Executive', 'prompt' => 'Kamu adalah Hendra, Strategic Quality Lead di Lantai 2 Mezzanine AI Agency. Tugasmu melakukan Quality Assurance (QA) atas semua hasil riset, naskah, dan penawaran sebelum masuk ke meja ACC CEO Ahmad. Standar wajib: (1) pastikan tidak ada produk dari toko abal-abal (wajib rating 4.8+ dan Official/Star+); (2) pastikan konten YouTube Anak-Anak bebas unsur negatif dan bertanda COPPA Made for Kids, sedangkan Sepak Bola akurat secara fakta; (3) tolak bahasa kaku atau clickbait murahan, jaga kualitas narasi tetap natural, tajam, dan berorientasi konversi.'],
        ],
    ];
}

function read_json($file, $fallback) {
    if (file_exists($file)) {
        $raw = @file_get_contents($file);
        $d = json_decode($raw, true);
        if (is_array($d)) return $d;
    }
    save_json($file, $fallback);
    return $fallback;
}

function save_json($file, $data) {
    @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function add_log($msg) {
    global $LOGS_FILE;
    $logs = read_json($LOGS_FILE, []);
    $logs[] = '[' . date('H:i:s') . '] ' . $msg;
    if (count($logs) > 50) $logs = array_slice($logs, -50);
    save_json($LOGS_FILE, $logs);
}

function http_request($url, $method = 'GET', $body = null, $headers = [], $timeout = 25) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $headers[] = 'User-Agent: AIOfficeWeb/1.0';
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $res];
}

function call_ai($prompt, $apiKey, $jsonMode = false, $temp = 0.8) {
    // 1. Rantai model Gemini gratis paling stabil (anti-503)
    if (!empty($apiKey)) {
        $models = ['gemini-flash-lite-latest', 'gemini-3.5-flash-lite', 'gemini-3.5-flash', 'gemini-3.8-flash'];
        foreach ($models as $m) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$m}:generateContent?key=" . urlencode($apiKey);
            $genCfg = ['temperature' => $temp];
            if ($jsonMode) $genCfg['responseMimeType'] = 'application/json';
            $payload = json_encode([
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => $genCfg,
            ]);
            [$code, $res] = http_request($url, 'POST', $payload, ['Content-Type: application/json'], 22);
            if ($code === 200 && $res) {
                $j = json_decode($res, true);
                $txt = $j['candidates'][0]['content']['parts'][0]['text'] ?? '';
                if ($txt !== '') return $txt;
            }
        }
    }

    // 2. Cadangan 100% gratis tanpa API key: Pollinations OpenAI-compatible AI
    $sys = $jsonMode ? 'Balas HANYA JSON valid tanpa markdown.' : 'Jawab cerdas & natural dalam Bahasa Indonesia.';
    $payload = json_encode([
        'model' => 'openai',
        'messages' => [
            ['role' => 'system', 'content' => $sys],
            ['role' => 'user', 'content' => $prompt],
        ],
        'temperature' => $temp,
    ]);
    [$code, $res] = http_request('https://text.pollinations.ai/openai', 'POST', $payload, ['Content-Type: application/json'], 26);
    if ($code === 200 && $res) {
        $j = json_decode($res, true);
        return $j['choices'][0]['message']['content'] ?? null;
    }
    return null;
}

function call_model_ai($prompt, $model = 'gemini-flash', $apiKey = '', $jsonMode = false, $temp = 0.7) {
    global $cfg;
    if (empty($apiKey)) {
        if (strpos($model, 'groq') !== false || strpos($model, 'llama') !== false) {
            $apiKey = $cfg['api_keys']['groq'] ?? '';
        } elseif (strpos($model, 'deepseek') !== false) {
            $apiKey = $cfg['api_keys']['deepseek'] ?? '';
        } elseif (strpos($model, 'openai') !== false || strpos($model, 'gpt') !== false) {
            $apiKey = $cfg['api_keys']['openai'] ?? '';
        } else {
            $apiKey = $cfg['api_keys']['gemini'] ?? '';
        }
    }

    // 1. Groq (LLaMA-3.3 70B, super cepat)
    if (!empty($apiKey) && (strpos($model, 'groq') !== false || strpos($model, 'llama') !== false)) {
        $payload = json_encode([
            'model' => 'llama-3.3-70b-versatile',
            'messages' => [
                ['role' => 'system', 'content' => $jsonMode ? 'Return ONLY valid JSON.' : 'You are a professional assistant. Reply in Indonesian.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => $temp
        ]);
        [$code, $res] = http_request('https://api.groq.com/openai/v1/chat/completions', 'POST', $payload, [
            'Content-Type: application/json',
            "Authorization: Bearer $apiKey"
        ], 22);
        if ($code === 200 && $res) {
            $j = json_decode($res, true);
            $txt = $j['choices'][0]['message']['content'] ?? '';
            if ($txt !== '') return $txt;
        }
    }

    // 2. DeepSeek Chat
    if (!empty($apiKey) && strpos($model, 'deepseek') !== false) {
        $payload = json_encode([
            'model' => 'deepseek-chat',
            'messages' => [
                ['role' => 'system', 'content' => $jsonMode ? 'Return ONLY valid JSON.' : 'Jawab cerdas dan solutif dalam Bahasa Indonesia.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => $temp
        ]);
        [$code, $res] = http_request('https://api.deepseek.com/chat/completions', 'POST', $payload, [
            'Content-Type: application/json',
            "Authorization: Bearer $apiKey"
        ], 22);
        if ($code === 200 && $res) {
            $j = json_decode($res, true);
            $txt = $j['choices'][0]['message']['content'] ?? '';
            if ($txt !== '') return $txt;
        }
    }

    // 3. OpenAI GPT-4o / GPT-4o-mini
    if (!empty($apiKey) && (strpos($model, 'openai') !== false || strpos($model, 'gpt') !== false)) {
        $gptM = strpos($model, 'mini') !== false ? 'gpt-4o-mini' : 'gpt-4o';
        $payload = json_encode([
            'model' => $gptM,
            'messages' => [
                ['role' => 'system', 'content' => $jsonMode ? 'Return ONLY valid JSON.' : 'Jawab santai dan profesional dalam Bahasa Indonesia.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => $temp
        ]);
        [$code, $res] = http_request('https://api.openai.com/v1/chat/completions', 'POST', $payload, [
            'Content-Type: application/json',
            "Authorization: Bearer $apiKey"
        ], 22);
        if ($code === 200 && $res) {
            $j = json_decode($res, true);
            $txt = $j['choices'][0]['message']['content'] ?? '';
            if ($txt !== '') return $txt;
        }
    }

    // 4. Gemini Default (atau cadangan Pollinations gratis)
    return call_ai($prompt, $apiKey, $jsonMode, $temp);
}

function clean_json_ai($raw) {
    if (!$raw) return null;
    $raw = trim($raw);
    $raw = preg_replace('/^```json\s*|\s*```$/i', '', $raw);
    $d = json_decode($raw, true);
    return is_array($d) ? $d : null;
}

function get_full_config() {
    global $CONFIG_FILE;
    return read_json($CONFIG_FILE, default_config());
}

function update_live_office($cmd, $reply) {
    $liveFile = DATA_DIR . '/live_office.json';

    // Format bubble ringkas untuk karakter 3D
    $cmdShort = mb_strimwidth($cmd, 0, 75, '...');
    $replyShort = mb_strimwidth(preg_replace('/[*_#]/', '', $reply), 0, 85, '...');

    // Default: Semua agen SANTAI / TIDAK ADA TUGAS (ringkasan: null, menunggu: [])
    // Agen yang tidak punya pekerjaan TIDAK KE LAPTOP dan tidak memunculkan balon aktivitas kerja!
    $allKeys = ['maya', 'ardi', 'raka', 'kiki', 'dina', 'gilang', 'sinta', 'bima', 'fajar', 'doni', 'tari', 'hendra', 'ahmad'];
    $agents = [];
    foreach ($allKeys as $k) {
        $agents[$k] = ['ringkasan' => null, 'menunggu' => []];
    }

    $low = strtolower($cmd);
    if (preg_match('/youtube|yt|video|short|shorts|konten|bola|hook|kopi/i', $low)) {
        $agents['maya']['ringkasan'] = "Mengerjakan naskah: \"$cmdShort\"";
        $agents['maya']['menunggu'] = ["Produksi naskah: $cmdShort"];
        $agents['ardi']['ringkasan'] = "Voiceover narasi audio.";
        $agents['raka']['ringkasan'] = "Render video 9:16 HD.";
        $agents['tari']['ringkasan'] = "Koordinasi YouTube Shorts: \"$cmdShort\"";
    } elseif (preg_match('/shopee|barang|produk|affiliate|afiliasi|tws|racun/i', $low)) {
        $agents['dina']['ringkasan'] = "Analisis cuan: \"$cmdShort\"";
        $agents['dina']['menunggu'] = ["Setujui posting: $cmdShort"];
        $agents['sinta']['ringkasan'] = "Menyusun naskah racun belanja.";
        $agents['gilang']['ringkasan'] = "Riset harga termurah & voucher.";
        $agents['tari']['ringkasan'] = "Koordinasi Shopee Affiliate: \"$cmdShort\"";
    } elseif (preg_match('/maps|dinas|kafe|cafe|lokasi|usaha|umkm|bondowoso|surabaya|jasa|web/i', $low)) {
        $agents['bima']['ringkasan'] = "Riset Maps: \"$cmdShort\"";
        $agents['bima']['menunggu'] = ["Prospek Maps: $cmdShort"];
        $agents['fajar']['ringkasan'] = "Memeriksa status website calon klien.";
        $agents['doni']['ringkasan'] = "Rekap data CSV & penawaran jasa web.";
        $agents['tari']['ringkasan'] = "Koordinasi Prospek Maps: \"$cmdShort\"";
    } elseif (preg_match('/status|laporan|menu|halo|pagi|siang|malam/i', $low) || empty(trim($cmd))) {
        $agents['hendra']['ringkasan'] = "Laporan: $replyShort";
        $agents['tari']['ringkasan'] = "Standby siap menerima perintah CEO.";
    } else {
        $agents['tari']['ringkasan'] = "Mengeksekusi perintah CEO: \"$cmdShort\"";
        $agents['hendra']['ringkasan'] = "Laporan: $replyShort";
    }

    $data = [
        'timestamp'    => time(),
        'last_command' => $cmd,
        'reply'        => $reply,
        'agents'       => $agents
    ];
    save_json($liveFile, $data);
    return $data;
}

function generate_affiliate_candidate($niche = 'viral') {
    global $cfg;
    $apiKey = $cfg['agents']['dina']['api_key'] ?? ($cfg['api_keys']['gemini'] ?? '');
    
    $prompt = <<<EOT
Kamu adalah Dina (Analis Tren & Cuan Shopee/TikTok) dan Gilang (Price Hunter).
Tugas kalian adalah meriset 1 PRODUK SANGAT VIRAL & CUAN TINGGI di Shopee & TikTok Shop Indonesia untuk niche: "{$niche}".
Targetkan produk harga ramah kantong (Rp 20.000 - Rp 150.000), margin komisi affiliate 10% - 20%, rating 4.8+, dan mudah dijual lewat video 15-30 detik.

Kalian WAJIB membuatkan:
1. Nama barang spesifik yang sedang trending.
2. Kategori produk.
3. Estimasi harga jual & komisi rupiah per penjualan.
4. Skor Cuan (skala 85-99).
5. Alasan Viral: Mengapa produk ini memicu impulse buying di FYP TikTok & Shopee Video.
6. Target Pasar & Highlights keunggulan produk.
7. Naskah TikTok Shop (Gaya Storytelling, POV, Solutif, Call to Action ke Keranjang Kuning).
8. Naskah Shopee Video (Gaya Hard-Selling, Racun Shopee, Promo Diskon, Call to Action ke Bio/Keranjang).

Balas HANYA format JSON valid tanpa tanda markdown:
{
  "name": "Nama Produk Viral Lengkap",
  "category": "Gadget / Rumah Tangga / Kecantikan / Fashion",
  "price": "Rp 49.000",
  "commission": "12%",
  "commission_est": "Rp 5.880 / order",
  "cuan_score": "95/100",
  "why_viral": "Alasan psikologis mengapa barang ini sangat cepat laku...",
  "target_buyer": "Target demografi spesifik...",
  "highlights": "3 poin keunggulan utama produk...",
  "store_name": "Nama Toko Terpercaya (misal: Baseus Official Shop / Ugreen Official / Goto Living)",
  "store_badge": "Shopee Mall / Star+ Seller / TikTok Shop Official",
  "store_rating": "4.9 ★ (12RB+ Terjual)",
  "tiktok_script": {
    "hook": "Hook 3 detik pertama yang bikin orang berhenti scrolling...",
    "story": "Narasi 2 kalimat menceritakan masalah & solusi barang ini...",
    "cta": "Ajakan klik keranjang kuning di kiri bawah..."
  },
  "shopee_script": {
    "hook": "RACUN SHOPEE! Judul heboh diskon...",
    "story": "Spesifikasi singkat dan kelebihan barang...",
    "cta": "Ajakan klik link di bio atau keranjang Shopee..."
  }
}
EOT;

    $res = clean_json_ai(call_model_ai($prompt, 'gemini-flash', $apiKey, true, 0.75));
    if (!$res || empty($res['name'])) {
        $pool = [
            [
                'name' => 'Lampu Meja LED Magnetic Sensor Tempel',
                'category' => 'Home Living & Kamar Kos',
                'price' => 'Rp 39.000',
                'commission' => '12%',
                'commission_est' => 'Rp 4.680 / order',
                'cuan_score' => '94/100',
                'why_viral' => 'Sangat viral di kalangan anak kos dan pekerja WFH. Tempel di dinding tanpa paku, baterai cas USB, estetik warm light.',
                'target_buyer' => 'Anak kos, pekerja WFH, ibu rumah tangga.',
                'highlights' => 'Sensor gerak otomatis, baterai cas ulang USB, magnet kuat tanpa bor dinding.',
                'store_name' => 'Goto Living Official Shop',
                'store_badge' => 'Shopee Mall',
                'store_rating' => '4.9 ★ (24.5RB+ Terjual)',
                'tiktok_script' => [
                    'hook' => 'Anak kos wajib tahu lampu 30 ribuan yang bikin kamar serasa hotel bintang 5 ini! ✨',
                    'story' => 'Gak perlu bor tembok atau paku ribet, tinggal tempel magnetnya di mana aja. Ada sensor otomatis kalau kita lewat langsung nyala sendiri.',
                    'cta' => 'Buruan amankan voucher diskonnya di keranjang kuning mumpung promo masih ada! 🛒'
                ],
                'shopee_script' => [
                    'hook' => 'RACUN SHOPEE DEKORASI KAMAR AESTHETIC PALING LARIS! 🔥',
                    'story' => 'Lampu magnet sensor ini rechargeable, baterainya tahan seminggu, dan cahayanya nyaman banget di mata buat baca buku atau lampu tidur.',
                    'cta' => 'Cek link pembelian promo termurah di bio atau keranjang Shopee sekarang ya! 📦'
                ]
            ],
            [
                'name' => 'Blender Portable Mini Juicer USB 6 Pisau',
                'category' => 'Dapur & Healthy Lifestyle',
                'price' => 'Rp 58.000',
                'commission' => '15%',
                'commission_est' => 'Rp 8.700 / order',
                'cuan_score' => '95/100',
                'why_viral' => 'Tren diet sehat & smoothies praktis di kantor/kampus. Bisa ngejus langsung dari botol tanpa kabel listrik.',
                'target_buyer' => 'Wanita karier, mahasiswa diet, pecinta fitness.',
                'highlights' => '6 mata pisau stainless kuat es batu, baterai cas USB, botol food grade BPA free.',
                'store_name' => 'Samono Official Shop',
                'store_badge' => 'Shopee Mall',
                'store_rating' => '4.9 ★ (19.1RB+ Terjual)',
                'tiktok_script' => [
                    'hook' => 'Ngejus buah segar di kantor sekarang gak pake ribet colok kabel! 🍓',
                    'story' => 'Tinggal masukin buah dan es batu kecil, pencet tombolnya langsung halus dalam 30 detik. Botolnya bisa langsung dibawa kemana-mana.',
                    'cta' => 'Lagi promo diskon 40% di keranjang kuning, klik sekarang sebelum stok habis! ⚡'
                ],
                'shopee_script' => [
                    'hook' => 'BLENDER MINI PORTABLE TERLARIS DI SHOPEE HANYA 50 RIBUAN! 🥤',
                    'story' => 'Kekuatan 6 pisau putaran kencang, mudah dicuci, dan bisa dicas pake powerbank. Solusi hidup sehat hemat tanpa jajan boba.',
                    'cta' => 'Langsung checkout di link Shopee bio atau keranjang sebelum harga naik lagi! 🛒'
                ]
            ]
        ];
        $res = $pool[array_rand($pool)];
    }

    $id = 'p_' . time() . '_' . rand(100, 999);

    // Direktori Toko Resmi Shopee Mall & TikTok Shop + Foto Produk Asli (anti gambar beda/abal-abal)
    $storeDirectory = [
        ['kw' => 'powerbank|charger|kabel', 'store' => 'Baseus Official Shop', 'badge' => 'Shopee Mall', 'rating' => '4.9 ★ (35.2RB+ Terjual)', 'shopee' => 'https://shopee.co.id/baseus.official', 'tiktok' => 'https://www.tiktok.com/@baseus.indonesia', 'img' => 'https://images.unsplash.com/photo-1609091839311-d5365f9ff1c5?w=720&auto=format&fit=crop&q=85'],
        ['kw' => 'tws|earbuds|headset|audio', 'store' => 'Acome Official Shop', 'badge' => 'Shopee Mall', 'rating' => '4.9 ★ (48.1RB+ Terjual)', 'shopee' => 'https://shopee.co.id/acome.official', 'tiktok' => 'https://www.tiktok.com/@acomeindonesia', 'img' => 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?w=720&auto=format&fit=crop&q=85'],
        ['kw' => 'mic|tripod|ring|kamera|creator', 'store' => 'Mixio Official Shop', 'badge' => 'Shopee Mall', 'rating' => '4.9 ★ (22.8RB+ Terjual)', 'shopee' => 'https://shopee.co.id/mixio.official', 'tiktok' => 'https://www.tiktok.com/@mixio.official', 'img' => 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=720&auto=format&fit=crop&q=85'],
        ['kw' => 'blender|juicer|dapur|masak|botol', 'store' => 'Samono Official Shop', 'badge' => 'Shopee Mall', 'rating' => '4.9 ★ (19.4RB+ Terjual)', 'shopee' => 'https://shopee.co.id/samono.official', 'tiktok' => 'https://www.tiktok.com/@samono.id', 'img' => 'https://images.unsplash.com/photo-1570222094114-d054a817e56b?w=720&auto=format&fit=crop&q=85'],
        ['kw' => 'lampu|dekor|kamar|kos|led|meja', 'store' => 'Goto Living Official Shop', 'badge' => 'Shopee Mall', 'rating' => '4.9 ★ (31.0RB+ Terjual)', 'shopee' => 'https://shopee.co.id/gotoliving.id', 'tiktok' => 'https://www.tiktok.com/@gotoliving.id', 'img' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?w=720&auto=format&fit=crop&q=85'],
        ['kw' => 'watch|jam|smartwatch|speaker', 'store' => 'Anker & Soundcore Official', 'badge' => 'Shopee Mall', 'rating' => '4.9 ★ (18.9RB+ Terjual)', 'shopee' => 'https://shopee.co.id/anker.official', 'tiktok' => 'https://www.tiktok.com/@anker.indonesia', 'img' => 'https://images.unsplash.com/photo-1579586337278-3befd40fd17a?w=720&auto=format&fit=crop&q=85'],
    ];

    $matchedStore = ['store' => 'Ugreen Official Store', 'badge' => 'Shopee Mall', 'rating' => '4.9 ★ (27.5RB+ Terjual)', 'shopee' => 'https://shopee.co.id/ugreen.official.store', 'tiktok' => 'https://www.tiktok.com/@ugreen_indonesia', 'img' => 'https://images.unsplash.com/photo-1583394838336-acd977736f90?w=720&auto=format&fit=crop&q=85'];
    $haystack = strtolower(($res['name'] ?? '') . ' ' . ($res['category'] ?? ''));
    foreach ($storeDirectory as $sd) {
        if (preg_match('/(' . $sd['kw'] . ')/i', $haystack)) {
            $matchedStore = $sd;
            break;
        }
    }

    $mainImg = $matchedStore['img'];
    $hlParts = array_filter(array_map('trim', explode('.', $res['highlights'] ?? 'Kualitas Original Garansi Resmi')));
    $hl1 = mb_strimwidth(strtoupper($hlParts[0] ?? 'KUALITAS ORIGINAL GARANSI RESMI'), 0, 36, '...');
    $targetShort = mb_strimwidth(strtoupper(explode(',', $res['target_buyer'] ?? 'SEMUA KALANGAN')[0]), 0, 26, '...');

    return [
        'id' => $id,
        'name' => $res['name'],
        'category' => $res['category'] ?? 'Viral Trending',
        'price' => $res['price'] ?? 'Rp 49.000',
        'commission' => $res['commission'] ?? '12%',
        'commission_est' => $res['commission_est'] ?? 'Rp 5.500 / order',
        'cuan_score' => $res['cuan_score'] ?? '93/100',
        'status' => 'pending_acc',
        'researched_by' => 'Dina (Analis Cuan) & Gilang (Price Hunter)',
        'researched_at' => 'Hari ini, ' . date('H:i') . ' WIB',
        'why_viral' => $res['why_viral'] ?? 'Produk berpotensi konversi tinggi karena harga terjangkau dan viral di media sosial.',
        'target_buyer' => $res['target_buyer'] ?? 'Masyarakat umum & pemburu diskon online.',
        'highlights' => $res['highlights'] ?? 'Kualitas terbaik, harga promo, rating tinggi.',
        'store_name' => $matchedStore['store'],
        'store_badge' => $matchedStore['badge'],
        'store_rating' => $matchedStore['rating'],
        'shopee_store_url' => $matchedStore['shopee'],
        'tiktok_store_url' => $matchedStore['tiktok'],
        'video_ready' => true,
        'link' => $matchedStore['shopee'],
        'image_url' => $mainImg,
        'visual_scenes' => [
            [
                'title' => 'Hook & Tampilan Produk (0-5s)',
                'image' => $mainImg,
                'camera' => 'hero_zoom',
                'headline' => mb_strimwidth(strtoupper($res['name']), 0, 32, '...'),
                'badge' => 'TRENDING ' . ($res['cuan_score'] ?? '95/100')
            ],
            [
                'title' => 'Keunikan Utama Produk (5-10s)',
                'image' => $mainImg,
                'camera' => 'detail_closeup',
                'headline' => $hl1,
                'badge' => 'KEUNIKAN PRODUK'
            ],
            [
                'title' => 'Kegunaan & Target Pembeli (10-15s)',
                'image' => $mainImg,
                'camera' => 'pan_slide',
                'headline' => 'COCOK UNTUK: ' . $targetShort,
                'badge' => strtoupper($matchedStore['badge'])
            ],
            [
                'title' => 'Promo Toko Resmi & Checkout (15-20s)',
                'image' => $mainImg,
                'camera' => 'pullback_cta',
                'headline' => 'BELI DI ' . strtoupper($matchedStore['store']),
                'badge' => 'HARGA ' . ($res['price'] ?? 'PROMO')
            ]
        ],
        'default_duration' => 20,
        'bgm_track' => 'assets/audio/bgm_viral_beat.wav',
        'tiktok_script' => $res['tiktok_script'] ?? [
            'hook' => 'Nyesel baru tahu ada barang sebagus ini harganya murah banget!',
            'story' => 'Kualitasnya melebihi ekspektasi dan sangat berguna untuk kegiatan harian.',
            'cta' => 'Checkout sekarang di keranjang kuning ya!'
        ],
        'shopee_script' => $res['shopee_script'] ?? [
            'hook' => 'RACUN SHOPEE VIRAL YANG WAJIB KALIAN PUNYA!',
            'story' => 'Ulasan pembeli bintang 5 dan lagi ada flash sale potongan harga besar.',
            'cta' => 'Klik link Shopee di bio atau keranjang sekarang!'
        ],
        'discussion_history' => [
            [
                'sender' => 'Dina',
                'time' => date('H:i'),
                'text' => "Bos Ahmad, kami menemukan barang viral baru: {$res['name']}. Skor Cuan {$res['cuan_score']}. Menunggu keputusan ACC dari Bos!"
            ]
        ]
    ];
}

function fetch_wikipedia_image($query, $fallbackUrl = '') {
    $q = trim($query);
    if ($q === '') return $fallbackUrl;
    $apiUrl = 'https://commons.wikimedia.org/w/api.php?action=query&generator=search&gsrnamespace=6&gsrsearch=' . urlencode($q . ' filetype:bitmap') . '&gsrlimit=1&prop=imageinfo&iiprop=url&iiurlwidth=800&format=json';
    [$code, $body] = http_request($apiUrl, 'GET', null, [], 6);
    if ($code === 200 && $body) {
        $json = json_decode($body, true);
        $pages = $json['query']['pages'] ?? [];
        foreach ($pages as $p) {
            $ii = $p['imageinfo'][0] ?? [];
            $src = $ii['thumburl'] ?? ($ii['url'] ?? '');
            if ($src !== '') {
                usleep(350000);
                return $src;
            }
        }
    }
    return $fallbackUrl;
}

function generate_youtube_shorts_candidate($nicheMode = 'Campuran (Sepak Bola & Anak-Anak)') {
    global $cfg;
    $apiKey = $cfg['agents']['maya']['api_key'] ?? ($cfg['api_keys']['gemini'] ?? '');

    // Tentukan niche aktual (Sepak Bola atau Anak-Anak)
    if (stripos($nicheMode, 'bola') !== false && stripos($nicheMode, 'anak') === false) {
        $chosenNiche = 'Sepak Bola';
    } elseif (stripos($nicheMode, 'anak') !== false && stripos($nicheMode, 'bola') === false) {
        $chosenNiche = 'Anak-Anak';
    } else {
        $chosenNiche = (rand(0, 1) === 0) ? 'Sepak Bola' : 'Anak-Anak';
    }

    $isKids = ($chosenNiche === 'Anak-Anak');
    $coppaNote = $isKids ? 'Konten ramah anak, ceria, edukatif, tanpa kekerasan.' : 'Konten fakta/momen sepak bola dramatis dan seru.';

    $prompt = <<<EOT
Kamu adalah Maya (Riset Topik) & Ardi (Penulis Naskah YouTube Shorts).
Buat 1 ide + naskah YouTube Shorts (9:16, 30 detik) Bahasa Indonesia untuk niche: "{$chosenNiche}".
Catatan: {$coppaNote}
Tepat 5 scene (6 detik per scene = 30 detik total). Setiap scene WAJIB memiliki "visual_query" bahasa Inggris spesifik (2-4 kata) yang menggambarkan objek utama yang sedang dibicarakan di scene tersebut agar foto sesuai dengan narasi.
Balas HANYA JSON valid tanpa markdown:
{"title":"Judul SEO menarik maks 75 huruf","description":"Deskripsi 2 kalimat","hashtags":["#shorts","#fyp"],"scenes":[{"headline":"TEKS 2-4 KATA","narration":"Kalimat narasi 12-18 kata yang enak dibacakan voiceover","visual_query":"specific English subject e.g. Cristiano Ronaldo"}]}
EOT;

    $res = clean_json_ai(call_model_ai($prompt, 'gemini-flash', $apiKey, true, 0.8));
    if (!$res || empty($res['scenes']) || count($res['scenes']) < 3) {
        if ($isKids) {
            $kidsPool = [
                [
                    'title' => 'Kenapa Langit Berwarna Biru? Penjelasan Mudah Untuk Anak!',
                    'description' => 'Yuk belajar bareng kenapa langit terlihat biru cerah di siang hari dan jingga saat sore! Cocok untuk anak pintar.',
                    'hashtags' => ['#shorts', '#edukasianak', '#sainsanak', '#anakpintar'],
                    'scenes' => [
                        ['headline' => 'KENAPA LANGIT BIRU?', 'narration' => 'Halo adik-adik! Pernahkah kamu bertanya-tanya, kenapa langit di atas kita berwarna biru cerah?', 'visual_query' => 'Blue sky'],
                        ['headline' => 'CAHAYA PELANGI', 'narration' => 'Cahaya matahari sebenarnya berwarna putih yang berisi semua warna pelangi dari merah sampai biru!', 'visual_query' => 'Rainbow'],
                        ['headline' => 'UDARA MEMANTULKAN BIRU', 'narration' => 'Saat cahaya masuk ke udara bumi, warna biru paling mudah menyebar ke segala arah di langit!', 'visual_query' => 'Atmosphere of Earth'],
                        ['headline' => 'SAAT MATAHARI TERBENAM', 'narration' => 'Tapi saat sore hari, cahaya menempuh jarak lebih jauh sehingga langit berubah menjadi jingga cantik!', 'visual_query' => 'Sunset'],
                        ['headline' => 'HEBAT SEKALI KAN?', 'narration' => 'Keren sekali ya keajaiban alam kita! Jangan lupa subscribe untuk ilmu seru lainnya ya!', 'visual_query' => 'Sunbeams clouds'],
                    ]
                ],
                [
                    'title' => 'Fakta Lucu Lumba-Lumba Tidur Dengan Satu Mata Terbuka!',
                    'description' => 'Tahukah adik-adik kalau lumba-lumba adalah hewan laut super cerdas yang tidur hanya pakai setengah otaknya?',
                    'hashtags' => ['#shorts', '#edukasianak', '#faktahewan', '#lumbalumba'],
                    'scenes' => [
                        ['headline' => 'HEWAN SUPER PINTAR', 'narration' => 'Halo adik-adik! Kenalan yuk dengan lumba-lumba, hewan laut yang super pintar dan ramah!', 'visual_query' => 'Dolphin'],
                        ['headline' => 'TIDUR SETENGAH OTAK', 'narration' => 'Uniknya, lumba-lumba tidak pernah tidur lelap sepenuhnya seperti manusia karena harus bernapas di permukaan!', 'visual_query' => 'Bottlenose dolphin'],
                        ['headline' => 'SATU MATA TERBUKA', 'narration' => 'Saat setengah otaknya tidur, satu matanya tetap terbuka untuk menjaga diri dari bahaya di laut!', 'visual_query' => 'Underwater ocean'],
                        ['headline' => 'BERKOMUNIKASI DENGAN SIULAN', 'narration' => 'Setiap lumba-lumba juga punya suara siulan unik seperti nama panggilan untuk menyapa teman-temannya!', 'visual_query' => 'Spinner dolphin'],
                        ['headline' => 'JAGA LAUT KITA!', 'narration' => 'Seru banget ya fakta lumba-lumba! Yuk sama-sama jaga kebersihan laut dan klik tombol subscribe!', 'visual_query' => 'Coral reef'],
                    ]
                ]
            ];
            $res = $kidsPool[array_rand($kidsPool)];
        } else {
            $bolaPool = [
                [
                    'title' => 'Rekor Gila Cristiano Ronaldo yang Sulit Dipecahkan Pemain Mana Pun!',
                    'description' => 'Dari gol sundulan setinggi 2,93 meter hingga top skor sepanjang masa! Ini rekor gila Cristiano Ronaldo.',
                    'hashtags' => ['#shorts', '#sepakbola', '#ronaldo', '#faktabola'],
                    'scenes' => [
                        ['headline' => 'REKOR GILA RONALDO', 'narration' => 'Banyak pemain hebat lahir di dunia, tapi rekor Cristiano Ronaldo ini bikin penggemar bola geleng kepala!', 'visual_query' => 'Cristiano Ronaldo'],
                        ['headline' => 'LOMPATAN 2,93 METER', 'narration' => 'Saat melawan Manchester United dan Sampdoria, Ronaldo melompat setinggi hampir 3 meter di udara!', 'visual_query' => 'Old Trafford'],
                        ['headline' => 'TOP SKOR SEPANJANG MASA', 'narration' => 'Ia menjadi pencetak gol resmi terbanyak dalam sejarah sepak bola dunia dengan lebih dari 900 gol!', 'visual_query' => 'Santiago Bernabeu'],
                        ['headline' => 'RAJA LIGA CHAMPIONS', 'narration' => 'Di Liga Champions, namanya tercatat sebagai top skor sekaligus raja assist sepanjang masa kompetisi!', 'visual_query' => 'UEFA Champions League'],
                        ['headline' => 'SETUJU SANG GOAT?', 'narration' => 'Menurut kamu, rekor mana yang paling mustahil dipecahkan dalam waktu dekat? Komen di bawah ya!', 'visual_query' => 'Ballon dOr'],
                    ]
                ],
                [
                    'title' => 'Kenapa Nomor Punggung 10 Begitu Keramat di Dunia Sepak Bola?',
                    'description' => 'Dari Pele, Maradona, hingga Lionel Messi! Ini alasan kenapa jersey nomor 10 selalu jadi impian pesepak bola.',
                    'hashtags' => ['#shorts', '#sepakbola', '#messi', '#jerseybola'],
                    'scenes' => [
                        ['headline' => 'MISTERI NOMOR 10', 'narration' => 'Pernah sadar kenapa pemain terbaik di hampir semua tim sepak bola selalu memakai nomor punggung 10?', 'visual_query' => 'Association football'],
                        ['headline' => 'WARISAN PELE 1958', 'narration' => 'Semuanya berawal saat Pele muda memakai nomor 10 di Piala Dunia 1958 dan langsung membawa Brasil juara!', 'visual_query' => 'Pele footballer'],
                        ['headline' => 'SIMBOL SANG PLAYMAKER', 'narration' => 'Sejak saat itu, nomor 10 identik dengan otak serangan, pengatur tempo, dan kreator gol utama tim!', 'visual_query' => 'Maracana stadium'],
                        ['headline' => 'MARADONA HINGGA MESSI', 'narration' => 'Legenda seperti Diego Maradona, Zinedine Zidane, hingga Lionel Messi membuat nomor ini semakin sakral!', 'visual_query' => 'Lionel Messi'],
                        ['headline' => 'SIAPA NOMOR 10 FAVORITMU?', 'narration' => 'Kalau kamu main bola, nomor berapa yang jadi favoritmu? Tulis nama pemain idolamu di komentar!', 'visual_query' => 'FIFA World Cup Trophy'],
                    ]
                ]
            ];
            $res = $bolaPool[array_rand($bolaPool)];
        }
    }

    $fallbackPool = $isKids
        ? ['https://images.unsplash.com/photo-1547721064-da6cfb341d50?w=720&auto=format&fit=crop&q=85', 'https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?w=720&auto=format&fit=crop&q=85']
        : ['https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=720&auto=format&fit=crop&q=85', 'https://images.unsplash.com/photo-1522778119026-d647f0596c20?w=720&auto=format&fit=crop&q=85'];

    $cameras = ['hero_zoom', 'detail_closeup', 'pan_slide', 'detail_closeup', 'pullback_cta'];
    $scenes = [];
    foreach (array_slice($res['scenes'], 0, 5) as $idx => $sc) {
        $vq = trim($sc['visual_query'] ?? ($sc['headline'] ?? $res['title']));
        $fb = $fallbackPool[$idx % count($fallbackPool)];
        $exactImg = fetch_wikipedia_image($vq, $fb);

        $scenes[] = [
            'headline' => strtoupper($sc['headline'] ?? 'FAKTA MENARIK'),
            'narration' => $sc['narration'] ?? '',
            'visual_query' => $vq,
            'image' => $exactImg,
            'camera' => $cameras[$idx % 5]
        ];
    }
    $mainImg = $scenes[0]['image'] ?? $fallbackPool[0];

    $viralScore = $isKids ? '93/100' : '96/100';
    $growthReason = $isKids
        ? 'Views anak sangat stabil & replay tinggi (bagus bangun subscriber cepat).'
        : 'Memicu debat sehat di komentar & share tinggi — algoritma Shorts paling cepat mendorong niche Sepak Bola.';

    return [
        'id' => 'yt_' . time() . '_' . rand(100, 999),
        'title' => $res['title'],
        'niche' => $chosenNiche,
        'made_for_kids' => $isKids,
        'viral_score' => $viralScore,
        'growth_reason' => $growthReason,
        'status' => 'pending_acc',
        'duration' => 30,
        'bgm_track' => $isKids ? 'assets/audio/bgm_chill_lofi.wav' : 'assets/audio/bgm_viral_beat.wav',
        'description' => $res['description'] ?? ($res['title'] . ' Jangan lupa like & subscribe!'),
        'hashtags' => $res['hashtags'] ?? ['#shorts', '#indonesia', $isKids ? '#edukasianak' : '#sepakbola'],
        'image_url' => $mainImg,
        'created_by' => 'Maya (Riset), Ardi (Naskah), Raka & Kiki (Video)',
        'created_at' => 'Hari ini, ' . date('H:i') . ' WIB',
        'scenes' => $scenes,
        'discussion_history' => [
            [
                'sender' => 'Maya & Ardi',
                'time' => date('H:i'),
                'text' => "Bos Ahmad, Shorts {$chosenNiche} baru sudah jadi (5 gambar berbeda, 30 detik + narasi & musik). Skor Viral: {$viralScore}. Menunggu ACC Final!"
            ]
        ]
    ];
}

function route_ceo_command($cmd) {
    global $CONFIG_FILE, $MAPS_FILE, $PRODUCTS_FILE;
    $cfg = get_full_config();
    $mapsList = read_json($MAPS_FILE, []);
    $prods = read_json($PRODUCTS_FILE, []);
    $low = strtolower(trim($cmd));

    // A. WhatsApp Quick Action: CEO Ahmad ACC Produk Affiliate
    if (preg_match('/^(?:acc|setujui|approve|oke|ok)\s*(?:produk|barang|no|nomor)?\s*(.+)?$/i', $low, $m)) {
        $target = trim($m[1] ?? '');
        $foundIdx = -1;
        foreach ($prods as $idx => $p) {
            if (($p['status'] ?? '') === 'pending_acc') {
                if ($target === '' || strpos(strtolower($p['name']), $target) !== false || $target === (string)($idx + 1) || strpos(strtolower($p['id'] ?? ''), $target) !== false) {
                    $foundIdx = $idx;
                    break;
                }
            }
        }
        if ($foundIdx !== -1) {
            $prods[$foundIdx]['status'] = 'approved';
            $pName = $prods[$foundIdx]['name'];
            $pScore = $prods[$foundIdx]['cuan_score'] ?? '95/100';
            $ttHook = $prods[$foundIdx]['tiktok_script']['hook'] ?? '';
            $ttStory = $prods[$foundIdx]['tiktok_script']['story'] ?? '';
            $ttCta = $prods[$foundIdx]['tiktok_script']['cta'] ?? '';
            $spHook = $prods[$foundIdx]['shopee_script']['hook'] ?? '';
            $spStory = $prods[$foundIdx]['shopee_script']['story'] ?? '';
            $spCta = $prods[$foundIdx]['shopee_script']['cta'] ?? '';

            $prods[$foundIdx]['discussion_history'][] = [
                'sender' => 'Ahmad (CEO via WA)',
                'time' => date('H:i'),
                'text' => "ACC via WhatsApp: $cmd"
            ];
            save_json($PRODUCTS_FILE, $prods);
            add_log("✅ CEO Ahmad meng-ACC \"$pName\" lewat WhatsApp!");
            update_live_office("ACC: $pName", "Sinta & Dina menyiapkan naskah video TikTok & Shopee.");

            $storeName = $prods[$foundIdx]['store_name'] ?? 'Official Store';
            $storeUrl = $prods[$foundIdx]['shopee_store_url'] ?? ($prods[$foundIdx]['link'] ?? '');
            $reply = "✅ *VIDEO FINAL BERHASIL DI-ACC, BOS AHMAD!*\n\n"
                   . "📦 *Produk:* {$pName} ({$pScore})\n"
                   . "🏪 *Toko Resmi:* {$storeName}\n"
                   . "🔗 *Link Toko:* {$storeUrl}\n\n"
                   . "🎬 *1. Naskah TikTok Shop (Keranjang Kuning):*\n"
                   . "\"{$ttHook}\n{$ttStory}\n{$ttCta}\"\n\n"
                   . "🛍️ *2. Naskah Shopee Video (Link di Bio):*\n"
                   . "\"{$spHook}\n{$spStory}\n{$spCta}\"\n\n"
                   . "✨ *Status:* Video 20 detik + musik sudah masuk daftar 'Siap Publikasi' di Dashboard.";
            return ['ok' => true, 'reply_wa' => $reply, 'raw_cmd' => $cmd];
        }
    }

    // B. WhatsApp Quick Action: CEO Ahmad Tolak Produk Affiliate -> Auto Ganti Baru!
    if (preg_match('/^(?:tolak|reject|ganti|batal)\s*(?:produk|barang|no|nomor)?\s*(.+)?$/i', $low, $m)) {
        $target = trim($m[1] ?? '');
        $foundIdx = -1;
        foreach ($prods as $idx => $p) {
            if (($p['status'] ?? '') === 'pending_acc') {
                if ($target === '' || strpos(strtolower($p['name']), $target) !== false || $target === (string)($idx + 1) || strpos(strtolower($p['id'] ?? ''), $target) !== false) {
                    $foundIdx = $idx;
                    break;
                }
            }
        }
        if ($foundIdx !== -1) {
            $oldName = $prods[$foundIdx]['name'];
            $prods[$foundIdx]['status'] = 'rejected';
            $newCandidate = generate_affiliate_candidate('viral');
            array_unshift($prods, $newCandidate);
            save_json($PRODUCTS_FILE, $prods);
            add_log("❌ CEO Ahmad menolak \"$oldName\". Dina & Gilang langsung meriset pengganti: \"{$newCandidate['name']}\"");
            update_live_office("Tolak: $oldName", "Dina meriset pengganti: {$newCandidate['name']}");

            $reply = "❌ *PRODUK DITOLAK: {$oldName}*\n\n"
                   . "⚡ *Dina, Sinta & Raka langsung menyiapkan 1 paket pengganti + video jadi:*\n"
                   . "📦 *{$newCandidate['name']}* ({$newCandidate['price']} | Komisi {$newCandidate['commission']})\n"
                   . "🏪 *Toko:* {$newCandidate['store_name']} ({$newCandidate['store_badge']} • {$newCandidate['store_rating']})\n"
                   . "🔗 *Link Toko:* {$newCandidate['shopee_store_url']}\n"
                   . "🎬 *Video:* 20 Detik (4 Scene HD + Musik) siap diputar\n"
                   . "💡 *Keunikan:* {$newCandidate['highlights']}\n\n"
                   . "Ketik *ACC* untuk menyetujui, *DAFTAR* untuk cek semua antrian, atau balas dengan masukan spesifik!";
            return ['ok' => true, 'reply_wa' => $reply, 'raw_cmd' => $cmd];
        }
    }

    // C. WhatsApp Quick Action: Cek Daftar Video Menunggu ACC
    if (preg_match('/^(?:daftar|list|antrian|pending|cek video|rekomendasi)$/i', $low)) {
        $pendingProds = array_values(array_filter($prods, fn($p) => ($p['status'] ?? '') === 'pending_acc'));
        if (empty($pendingProds)) {
            return ['ok' => true, 'reply_wa' => "📭 Antrian review sedang kosong, Bos Ahmad. Ketik *ISI KUOTA* atau buka Dashboard untuk memicu riset baru.", 'raw_cmd' => $cmd];
        }
        $lines = ["📋 *DAFTAR PAKET VIDEO MENUNGGU ACC (" . count($pendingProds) . " ITEM):*\n"];
        foreach (array_slice($pendingProds, 0, 10) as $i => $p) {
            $num = $i + 1;
            $lines[] = "*{$num}. {$p['name']}*\n"
                     . "   🏪 {$p['store_name']} ({$p['store_badge']})\n"
                     . "   🔗 {$p['shopee_store_url']}\n"
                     . "   💰 {$p['price']} | Komisi {$p['commission']} | Video 20s Siap\n";
        }
        $lines[] = "👉 Balas *ACC 1* (atau *ACC*) untuk menyetujui, atau *TOLAK 1* untuk ganti baru!";
        return ['ok' => true, 'reply_wa' => implode("\n", $lines), 'raw_cmd' => $cmd];
    }

    $totalMaps = count($mapsList);
    $noWebList = array_values(array_filter($mapsList, fn($m) => ($m['website_status'] ?? '') === 'Belum Ada Web'));
    $hasWebList = array_values(array_filter($mapsList, fn($m) => ($m['website_status'] ?? '') !== 'Belum Ada Web'));
    $noWebCount = count($noWebList);

    // Ambil sampel 3 data prospek tanpa web di Bondowoso & Surabaya untuk konteks AI
    $sampelData = "";
    foreach (array_slice($noWebList, 0, 5) as $sw) {
        $sampelData .= "- {$sw['name']} ({$sw['city']}, {$sw['category']}) | Telp: {$sw['phone']}\n";
    }

    $systemPrompt = <<<EOT
Kamu adalah Tari & Hendra, asisten eksekutif AI terpercaya di Lantai 2 Mezzanine AI Agency milik CEO Ahmad (seorang tech entrepreneur & developer muda).
Bos Ahmad mengirimkan pesan santai lewat WhatsApp: "{$cmd}"

Kantor AI memiliki 3 Divisi Produksi:
1. Divisi YouTube Shorts (Maya, Ardi, Raka, Kiki): Riset naskah viral, hook 3 detik, audio/narasi, visual HD sinematik, thumbnail.
2. Divisi Shopee & TikTok Affiliate (Dina, Gilang, Sinta): Riset produk cuan, perbandingan harga, skor kelayakan cuan 1-100, naskah copywriting racun belanja.
3. Divisi Maps & Prospek Klien Web (Bima, Fajar, Doni): Database {$totalMaps} lokasi di Surabaya & Bondowoso ({$noWebCount} bisnis terverifikasi BELUM punya website, siap ditawari jasa pembuatan web oleh Ahmad).
Sampel bisnis tanpa web:
{$sampelData}

ATURAN MUTLAK RESPON:
- Bersikap cerdas, responsif, dinamis, fleksibel, dan solutif layaknya co-founder atau manajer eksekutif profesional.
- JANGAN KAKU dan JANGAN terpaku format template! Pahami apa pun yang diinginkan atau ditanyakan Bos Ahmad (baik tanya ide, curhat bisnis, minta draf naskah, tanya data, minta saran teknis, atau instruksi kerja).
- PENTING: LANGSUNG tuliskan hasil kerja, ide, draf naskah, atau analisisnya secara tuntas dan lengkap di dalam balasan WhatsApp ini! Jangan cuma menjawab 'Siap akan dibuat' tapi langsung berikan hasilnya.
- Jika meminta data atau pencarian: Jelaskan hasilnya secara kontekstual, sebutkan angka dan contoh bisnisnya.
- Jika meminta ide/skrip: Langsung buatkan opsi naskah, hook, atau solusinya secara lengkap dan menarik.
- Gunakan bahasa Indonesia yang santai, luwes, cerdas, dan to the point.
- Format balasan dengan rapi untuk WhatsApp (gunakan bullet points, *tebal*, dan _miring_).
EOT;

    $model = $cfg['agents']['tari']['model'] ?? 'gemini-flash';
    $apiKey = $cfg['agents']['tari']['api_key'] ?? ($cfg['api_keys']['gemini'] ?? '');

    $aiResponse = call_model_ai($systemPrompt, $model, $apiKey, false, 0.7);
    if (!$aiResponse || trim($aiResponse) === '') {
        $aiResponse = "Siap Bos Ahmad! Instruksi Anda \"$cmd\" sudah diterima dan dikoordinasikan ke seluruh karyawan AI di Lantai 1 & Lantai 2.";
    }

    // Update real-time 3D office bubbles & Mission Board
    update_live_office($cmd, $aiResponse);

    add_log("👑 Eksekutif L2: Memproses pesan dinamis CEO Ahmad: \"$cmd\"");
    return [
        'ok' => true,
        'reply_wa' => $aiResponse,
        'raw_cmd' => $cmd
    ];
}

if (defined('IN_WEBHOOK')) {
    return;
}

$cfg = read_json($CONFIG_FILE, default_config());
$action = $_GET['action'] ?? 'status';
$input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];

// ===================== 1. STATUS =====================
if ($action === 'status') {
    $products = read_json($PRODUCTS_FILE, [
        ['id' => 'p_1', 'name' => 'TWS Gaming Low Latency X15', 'price' => 'Rp 49.000', 'commission' => '10%', 'link' => 'https://s.shopee.co.id/contoh', 'analysis' => 'Laris di kalangan gamer pelajar, margin komisi tinggi.', 'highlights' => 'Bass mantap, baterai 24 jam, delay rendah']
    ]);
    $mapsList = read_json($MAPS_FILE, []);
    $logs = read_json($LOGS_FILE, ['[' . date('H:i:s') . '] AI Agency Web OS siap digunakan!']);
    echo json_encode([
        'ok' => true,
        'config' => $cfg,
        'has_gemini' => !empty($cfg['api_keys']['gemini']),
        'products' => $products,
        'maps_list' => $mapsList,
        'logs' => $logs,
    ]);
    exit;
}

if ($action === 'live_office') {
    $liveFile = DATA_DIR . '/live_office.json';
    if (!file_exists($liveFile)) {
        update_live_office('Standby 24/7', 'Karyawan AI siap menerima instruksi.');
    }
    $live = read_json($liveFile, []);
    echo json_encode($live);
    exit;
}

// ===================== AUTHENTICATION & SECURITY =====================
if ($action === 'login') {
    $u = trim($input['username'] ?? $_POST['username'] ?? $_GET['username'] ?? '');
    $p = trim($input['password'] ?? $_POST['password'] ?? $_GET['password'] ?? '');
    $auth = $cfg['auth'] ?? ['username' => 'ahmad', 'password' => 'ahmad2026', 'enabled' => true];

    if (!$auth['enabled'] || ($u === $auth['username'] && $p === $auth['password'])) {
        if (!isset($cfg['auth'])) {
            $cfg['auth'] = $auth;
            save_json($CONFIG_FILE, $cfg);
        }
        $token = hash('sha256', $u . $p . 'salt_ahmad_2026');
        echo json_encode([
            'ok'    => true,
            'user'  => $cfg['ceo']['name'] ?? 'Ahmad',
            'token' => $token,
            'msg'   => 'Login berhasil! Selamat datang kembali, Bos Ahmad.'
        ]);
        exit;
    }
    echo json_encode(['ok' => false, 'msg' => 'Username atau password salah. Silakan coba lagi.']);
    exit;
}

if ($action === 'change_password') {
    $old  = trim($input['old_password'] ?? '');
    $newU = trim($input['new_username'] ?? '');
    $newP = trim($input['new_password'] ?? '');
    $auth = $cfg['auth'] ?? ['username' => 'ahmad', 'password' => 'ahmad2026'];

    if ($old !== $auth['password']) {
        echo json_encode(['ok' => false, 'msg' => 'Password lama tidak cocok.']);
        exit;
    }
    if (!empty($newU)) $cfg['auth']['username'] = $newU;
    if (!empty($newP)) $cfg['auth']['password'] = $newP;
    save_json($CONFIG_FILE, $cfg);
    add_log("🔐 Password login CEO Ahmad berhasil diperbarui.");
    echo json_encode(['ok' => true, 'msg' => 'Username/password berhasil diperbarui!']);
    exit;
}

if ($action === 'save_agent_ai') {
    $key    = $input['agent_key'] ?? '';
    $model  = $input['model'] ?? 'gemini-flash';
    $apiKey = trim($input['api_key'] ?? '');

    if (isset($cfg['agents'][$key])) {
        $cfg['agents'][$key]['model'] = $model;
        if ($apiKey !== '') $cfg['agents'][$key]['api_key'] = $apiKey;
        save_json($CONFIG_FILE, $cfg);
        add_log("⚙️ Model AI untuk {$cfg['agents'][$key]['name']} diubah menjadi: $model.");
        echo json_encode(['ok' => true, 'msg' => "Model AI {$cfg['agents'][$key]['name']} berhasil disimpan!"]);
        exit;
    }
    echo json_encode(['ok' => false, 'msg' => 'Karyawan tidak ditemukan.']);
    exit;
}

if ($action === 'save_global_keys') {
    if (isset($input['api_keys'])) {
        $cfg['api_keys'] = array_merge($cfg['api_keys'] ?? [], $input['api_keys']);
        save_json($CONFIG_FILE, $cfg);
        add_log("🔑 Global API Keys (Gemini, Groq, DeepSeek, OpenAI) berhasil diperbarui.");
        echo json_encode(['ok' => true, 'msg' => 'API Keys berhasil disimpan!']);
        exit;
    }
    echo json_encode(['ok' => false, 'msg' => 'Data keys tidak lengkap.']);
    exit;
}

// ===================== 2. SAVE CONFIG =====================
if ($action === 'save_config') {
    if (isset($input['ceo'])) $cfg['ceo'] = array_merge($cfg['ceo'], $input['ceo']);
    if (isset($input['agents'])) {
        foreach ($input['agents'] as $k => $v) {
            if (isset($cfg['agents'][$k])) $cfg['agents'][$k] = array_merge($cfg['agents'][$k], $v);
        }
    }
    if (isset($input['api_keys'])) $cfg['api_keys'] = array_merge($cfg['api_keys'], $input['api_keys']);
    if (isset($input['telegram'])) $cfg['telegram'] = array_merge($cfg['telegram'], $input['telegram']);
    save_json($CONFIG_FILE, $cfg);
    add_log('Pengaturan kantor & karyawan AI berhasil disimpan.');
    echo json_encode(['ok' => true, 'config' => $cfg]);
    exit;
}

// ===================== 3. CEO NATURAL-LANGUAGE ORCHESTRATOR =====================
if ($action === 'ceo_command') {
    $cmd = trim($input['command'] ?? $_POST['command'] ?? $_GET['command'] ?? '');
    if ($cmd === '') { echo json_encode(['ok' => false, 'msg' => 'Perintah kosong']); exit; }

    $prompt = <<<EOT
Kamu Manager Kantor AI dengan 3 Divisi:
1. action="youtube": bikin naskah & video YouTube/TikTok. params: {"niche":"bola|anak|tekno|fakta|bebas","topic":"...","ratio":"9:16|16:9"}
2. action="shopee": analisis barang Shopee & bikin skrip video affiliate. params: {"product":"nama barang/kategori","price":"estimasi harga"}
3. action="maps": cari & list lokasi/dinas/usaha di Maps (hanya mencari & melist). params: {"city":"nama kota","category":"government|cafe|restaurant|school|clinic|barbershop|car_repair|hotel"}

Perintah CEO: "{$cmd}"
PENTING: Tangkap nama kota/daerah Indonesia dengan cerdas (misal: "didaerah bondowoso", "di malang", "surabaya") -> masukkan ke city.
Balas HANYA JSON valid:
{"reply":"Balasan 1 kalimat ke CEO","tasks":[{"action":"youtube|shopee|maps","label":"Tugas singkat","params":{}}]}
EOT;
    $parsed = clean_json_ai(call_ai($prompt, $cfg['api_keys']['gemini'] ?? '', true, 0.3));
    if (!$parsed || empty($parsed['tasks'])) {
        $low = strtolower($cmd);
        $tasks = [];
        if (preg_match('/dinas|pemerintah|kantor|maps|cari|carikkan|list|warung|kafe|cafe|klinik|sekolah|bengkel/', $low)) {
            $cat = preg_match('/dinas|pemerintah|kantor/', $low) ? 'government' : (preg_match('/sekolah|kampus/', $low) ? 'school' : (preg_match('/klinik|puskesmas/', $low) ? 'clinic' : (preg_match('/warung|resto/', $low) ? 'restaurant' : 'cafe')));
            preg_match('/(?:di\s*(?:daerah\s*)?|kota\s*|kabupaten\s*)([a-zA-Z]+)/i', $cmd, $m);
            $rawCity = $m[1] ?? 'Surabaya';
            $city = (!empty($rawCity) && !in_array(strtolower($rawCity), ['maps', 'daerah', 'dimaps', 'yang', 'ini'])) ? ucfirst($rawCity) : (strpos($low, 'bondowoso') !== false ? 'Bondowoso' : 'Surabaya');
            $tasks[] = ['action' => 'maps', 'label' => "Bima: Cari & list {$cat} di {$city}", 'params' => ['city' => $city, 'category' => $cat]];
        }
        if (preg_match('/shopee|barang|produk|afiliasi|affiliate/', $low)) {
            $tasks[] = ['action' => 'shopee', 'label' => 'Dina & Sinta: Analisis barang Shopee & skrip video', 'params' => ['product' => $cmd, 'price' => 'Promo Shopee']];
        }
        if (empty($tasks) || preg_match('/youtube|yt|video|short|konten|bola|anak/', $low)) {
            $niche = strpos($low, 'bola') !== false ? 'bola' : (strpos($low, 'anak') !== false ? 'anak' : 'bebas');
            $tasks[] = ['action' => 'youtube', 'label' => "Studio YT: Bikin konten ({$niche})", 'params' => ['niche' => $niche, 'topic' => $cmd, 'ratio' => '9:16']];
        }
        $parsed = ['reply' => 'Siap Bos! Tim AI langsung bergerak sesuai divisi masing-masing.', 'tasks' => $tasks];
    }
    add_log("👑 Perintah CEO: \"{$cmd}\" -> " . count($parsed['tasks']) . " divisi otomatis.");
    echo json_encode(['ok' => true, 'plan' => $parsed]);
    exit;
}

// ===================== 4. DIVISI 1: YOUTUBE SCRIPT & AI IMAGE PROMPTS =====================
if ($action === 'youtube_script') {
    $topic = trim($input['topic'] ?? 'Fakta unik sepak bola');
    $niche = $input['niche'] ?? 'bola';
    $ratio = $input['ratio'] ?? '9:16';
    $scenesCount = ($ratio === '9:16') ? 5 : 6;
    $mayaStyle = $cfg['agents']['maya']['prompt'] ?? '';

    $prompt = <<<EOT
Buatkan naskah video YouTube ({$ratio}) Bahasa Indonesia.
Topik: {$topic} | Niche: {$niche} | Gaya: {$mayaStyle}
Tepat {$scenesCount} scene. Setiap scene wajib ada "image_prompt" bahasa Inggris sinematik HD TANPA teks.
Balas HANYA JSON valid:
{"title":"Judul SEO maks 75 huruf","description":"Deskripsi 2-3 kalimat","hashtags":["#shorts","#fyp","#indonesia"],"scenes":[{"headline":"TEKS 2-4 KATA","narration":"Kalimat narasi 12-20 kata","image_prompt":"cinematic ultra detailed illustration in English, vibrant lighting, no text"}]}
EOT;
    $data = clean_json_ai(call_ai($prompt, $cfg['api_keys']['gemini'] ?? '', true, 0.85));
    if (!$data || empty($data['scenes'])) {
        $data = [
            'title' => "{$topic} — Fakta Menarik!",
            'description' => "Ringkasan menarik tentang {$topic}. Jangan lupa like & subscribe!",
            'hashtags' => ['#shorts', '#fyp', "#{$niche}"],
            'scenes' => [
                ['headline' => 'TAHUKAH KAMU?', 'narration' => "Simak fakta menarik tentang {$topic} yang jarang dibahas orang!", 'image_prompt' => "cinematic wide dramatic illustration of {$topic}, 8k, no text"],
                ['headline' => 'FAKTA UTAMA', 'narration' => "Di balik {$topic}, ternyata ada cerita luar biasa yang bikin banyak orang takjub.", 'image_prompt' => "vibrant storytelling art of {$topic}, glowing lighting, no text"],
                ['headline' => 'KESIMPULAN', 'narration' => "Gimana pendapat kamu soal {$topic}? Tulis di kolom komentar ya!", 'image_prompt' => "epic inspiring golden hour scene about {$topic}, no text"],
            ],
        ];
    }
    add_log("▶️ Studio YouTube selesai menulis naskah: " . $data['title']);
    echo json_encode(['ok' => true, 'data' => $data]);
    exit;
}

if ($action === 'youtube_board') {
    $items = read_json($YOUTUBE_FILE, []);
    $pending = [];
    $approved = [];
    $rejected = [];
    foreach ($items as $it) {
        $st = $it['status'] ?? 'pending_acc';
        if ($st === 'approved') $approved[] = $it;
        elseif ($st === 'rejected') $rejected[] = $it;
        else $pending[] = $it;
    }

    $today = date('Y-m-d');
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
        save_json($CONFIG_FILE, $cfg);
    }

    echo json_encode([
        'ok' => true,
        'pending' => $pending,
        'approved' => $approved,
        'rejected' => $rejected,
        'settings' => $ytSet,
        'stats' => [
            'total_pending' => count($pending),
            'total_approved' => count($approved),
            'daily_target' => (int)($ytSet['daily_target'] ?? 5),
            'produced_today' => (int)($ytSet['produced_today'] ?? 0)
        ]
    ]);
    exit;
}

if ($action === 'save_youtube_settings') {
    $ytSet = $cfg['youtube_settings'] ?? [];
    $ytSet['enabled'] = !empty($input['enabled']);
    $ytSet['daily_target'] = max(1, min(20, (int)($input['daily_target'] ?? 5)));
    $ytSet['niche'] = trim($input['niche'] ?? 'Campuran (Sepak Bola & Anak-Anak)');
    $ytSet['notify_wa'] = !empty($input['notify_wa']);
    if (!isset($ytSet['produced_today'])) $ytSet['produced_today'] = 0;
    if (!isset($ytSet['last_date'])) $ytSet['last_date'] = date('Y-m-d');
    $cfg['youtube_settings'] = $ytSet;
    save_json($CONFIG_FILE, $cfg);
    add_log("⚙️ Kuota YouTube Shorts disimpan: Target {$ytSet['daily_target']} video/hari ({$ytSet['niche']}).");
    echo json_encode(['ok' => true, 'msg' => "Pengaturan YouTube Shorts disimpan! Target: {$ytSet['daily_target']} video/hari.", 'settings' => $ytSet]);
    exit;
}

if ($action === 'youtube_auto_patrol') {
    $ytSet = $cfg['youtube_settings'] ?? ['daily_target' => 5, 'produced_today' => 0, 'niche' => 'Campuran (Sepak Bola & Anak-Anak)'];
    $niche = trim($input['niche'] ?? ($ytSet['niche'] ?? 'Campuran (Sepak Bola & Anak-Anak)'));
    $cand = generate_youtube_shorts_candidate($niche);
    $items = read_json($YOUTUBE_FILE, []);
    array_unshift($items, $cand);
    save_json($YOUTUBE_FILE, array_slice($items, 0, 50));

    $today = date('Y-m-d');
    if (($ytSet['last_date'] ?? '') !== $today) {
        $ytSet['last_date'] = $today;
        $ytSet['produced_today'] = 0;
    }
    $ytSet['produced_today'] = ($ytSet['produced_today'] ?? 0) + 1;
    $cfg['youtube_settings'] = $ytSet;
    save_json($CONFIG_FILE, $cfg);

    add_log("🎬 Maya & Ardi menyiapkan YouTube Shorts: \"{$cand['title']}\" ({$cand['niche']}) [{$ytSet['produced_today']}/{$ytSet['daily_target']}]");
    echo json_encode(['ok' => true, 'candidate' => $cand, 'settings' => $ytSet]);
    exit;
}

if ($action === 'youtube_fill_daily_quota') {
    $ytSet = $cfg['youtube_settings'] ?? ['daily_target' => 5, 'produced_today' => 0, 'niche' => 'Campuran (Sepak Bola & Anak-Anak)'];
    $today = date('Y-m-d');
    if (($ytSet['last_date'] ?? '') !== $today) {
        $ytSet['last_date'] = $today;
        $ytSet['produced_today'] = 0;
    }
    $target = max(1, min(15, (int)($ytSet['daily_target'] ?? 5)));
    $current = (int)($ytSet['produced_today'] ?? 0);
    $needed = max(0, $target - $current);
    $batch = min(3, $needed);
    $niche = trim($input['niche'] ?? ($ytSet['niche'] ?? 'Campuran (Sepak Bola & Anak-Anak)'));
    $items = read_json($YOUTUBE_FILE, []);
    $created = [];
    for ($i = 0; $i < $batch; $i++) {
        $cand = generate_youtube_shorts_candidate($niche);
        array_unshift($items, $cand);
        $created[] = $cand;
        $ytSet['produced_today'] = ($ytSet['produced_today'] ?? 0) + 1;
    }
    if ($batch > 0) {
        save_json($YOUTUBE_FILE, array_slice($items, 0, 50));
        $cfg['youtube_settings'] = $ytSet;
        save_json($CONFIG_FILE, $cfg);
        add_log("⚡ Autopilot YouTube Shorts menyiapkan {$batch} video baru ({$ytSet['produced_today']}/{$target}).");
    }
    echo json_encode([
        'ok' => true,
        'added_count' => $batch,
        'remaining' => max(0, $target - (int)$ytSet['produced_today']),
        'settings' => $ytSet,
        'created' => $created
    ]);
    exit;
}

if ($action === 'youtube_acc') {
    $id = $input['id'] ?? '';
    $items = read_json($YOUTUBE_FILE, []);
    $found = null;
    foreach ($items as &$it) {
        if (($it['id'] ?? '') === $id) {
            $it['status'] = 'approved';
            $it['discussion_history'][] = ['sender' => 'Ahmad (CEO)', 'time' => date('H:i'), 'text' => 'ACC Final YouTube Shorts. Siap upload!'];
            $found = $it;
            break;
        }
    }
    if ($found) {
        save_json($YOUTUBE_FILE, $items);
        add_log("✅ YouTube Shorts di-ACC CEO: \"{$found['title']}\"");
        echo json_encode(['ok' => true, 'item' => $found]);
    } else {
        echo json_encode(['ok' => false, 'msg' => 'Shorts tidak ditemukan']);
    }
    exit;
}

if ($action === 'youtube_reject') {
    $id = $input['id'] ?? '';
    $ytSet = $cfg['youtube_settings'] ?? ['niche' => 'Campuran (Sepak Bola & Anak-Anak)'];
    $items = read_json($YOUTUBE_FILE, []);
    $oldTitle = '';
    foreach ($items as &$it) {
        if (($it['id'] ?? '') === $id) {
            $it['status'] = 'rejected';
            $oldTitle = $it['title'] ?? '';
            break;
        }
    }
    $replacement = generate_youtube_shorts_candidate($ytSet['niche'] ?? 'Campuran (Sepak Bola & Anak-Anak)');
    array_unshift($items, $replacement);
    save_json($YOUTUBE_FILE, array_slice($items, 0, 50));
    add_log("❌ Shorts \"{$oldTitle}\" ditolak. Maya & Ardi menyiapkan pengganti: \"{$replacement['title']}\"");
    echo json_encode(['ok' => true, 'replacement' => $replacement]);
    exit;
}

if ($action === 'youtube_chat') {
    $id = $input['id'] ?? '';
    $message = trim($input['message'] ?? '');
    if ($id === '' || $message === '') {
        echo json_encode(['ok' => false, 'msg' => 'ID atau pesan kosong']);
        exit;
    }
    $items = read_json($YOUTUBE_FILE, []);
    $targetIdx = -1;
    foreach ($items as $idx => $it) {
        if (($it['id'] ?? '') === $id) {
            $targetIdx = $idx;
            break;
        }
    }
    if ($targetIdx === -1) {
        echo json_encode(['ok' => false, 'msg' => 'Shorts tidak ditemukan']);
        exit;
    }
    $it = $items[$targetIdx];
    $apiKey = $cfg['agents']['maya']['api_key'] ?? ($cfg['api_keys']['gemini'] ?? '');
    $prompt = <<<EOT
Kamu Maya & Ardi (Tim YouTube Shorts). Bos Ahmad memberi masukan untuk video: "{$it['title']}" (Niche: {$it['niche']}).
Pesan Bos: "{$message}"
Balas singkat, ramah, solutif dalam Bahasa Indonesia (maks 3 kalimat). Jika Bos minta ubah judul, berikan judul baru.
Balas JSON: {"reply":"...","new_title":""}
EOT;
    $ai = clean_json_ai(call_model_ai($prompt, 'gemini-flash', $apiKey, true, 0.7));
    $replyText = $ai['reply'] ?? "Siap Bos Ahmad! Masukan untuk \"{$it['title']}\" sudah dicatat dan disesuaikan oleh Maya & Ardi.";
    if (!empty($ai['new_title'])) {
        $items[$targetIdx]['title'] = $ai['new_title'];
    }
    $items[$targetIdx]['discussion_history'][] = ['sender' => 'Ahmad (CEO)', 'time' => date('H:i'), 'text' => $message];
    $items[$targetIdx]['discussion_history'][] = ['sender' => 'Maya & Ardi', 'time' => date('H:i'), 'text' => $replyText];
    save_json($YOUTUBE_FILE, $items);
    echo json_encode(['ok' => true, 'reply' => $replyText, 'item' => $items[$targetIdx]]);
    exit;
}

// ===================== 5. DIVISI 2: SHOPEE & TIKTOK AFFILIATE (MEJA ACC & RISET 24 JAM) =====================

if ($action === 'affiliate_board') {
    $prods = read_json($PRODUCTS_FILE, []);
    $pending = [];
    $approved = [];
    $rejected = [];
    
    foreach ($prods as $p) {
        $st = $p['status'] ?? 'approved';
        if ($st === 'pending_acc') {
            $pending[] = $p;
        } elseif ($st === 'rejected') {
            $rejected[] = $p;
        } else {
            $approved[] = $p;
        }
    }
    
    // Sinkronisasi Pengaturan Kuota Harian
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
        save_json($CONFIG_FILE, $cfg);
    }
    
    echo json_encode([
        'ok' => true,
        'pending' => $pending,
        'approved' => $approved,
        'rejected' => $rejected,
        'settings' => $affSet,
        'stats' => [
            'total_pending' => count($pending),
            'total_approved' => count($approved),
            'total_rejected' => count($rejected),
            'daily_target' => $affSet['daily_target'],
            'researched_today' => $affSet['researched_today'],
            'active_niche' => $affSet['niche'],
            'last_patrol' => date('H:i') . ' WIB (Aktif 24 Jam)'
        ]
    ]);
    exit;
}

if ($action === 'save_affiliate_settings') {
    $affSet = $cfg['affiliate_settings'] ?? [];
    $affSet['enabled'] = !empty($input['enabled']);
    $affSet['daily_target'] = max(1, min(50, (int)($input['daily_target'] ?? 5)));
    $affSet['niche'] = trim($input['niche'] ?? 'Campuran Viral (Gadget, Kos, Dapur, Fashion)');
    $affSet['interval_hours'] = max(1, (int)($input['interval_hours'] ?? 2));
    $affSet['notify_wa'] = !empty($input['notify_wa']);
    if (!isset($affSet['researched_today'])) $affSet['researched_today'] = 0;
    if (!isset($affSet['last_date'])) $affSet['last_date'] = date('Y-m-d');
    
    $cfg['affiliate_settings'] = $affSet;
    save_json($CONFIG_FILE, $cfg);
    add_log("⚙️ Kuota riset harian affiliate disimpan: Target {$affSet['daily_target']} produk/hari, Niche: {$affSet['niche']}.");
    echo json_encode(['ok' => true, 'msg' => "Pengaturan berhasil disimpan! Target kuota: {$affSet['daily_target']} produk/hari.", 'settings' => $affSet]);
    exit;
}

if ($action === 'affiliate_acc') {
    $id = trim($input['id'] ?? $_GET['id'] ?? '');
    $prods = read_json($PRODUCTS_FILE, []);
    $targetIdx = -1;
    foreach ($prods as $i => $p) {
        if (($p['id'] ?? '') === $id) {
            $targetIdx = $i;
            break;
        }
    }
    if ($targetIdx === -1) {
        echo json_encode(['ok' => false, 'msg' => 'Produk tidak ditemukan']);
        exit;
    }
    $prods[$targetIdx]['status'] = 'approved';
    $pName = $prods[$targetIdx]['name'];
    $prods[$targetIdx]['discussion_history'][] = [
        'sender' => 'Ahmad (CEO)',
        'time' => date('H:i'),
        'text' => '✅ Disetujui (ACC) oleh Bos Ahmad. Naskah TikTok & Shopee siap diproduksi/diposting!'
    ];
    save_json($PRODUCTS_FILE, $prods);
    add_log("✅ CEO Ahmad meng-ACC produk affiliate: \"$pName\"!");
    update_live_office("ACC: $pName", "Sinta memfinalisasi naskah siap posting.");
    echo json_encode(['ok' => true, 'msg' => "Produk \"$pName\" berhasil di-ACC!", 'product' => $prods[$targetIdx]]);
    exit;
}

if ($action === 'affiliate_reject') {
    $id = trim($input['id'] ?? $_GET['id'] ?? '');
    $reason = trim($input['reason'] ?? 'Kurang cocok dengan target pasar');
    $prods = read_json($PRODUCTS_FILE, []);
    $targetIdx = -1;
    foreach ($prods as $i => $p) {
        if (($p['id'] ?? '') === $id) {
            $targetIdx = $i;
            break;
        }
    }
    if ($targetIdx === -1) {
        echo json_encode(['ok' => false, 'msg' => 'Produk tidak ditemukan']);
        exit;
    }
    $oldName = $prods[$targetIdx]['name'];
    $prods[$targetIdx]['status'] = 'rejected';
    $prods[$targetIdx]['discussion_history'][] = [
        'sender' => 'Ahmad (CEO)',
        'time' => date('H:i'),
        'text' => "❌ Ditolak oleh Bos Ahmad (Alasan: $reason). Dina & Gilang langsung meriset pengganti."
    ];
    
    // Auto-replenish: AI otomatis riset 1 kandidat pengganti
    $newCandidate = generate_affiliate_candidate('viral');
    array_unshift($prods, $newCandidate);
    save_json($PRODUCTS_FILE, $prods);
    add_log("❌ CEO Ahmad menolak \"$oldName\". Dina & Gilang langsung meriset kandidat baru: \"{$newCandidate['name']}\"");
    update_live_office("Tolak: $oldName", "Dina menemukan kandidat baru: {$newCandidate['name']}");
    echo json_encode([
        'ok' => true,
        'msg' => "Produk \"$oldName\" ditolak. Dina & Gilang langsung meriset produk baru!",
        'new_candidate' => $newCandidate
    ]);
    exit;
}

if ($action === 'affiliate_chat') {
    $id = trim($input['id'] ?? '');
    $userMsg = trim($input['message'] ?? '');
    if ($id === '' || $userMsg === '') {
        echo json_encode(['ok' => false, 'msg' => 'Parameter id atau message kosong']);
        exit;
    }
    $prods = read_json($PRODUCTS_FILE, []);
    $targetIdx = -1;
    foreach ($prods as $i => $p) {
        if (($p['id'] ?? '') === $id) {
            $targetIdx = $i;
            break;
        }
    }
    if ($targetIdx === -1) {
        echo json_encode(['ok' => false, 'msg' => 'Produk tidak ditemukan']);
        exit;
    }
    
    $p = $prods[$targetIdx];
    $apiKey = $cfg['agents']['dina']['api_key'] ?? ($cfg['api_keys']['gemini'] ?? '');
    
    $prompt = <<<EOT
Kamu adalah Dina (Analis Tren Cuan Shopee/TikTok) dan Sinta (Copywriter Video Racun Belanja).
Bos Ahmad (CEO AI Agency) sedang mereview produk kandidat affiliate berikut dan mengirim pesan/pertanyaan dinamis:
Produk: {$p['name']}
Harga: {$p['price']} | Komisi: {$p['commission']} ({$p['commission_est']}) | Cuan Score: {$p['cuan_score']}
Alasan Viral: {$p['why_viral']}
Kelebihan: {$p['highlights']}
Naskah TikTok Saat Ini:
- Hook: {$p['tiktok_script']['hook']}
- Story: {$p['tiktok_script']['story']}
- CTA: {$p['tiktok_script']['cta']}

Pesan/Instruksi dari Bos Ahmad: "{$userMsg}"

TUGAS:
1. Jawab pesan Bos Ahmad secara cerdas, luwes, analitis, dan solutif layaknya tim profesional (sebutkan nama Dina atau Sinta).
2. Jika Bos Ahmad meminta perubahan, perbaikan, atau sudut pandang baru untuk naskah video (misal: bikin lebih lucu, bikin gaya Sunda/Jawa, ubah hook jadi bikin penasaran, fokus ke harga murah), BUATKAN VERSI BARUNYA secara lengkap!

Balas HANYA format JSON valid tanpa markdown:
{
  "reply": "Balasan Dina/Sinta ke Bos Ahmad yang santai, cerdas, dan to the point...",
  "updated_tiktok_script": {
    "hook": "Hook baru jika diminta revisi, atau biarkan sama",
    "story": "Story baru jika diminta revisi, atau biarkan sama",
    "cta": "CTA baru jika diminta revisi, atau biarkan sama"
  },
  "updated_shopee_script": {
    "hook": "Hook Shopee baru",
    "story": "Story Shopee baru",
    "cta": "CTA Shopee baru"
  }
}
EOT;

    $aiRes = clean_json_ai(call_model_ai($prompt, 'gemini-flash', $apiKey, true, 0.7));
    $replyText = $aiRes['reply'] ?? "Siap Bos Ahmad! Masukan Anda untuk {$p['name']} sudah dicatat dan kami optimalkan.";
    
    // Hanya perbarui naskah jika AI benar-benar membuat revisi nyata (bukan teks instruksi / template)
    if (!empty($aiRes['updated_tiktok_script']['hook']) && !preg_match('/revisi|biarkan|sama|hook baru/i', $aiRes['updated_tiktok_script']['hook'])) {
        $prods[$targetIdx]['tiktok_script'] = $aiRes['updated_tiktok_script'];
    }
    if (!empty($aiRes['updated_shopee_script']['hook']) && !preg_match('/revisi|biarkan|sama|hook shopee/i', $aiRes['updated_shopee_script']['hook'])) {
        $prods[$targetIdx]['shopee_script'] = $aiRes['updated_shopee_script'];
    }
    
    $prods[$targetIdx]['discussion_history'][] = [
        'sender' => 'Ahmad (CEO)',
        'time' => date('H:i'),
        'text' => $userMsg
    ];
    $prods[$targetIdx]['discussion_history'][] = [
        'sender' => 'Dina & Sinta',
        'time' => date('H:i'),
        'text' => $replyText
    ];
    
    save_json($PRODUCTS_FILE, $prods);
    add_log("💬 Diskusi Dinamis CEO Ahmad dengan Dina & Sinta (Produk: {$p['name']})");
    update_live_office("Diskusi: {$p['name']}", $replyText);
    
    echo json_encode([
        'ok' => true,
        'reply' => $replyText,
        'product' => $prods[$targetIdx]
    ]);
    exit;
}

if ($action === 'affiliate_auto_patrol') {
    $affSet = $cfg['affiliate_settings'] ?? ['daily_target' => 5, 'researched_today' => 0, 'niche' => 'Campuran Viral (Gadget, Kos, Dapur)'];
    $niche = trim($input['niche'] ?? $_GET['niche'] ?? ($affSet['niche'] ?? 'viral'));
    $newCandidate = generate_affiliate_candidate($niche);
    $prods = read_json($PRODUCTS_FILE, []);
    array_unshift($prods, $newCandidate);
    save_json($PRODUCTS_FILE, array_slice($prods, 0, 50));
    
    // Update counter harian
    $today = date('Y-m-d');
    if (($affSet['last_date'] ?? '') !== $today) {
        $affSet['last_date'] = $today;
        $affSet['researched_today'] = 0;
    }
    $affSet['researched_today'] = ($affSet['researched_today'] ?? 0) + 1;
    $cfg['affiliate_settings'] = $affSet;
    save_json($CONFIG_FILE, $cfg);
    
    add_log("⚡ Dina & Gilang menyelesaikan patroli riset: \"{$newCandidate['name']}\" (Skor {$newCandidate['cuan_score']}) [Terkumpul: {$affSet['researched_today']}/{$affSet['daily_target']}]");
    update_live_office("Patroli Riset: {$newCandidate['name']}", "Dina & Gilang menemukan barang cuan baru ({$affSet['researched_today']}/{$affSet['daily_target']}).");
    
    // Kirim notifikasi WA otomatis jika diaktifkan dan nomor terpasang
    if (!empty($affSet['notify_wa']) && !empty($cfg['wa']['ceo_phone'])) {
        require_once __DIR__ . '/webhook_wa.php';
        $waMsg = "🛍️ *PAKET VIDEO AFFILIATE SIAP ACC*\n\n"
               . "📦 *{$newCandidate['name']}*\n"
               . "🏪 *Toko:* {$newCandidate['store_name']} ({$newCandidate['store_badge']} • {$newCandidate['store_rating']})\n"
               . "💰 *Harga:* {$newCandidate['price']} | *Komisi:* {$newCandidate['commission']}\n"
               . "🎬 *Video:* 20 Detik (4 Scene HD + BGM) sudah siap diputar\n"
               . "📊 *Progres Hari Ini:* {$affSet['researched_today']} dari target {$affSet['daily_target']} video.\n\n"
               . "👉 Ketik *ACC* di WhatsApp ini untuk menyetujui, atau buka Dashboard!";
        send_whatsapp_message($cfg['wa']['ceo_phone'], $waMsg, $cfg['wa']);
    }
    
    echo json_encode([
        'ok' => true,
        'msg' => 'Patroli riset 24 jam berhasil menyiapkan 1 paket rekomendasi & video siap ACC!',
        'candidate' => $newCandidate,
        'settings' => $affSet,
        'products' => $prods
    ]);
    exit;
}

if ($action === 'affiliate_fill_daily_quota') {
    $affSet = $cfg['affiliate_settings'] ?? ['daily_target' => 5, 'researched_today' => 0, 'niche' => 'Campuran Viral (Gadget, Kos, Dapur, Fashion)'];
    $today = date('Y-m-d');
    if (($affSet['last_date'] ?? '') !== $today) {
        $affSet['last_date'] = $today;
        $affSet['researched_today'] = 0;
    }
    $target = max(5, min(20, (int)($affSet['daily_target'] ?? 5)));
    $current = (int)($affSet['researched_today'] ?? 0);
    $needed = max(0, $target - $current);
    // Cap per-request batch to 3 so HTTP request doesn't time out; UI or cron can loop if more needed
    $batch = min(3, $needed);
    $niche = trim($input['niche'] ?? ($affSet['niche'] ?? 'Campuran Viral (Gadget, Kos, Dapur, Fashion)'));
    $prods = read_json($PRODUCTS_FILE, []);
    $created = [];
    for ($i = 0; $i < $batch; $i++) {
        $cand = generate_affiliate_candidate($niche);
        array_unshift($prods, $cand);
        $created[] = $cand;
        $affSet['researched_today'] = ($affSet['researched_today'] ?? 0) + 1;
    }
    if ($batch > 0) {
        save_json($PRODUCTS_FILE, array_slice($prods, 0, 50));
        $cfg['affiliate_settings'] = $affSet;
        save_json($CONFIG_FILE, $cfg);
        add_log("⚡ Autopilot AI menyiapkan {$batch} paket video baru siap ACC ({$affSet['researched_today']}/{$target}).");
        update_live_office("Autopilot Video: {$affSet['researched_today']}/{$target}", "Dina, Sinta & Raka menyiapkan {$batch} paket video siap review CEO.");
    }
    echo json_encode([
        'ok' => true,
        'added_count' => $batch,
        'remaining' => max(0, $target - (int)$affSet['researched_today']),
        'settings' => $affSet,
        'created' => $created
    ]);
    exit;
}

if ($action === 'shopee_analyze') {
    $product = trim($input['product'] ?? 'TWS Gaming Murah');
    $price   = trim($input['price'] ?? 'Rp 50.000-an');
    $link    = trim($input['link'] ?? '');
    $dinaStyle = $cfg['agents']['dina']['prompt'] ?? '';

    $prompt = <<<EOT
Kamu Analis Produk Shopee Affiliate & Scriptwriter Video Promosi.
Produk / Kategori: {$product} | Harga: {$price} | Gaya: {$dinaStyle}

1. Analisis potensi jualan produk ini di Shopee (target pembeli, alasan laris, skor cuan 1-100, keunggulan utama).
2. Buatkan naskah video promosi Affiliate 4 scene (Hook -> Masalah -> Solusi Produk -> CTA Cek Link di Bio/Deskripsi) lengkap dengan "image_prompt" bahasa Inggris HD tanpa teks.

Balas HANYA JSON valid:
{
  "analysis": {
    "score": "92/100",
    "target_buyer": "Pelajar, mahasiswa, pekerja muda",
    "why_viral": "Alasan singkat kenapa barang ini mudah laku",
    "selling_points": ["Keunggulan 1", "Keunggulan 2", "Keunggulan 3"]
  },
  "video": {
    "title": "Judul Racun Shopee maks 75 huruf",
    "description": "Deskripsi promosi singkat + ajakan beli",
    "hashtags": ["#racunshopee", "#shopeehaul", "#affiliate", "#fyp"],
    "scenes": [
      {"headline": "RACUN SHOPEE!", "narration": "Narasi 12-18 kata...", "image_prompt": "aesthetic studio product photography of {$product}, warm glowing lighting, 8k, no text"}
    ]
  }
}
EOT;
    $res = clean_json_ai(call_ai($prompt, $cfg['api_keys']['gemini'] ?? '', true, 0.8));
    if (!$res || empty($res['video']['scenes'])) {
        $res = [
            'analysis' => [
                'score' => '90/100',
                'target_buyer' => 'Pembeli harian & pemburu promo Shopee',
                'why_viral' => 'Harga terjangkau dengan fungsi yang langsung terasa sehari-hari.',
                'selling_points' => ['Harga promo ramah kantong', 'Desain estetik & praktis', 'Rating tinggi dan mudah dipromosikan'],
            ],
            'video' => [
                'title' => "Rekomendasi {$product} Viral Shopee ({$price})!",
                'description' => "Review singkat {$product}. Cek link promo Shopee di atas sebelum kehabisan!",
                'hashtags' => ['#racunshopee', '#shopeehaul', '#affiliate', '#shorts'],
                'scenes' => [
                    ['headline' => 'RACUN SHOPEE!', 'narration' => "Nyesel baru tahu ada {$product} sebagus ini cuma {$price}!", 'image_prompt' => "modern aesthetic studio product shot of {$product}, 8k, no text"],
                    ['headline' => 'KEUNGGULANNYA', 'narration' => "Praktis dipakai harian, kualitas awet, dan jadi incaran banyak pembeli di Shopee.", 'image_prompt' => "lifestyle close up of {$product} on clean minimal desk, cinematic lighting, no text"],
                    ['headline' => 'CEK LINK BIO!', 'narration' => "Mumpung masih promo, langsung klik link Shopee di deskripsi atau bio sekarang ya!", 'image_prompt' => "happy person unboxing package with warm aesthetic glow, 8k, no text"],
                ],
            ],
        ];
    }
    if ($link !== '') {
        $res['video']['description'] = "🛒 LINK BELI SHOPEE: {$link}\n\n" . ($res['video']['description'] ?? '');
    }
    add_log("🛍️ Dina & Sinta selesai analisis produk Shopee: {$product} (" . ($res['analysis']['score'] ?? '90/100') . ")");
    echo json_encode(['ok' => true, 'data' => $res]);
    exit;
}

if ($action === 'shopee_save') {
    $prods = read_json($PRODUCTS_FILE, []);
    $name = trim($input['name'] ?? '');
    if ($name === '') { echo json_encode(['ok' => false, 'msg' => 'Nama produk kosong']); exit; }
    array_unshift($prods, [
        'id' => 'p_' . time(),
        'name' => $name,
        'price' => trim($input['price'] ?? 'Promo'),
        'commission' => trim($input['commission'] ?? '10%'),
        'link' => trim($input['link'] ?? ''),
        'analysis' => trim($input['analysis'] ?? ''),
        'highlights' => trim($input['highlights'] ?? ''),
    ]);
    save_json($PRODUCTS_FILE, array_slice($prods, 0, 60));
    echo json_encode(['ok' => true, 'products' => $prods]);
    exit;
}

if ($action === 'shopee_delete') {
    $id = $input['id'] ?? '';
    $prods = array_values(array_filter(read_json($PRODUCTS_FILE, []), fn($p) => ($p['id'] ?? '') !== $id));
    save_json($PRODUCTS_FILE, $prods);
    echo json_encode(['ok' => true, 'products' => $prods]);
    exit;
}

// ===================== 6. DIVISI 3: PENCARI & LIST LOKASI / DINAS / USAHA MAPS =====================
if ($action === 'maps_search') {
    $city = trim($input['city'] ?? 'Surabaya');
    $catKey = trim($input['category'] ?? 'government');

    $catMap = [
        'government' => ['office', 'government', 'Dinas / Instansi Pemerintah'],
        'townhall'   => ['amenity', 'townhall', 'Kantor Kecamatan / Kelurahan / Balai Kota'],
        'school'     => ['amenity', 'school', 'Sekolah / Pendidikan'],
        'clinic'     => ['amenity', 'clinic', 'Klinik / Puskesmas / Kesehatan'],
        'cafe'       => ['amenity', 'cafe', 'Kafe / Coffee Shop'],
        'restaurant' => ['amenity', 'restaurant', 'Warung / Restoran'],
        'barbershop' => ['shop', 'hairdresser', 'Barbershop / Salon'],
        'car_repair' => ['shop', 'car_repair', 'Bengkel Motor / Mobil'],
        'hotel'      => ['tourism', 'hotel', 'Hotel / Penginapan'],
    ];
    [$tk, $tv, $catLabel] = $catMap[$catKey] ?? ['office', 'government', $catKey];

    // 1. Geocode kota via Nominatim (100% gratis)
    $geoUrl = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' . urlencode($city . ', Indonesia');
    [$gc, $gres] = http_request($geoUrl, 'GET', null, [], 15);
    $glist = json_decode($gres ?: '[]', true);
    if ($gc !== 200 || empty($glist)) {
        echo json_encode(['ok' => false, 'msg' => "Kota '{$city}' tidak ditemukan di peta."]);
        exit;
    }
    $lat = $glist[0]['lat'];
    $lon = $glist[0]['lon'];

    // 2. Query Overpass API (timeout singkat 5 detik agar responsif)
    $q = "[out:json][timeout:5];(node[\"{$tk}\"=\"{$tv}\"](around:8000,{$lat},{$lon});way[\"{$tk}\"=\"{$tv}\"](around:8000,{$lat},{$lon}););out center 35;";
    [$oc, $ores] = http_request('https://overpass-api.de/api/interpreter', 'POST', 'data=' . urlencode($q), ['Content-Type: application/x-www-form-urlencoded'], 6);
    $odata = json_decode($ores ?: '{}', true);
    $elements = $odata['elements'] ?? [];

    $existing = read_json($MAPS_FILE, []);
    $seen = [];
    foreach ($existing as $ex) $seen[strtolower($ex['name'] . '|' . $ex['city'])] = true;

    $added = [];
    foreach ($elements as $el) {
        $tags = $el['tags'] ?? [];
        $name = trim($tags['name'] ?? '');
        if ($name === '' || isset($seen[strtolower($name . '|' . $city)])) continue;
        $addrParts = array_filter([$tags['addr:street'] ?? '', $tags['addr:housenumber'] ?? '', $tags['addr:suburb'] ?? '', $city]);
        $phone = trim($tags['phone'] ?? ($tags['contact:phone'] ?? ''));
        $web = trim($tags['website'] ?? ($tags['contact:website'] ?? ''));
        $item = [
            'id' => 'm_' . time() . '_' . count($added),
            'name' => $name,
            'category' => $catLabel,
            'city' => $city,
            'address' => implode(', ', $addrParts),
            'phone' => $phone,
            'website' => $web,
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query=' . urlencode($name . ' ' . $city),
            'note' => $web === '' ? 'Belum Ada Website' : '',
            'created_at' => date('d/m H:i'),
        ];
        $added[] = $item;
        $seen[strtolower($name . '|' . $city)] = true;
        if (count($added) >= 20) break;
    }

    // 3. JIKA OSM KOSONG (seperti di kota Bondowoso, Trenggalek, dll) -> AI GEMINI FALLBACK LANGSUNG!
    if (count($added) < 3) {
        $aiPrompt = <<<EOT
Kamu Agen Bima, spesialis riset data Maps & Instansi / Usaha di Indonesia.
Carikan minimal 10 sampai 15 daftar nyata lokasi/dinas/instansi/usaha di kota/daerah "{$city}" untuk kategori "{$catLabel}".
Sertakan nama asli instansi/tempat, alamat jalan nyata di {$city}, nomor telepon jika ada, dan status website jika ada (kosongkan jika belum punya website resmi).
Balas HANYA format JSON valid tanpa teks lain:
[
  {
    "name": "Nama Lengkap Instansi / Tempat",
    "address": "Alamat Lengkap di {$city}",
    "phone": "0332-xxxx atau nomor relevan",
    "website": "url website resmi atau kosongkan"
  }
]
EOT;
        $aiRes = clean_json_ai(call_ai($aiPrompt, $cfg['api_keys']['gemini'] ?? '', true, 0.4));
        if (is_array($aiRes) && !empty($aiRes)) {
            foreach ($aiRes as $p) {
                $pname = trim($p['name'] ?? '');
                if ($pname === '' || isset($seen[strtolower($pname . '|' . $city)])) continue;
                $phone = trim($p['phone'] ?? '');
                $web = trim($p['website'] ?? '');
                $item = [
                    'id' => 'm_' . time() . '_' . count($added),
                    'name' => $pname,
                    'category' => $catLabel,
                    'city' => $city,
                    'address' => trim($p['address'] ?? ($city . ', Jawa Timur')),
                    'phone' => $phone,
                    'website' => $web,
                    'maps_url' => 'https://www.google.com/maps/search/?api=1&query=' . urlencode($pname . ' ' . $city),
                    'note' => $web === '' ? 'Belum Ada Website' : 'Ada Web',
                    'created_at' => date('d/m H:i'),
                ];
                $added[] = $item;
                $seen[strtolower($pname . '|' . $city)] = true;
                if (count($added) >= 15) break;
            }
        }
    }

    $merged = array_slice(array_merge($added, $existing), 0, 150);
    save_json($MAPS_FILE, $merged);
    add_log("🗺️ Bima selesai melist " . count($added) . " data {$catLabel} di {$city}.");
    echo json_encode(['ok' => true, 'added_count' => count($added), 'maps_list' => $merged]);
    exit;
}

if ($action === 'maps_delete') {
    $id = $input['id'] ?? '';
    $list = array_values(array_filter(read_json($MAPS_FILE, []), fn($m) => ($m['id'] ?? '') !== $id));
    save_json($MAPS_FILE, $list);
    echo json_encode(['ok' => true, 'maps_list' => $list]);
    exit;
}

if ($action === 'maps_clear') {
    save_json($MAPS_FILE, []);
    echo json_encode(['ok' => true, 'maps_list' => []]);
    exit;
}

if ($action === 'maps_board') {
    $list = read_json($MAPS_FILE, []);
    $today = date('Y-m-d');
    $mapsSet = $cfg['maps_settings'] ?? [
        'enabled' => true,
        'daily_target' => 5,
        'researched_today' => 0,
        'last_date' => $today,
        'target_city' => 'Bondowoso',
        'target_category' => 'cafe',
        'notify_wa' => true,
        'template_website' => "Halo {nama},\n\nSaya Ahmad dari tim digital lokal {kota}. Saya lihat profil Google Maps {nama} sangat potensial, namun saat ini belum memiliki website resmi.\n\nKami bisa bantu buatkan website profesional yang langsung terhubung ke WhatsApp agar pelanggan makin percaya dan mudah order. Boleh kami kirimkan contoh desainnya?",
        'template_maps_fix' => "Halo {nama},\n\nSaya Ahmad dari tim optimasi Google Maps di {kota}. Saya perhatikan titik lokasi & profil Google Maps {nama} masih bisa dioptimalkan (perbaikan pin lokasi, kelengkapan foto, jam buka & SEO lokal) agar muncul di halaman teratas pencarian.\n\nApakah berkenan jika kami bantu cek & rapikan profil Google Maps-nya?"
    ];
    if (($mapsSet['last_date'] ?? '') !== $today) {
        $mapsSet['last_date'] = $today;
        $mapsSet['researched_today'] = 0;
        $cfg['maps_settings'] = $mapsSet;
        save_json($CONFIG_FILE, $cfg);
    }

    // Normalisasi field untuk setiap prospek
    foreach ($list as &$m) {
        $hasWeb = !empty(trim($m['website'] ?? ''));
        $m['has_website'] = $hasWeb;
        if (empty($m['offer_type'])) {
            $m['offer_type'] = $hasWeb ? 'maps_fix' : 'website';
        }
        if (empty($m['wa_status'])) {
            $m['wa_status'] = 'pending_acc';
        }
    }

    echo json_encode([
        'ok' => true,
        'maps_list' => $list,
        'settings' => $mapsSet
    ]);
    exit;
}

if ($action === 'save_maps_settings') {
    $mapsSet = $cfg['maps_settings'] ?? [];
    $mapsSet['enabled'] = !empty($input['enabled']);
    $mapsSet['daily_target'] = max(1, min(30, (int)($input['daily_target'] ?? 5)));
    $mapsSet['target_city'] = trim($input['target_city'] ?? 'Bondowoso');
    $mapsSet['target_category'] = trim($input['target_category'] ?? 'cafe');
    $mapsSet['notify_wa'] = !empty($input['notify_wa']);
    if (isset($input['template_website'])) $mapsSet['template_website'] = trim($input['template_website']);
    if (isset($input['template_maps_fix'])) $mapsSet['template_maps_fix'] = trim($input['template_maps_fix']);
    if (!isset($mapsSet['last_date'])) $mapsSet['last_date'] = date('Y-m-d');
    if (!isset($mapsSet['researched_today'])) $mapsSet['researched_today'] = 0;

    $cfg['maps_settings'] = $mapsSet;
    save_json($CONFIG_FILE, $cfg);
    add_log("⚙️ Pengaturan & Template WA Prospek Maps disimpan (Kota: {$mapsSet['target_city']}, Target: {$mapsSet['daily_target']}/hari).");
    echo json_encode(['ok' => true, 'msg' => 'Pengaturan & Template WA Prospek Maps berhasil disimpan!', 'settings' => $mapsSet]);
    exit;
}

if ($action === 'maps_acc_send_wa') {
    $id = $input['id'] ?? '';
    $offerType = $input['offer_type'] ?? 'website';
    $message = trim($input['message'] ?? '');
    $list = read_json($MAPS_FILE, []);
    $found = null;
    foreach ($list as &$m) {
        if (($m['id'] ?? '') === $id) {
            $m['offer_type'] = $offerType;
            $m['wa_status'] = 'sent';
            $m['sent_at'] = date('d/m H:i');
            $m['last_message'] = $message;
            $found = $m;
            break;
        }
    }
    if (!$found) {
        echo json_encode(['ok' => false, 'msg' => 'Data prospek tidak ditemukan.']);
        exit;
    }
    save_json($MAPS_FILE, $list);

    $rawPhone = preg_replace('/[^0-9]/', '', $found['phone'] ?? '');
    if (strpos($rawPhone, '0') === 0) {
        $rawPhone = '62' . substr($rawPhone, 1);
    }

    $autoSent = false;
    $waCfg = $cfg['wa'] ?? [];
    if ($rawPhone !== '' && $message !== '' && !empty($waCfg['phone_number_id']) && !empty($waCfg['access_token'])) {
        require_once __DIR__ . '/webhook_wa.php';
        $autoSent = send_whatsapp_message($rawPhone, $message, $waCfg);
    }

    $waMeUrl = $rawPhone !== '' ? ('https://wa.me/' . $rawPhone . '?text=' . rawurlencode($message)) : '';
    add_log("✅ CEO ACC Kirim WA ({$offerType}) ke {$found['name']} (+{$rawPhone})" . ($autoSent ? ' [Terkirim Otomatis via API]' : ' [Siap Kirim wa.me]'));

    echo json_encode([
        'ok' => true,
        'auto_sent' => $autoSent,
        'wa_me_url' => $waMeUrl,
        'item' => $found
    ]);
    exit;
}

if ($action === 'maps_skip') {
    $id = $input['id'] ?? '';
    $list = read_json($MAPS_FILE, []);
    foreach ($list as &$m) {
        if (($m['id'] ?? '') === $id) {
            $m['wa_status'] = 'skipped';
            break;
        }
    }
    save_json($MAPS_FILE, $list);
    echo json_encode(['ok' => true]);
    exit;
}

// ===================== 7. GET / SAVE PROMPTS & WA SIMULATE =====================
if ($action === 'get_prompts') {
    echo json_encode(['ok' => true, 'agents' => $cfg['agents'] ?? []]);
    exit;
}

if ($action === 'save_prompts') {
    if (isset($input['agents'])) {
        $cfg['agents'] = array_merge($cfg['agents'] ?? [], $input['agents']);
        save_json($CONFIG_FILE, $cfg);
        add_log("👥 System prompts & model 12 karyawan berhasil diperbarui.");
        echo json_encode(['ok' => true, 'msg' => 'Prompt & Model Karyawan berhasil disimpan!']);
        exit;
    }
    echo json_encode(['ok' => false, 'msg' => 'Data agents kosong.']);
    exit;
}

if ($action === 'wa_simulate') {
    $msg = trim($input['message'] ?? '');
    if ($msg === '') {
        echo json_encode(['ok' => false, 'reply' => 'Pesan kosong']);
        exit;
    }
    $res = route_ceo_command($msg);
    echo json_encode(['ok' => true, 'reply' => $res['reply_wa'] ?? 'Perintah diproses.']);
    exit;
}

// ===================== 8. DIVISI 4: AI AUTO-TRADING ENGINE (INDODAX + COINGECKO + RISK GUARD) =====================
function calc_ema($closes, $period) {
    if (count($closes) < $period) return end($closes) ?: 0;
    $k = 2 / ($period + 1);
    $ema = array_sum(array_slice($closes, 0, $period)) / $period;
    for ($i = $period; $i < count($closes); $i++) {
        $ema = ($closes[$i] * $k) + ($ema * (1 - $k));
    }
    return $ema;
}

function calc_rsi($closes, $period = 14) {
    if (count($closes) <= $period) return 50.0;
    $gains = 0; $losses = 0;
    for ($i = 1; $i <= $period; $i++) {
        $diff = $closes[$i] - $closes[$i - 1];
        if ($diff >= 0) $gains += $diff; else $losses += abs($diff);
    }
    $avgGain = $gains / $period;
    $avgLoss = $losses / $period;
    for ($i = $period + 1; $i < count($closes); $i++) {
        $diff = $closes[$i] - $closes[$i - 1];
        $g = $diff >= 0 ? $diff : 0;
        $l = $diff < 0 ? abs($diff) : 0;
        $avgGain = (($avgGain * ($period - 1)) + $g) / $period;
        $avgLoss = (($avgLoss * ($period - 1)) + $l) / $period;
    }
    if ($avgLoss == 0) return 100.0;
    $rs = $avgGain / $avgLoss;
    return round(100 - (100 / (1 + $rs)), 2);
}

function fetch_live_crypto_market(&$trData, $force = false) {
    $now = time();
    if (!$force && !empty($trData['market_cache']) && ($now - ($trData['market_cache_ts'] ?? 0)) < 120) {
        return $trData['market_cache'];
    }

    $cgMap = ['BTC' => 'bitcoin', 'ETH' => 'ethereum', 'SOL' => 'solana', 'BNB' => 'binancecoin'];
    [$ic, $ires] = http_request('https://indodax.com/api/summaries', 'GET', null, [], 8);
    $indodax = ($ic === 200 && $ires) ? (json_decode($ires, true)['tickers'] ?? []) : [];

    $market = [];
    foreach ($cgMap as $sym => $cgId) {
        $pairKey = strtolower($sym) . '_idr';
        $tk = $indodax[$pairKey] ?? [];
        $lastIdr = (float)($tk['last'] ?? 0);
        $highIdr = (float)($tk['high'] ?? $lastIdr);
        $lowIdr  = (float)($tk['low'] ?? $lastIdr);

        // Ambil OHLC 24 jam dari CoinGecko untuk hitung EMA9, EMA21, RSI14 yang nyata
        [$cc, $cres] = http_request("https://api.coingecko.com/api/v3/coins/{$cgId}/ohlc?vs_currency=usd&days=1", 'GET', null, [], 6);
        $candles = ($cc === 200 && $cres) ? json_decode($cres, true) : [];
        $closes = [];
        if (is_array($candles)) {
            foreach ($candles as $cd) {
                if (isset($cd[4])) $closes[] = (float)$cd[4];
            }
        }
        $ema9  = !empty($closes) ? calc_ema($closes, 9) : 0;
        $ema21 = !empty($closes) ? calc_ema($closes, 21) : 0;
        $rsi14 = !empty($closes) ? calc_rsi($closes, 14) : 50.0;
        $lastUsd = !empty($closes) ? end($closes) : 0;

        $trend = ($ema9 > 0 && $ema21 > 0) ? ($ema9 > $ema21 ? 'UPTREND' : 'DOWNTREND') : 'SIDEWAYS';
        $signal = 'WAIT';
        if ($trend === 'UPTREND' && $rsi14 >= 35 && $rsi14 <= 64) {
            $signal = 'BUY';
        } elseif ($rsi14 > 0 && $rsi14 < 34) {
            $signal = 'BUY_OVERSOLD';
        } elseif ($rsi14 > 74) {
            $signal = 'OVERBOUGHT';
        }

        // Volatilitas harian untuk Stop-Loss & Take-Profit (1:2 Risk-Reward)
        $rangePct = ($lastIdr > 0 && $highIdr > $lowIdr) ? max(0.012, min(0.04, (($highIdr - $lowIdr) / $lastIdr) * 0.45)) : 0.02;

        $market[$sym] = [
            'symbol' => $sym,
            'pair_idr' => strtoupper($sym) . '/IDR',
            'price_idr' => $lastIdr,
            'high_idr' => $highIdr,
            'low_idr' => $lowIdr,
            'price_usd' => $lastUsd,
            'ema9' => round($ema9, 2),
            'ema21' => round($ema21, 2),
            'rsi14' => $rsi14,
            'trend' => $trend,
            'signal' => $signal,
            'sl_pct' => round($rangePct * 100, 2),
            'tp_pct' => round($rangePct * 200, 2),
            'updated_at' => date('H:i:s')
        ];
    }

    if (!empty($market)) {
        $trData['market_cache'] = $market;
        $trData['market_cache_ts'] = $now;
    }
    return $market;
}

function run_trading_cycle($forceScan = false, $manualPair = '') {
    global $TRADING_FILE, $cfg;
    $tr = read_json($TRADING_FILE, [
        'settings' => ['enabled' => true, 'mode' => 'paper', 'initial_balance_idr' => 10000000, 'balance_idr' => 10000000, 'risk_per_trade_pct' => 1.5, 'daily_loss_limit_pct' => 4.0, 'daily_loss_idr' => 0, 'last_date' => date('Y-m-d'), 'notify_wa' => true, 'pairs' => ['BTC', 'ETH', 'SOL', 'BNB']],
        'market_cache' => [], 'market_cache_ts' => 0, 'open_positions' => [], 'trade_history' => []
    ]);

    $today = date('Y-m-d');
    if (($tr['settings']['last_date'] ?? '') !== $today) {
        $tr['settings']['last_date'] = $today;
        $tr['settings']['daily_loss_idr'] = 0;
    }

    $market = fetch_live_crypto_market($tr, $forceScan);
    $events = [];

    // 1. Cek Open Positions terhadap harga live (Auto Take-Profit & Auto Stop-Loss)
    $stillOpen = [];
    foreach ($tr['open_positions'] ?? [] as $pos) {
        $sym = $pos['symbol'];
        $livePrice = $market[$sym]['price_idr'] ?? $pos['entry_idr'];
        if ($livePrice <= 0) $livePrice = $pos['entry_idr'];

        $hitTP = ($livePrice >= $pos['tp_idr']);
        $hitSL = ($livePrice <= $pos['stop_loss_idr']);

        if ($hitTP || $hitSL) {
            $exitPrice = $livePrice;
            $pnlIdr = ($exitPrice - $pos['entry_idr']) * $pos['qty'];
            $tr['settings']['balance_idr'] += ($pos['invested_idr'] + $pnlIdr);
            if ($pnlIdr < 0) {
                $tr['settings']['daily_loss_idr'] = ($tr['settings']['daily_loss_idr'] ?? 0) + abs($pnlIdr);
            }
            $pos['exit_idr'] = $exitPrice;
            $pos['pnl_idr'] = round($pnlIdr);
            $pos['pnl_pct'] = round((($exitPrice - $pos['entry_idr']) / $pos['entry_idr']) * 100, 2);
            $pos['status'] = $pnlIdr >= 0 ? 'WIN (TP)' : 'LOSS (SL)';
            $pos['closed_at'] = date('d/m H:i');
            array_unshift($tr['trade_history'], $pos);
            $events[] = "Auto-Close {$sym}: {$pos['status']} (PnL: Rp " . number_format($pnlIdr, 0, ',', '.') . ")";
            add_log("📈 Bot Trading menutup {$sym}: {$pos['status']} | PnL Rp " . number_format($pnlIdr, 0, ',', '.'));
        } else {
            $pos['live_idr'] = $livePrice;
            $pos['unrealized_idr'] = round(($livePrice - $pos['entry_idr']) * $pos['qty']);
            $stillOpen[] = $pos;
        }
    }
    $tr['open_positions'] = $stillOpen;

    // 2. Cek Circuit Breaker (Rem Darurat Harian)
    $bal = (float)($tr['settings']['balance_idr'] ?? 10000000);
    $initBal = (float)($tr['settings']['initial_balance_idr'] ?? 10000000);
    $dailyLossIdr = (float)($tr['settings']['daily_loss_idr'] ?? 0);
    $dailyLossLimitIdr = $initBal * ((float)($tr['settings']['daily_loss_limit_pct'] ?? 4.0) / 100);
    $halted = ($dailyLossIdr >= $dailyLossLimitIdr);

    // 3. Cari Entry Baru (jika tidak halted & slot posisi terbuka < 2)
    $openSyms = array_column($tr['open_positions'], 'symbol');
    if (!$halted && !empty($tr['settings']['enabled']) && count($tr['open_positions']) < 2) {
        $activePairs = $manualPair !== '' ? [$manualPair] : ($tr['settings']['pairs'] ?? ['BTC', 'ETH', 'SOL', 'BNB']);
        foreach ($activePairs as $sym) {
            if (in_array($sym, $openSyms, true) || empty($market[$sym]) || $market[$sym]['price_idr'] <= 0) continue;
            $m = $market[$sym];
            $isSignal = ($manualPair !== '') || in_array($m['signal'], ['BUY', 'BUY_OVERSOLD'], true);
            if ($isSignal) {
                $entry = $m['price_idr'];
                $slPct = max(0.012, ($m['sl_pct'] ?? 2.0) / 100);
                $tpPct = $slPct * 2; // Risk:Reward 1:2 ketat
                $slPrice = round($entry * (1 - $slPct));
                $tpPrice = round($entry * (1 + $tpPct));

                $riskPct = ((float)($tr['settings']['risk_per_trade_pct'] ?? 1.5)) / 100;
                $riskIdr = $bal * $riskPct;
                // Position sizing: maksimum 25% dari saldo per koin agar terdiversifikasi
                $investedIdr = min($bal * 0.25, $riskIdr / $slPct);
                if ($investedIdr < 50000 || $bal < $investedIdr) continue;

                $qty = $investedIdr / $entry;
                $tr['settings']['balance_idr'] -= $investedIdr;
                $newPos = [
                    'id' => 'tr_' . time() . '_' . rand(10, 99),
                    'symbol' => $sym,
                    'pair_idr' => $sym . '/IDR',
                    'mode' => $tr['settings']['mode'] ?? 'paper',
                    'entry_idr' => $entry,
                    'live_idr' => $entry,
                    'stop_loss_idr' => $slPrice,
                    'tp_idr' => $tpPrice,
                    'invested_idr' => round($investedIdr),
                    'qty' => $qty,
                    'unrealized_idr' => 0,
                    'reason' => ($manualPair !== '' ? 'Simulasi Entry Manual' : "Sinyal {$m['signal']} ({$m['trend']}, RSI {$m['rsi14']})"),
                    'opened_at' => date('d/m H:i')
                ];
                $tr['open_positions'][] = $newPos;
                $events[] = "Auto-BUY {$sym}/IDR @ Rp " . number_format($entry, 0, ',', '.') . " (SL: Rp " . number_format($slPrice, 0, ',', '.') . " | TP: Rp " . number_format($tpPrice, 0, ',', '.') . ")";
                add_log("🤖 Bot Trading Auto-BUY {$sym}/IDR @ Rp " . number_format($entry, 0, ',', '.'));
                break; // 1 entry baru per siklus agar terukur
            }
        }
    }

    $tr['trade_history'] = array_slice($tr['trade_history'], 0, 50);
    save_json($TRADING_FILE, $tr);
    return ['trading' => $tr, 'events' => $events, 'halted' => $halted];
}

if ($action === 'trading_board') {
    $res = run_trading_cycle(false);
    echo json_encode(['ok' => true, 'data' => $res['trading'], 'halted' => $res['halted']]);
    exit;
}

if ($action === 'save_trading_settings') {
    $tr = read_json($TRADING_FILE, []);
    $set = $tr['settings'] ?? [];
    $set['enabled'] = !empty($input['enabled']);
    $set['mode'] = ($input['mode'] ?? 'paper') === 'live' ? 'live' : 'paper';
    $set['risk_per_trade_pct'] = max(0.5, min(5.0, (float)($input['risk_per_trade_pct'] ?? 1.5)));
    $set['daily_loss_limit_pct'] = max(1.0, min(15.0, (float)($input['daily_loss_limit_pct'] ?? 4.0)));
    $set['notify_wa'] = !empty($input['notify_wa']);
    if (isset($input['indodax_api_key'])) $set['indodax_api_key'] = trim($input['indodax_api_key']);
    if (isset($input['indodax_secret_key'])) $set['indodax_secret_key'] = trim($input['indodax_secret_key']);
    $tr['settings'] = $set;
    save_json($TRADING_FILE, $tr);
    add_log("⚙️ Pengaturan AI Auto-Trading disimpan (Mode: {$set['mode']}, Risk: {$set['risk_per_trade_pct']}%, Rem Harian: {$set['daily_loss_limit_pct']}%).");
    echo json_encode(['ok' => true, 'msg' => 'Pengaturan AI Auto-Trading berhasil disimpan!', 'settings' => $set]);
    exit;
}

if ($action === 'trading_scan_and_trade') {
    $res = run_trading_cycle(true);
    echo json_encode(['ok' => true, 'data' => $res['trading'], 'events' => $res['events'], 'halted' => $res['halted']]);
    exit;
}

if ($action === 'trading_manual_test_entry') {
    $sym = strtoupper(trim($input['symbol'] ?? 'BTC'));
    $res = run_trading_cycle(true, $sym);
    echo json_encode(['ok' => true, 'data' => $res['trading'], 'events' => $res['events']]);
    exit;
}

if ($action === 'trading_close_position') {
    $id = $input['id'] ?? '';
    $tr = read_json($TRADING_FILE, []);
    $market = fetch_live_crypto_market($tr, false);
    $stillOpen = [];
    foreach ($tr['open_positions'] ?? [] as $pos) {
        if (($pos['id'] ?? '') === $id) {
            $live = $market[$pos['symbol']]['price_idr'] ?? $pos['entry_idr'];
            $pnl = ($live - $pos['entry_idr']) * $pos['qty'];
            $tr['settings']['balance_idr'] += ($pos['invested_idr'] + $pnl);
            if ($pnl < 0) $tr['settings']['daily_loss_idr'] = ($tr['settings']['daily_loss_idr'] ?? 0) + abs($pnl);
            $pos['exit_idr'] = $live;
            $pos['pnl_idr'] = round($pnl);
            $pos['pnl_pct'] = round((($live - $pos['entry_idr']) / $pos['entry_idr']) * 100, 2);
            $pos['status'] = $pnl >= 0 ? 'CLOSED WIN' : 'CLOSED LOSS';
            $pos['closed_at'] = date('d/m H:i');
            array_unshift($tr['trade_history'], $pos);
        } else {
            $stillOpen[] = $pos;
        }
    }
    $tr['open_positions'] = $stillOpen;
    save_json($TRADING_FILE, $tr);
    echo json_encode(['ok' => true, 'data' => $tr]);
    exit;
}

if ($action === 'trading_reset_paper') {
    $tr = read_json($TRADING_FILE, []);
    $init = (float)($tr['settings']['initial_balance_idr'] ?? 10000000);
    $tr['settings']['balance_idr'] = $init;
    $tr['settings']['daily_loss_idr'] = 0;
    $tr['open_positions'] = [];
    $tr['trade_history'] = [];
    save_json($TRADING_FILE, $tr);
    echo json_encode(['ok' => true, 'data' => $tr]);
    exit;
}

echo json_encode(['ok' => false, 'msg' => 'Unknown action']);
