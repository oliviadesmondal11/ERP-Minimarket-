@echo off
setlocal
cd /d "%~dp0"

if not exist "database\rantaumart.db" (
  echo Database tidak ditemukan. Pastikan folder database ikut diekstrak.
  pause
  exit /b 1
)

set "PYTHON_EXE=C:\Program Files\WindowsApps\OpenAI.CodexPrimaryRuntime.v26-1201-1055-0_26.1201.1055.0_x64__3k8sg7r9htsxt\dependencies\python\python.exe"
if exist "%PYTHON_EXE%" goto run_python
set "PYTHON_EXE="
for /d %%D in ("%ProgramFiles%\WindowsApps\OpenAI.CodexPrimaryRuntime*") do (
  if exist "%%~fD\dependencies\python\python.exe" set "PYTHON_EXE=%%~fD\dependencies\python\python.exe"
)
if defined PYTHON_EXE goto run_python

if exist "%LOCALAPPDATA%\Programs\Python\Python312\python.exe" set "PYTHON_EXE=%LOCALAPPDATA%\Programs\Python\Python312\python.exe"
if not defined PYTHON_EXE if exist "%LOCALAPPDATA%\Programs\Python\Python311\python.exe" set "PYTHON_EXE=%LOCALAPPDATA%\Programs\Python\Python311\python.exe"
if not defined PYTHON_EXE if exist "C:\Program Files\Python312\python.exe" set "PYTHON_EXE=C:\Program Files\Python312\python.exe"
if defined PYTHON_EXE goto run_python

where py >nul 2>nul
if not errorlevel 1 (
  py -3 -c "import sqlite3" >nul 2>nul
  if not errorlevel 1 (
    echo Menjalankan ERP RantauMart dengan Python...
    py -3 app.py
    goto finished
  )
)

where python >nul 2>nul
if not errorlevel 1 (
  python -c "import sqlite3" >nul 2>nul
  if not errorlevel 1 (
    echo Menjalankan ERP RantauMart dengan Python...
    python app.py
    goto finished
  )
)

echo Python tidak ditemukan di komputer ini.
echo Pasang Python 3.11 atau 3.12, lalu jalankan run.bat lagi.
goto finished

:run_python
echo Menjalankan ERP RantauMart dengan Python lokal...
"%PYTHON_EXE%" app.py

:finished
echo.
pause
