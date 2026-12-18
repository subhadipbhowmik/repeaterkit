# RepeaterKit — Production Release Packaging Script (PowerShell)
# Builds repeaterkit.zip with standard forward slashes, excluding dev and test files.

$ErrorActionPreference = "Stop"

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$scriptDir  = Split-Path -Parent $MyInvocation.MyCommand.Path
$pluginDir  = Split-Path -Parent $scriptDir
$rootDir    = Split-Path -Parent $pluginDir
$buildDir   = Join-Path $rootDir "build"
$zipFile    = Join-Path $buildDir "repeaterkit.zip"

Write-Output "=== Building RepeaterKit Production Release ZIP ==="

if (-not (Test-Path $buildDir)) {
    New-Item -ItemType Directory -Path $buildDir -Force | Out-Null
}
if (Test-Path $zipFile) {
    Remove-Item -Path $zipFile -Force
}

$zipStream = [System.IO.File]::Open($zipFile, [System.IO.FileMode]::Create)
$archive   = New-Object System.IO.Compression.ZipArchive($zipStream, [System.IO.Compression.ZipArchiveMode]::Create)

$excludePatterns = @(
    "^\.git",
    "^\.github",
    "^\.phpunit",
    "^poc",
    "^tests",
    "^bin",
    "^docs",
    "^composer\.",
    "^package",
    "^node_modules",
    "^vendor",
    "^phpcs\.xml\.dist",
    "^phpunit\.xml\.dist",
    "^CODE_OF_CONDUCT\.md",
    "^CONTRIBUTING\.md",
    "^SECURITY\.md"
)

$allFiles = Get-ChildItem -Path $pluginDir -Recurse -File

foreach ($file in $allFiles) {
    $relPath = $file.FullName.Substring($pluginDir.Length + 1)
    
    $skip = $false
    foreach ($pat in $excludePatterns) {
        if ($relPath -match $pat) {
            $skip = $true
            break
        }
    }
    if ($skip) { continue }
    
    # Ensure forward slash path in ZIP archive
    $entryName = "repeaterkit/" + ($relPath -replace '\\', '/')
    [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $file.FullName, $entryName) | Out-Null
}

$archive.Dispose()
$zipStream.Dispose()

$zipSize = (Get-Item $zipFile).Length / 1KB
Write-Output "Release ZIP built successfully at: $zipFile"
Write-Output "Package Size: $([math]::Round($zipSize, 2)) KB"
