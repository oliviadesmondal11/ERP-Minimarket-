@echo off
setlocal
cd /d "%~dp0"

echo ===================================================================
echo     SETUP & INISIALISASI DATABASE - PT RANTAU MART RIAU
echo ===================================================================
echo.

REM Deteksi lokasi PHP
set PHP_BIN=php
if exist "C:\xampp\php\php.exe" (
    set PHP_BIN=C:\xampp\php\php.exe
)

echo Menggunakan PHP dari: %PHP_BIN%
echo.

"%PHP_BIN%" scripts\setup_database.php

echo.
pause
