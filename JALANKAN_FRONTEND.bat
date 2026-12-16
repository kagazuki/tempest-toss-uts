@echo off
title TEMPEST UNIVERSITY - VERSI KHUSUS PRESENTASI (FRONTEND)
color 0B
cls

echo ======================================================================
echo        TEMPEST UNIVERSITY - PRESENTASI FRONTEND (STANDALONE)
echo           Tanpa Database / Siap Langsung Dibuka untuk Presentasi
echo ======================================================================
echo.
echo  Membuka browser ke halaman index presentasi...
start "" "%~dp0uts_frontend\index.html"
echo.
echo  [OK] Berhasil dibuka di browser!
echo  Gunakan tombol 1-Klik Login untuk Mahasiswa / Koordinator / Admin.
echo.
timeout /t 5
exit
