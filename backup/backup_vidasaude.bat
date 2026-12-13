@echo off
REM =====================================================================
REM VidaSaude - Backup automatico do banco de dados (NF003)
REM Cria uma pasta com data e hora e salva nela uma copia do banco.
REM Este arquivo e executado a cada 2 horas pelo Agendador de Tarefas.
REM =====================================================================

setlocal

REM ---- Configuracoes (ajuste se o seu XAMPP estiver em outro lugar) ----
set MYSQL_BIN=C:\xamppp\mysql\bin
set DESTINO=C:\xamppp\backups_vidasaude
set BANCO=vidasaude
set USUARIO=root
REM Se o root tiver senha, coloque-a depois do sinal de igual:
set SENHA=

REM ---- Data e hora no formato AAAA-MM-DD_HH-MM (ex.: 2026-11-10_14-00) ----
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyy-MM-dd_HH-mm"') do set DATAHORA=%%i

set PASTA=%DESTINO%\%DATAHORA%
if not exist "%PASTA%" mkdir "%PASTA%"

REM ---- Gera a copia com o mysqldump (vem junto com o XAMPP) ----
if "%SENHA%"=="" (
    "%MYSQL_BIN%\mysqldump.exe" -u %USUARIO% --single-transaction --routines --databases %BANCO% > "%PASTA%\vidasaude.sql" 2>> "%DESTINO%\erros.log"
) else (
    "%MYSQL_BIN%\mysqldump.exe" -u %USUARIO% -p%SENHA% --single-transaction --routines --databases %BANCO% > "%PASTA%\vidasaude.sql" 2>> "%DESTINO%\erros.log"
)

REM ---- Registra o resultado em um arquivo de log ----
if errorlevel 1 (
    echo %DATAHORA% - FALHA no backup >> "%DESTINO%\backup.log"
) else (
    echo %DATAHORA% - Backup concluido >> "%DESTINO%\backup.log"
)

endlocal
