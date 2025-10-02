# 📘 Laravel To do list

Proyek ini merupakan aplikasi RESTful API sederhana yang dibuat sebagai bagian dari Tes Teknikal di PT. Dynamic Talenta Navigator.
Aplikasi ini dirancang untuk mengelola daftar tugas (to-do list) seperti menambahkan, memperbarui, menghapus, mengekspor data, dan menampilkan ringkasan dalam bentuk chart.

---

## 🛠 Teknologi yang Digunakan

- Laravel 12
- MySql
- Postman (API testing)
- Maatwebsite/Excel (Export Excel)

---

## Instalasi

1. **Clone repositori ini**
   ```bash
   git clone https://github.com/dwyudistira/Talenvi-technical-test.git
   cd Talenvi-technical-test

2. **Install dependencies**
   ```bash
   composer install
   ```
3. ***Salin file environment**
    ```bash
    cp .env.example .env
    ```
4. ***Atur koneksi database di .env***
    ```bash
    DB_CONNECTION=mysql 
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=db_to_do_list
    DB_USERNAME=username
    DB_PASSWORD=password
    ```
5. ***Generate app key & migrasi***
    ```bash
    php artisan key:generate
    php artisan migrate
    ```
6. ***Menginstall Route Api.php***
    ```bash
    php artisan install:api 
    ```
7. ***Menginstall package excel***
    ```bash
    composer require maatwebsite/excel
    ```
8. ***Jalankan Server Laravel***
    ```bash
    php artisan serve   
    ```