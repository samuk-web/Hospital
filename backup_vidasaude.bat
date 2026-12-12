@echo off

setlocal

set MYSQL_BIN=C:\xamppp\mysql\bin
set DESTINO=C:\xamppp\backups_vidasaude
set BANCO=vidasaude
set USUARIO=root
set SENHA=

for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyy-MM-dd_HH-mm"') do set DATAHORA=%%i

set PASTA=%DESTINO%\%DATAHORA%
if not exist "%PASTA%" mkdir "%PASTA%"

if "%SENHA%"=="" (
    "%MYSQL_BIN%\mysqldump.exe" -u %USUARIO% --single-transaction --routines --databases %BANCO% > "%PASTA%\vidasaude.sql" 2>> "%DESTINO%\erros.log"
) else (
    "%MYSQL_BIN%\mysqldump.exe" -u %USUARIO% -p%SENHA% --single-transaction --routines --databases %BANCO% > "%PASTA%\vidasaude.sql" 2>> "%DESTINO%\erros.log"
)

if errorlevel 1 (
    echo %DATAHORA% - FALHA no backup >> "%DESTINO%\backup.log"
) else (
    echo %DATAHORA% - Backup concluido >> "%DESTINO%\backup.log"
)

endlocal
