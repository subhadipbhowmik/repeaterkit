Add-Type -AssemblyName System.IO.Compression.FileSystem

$zipPath = "E:\wp-pluggin\wp-pluggin\build\repeaterkit.zip"
$outputPath = "E:\wp-pluggin\wp-pluggin\repeaterkit\docs\evidence\packaging\zip-contents.txt"

$zip = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
$lines = [System.Collections.Generic.List[string]]::new()
$lines.Add("RepeaterKit Production ZIP Manifest")
$lines.Add("===================================")
$lines.Add("ZIP File: $zipPath")
$lines.Add("Total Entries: $($zip.Entries.Count)")
$lines.Add("")
$lines.Add(("{0,-50} {1,12} {2,12}" -f "Archive Entry", "Length (B)", "Compressed (B)"))
$lines.Add(("{0,-50} {1,12} {2,12}" -f ("-" * 50), ("-" * 12), ("-" * 12)))

$forbidden = @('.git', 'tests', 'bin', 'docs', 'node_modules', 'vendor', 'composer', 'package', 'phpcs', 'phpunit', 'poc')
$hasForbidden = $false

foreach ($entry in ($zip.Entries | Sort-Object FullName)) {
    $lines.Add(("{0,-50} {1,12} {2,12}" -f $entry.FullName, $entry.Length, $entry.CompressedLength))
    foreach ($f in $forbidden) {
        if ($entry.FullName -match ('/' + [regex]::Escape($f) + '/') -or $entry.FullName -match ('^repeaterkit/' + [regex]::Escape($f))) {
            $hasForbidden = $true
            $lines.Add("  [FORBIDDEN ENTRY DETECTED: $f]")
        }
    }
}
$zip.Dispose()

$lines.Add("")
$lines.Add("Forbidden files found: $(if ($hasForbidden) { 'YES (FAIL)' } else { 'NO (PASS)' })")
[System.IO.File]::WriteAllLines($outputPath, $lines, [System.Text.Encoding]::UTF8)
Write-Output ($lines -join "`n")
