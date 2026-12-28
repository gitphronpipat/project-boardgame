param(
    [int]$Port = 4096,
    [string]$Password = "",
    [switch]$Tunnel
)

$ErrorActionPreference = "Stop"

# ค้นหา opencode CLI จาก PATH หรือโฟลเดอร์ติดตั้งมาตรฐานบน Windows
$opencodeBin = Get-Command opencode -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source
if (-not $opencodeBin) {
    $candidates = @(
        "$env:USERPROFILE\.opencode\bin\opencode.exe",
        "$env:LOCALAPPDATA\Programs\OpenCode\opencode.exe",
        "$env:USERPROFILE\AppData\Local\opencode\opencode.exe"
    )
    foreach ($c in $candidates) {
        if (Test-Path $c) { $opencodeBin = $c; break }
    }
}

if (-not $opencodeBin) {
    Write-Host "[!] ไม่พบคำสั่ง opencode ในเครื่องนี้" -ForegroundColor Red
    Write-Host "กรุณาติดตั้ง OpenCode CLI ก่อน หรือเพิ่ม opencode.exe ลงใน PATH" -ForegroundColor Yellow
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
Write-Host " นำ URL และ Password ด้านบนไปใส่ในหน้า Admin (/home) -> ตั้งค่า AI" -ForegroundColor Yellow

if ($Tunnel) {
    Write-Host " หากต้องการให้ Vercel เรียกเข้ามา ให้เปิดอีกหน้าต่างแล้วรัน:" -ForegroundColor Magenta
    Write-Host "   cloudflared tunnel --url http://127.0.0.1:$Port" -ForegroundColor White
}

Set-Location $sandboxDir
& $opencodeBin serve --port $Port --hostname 127.0.0.1
