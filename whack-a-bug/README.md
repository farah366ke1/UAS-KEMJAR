# Whack-a-Bug — Setup & Penjelasan Keamanan

## Cara Menjalankan
1. Install **Laragon** atau **XAMPP** (sudah include PHP + MySQL/MariaDB), atau pakai
   hosting seperti InfinityFree untuk versi online.
2. Copy folder `whack-a-bug` ke `htdocs` (XAMPP) / `www` (Laragon) / `htdocs` di hosting.
3. Buka **phpMyAdmin**, import `schema.sql` (otomatis membuat database `whack_a_bug`).
4. Buka `includes/config.php`, sesuaikan `$DB_HOST`, `$DB_NAME`, `$DB_USER`, `$DB_PASS`
   dengan kredensial MySQL kamu (di InfinityFree biasanya bukan `root`, cek di cPanel).
5. Buat akun admin lewat `seed_admin.php`:
   - Buka file ini, ganti `$SEED_SECRET` dengan kode rahasia sendiri (jangan dibiarkan default).
   - Akses `http://domainkamu/seed_admin.php?key=KODE_RAHASIA_KAMU` sekali di browser.
   - Login pakai username `admin` / password `Admin#12345`, lalu segera ganti passwordnya.
   - Script ini aman dibiarkan ada (tidak wajib dihapus) karena dikunci oleh `$SEED_SECRET`
     dan tidak akan membuat admin baru kalau akun admin sudah ada (idempotent). Tapi kalau
     semua anggota tim sudah selesai setup di hosting masing-masing, sebaiknya tetap dihapus
     atau ganti `$SEED_SECRET` lagi supaya tidak ada yang bisa memanggilnya lagi.
6. Akses `register.php` untuk daftar akun player baru, atau langsung main di `game.php`
   tanpa login (mode tamu, skor tidak tersimpan).

## Mode Tamu (Guest)
- `game.php` bisa diakses **tanpa login**. Permainan tetap berjalan dan skor tetap
  dihitung ulang oleh server (anti cheat tetap aktif), tapi skor tamu **tidak disimpan**
  ke database karena tabel `scores` mensyaratkan `user_id` yang valid.
- Fitur lain (papan peringkat, panel admin) tetap mewajibkan login — ini sengaja,
  supaya RBAC dan validasi sesi tetap jadi bagian penilaian keamanan di laporan.
- Kalau user login di tengah sesi (buka tab baru lalu login), submit skor selanjutnya
  otomatis tersimpan karena dicek ulang oleh `is_logged_in()` di server tiap request.

## Implementasi Keamanan (untuk laporan BAB III/IV)

| Requirement tugas        | Implementasi di kode                                                            |
|---------------------------|-----------------------------------------------------------------------------------|
| Login & logout aman       | `login.php`, `logout.php` — rate limiting 5x gagal = lockout 5 menit, session_regenerate_id() saat login, session di-destroy total saat logout |
| Session management        | `includes/auth.php` — cookie HttpOnly + SameSite, regenerasi ID berkala, session check di semua halaman privat |
| Password hashing          | `register.php`, `seed_admin.php` — `password_hash()` bcrypt cost 12, verifikasi pakai `password_verify()` (timing-safe) |
| RBAC                      | kolom `role` di tabel `users`, fungsi `require_role('admin')` di `admin.php` |
| HTTPS/TLS                 | Cookie session diset `secure` otomatis saat `$_SERVER['HTTPS']` aktif. Saat deploy production, paksa redirect HTTP→HTTPS via `.htaccess` atau konfigurasi web server, lalu pasang sertifikat (Let's Encrypt jika hosting publik). |
| Validasi input/anti SQLi  | Semua query pakai PDO **prepared statements** (`?` placeholder), `EMULATE_PREPARES => false` |
| Anti XSS                  | Semua output user (`username`, dll) di-`htmlspecialchars()` sebelum ditampilkan |
| CSRF protection           | Token CSRF di setiap form (`csrf_token()` + `verify_csrf()`), termasuk request AJAX submit skor |
| **Validasi skor (poin unik tugas)** | `submit_score.php` — server TIDAK percaya `client_score` kiriman browser. Server menghitung ulang skor dari log timestamp klik (`clicks[]`), lalu memvalidasi: index 0-8 saja, timestamp dalam rentang durasi game, jeda antar klik ≥150ms (anti auto-clicker/skrip). Skor final = hasil hitung ulang server, bukan dari client. |
| **Setup admin yang dikunci** | `seed_admin.php` dilindungi secret key di URL (`?key=...`) dan idempotent (tidak membuat admin ganda), supaya tidak jadi backdoor terbuka di hosting publik seperti InfinityFree. |

## Cara Demo "Serangan" untuk BAB Pengujian
Untuk menunjukkan kerentanan sebelum & sesudah mitigasi di laporan:
1. **Sebelum mitigasi** (skenario rentan): buka DevTools Console saat main, lalu jalankan
   `fetch('submit_score.php', {method:'POST', headers:{'Content-Type':'application/json'},
   body: JSON.stringify({csrf_token: CSRF_TOKEN, client_score: 99999, clicks: [], duration_ms: 1})})`
   — kalau server *naif* langsung pakai `client_score`, skor 99999 akan tersimpan.
2. **Sesudah mitigasi** (kondisi sekarang): request yang sama akan menghasilkan `verified_score: 0`
   karena array `clicks` kosong/tidak valid — membuktikan validasi server bekerja.
   Screenshot kedua hasil ini bagus untuk bab pengujian keamanan di laporan.
3. **Demo seed_admin tanpa key**: akses `seed_admin.php` tanpa parameter `?key=...` →
   harus muncul "Akses ditolak". Ini bisa jadi bukti mitigasi backdoor di laporan juga.

## Catatan
- Ganti `$DB_USER` / `$DB_PASS` di `includes/config.php` sesuai konfigurasi MySQL kamu.
- Ganti `$SEED_SECRET` di `seed_admin.php` sebelum dipakai, jangan dibiarkan nilai default.

## Kerja Tim (Git)
Supaya 4 orang bisa edit project ini bareng tanpa kirim-kirim file manual:
1. Buat akun di GitHub (gratis), lalu buat repository baru — pilih **Private** karena
   project ini punya kredensial database di `config.php`.
2. Upload semua file project ke repo itu (lewat web GitHub atau `git push` dari VS Code).
3. Tiap anggota tim `git clone` repo tersebut ke laptop masing-masing.
4. Tiap kali ada perubahan: `git add .` → `git commit -m "keterangan perubahan"` → `git push`.
5. Sebelum mulai kerja, biasakan `git pull` dulu supaya dapat versi terbaru dari teman lain.

Kalau mau, minta dibuatkan `.gitignore` juga supaya file sensitif (misal `config.php` dengan
password asli) tidak ikut ter-upload ke GitHub.
