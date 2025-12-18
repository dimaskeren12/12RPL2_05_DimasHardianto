# Content Planner & Scheduler

Aplikasi untuk merencanakan dan menjadwalkan konten media sosial menggunakan PHP, MySQL, dan Tailwind CSS.

## Fitur

- 📝 Manajemen konten (CRUD)
- 📝 Penjadwalan posting otomatis
- 🏷️ Kategori dan tag konten
- 📱 Multi-platform support (Instagram, Facebook, Twitter, LinkedIn, TikTok, YouTube)
- 📊 Dashboard dengan statistik
- �� Manajemen pengguna

## Instalasi

### 1. Persyaratan Sistem
- PHP 7.4 atau lebih baru
- MySQL 5.7 atau lebih baru
- Web server (Apache/Nginx)
- Composer (opsional)

### 2. Setup Database
1. Buka phpMyAdmin
2. Import file `database/schema.sql` untuk membuat database dan tabel
3. Atau jalankan perintah SQL secara manual

### 3. Konfigurasi
1. Edit file `config/config.php` sesuai kebutuhan
2. Edit file `config/database.php` dengan kredensial database Anda
3. Pastikan direktori `uploads/` dapat ditulis (chmod 755)

### 4. Akses Aplikasi
- Buka browser dan akses: `http://localhost/Pkl`
- Login dengan kredensial default:
  - Username: `admin`
  - Password: `admin123`

## Struktur Proyek

```
Pkl/
├── config/
│   ├── config.php          # Konfigurasi aplikasi
│   └── database.php        # Konfigurasi database
├── database/
│   └── schema.sql          # Schema database
├── includes/
│   ├── functions.php       # Fungsi helper
│   ├── header.php          # Header template
│   └── footer.php          # Footer template
├── pages/
│   ├── dashboard.php       # Halaman dashboard
│   ├── login.php           # Halaman login
│   ├── posts.php           # Manajemen konten
│   ├── schedule.php        # Penjadwalan posting
│   ├── categories.php      # Manajemen kategori
│   └── platforms.php       # Manajemen platform
├── uploads/                # Direktori upload gambar
├── index.php               # File utama
├── logout.php              # Logout handler
└── README.md               # Dokumentasi
```

## Teknologi yang Digunakan

- **Backend**: PHP 7.4+
- **Database**: MySQL
- **Frontend**: HTML5, Tailwind CSS, JavaScript
- **Icons**: Font Awesome
- **Styling**: Tailwind CSS (CDN)

## Kontribusi

Silakan buat issue atau pull request untuk memperbaiki bug atau menambah fitur.

## Lisensi

MIT License
```

