@echo off
title Setup SIPPSES untuk XAMPP
echo Menjalankan setup otomatis SIPPSES untuk XAMPP...
echo.
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup-xampp.ps1" %*
echo.
pause
