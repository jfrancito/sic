@echo off
REM ==============================================================================
REM EJECUTOR DE AUDITORIA DIARIA DE RECIBOS POR HONORARIOS (SUNAT vs OSIRIS)
REM Programado para ejecutarse diariamente a las 17:00 hrs
REM ==============================================================================

cd /d "c:\laragon\www\sic"

echo ------------------------------------------------------------------------------ >> storage\logs\auditoria_rh_diario.log
echo [INICIO DE PROCESO] %DATE% %TIME% >> storage\logs\auditoria_rh_diario.log

"C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" artisan rh:auditar-diario >> storage\logs\auditoria_rh_diario.log 2>&1

echo [FIN DE PROCESO] %DATE% %TIME% >> storage\logs\auditoria_rh_diario.log
echo ------------------------------------------------------------------------------ >> storage\logs\auditoria_rh_diario.log
