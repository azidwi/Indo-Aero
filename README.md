# Indo Aero Semesta - Warehouse Part Catalog

Katalog part untuk Customer (tanpa login) dan halaman Admin untuk mengelola data part. Laravel 12 + MySQL.

## Cara menjalankan
```
composer install
copy .env.example .env      (atau pakai .env yang sudah ada)
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```
`migrate:fresh --seed` menghapus semua tabel lalu mengisi ulang data part dari `storage/app/inventory.xlsx`
(sheet "Warehouse 02") dan membuat akun admin dari `.env` (ADMIN_USERNAME / ADMIN_PASSWORD).

## Halaman
| URL | Fungsi |
| --- | --- |
| `/` | Pilih Customer / Admin |
| `/home` | Katalog Customer (cari + filter kategori) |
| `/admin/login` | Login admin |
| `/admin` | Dashboard admin (Beranda, Detail Barang, Catalog, Reports, Settings) |

## Struktur penting
- `config/catalog.php` : daftar kategori + foto kategori (`public/images/categories`)
- `app/Imports/PartsImport.php` : baca file Excel inventory
- `app/Http/Controllers/Admin/*` : login & API admin
- `public/js/admin.js`, `public/css/admin.css` : tampilan admin
