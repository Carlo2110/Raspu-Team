param(
    [switch]$ResetPassword,
    [switch]$ScegliPassword,
    [switch]$ApriChrome,
    [ValidateRange(1024, 65535)]
    [int]$Port = 8767
)

$ErrorActionPreference = 'Stop'
$php = Get-ChildItem -Path 'C:/laragon/bin/php/*/php.exe' -ErrorAction SilentlyContinue |
    Sort-Object FullName -Descending | Select-Object -First 1 -ExpandProperty FullName
if (!$php) {
    $php = (Get-Command php -ErrorAction Stop).Source
}

$dataDir = Join-Path $env:LOCALAPPDATA 'Raspu-Team'
New-Item -ItemType Directory -Path $dataDir -Force | Out-Null
$previousDb = $env:RASPU_LOCAL_DB
$env:RASPU_LOCAL_DB = Join-Path $dataDir 'admin.sqlite'

Push-Location $PSScriptRoot
$browserJob = $null
try {
    if ($ScegliPassword) {
        $segreto = Read-Host 'Nuova password locale' -AsSecureString
        if ($segreto.Length -eq 0) { throw 'Inserisci una password non vuota.' }
        try {
            $credenziale = [pscredential]::new('admin-locale', $segreto)
            [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($credenziale.GetNetworkCredential().Password)) |
                & $php tools/admin-locale.php --password-da-stdin
        } finally {
            $segreto.Dispose()
        }
    } elseif ($ResetPassword) {
        & $php tools/admin-locale.php --reset
    } else {
        & $php tools/admin-locale.php
    }
    if ($LASTEXITCODE -ne 0) { throw 'Configurazione del database locale non riuscita.' }

    $url = "http://127.0.0.1:$Port/index.php"
    Write-Host "Sito locale: $url"
    if ($ApriChrome) {
        $chrome = @($env:ProgramFiles, ${env:ProgramFiles(x86)}, $env:LOCALAPPDATA) |
            Where-Object { $_ } |
            ForEach-Object { Join-Path $_ 'Google\Chrome\Application\chrome.exe' } |
            Where-Object { Test-Path -LiteralPath $_ -PathType Leaf } |
            Select-Object -First 1
        if ($chrome) {
            $browserJob = Start-Job -ArgumentList $url, $chrome -ScriptBlock {
                param($url, $chrome)
                for ($attempt = 0; $attempt -lt 20; $attempt++) {
                    try {
                        Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 1 -ErrorAction Stop | Out-Null
                        Start-Process -FilePath $chrome -ArgumentList $url
                        return
                    } catch {
                        Start-Sleep -Milliseconds 250
                    }
                }
            }
        } else {
            Write-Warning 'Chrome non trovato. Apri la pagina usando il link qui sopra.'
        }
    }
    & $php -S "127.0.0.1:$Port"
} finally {
    if ($browserJob) { Remove-Job -Job $browserJob -Force }
    Pop-Location
    $env:RASPU_LOCAL_DB = $previousDb
}
