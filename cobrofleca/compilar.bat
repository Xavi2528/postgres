@echo off
rem Compila cobrofleca.exe con el compilador que ya trae Windows (.NET Framework 4)
cd /d "%~dp0"
"%WINDIR%\Microsoft.NET\Framework\v4.0.30319\csc.exe" /nologo /target:exe /out:cobrofleca.exe /r:System.Web.Extensions.dll cobrofleca.cs
if errorlevel 1 (echo. & echo ERROR al compilar & pause & exit /b 1)
echo.
echo Listo: cobrofleca.exe
pause
