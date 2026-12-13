@echo off
REM =====================================================================
REM Cria no Agendador de Tarefas do Windows uma tarefa que executa o
REM backup_vidasaude.bat a cada 2 horas.
REM Execute este arquivo UMA vez: clique com o botao direito e escolha
REM "Executar como administrador".
REM =====================================================================

REM %~dp0 = pasta onde este arquivo esta (a pasta "backup" do projeto)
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
