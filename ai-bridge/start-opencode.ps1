param(
    [int]$Port = 4096,
    [string]$Password = "",
    [switch]$Tunnel
)

$ErrorActionPreference = "Stop"

# Auto-detect opencode CLI from PATH or common Windows install paths (including OpenCode Desktop)
$opencodeBin = Get-Command opencode, opencode-cli -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty Source
if (-not $opencodeBin) {
    $candidates = @(
        "$env:LOCALAPPDATA\Programs\ai.opencode.desktop\opencode-cli.exe",
        "$env:LOCALAPPDATA\Programs\OpenCode\opencode-cli.exe",
        "$env:USERPROFILE\.opencode\bin\opencode.exe",
        "$env:LOCALAPPDATA\Programs\OpenCode\opencode.exe",
        "$env:USERPROFILE\AppData\Local\opencode\opencode.exe"
    )
    foreach ($c in $candidates) {
        if (Test-Path $c) { $opencodeBin = $c; break }
    }
}

if (-not $opencodeBin) {
    Write-Host "[ERROR] opencode CLI not found on this machine." -ForegroundColor Red
    Write-Host "Please install OpenCode CLI or add opencode.exe to your PATH." -ForegroundColor Yellow
    exit 1
}

if ([string]::IsNullOrWhiteSpace($Password)) {
    if (-not [string]::IsNullOrWhiteSpace($env:OPENCODE_PASSWORD)) {
        $Password = $env:OPENCODE_PASSWORD
    } else {
        $Password = -join ((48..57) + (65..90) + (97..122) | Get-Random -Count 16 | ForEach-Object { [char]$_ })
    }
}

$env:OPENCODE_PASSWORD = $Password
$env:OPENCODE_SERVER_PASSWORD = $Password

$sandboxDir = Join-Path $PSScriptRoot "sandbox"
if (-not (Test-Path $sandboxDir)) {
    New-Item -ItemType Directory -Path $sandboxDir -Force | Out-Null
}

Write-Host "==================================================" -ForegroundColor Cyan
Write-Host " OpenCode Bridge Server (Sandbox Mode)" -ForegroundColor Cyan
Write-Host "==================================================" -ForegroundColor Cyan
Write-Host " Sandbox Path : $sandboxDir"
Write-Host " Local URL    : http://127.0.0.1:$Port"
Write-Host " Username     : opencode"
Write-Host " Password     : $Password" -ForegroundColor Green
Write-Host "==================================================" -ForegroundColor Cyan
Write-Host " Paste the URL & Password above into Admin (/home) -> AI Settings." -ForegroundColor Yellow

if ($Tunnel) {
    Write-Host " For Vercel access, open another terminal and run:" -ForegroundColor Magenta
    Write-Host "   cloudflared tunnel --url http://127.0.0.1:$Port" -ForegroundColor White
}

Set-Location $sandboxDir
& $opencodeBin serve --port $Port --hostname 127.0.0.1
