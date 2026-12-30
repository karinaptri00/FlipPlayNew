# FlipPlay — Aplikasi Web Streaming & Baca (Laravel 12 JWT API + Vanilla JS)

FlipPlay terdiri dari:
- `flipplay-api/`: Backend Laravel 12 dengan autentikasi JWT (`php-open-source-saver/jwt-auth`), otorisasi berbasis role (`user` & `creator`), Creator Studio CRUD, upload file cover, CORS, fitur kuis tebak judul media (`Quiz Media Title Guessing`), dan database SQLite/MySQL.
- `src/`: Frontend HTML, Tailwind CSS v4, dan JavaScript murni (`index.html`, `config.js`, `app.js`, `vibe.js`), termasuk halaman login/register, Creator Studio, katalog FlipPlay, dan Kuis Tebak Judul (`#quiz-section`).

---

## 1. Menjalankan Backend (`flipplay-api`)

> Catatan Windows/Laragon: Gunakan PHP 8.2+ (misal `C:\laragon\bin\php\php8.5\php.exe`).

```powershell
cd flipplay-api
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Backend berjalan di `http://127.0.0.1:8000`.

### Akun Demo (Hasil Seeder)
| Nama | Email | Password | Role |
| :--- | :--- | :--- | :--- |
| Budi | `budi@example.com` | `password123` | `user` |
| Sari | `sari@example.com` | `password123` | `creator` |
| Dodi | `dodi@example.com` | `password123` | `creator` |

Seeder juga mengisi 5 konten media awal beserta `synopsis` pada tabel `media` untuk kebutuhan Kuis Tebak Judul.

---

## 2. Menjalankan Frontend (`src/`)

1. Pastikan konfigurasi `API_BASE_URL` di `src/config.js` mengarah ke backend (default: `http://127.0.0.1:8000/api`).
2. Jika mengubah kelas Tailwind di `src/index.html` atau `src/app.js`, kompilasi ulang CSS:
   ```powershell
   npm install
   npx @tailwindcss/cli -i ./src/main.css -o ./src/output.css
   ```
3. Jalankan static server dari root project (misal VS Code Live Server di port `5500` atau `npx serve -l 5500 .`), lalu buka `http://127.0.0.1:5500/src/index.html` (atau `http://localhost:5500/src/index.html`).

---

## 3. Menjalankan Automated Test

Test menggunakan SQLite `:memory:` (konfigurasi di `flipplay-api/phpunit.xml`), sehingga tidak menyentuh database pengembangan.

```powershell
cd flipplay-api
php artisan test
```

---

## 4. Dokumentasi Endpoint API

Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Publik | - | Registrasi akun baru (otomatis mendapat role `user`) & mengembalikan JWT token. |
| `POST` | `/api/login` | Publik | - | Login dengan email & password, mengembalikan JWT token (`access_token`). |
| `GET` | `/api/media` | Publik | - | Mengambil daftar semua konten FlipPlay (mendukung filter `?title=`). |
| `GET` | `/api/media/{media}` | Publik | - | Mengambil detail satu konten beserta daftar user penyimpan. |
| `GET` | `/api/me` | JWT (`Bearer`) | Semua (`user`, `creator`) | Mengambil profil user yang sedang login. |
| `POST` | `/api/logout` | JWT (`Bearer`) | Semua (`user`, `creator`) | Menginvalidasi token JWT aktif (logout). |
| `GET` | `/api/me/media` | JWT (`Bearer`) | Semua (`user`, `creator`) | Mengambil daftar koleksi media milik user yang sedang login. |
| `POST` | `/api/me/media` | JWT (`Bearer`) | Semua (`user`, `creator`) | Menambahkan media ke koleksi pribadi user (`media_id`). |
| `DELETE` | `/api/me/media/{media}` | JWT (`Bearer`) | Semua (`user`, `creator`) | Menghapus media dari koleksi pribadi user. |
| `GET` | `/api/studio/media` | JWT (`Bearer`) | `creator` | Mengambil daftar konten yang dibuat oleh creator yang sedang login. |
| `POST` | `/api/studio/media` | JWT (`Bearer`) | `creator` | Membuat konten baru (`FormData`, mendukung upload `cover` JPG/PNG/WEBP maks 2MB). |
| `GET` | `/api/studio/media/{media}` | JWT (`Bearer`) | `creator` (pemilik) | Mengambil detail konten milik creator sendiri (`403` jika milik creator lain). |
| `PUT` / `PATCH` | `/api/studio/media/{media}` | JWT (`Bearer`) | `creator` (pemilik) | Memperbarui konten milik sendiri. Untuk `FormData` + file, gunakan `POST` dengan `_method=PATCH`. |
| `DELETE` | `/api/studio/media/{media}` | JWT (`Bearer`) | `creator` (pemilik) | Menghapus konten milik sendiri beserta file cover-nya dari storage. |
| `POST` | `/api/studio/media/{media}/cover` | JWT (`Bearer`) | `creator` (pemilik) | Mengunggah / mengganti file cover (`cover`) pada konten milik sendiri. |
| `POST` | `/api/quiz/question` | JWT (`Bearer`) | Semua (`user`, `creator`) | Membuat soal kuis baru (1 sinopsis acak + 4 pilihan judul acak tanpa cover/jawaban benar). |
| `POST` | `/api/quiz/questions/{question}/answer` | JWT (`Bearer`) | Pemilik soal (`user`, `creator`) | Mengirim jawaban (`media_id`), memvalidasi di backend, mengungkap judul benar, dan menolak jawaban ganda (`409`). |
| `GET` | `/api/quiz/score` | JWT (`Bearer`) | Semua (`user`, `creator`) | Mengambil total skor jawaban benar milik pengguna yang sedang login. |

---

## 5. Postman Collection

Import file [`FlipPlay_API.postman_collection.json`](./FlipPlay_API.postman_collection.json) ke Postman. Request **Register** dan **Login** sudah dilengkapi script otomatis untuk menyimpan `access_token` ke variabel collection `{{token}}`.
