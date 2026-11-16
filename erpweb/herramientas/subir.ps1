# subir.ps1 — Sube a GitHub (Xavi2528/fleca360) los commits que hay en C:\fleca360.
# Si GitHub pide iniciar sesión, se abre la ventana o el navegador para que entres con tu cuenta.
$git = Get-ChildItem "$env:LOCALAPPDATA\GitHubDesktop\app-*\resources\app\git\cmd\git.exe" | Sort-Object FullName -Descending | Select-Object -First 1 -ExpandProperty FullName
if (-not $git) { Write-Host 'No encuentro el git de GitHub Desktop.' -ForegroundColor Red; return }
& $git -C C:\fleca360 -c credential.helper= -c credential.helper=manager push -u origin main
& $git -C C:\fleca360 status -sb | Select-Object -First 1
