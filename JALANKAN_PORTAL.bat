@echo off
title TEMPEST UNIVERSITY - PORTAL LAYANAN MAHASISWA
color 0C
cls

echo ======================================================================
echo           TEMPEST UNIVERSITY - ONE STOP STUDENT SERVICES (TOSS)
echo                 Pusat Layanan Terpadu Akademik & Kemahasiswaan
echo ======================================================================
echo.

:: 1. Cek apakah MySQL XAMPP sudah berjalan di port 3306
netstat -ano | findstr ":3306" >nul 2>&1
if %errorlevel% equ 0 (
    echo  [OK] MySQL Database terdeteksi aktif di port 3306.
) else (
    echo  [..] MySQL belum aktif, mencoba menyalakan MySQL XAMPP...
    if exist "C:\xampp\mysql\bin\mysqld.exe" (
        start "" /b "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --console
        timeout /t 3 /nobreak >nul
        echo  [OK] MySQL XAMPP berhasil dijalankan.
    ) else (
        echo  [PERINGATAN] mysqld.exe tidak ditemukan di C:\xampp\mysql\bin\
        echo  Pastikan Anda telah menyalakan MySQL melalui XAMPP Control Panel!
    )
)

echo.
:: 2. Cek apakah Laravel server sudah berjalan di port 8000
netstat -ano | findstr ":8000" >nul 2>&1
if %errorlevel% equ 0 (
    echo  [OK] Laravel Server sudah aktif di port 8000.
) else (
    echo  [..] Menjalankan server Laravel (toss-portal)...
    cd /d "%~dp0toss-portal"
    start "Laravel Backend Server (Port 8000)" /min php artisan serve --host=0.0.0.0 --port=8000
    timeout /t 3 /nobreak >nul
    echo  [OK] Server Laravel berhasil aktif di http://127.0.0.1:8000
)

echo.
echo ======================================================================
echo  PORTAL SIAP DIGUNAKAN!
echo ======================================================================
echo.
echo  Membuka browser otomatis ke: http://127.0.0.1:8000 ...
start http://127.0.0.1:8000/login
echo.
echo  AKUN UNTUK PENGUJIAN:
echo  ------------------------------------------------------------------
echo  1. Mahasiswa     : aryapertamax@student.tempest.ac.id
echo  2. Koordinator   : nguyenn@tempest.ac.id
echo  3. Administrator : admin.layanan@tempest.ac.id
echo  Sandi (Semua)    : password
echo  (Atau gunakan tombol Single Sign-On / SSO di halaman login)
echo  ------------------------------------------------------------------
echo.
echo  [INFO] Jangan tutup jendela ini jika ingin server tetap menyala.
echo  Tekan sembarang tombol untuk menghentikan server jika sudah selesai...
pause >nul

:: Matikan artisan serve jika jendela ditutup
taskkill /f /im php.exe /fi "WINDOWTITLE eq Laravel Backend Server*" >nul 2>&1
exit
