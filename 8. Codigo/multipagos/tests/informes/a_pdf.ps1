# Convierte .docx a .pdf con Word (o WPS) instalado en el equipo.
#   powershell -ExecutionPolicy Bypass -File tests/informes/a_pdf.ps1 "ruta1.docx" "ruta2.docx"
param([Parameter(ValueFromRemainingArguments = $true)][string[]]$Archivos)
$word = New-Object -ComObject Word.Application
$word.Visible = $false
$word.DisplayAlerts = 0
try {
    foreach ($a in $Archivos) {
        $ruta = (Resolve-Path -LiteralPath $a).Path
        $pdf = [System.IO.Path]::ChangeExtension($ruta, '.pdf')
        $doc = $word.Documents.Open($ruta, $false, $true)
        $doc.SaveAs([ref]$pdf, [ref]17)
        $doc.Close([ref]0)
        Write-Output "PDF: $pdf"
    }
} finally {
    try { $word.Quit() } catch { }
    try { [System.Runtime.Interopservices.Marshal]::ReleaseComObject($word) | Out-Null } catch { }
}
