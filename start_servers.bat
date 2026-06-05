@echo off
title WorkforceAI - System Launcher
color 0A

echo ==========================================================
echo               WORKFORCE AI - SYSTEM LAUNCHER
echo ==========================================================
echo.
echo Kiem tra PHP trong XAMPP...
if not exist "C:\xampp\php\php.exe" (
    echo [LOI] Khong tim thay C:\xampp\php\php.exe
    echo Vui long kiem tra lai XAMPP da cai dat dung thu muc chua.
    pause
    exit /b
)

echo.
echo [1] Dang khoi dong may chu Backend (Port 8000)...
start "WorkforceAI Backend (Port 8000)" cmd /c "cd backend && C:\xampp\php\php.exe -S 127.0.0.1:8000 index.php"

echo [2] Dang khoi dong may chu Frontend (Port 3000)...
start "WorkforceAI Frontend (Port 3000)" cmd /c "cd frontend && C:\xampp\php\php.exe -S 127.0.0.1:3000"

echo.
echo ==========================================================
echo   HE THONG DA DUOC KHOI DONG THANH CONG!
echo.
echo   - Giao dien Web : http://127.0.0.1:3000
echo   - Backend API   : http://127.0.0.1:8000
echo.
echo   * Luu y: Giao dien da duoc mo tren trinh duyet cua ban.
echo   * De tat may chu, hay dong cac cua so Terminal mau den.
echo ==========================================================
echo.

timeout /t 3 >nul
start http://127.0.0.1:3000
