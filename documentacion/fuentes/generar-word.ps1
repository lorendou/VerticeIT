# =====================================================================
#  generar-word.ps1 — Arma la carpeta física y el anexo digital en Word/PDF
#
#  1. Completa la plantilla HTML con datos reales (commits de Git y
#     fragmentos de código tomados de los archivos del proyecto).
#  2. Abre el HTML con Microsoft Word (automatización COM), incrusta las
#     imágenes, agrega el índice automático, el QR y los números de página.
#  3. Guarda en .docx y en .pdf dentro de documentacion/.
#
#  Uso:  powershell -File generar-word.ps1 [-Solo carpeta|anexo]
# =====================================================================
param([string]$Solo = "")
$ErrorActionPreference = "Stop"
$raiz   = "C:\Users\Loren\OneDrive\Escritorio\VerticeIT"
$fuente = Join-Path $raiz "documentacion\fuentes"
$salida = Join-Path $raiz "documentacion"

function Escapar([string]$t) { [Net.WebUtility]::HtmlEncode($t) }

# Devuelve las líneas de un archivo entre el primer patrón y el segundo (incluidos).
function Fragmento($archivo, $desde, $hasta, $extra = 0) {
    $lineas = Get-Content (Join-Path $raiz $archivo) -Encoding UTF8
    $i = ($lineas | Select-String -SimpleMatch $desde | Select-Object -First 1).LineNumber - 1
    $j = ($lineas | Select-String -SimpleMatch $hasta | Where-Object { $_.LineNumber -gt $i } | Select-Object -First 1).LineNumber - 1 + $extra
    Escapar (($lineas[$i..$j]) -join "`r`n")
}

# Agrega height="..." a cada <img width="..."> según la proporción real de la imagen
# (Word deforma las imágenes si solo recibe el ancho).
Add-Type -AssemblyName System.Drawing
function Ajustar-Imagenes([string]$html) {
    [regex]::Replace($html, '<img src="([^"]+)" width="(\d+)">', {
        param($m)
        $ruta = [IO.Path]::GetFullPath((Join-Path $fuente $m.Groups[1].Value))
        $img = [System.Drawing.Image]::FromFile($ruta)
        $alto = [math]::Round([int]$m.Groups[2].Value * $img.Height / $img.Width)
        $img.Dispose()
        '<img src="{0}" width="{1}" height="{2}">' -f $m.Groups[1].Value, $m.Groups[2].Value, $alto
    })
}

function Convertir-Word($htmlEntrada, $nombreSalida, $conQR) {
    $word = New-Object -ComObject Word.Application
    $word.Visible = $false
    $word.DisplayAlerts = 0
    try {
        $doc = $word.Documents.Open($htmlEntrada, $false, $false)
        $doc.ActiveWindow.View.Type = 3   # vista "diseño de impresión"

        # Incrustar las imágenes (si no, quedan como vínculos a archivos externos)
        foreach ($s in @($doc.InlineShapes)) {
            if ($s.LinkFormat) { $s.LinkFormat.SavePictureWithDocument = $true; $s.LinkFormat.BreakLink() }
        }

        # Márgenes A4: 2,5 cm izquierda (para el anillado) y 2 cm el resto
        $ps = $doc.PageSetup
        $ps.PaperSize = 7   # A4
        $ps.TopMargin = 62; $ps.BottomMargin = 62; $ps.LeftMargin = 71; $ps.RightMargin = 57

        # Índice automático en lugar de [[INDICE]]
        $r = $doc.Content
        if ($r.Find.Execute("[[INDICE]]")) {
            $r.Text = ""
            $doc.TablesOfContents.Add($r, $true, 1, 2) | Out-Null
        }

        # Código QR al repositorio (campo DISPLAYBARCODE de Word)
        if ($conQR) {
            $r = $doc.Content
            if ($r.Find.Execute("[[QR]]")) {
                $r.Text = ""
                $doc.Fields.Add($r, -1, 'DISPLAYBARCODE "https://github.com/lorendou/VerticeIT" QR \q 3 \s 60', $false) | Out-Null
            }
        }

        # Pie de página: "Vértice IT S.A.S. · Página N"
        $pie = $doc.Sections(1).Footers(1).Range
        $pie.Text = "Vértice IT S.A.S. · Proyecto Capa3D · Página "
        $pie.Font.Name = "Arial"; $pie.Font.Size = 9; $pie.ParagraphFormat.Alignment = 1
        $pie.Collapse(0)
        $doc.Fields.Add($pie, 33) | Out-Null   # 33 = campo PAGE

        # Índice en Arial (estilos TDC 1 y TDC 2 = constantes -20 y -21 de Word)
        foreach ($n in -20, -21) { $doc.Styles.Item($n).Font.Name = "Arial"; $doc.Styles.Item($n).Font.Size = 10 }
        $doc.Fields.Update() | Out-Null
        foreach ($t in @($doc.TablesOfContents)) { $t.Update() }

        $docx = Join-Path $salida "$nombreSalida.docx"
        $pdf  = Join-Path $salida "$nombreSalida.pdf"
        $doc.SaveAs2([string]$docx, 16)             # 16 = .docx
        $doc.ExportAsFixedFormat([string]$pdf, 17)  # 17 = PDF
        Write-Output ("{0}: {1} páginas" -f $nombreSalida, $doc.ComputeStatistics(2))
        $doc.Close(0)
    } finally {
        $word.Quit()
        [void][Runtime.InteropServices.Marshal]::ReleaseComObject($word)
    }
}

# ---------- Carpeta física ----------
if ($Solo -eq "" -or $Solo -eq "carpeta") {
    $html = Get-Content (Join-Path $fuente "carpeta-fisica.html") -Raw -Encoding UTF8

    # Historial de commits
    Push-Location $raiz
    $filas = git log --reverse --format="%h|%ad|%s" --date=format:"%d/%m/%Y %H:%M" | ForEach-Object {
        $p = $_ -split '\|', 3
        "<tr><td>$($p[0])</td><td>$($p[1])</td><td>$(Escapar $p[2])</td></tr>"
    }
    Pop-Location
    $html = $html.Replace("[[COMMITS]]", ($filas -join "`r`n"))

    # Fragmentos de código reales
    $html = $html.Replace("[[CODE_LOGIN]]",    (Fragmento "capa3d\login.php" '$consulta = mysqli_prepare($conexion,' '$_SESSION["rol"]'))
    $html = $html.Replace("[[CODE_REGISTRO]]", (Fragmento "capa3d\registro.php" '// 3) ¿Ya existe una cuenta' 'mysqli_stmt_execute($insertar);'))
    $html = $html.Replace("[[CODE_PAGO]]",     (Fragmento "capa3d\pagar.php" 'if ($accion === "aprobar") {' 'No se pudo aprobar' 2))

    $html = Ajustar-Imagenes $html
    $final = Join-Path $fuente "carpeta-fisica-final.html"
    [IO.File]::WriteAllText($final, $html, (New-Object Text.UTF8Encoding($true)))
    Convertir-Word $final "Carpeta-Fisica-VerticeIT" $true
}

# ---------- Anexo digital ----------
if ($Solo -eq "" -or $Solo -eq "anexo") {
    $anexo = Join-Path $fuente "anexo-digital.html"
    if (Test-Path $anexo) { $h = Ajustar-Imagenes ([IO.File]::ReadAllText($anexo, [Text.Encoding]::UTF8)); $fin = Join-Path $fuente "anexo-digital-final.html"; [IO.File]::WriteAllText($fin, $h, (New-Object Text.UTF8Encoding($true))); Convertir-Word $fin "Anexo-Digital-Diagramas" $false }
}

