# Convertir una imatge (PNG, JPG, BMP, GIF) a icona .ico amb mides 16, 24, 32, 48, 64, 128 i 256.
# Ús: arrossega la imatge (o diverses) a sobre de l'accés directe «Convertir a ICO» de l'escriptori.
# L'icona es desa al costat de la imatge, amb el mateix nom i acabada en .ico.
param([Parameter(ValueFromRemainingArguments = $true)][string[]]$Fitxers)
Add-Type -AssemblyName System.Drawing
Add-Type -AssemblyName System.Windows.Forms

function Convertir-Ico([string]$src) {
    $img = [System.Drawing.Image]::FromFile($src)
    try {
        $mides = 16, 24, 32, 48, 64, 128, 256
        $pngs = foreach ($m in $mides) {
            $bmp = New-Object System.Drawing.Bitmap $m, $m
            $g = [System.Drawing.Graphics]::FromImage($bmp)
            $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
            $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
            $g.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
            $g.Clear([System.Drawing.Color]::Transparent)
            # sense deformar: la imatge cap dins del quadrat, centrada
            $e = [Math]::Min($m / $img.Width, $m / $img.Height)
            $w = [int][Math]::Round($img.Width * $e); $h = [int][Math]::Round($img.Height * $e)
            $g.DrawImage($img, [int](($m - $w) / 2), [int](($m - $h) / 2), $w, $h)
            $g.Dispose()
            $ms = New-Object System.IO.MemoryStream
            $bmp.Save($ms, [System.Drawing.Imaging.ImageFormat]::Png); $bmp.Dispose()
            , $ms.ToArray()
        }
    } finally { $img.Dispose() }
    $dst = [IO.Path]::ChangeExtension($src, '.ico')
    $fs = [IO.File]::Create($dst); $bw = New-Object System.IO.BinaryWriter $fs
    $bw.Write([UInt16]0); $bw.Write([UInt16]1); $bw.Write([UInt16]$mides.Count)
    $off = 6 + 16 * $mides.Count
    for ($i = 0; $i -lt $mides.Count; $i++) {
        $m = $mides[$i]; $b = $pngs[$i]
        $bw.Write([byte]($(if ($m -ge 256) { 0 } else { $m }))); $bw.Write([byte]($(if ($m -ge 256) { 0 } else { $m })))
        $bw.Write([byte]0); $bw.Write([byte]0); $bw.Write([UInt16]1); $bw.Write([UInt16]32)
        $bw.Write([UInt32]$b.Length); $bw.Write([UInt32]$off); $off += $b.Length
    }
    foreach ($b in $pngs) { $bw.Write($b) }
    $bw.Close()
    return $dst
}

if (-not $Fitxers) {
    $dlg = New-Object System.Windows.Forms.OpenFileDialog
    $dlg.Title = 'Tria la imatge per convertir a icona'; $dlg.Filter = 'Imatges|*.png;*.jpg;*.jpeg;*.bmp;*.gif'; $dlg.Multiselect = $true
    if ($dlg.ShowDialog() -ne 'OK') { exit }
    $Fitxers = $dlg.FileNames
}
$fets = @(); $errors = @()
foreach ($f in $Fitxers) { try { $fets += Convertir-Ico $f } catch { $errors += "$f : $($_.Exception.Message)" } }
$txt = ''
if ($fets) { $txt += "Icona feta:`n" + ($fets -join "`n") }
if ($errors) { $txt += "`n`nNo s'ha pogut convertir:`n" + ($errors -join "`n") }
if ($env:ICO_SENSE_AVIS) { $txt; exit }   # per provar-lo sense la finestra
[System.Windows.Forms.MessageBox]::Show($txt, 'Convertir a ICO') | Out-Null
