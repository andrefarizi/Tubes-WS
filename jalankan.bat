@echo off
setlocal
title WheelTrack
cd /d "%~dp0"

rem === Sesuaikan bila folder Fuseki / Protege dipindah ===
set "FUSEKI_DIR=%USERPROFILE%\Downloads\apache-jena-fuseki-5.1.0\apache-jena-fuseki-5.1.0"
set "PROTEGE_DIR=%USERPROFILE%\Downloads\Protege-5.6.7"

rem --- 1. Fuseki (server SPARQL, wajib) ---
netstat -ano | findstr /r /c:":3030 .*LISTENING" >nul
if not errorlevel 1 (
    echo [OK] Fuseki sudah berjalan di http://localhost:3030
    goto protege
)
if not exist "%FUSEKI_DIR%\fuseki-server.jar" (
    echo [GAGAL] Fuseki tidak ditemukan di "%FUSEKI_DIR%"
    echo Ubah FUSEKI_DIR di file jalankan.bat
    pause
    exit /b 1
)
echo Menjalankan Fuseki...
if not exist "%~dp0storage\app\fuseki-tmp" mkdir "%~dp0storage\app\fuseki-tmp"
rem Folder soket sendiri: di folder TEMP Windows, Java bisa gagal dengan "Unable to establish loopback connection"
start "Fuseki - jangan ditutup" /min /d "%FUSEKI_DIR%" java -Xmx1200M "-Djdk.net.unixdomain.tmpdir=%~dp0storage\app\fuseki-tmp" -jar fuseki-server.jar

:protege
rem --- 2. Protege (melihat/mengedit ontologi) ---
tasklist /fi "imagename eq Protege.exe" | find /i "Protege.exe" >nul
if errorlevel 1 if exist "%PROTEGE_DIR%\Protege.exe" (
    echo Membuka Protege...
    start "" /d "%PROTEGE_DIR%" "%PROTEGE_DIR%\Protege.exe" "%~dp0public\showroom.ttl"
)

rem --- 3. Laravel ---
echo Membuka http://localhost:8000 ... (tutup jendela ini untuk berhenti)
start "" /min cmd /c "timeout /t 6 /nobreak >nul & start http://localhost:8000"
php artisan serve --port=8000
pause
