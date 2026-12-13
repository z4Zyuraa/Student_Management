# Plant3ra — Phase 1 Security Hardening Patch

Patch ini disiapkan dari source project Plant3ra yang diunggah untuk audit. Patch hanya berisi file aplikasi/config/test; tidak menyertakan `.env`, database, `vendor`, `node_modules`, log, atau `.git`.

## Perubahan

1. Phone OTP request limit sekarang dihitung per nomor (hash SHA-256) lintas alamat IP, ditambah limit per IP.
2. OTP verification mendapat limit terpisah: 5 percobaan per nomor per menit dan 30 percobaan per IP per menit. `PhoneOtpService` tetap mempertahankan batas maksimal 5 percobaan per kode OTP.
3. Pengecekan nomor terdaftar pada registrasi dilakukan setelah rate limit. Respons request registrasi disamakan agar endpoint tidak secara langsung mengungkap apakah nomor sudah terdaftar.
4. Verifikasi registrasi memakai pesan kesalahan generik untuk OTP tidak valid atau nomor yang sudah digunakan.
5. Local OTP logging harus diaktifkan secara eksplisit, hanya berjalan ketika `APP_ENV=local`, menggunakan file terpisah `storage/logs/otp-local-YYYY-MM-DD.log`, dan memiliki retensi satu hari.
6. Google OAuth callback menolak Google ID kosong sebelum mencari akun berdasarkan `google_id`.
7. Dua test suite baru memeriksa OTP security dan Google callback.

## Sebelum menerapkan

1. Pastikan server Laravel dihentikan.
2. Di PowerShell pada folder `C:\laragon\www\Plant3ra`, jalankan `git status --short`.
3. Jangan menimpa perubahan lokal yang belum disimpan. Bila file target sudah kamu edit sendiri, tinjau/backup dulu.
4. Backup file target sebelum menyalin patch.

## File yang disertakan

- `app/Http/Controllers/PhoneOtpController.php`
- `app/Http/Controllers/GoogleAuthController.php`
- `app/Services/PhoneOtpDelivery.php`
- `config/services.php`
- `config/logging.php`
- `.env.example`
- `tests/Feature/PhoneOtpSecurityTest.php` (file baru)
- `tests/Feature/GoogleAuthSecurityTest.php` (file baru)

## Pengaturan OTP lokal

Secara default local OTP log dimatikan. Untuk tetap menguji Phone OTP secara manual di komputer development, tambahkan ke `.env` lokal:

`PHONE_OTP_LOCAL_LOG_ENABLED=true`

Nilai ini hanya boleh digunakan saat `APP_ENV=local`. Jangan aktifkan pada staging atau production. OTP akan muncul di file log khusus satu hari di `storage/logs/otp-local-YYYY-MM-DD.log`; jangan unggah atau bagikan file tersebut. Untuk deployment production, konfigurasi provider SMS/WhatsApp yang sesungguhnya dan biarkan local log tetap `false`.

## Setelah menerapkan

Jalankan:

```powershell
php artisan optimize:clear
php artisan test --filter=PhoneOtpSecurityTest
php artisan test --filter=GoogleAuthSecurityTest
php artisan test
composer audit
```

Jalankan `npm.cmd run build` hanya bila ada perubahan frontend (patch ini tidak mengubah frontend).

Target regresi: 48 test lama tetap lulus dan test baru juga lulus. Test otomatis dari lingkungan pembuatan patch tidak dijalankan karena PHP CLI yang tersedia di sana tidak memiliki ekstensi `dom`, `mbstring`, dan `xmlwriter`; seluruh file PHP patch sudah melewati `php -l`. Jalankan test pada instalasi lokal Plant3ra yang sebelumnya sudah berhasil menjalankan 48 test.

## Catatan log lama

Source ZIP yang diberikan untuk audit memuat `storage/logs/laravel.log` dengan record OTP lokal plaintext. Setelah patch diterapkan, hentikan server dan periksa log lokal tersebut. Hapus record/file lama yang memuat OTP; jangan memindahkan salinannya ke backup yang akan dibagikan. ZIP project selanjutnya jangan menyertakan `.env`, database lokal, `.git`, maupun `storage/logs`.
