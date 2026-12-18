# RepeaterKit — Automated WordPress.org SVN Deployment Script
param (
    [Parameter(Mandatory=$false)]
    [string]$Password
)

$ErrorActionPreference = "Stop"

$svnExe = "E:\wp-pluggin\tools\svn\bin\svn.exe"
$workingCopy = "E:\wp-pluggin\svn-checkout\repeaterkit"
$username = "shubhadipbhowmikdev"

if (-not (Test-Path $svnExe)) {
    Write-Error "SVN executable not found at: $svnExe"
    exit 1
}

if (-not (Test-Path $workingCopy)) {
    Write-Error "Working copy not found at: $workingCopy"
    exit 1
}

if (-not $Password) {
    $secPass = Read-Host -Prompt "Enter your WordPress.org SVN Password for $username" -AsSecureString
    $BSTR = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($secPass)
    $Password = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($BSTR)
}

Write-Output "=== Deploying RepeaterKit 1.0.0 to WordPress.org Subversion Repository ==="
Write-Output "SVN URL: https://plugins.svn.wordpress.org/repeaterkit"
Write-Output "SVN Username: $username"

Set-Location $workingCopy

Write-Output "Checking working copy status..."
& $svnExe status

Write-Output "Committing initial release 1.0.0..."
& $svnExe commit -m "Initial release of RepeaterKit 1.0.0" --username $username --password $Password --non-interactive

if ($LASTEXITCODE -eq 0) {
    Write-Output "=========================================================="
    Write-Output " SUCCESS! RepeaterKit 1.0.0 is committed to WordPress.org!"
    Write-Output " Public URL: https://wordpress.org/plugins/repeaterkit"
    Write-Output "=========================================================="
} else {
    Write-Error "SVN commit failed with exit code: $LASTEXITCODE"
}
