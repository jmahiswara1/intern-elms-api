# Employee Leave Management System (ELMS) API

## Deskripsi
ELMS API adalah sistem backend RESTful yang dirancang untuk mengelola pengajuan cuti karyawan secara efisien. Sistem ini menyediakan platform terpusat di mana karyawan dapat mengajukan cuti dan melampirkan bukti pendukung, sementara administrator memiliki kontrol penuh untuk memverifikasi, menyetujui, atau menolak pengajuan tersebut. Dibangun dengan fokus pada keamanan, skalabilitas, dan **Clean Code Architecture**, sistem ini memisahkan logika bisnis dari layer data untuk kemudahan pemeliharaan.

## Teknologi yang Digunakan
- **Framework Back-End**: Laravel 11.x
- **Database**: PostgreSQL
- **Authentication**: Laravel Sanctum (Token-based Auth) & Laravel Socialite (OAuth Google/GitHub)
- **Architecture Pattern**: Service-Repository Pattern
- **Testing**: Pest / PHPUnit
- **API Documentation**: Postman Collection

## Instalasi dan Setup

Ikuti langkah-langkah berikut untuk menjalankan proyek di komputer lokal Anda.

### Prasyarat
- PHP >= 8.2
- Composer
- PostgreSQL

### Langkah Instalasi
1. **Clone Repository**
   ```bash
   git clone https://github.com/jmahihswara1/elms-api.git
   cd elms-api
   ```

2. **Install Dependencies**
   ```bash
   composer install
   ```

3. **Konfigurasi Environment (.env)**
   Salin file contoh `.env.example` ke `.env`:
   ```bash
   cp .env.example .env
   ```
   
   Buka file `.env` dan sesuaikan konfigurasi berikut:
   
   **Database (PostgreSQL):**
   ```ini
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=elms
   DB_USERNAME=postgres
   DB_PASSWORD=password_anda
   ```
   
   **OAuth (Google & GitHub - Optional untuk Login Sosmed):**
   ```ini
   GOOGLE_CLIENT_ID=your_client_id
   GOOGLE_CLIENT_SECRET=your_client_secret
   GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/api/auth/google/callback

   GITHUB_CLIENT_ID=your_client_id
   GITHUB_CLIENT_SECRET=your_client_secret
   GITHUB_REDIRECT_URI=http://127.0.0.1:8000/api/auth/github/callback
   ```

4. **Generate App Key**
   ```bash
   php artisan key:generate
   ```

5. **Migrasi dan Seeding Database**
   Perintah ini akan membuat tabel dan mengisi data awal (Admin & Roles).
   ```bash
   php artisan migrate --seed
   ```

6. **Jalankan Server**
   ```bash
   php artisan serve
   ```
   API akan berjalan di `http://127.0.0.1:8000`.

---

## Arsitektur Sistem dan Alur Kerja

Sistem ini dibangun menggunakan **Service-Repository Pattern**, sebuah pendekatan arsitektur yang memisahkan **Business Logic** (Service Layer) dari **Database Queries** (Repository Layer) dan **Request Handling** (Controller Layer).

### Mengapa Pattern Ini?
- **Separation of Concerns**: Controller hanya menangani HTTP request/response. Service menangani aturan bisnis yang kompleks. Repository menangani query database.
- **Testability**: Memudahkan Unit Testing karena setiap layer dapat di-mock secara independen.
- **Maintainability**: Perubahan pada database atau logika bisnis tidak merusak layer lainnya.

### Struktur Layer
1.  **Controller Layer** (`app/Http/Controllers`)
    -   Menerima input dari user (Request).
    -   Melakukan validasi dasar.
    -   Memanggil **Service** untuk memproses data.
    -   Mengembalikan respons JSON standar.
    
2.  **Service Layer** (`app/Services`)
    -   Jantung dari aplikasi. Menangani logika bisnis yang kompleks.
    -   **Contoh Logika**:
        -   Menghitung durasi cuti (mengabaikan hari libur jika diperlukan).
        -   Mengecek apakah kuota cuti user mencukupi (`QuotaRepository`).
        -   Melakukan transaksi database atomik saat approval cuti (update status + potong kuota).
        
3.  **Repository Layer** (`app/Repositories`)
    -   Abstraksi murni untuk akses data.
    -   Menggunakan Interface (`Interfaces/`) dan Implementasi (`Eloquent/`) agar database engine bisa diganti tanpa mengubah Service.
    -   Contoh: `LeaveRepository::getPending()`, `QuotaRepository::findByUserYear()`.

### Alur Fitur Utama (Leave Workflow)

#### 1. Pengajuan Cuti (Employee)
-   **Input**: Employee mengirim `start_date`, `end_date`, `reason`, dan `attachment`.
-   **Proses Service**:
    -   Sistem menghitung total hari cuti.
    -   Sistem mengecek `LeaveQuota` karyawan untuk tahun berjalan.
    -   Jika `quota < total_hari`, sistem melempar Exception (Gagal).
    -   Jika valid, data disimpan dengan status **Pending**.

#### 2. Persetujuan Cuti (Admin)
-   **Input**: Admin mengirim `status` ('approved'/'rejected') dan `admin_note`.
-   **Proses Service**:
    -   Jika **Rejected**: Hanya update status menjadi 'rejected'.
    -   Jika **Approved**: 
        -   Sistem membungkus proses dalam **Database Transaction**.
        -   Status diupdate menjadi 'approved'.
        -   Kuota cuti (`remaining_quota`) karyawan dikurangi sejumlah hari cuti secara otomatis.
    -   Hal ini menjamin integritas data (tidak ada kuota terpotong jika update status gagal, dan sebaliknya).

#### 3. Role-Based Access Control (RBAC)
-   Sistem menggunakan **Policies** (`LeaveRequestPolicy`) dan Middleware untuk membatasi akses.
-   **Admin**: Bisa melihat semua pengajuan, bisa approve/reject.
-   **Employee**: Hanya bisa melihat pengajuan milik sendiri, tidak bisa mengubah status.

---

## Testing dan Dokumentasi API

### Menjalankan Test
Proyek ini dilengkapi dengan Unit Test untuk memastikan logika perhitungan kuota berjalan benar.
```bash
php artisan test
```

### Postman Collection
File koleksi Postman lengkap (`elms_api_postman_collection.json`) disertakan di root direktori. Anda dapat mengimpornya untuk menguji endpoint:
- **Auth**: Register, Login, Social Login.
- **Employee**: Submit Leave, Check Quota.
- **Admin**: Approve/Reject Requests.

> **[Lihat Dokumentasi Postman Lengkap](https://documenter.getpostman.com/view/50579029/2sBXc8pP5D)**
