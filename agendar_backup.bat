@echo off

schtasks /create /tn "VidaSaude - Backup do banco" /tr "\"%~dp0backup_vidasaude.bat\"" /sc hourly /mo 2 /f

if errorlevel 1 (
    echo.
    echo Nao foi possivel criar a tarefa. Execute como administrador.
) else (
    echo.
    echo Tarefa criada! O backup sera feito a cada 2 horas.
    echo Para testar agora: schtasks /run /tn "VidaSaude - Backup do banco"
)

pause
