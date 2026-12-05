=== PANDUAN UPLOAD AI AGENCY WEB OS KE HOSTING BIASA (cPanel) ===

Tidak butuh VPS, tidak butuh Node.js, tidak butuh MySQL!

1. Buka cPanel Hosting kamu -> File Manager -> masuk ke folder `public_html`
   (atau buat subfolder misal `public_html/aioffice`).
2. Upload semua isi folder `AIOfficeWeb` ini:
   - index.html
   - api.php
   - telegram_webhook.php
   - folder `data/` (termasuk `.htaccess` di dalamnya)
3. Buka domain kamu di browser (misal https://domainkamu.com/aioffice/).
4. Masuk ke menu Pengaturan -> masukkan Gemini API Key gratis (dari aistudio.google.com/apikey) -> Simpan!

Opsional — Sambungkan Bot Telegram di Hosting:
Setelah isi Bot Token di Pengaturan, buka URL ini sekali di browser:
https://api.telegram.org/bot<TOKEN_BOT_KAMU>/setWebhook?url=https://domainkamu.com/aioffice/telegram_webhook.php
