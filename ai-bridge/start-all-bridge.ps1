param(
    [int]$OpenCodePort = 4096,
    [int]$OllamaPort = 11434,
    [string]$Password = "",
    [string]$FirebaseUrl = "https://boardgame-4gr-default-rtdb.asia-southeast1.firebasedatabase.app/settings/ai.json"
)

$ErrorActionPreference = "Stop"

function Test-PortOpen {
    param([string]$HostName, [int]$Port)
    try {
        $client = New-Object System.Net.Sockets.TcpClient
        $iar = $client.BeginConnect($HostName, $Port, $null, $null)
        $wait = $iar.AsyncWaitHandle.WaitOne(400, $false)
        if ($wait -and $client.Connected) {
            $client.EndConnect($iar)
            $client.Close()
            return $true
        }
        $client.Close()
    } catch {}
    return $false
}

function Find-Binary {
    param([string[]]$Names, [string[]]$Candidates)
    $cmd = Get-Command $Names -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty Source
    if ($cmd) { return $cmd }
    foreach ($c in $Candidates) {
        if (Test-Path $c) { return $c }
    }
    return $null
}

$opencodeBin = Find-Binary -Names @("opencode", "opencode-cli") -Candidates @(
    "$env:LOCALAPPDATA\Programs\ai.opencode.desktop\opencode-cli.exe",
    "$env:LOCALAPPDATA\Programs\OpenCode\opencode-cli.exe",
    "$env:USERPROFILE\.opencode\bin\opencode.exe",
    "$env:LOCALAPPDATA\Programs\OpenCode\opencode.exe",
    "$env:USERPROFILE\AppData\Local\opencode\opencode.exe"
)
if (-not $opencodeBin) {
    Write-Host "[ERROR] opencode CLI not found on this machine." -ForegroundColor Red
    exit 1
}

$cloudflaredBin = Find-Binary -Names @("cloudflared") -Candidates @(
    "C:\Program Files (x86)\cloudflared\cloudflared.exe",
    "C:\Program Files\cloudflared\cloudflared.exe"
)
if (-not $cloudflaredBin) {
    Write-Host "[ERROR] cloudflared.exe not found on this machine." -ForegroundColor Red
    exit 1
}

if (Test-PortOpen -HostName "127.0.0.1" -Port $OpenCodePort) {
    Write-Host "[WARNING] Port $OpenCodePort is already in use!" -ForegroundColor Yellow
    Write-Host "Please close any existing start-opencode.bat / start-ollama-tunnel.bat windows first," -ForegroundColor Yellow
    Write-Host "then run start-all-bridge.bat again so the password syncs cleanly to Firebase." -ForegroundColor Yellow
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
$logsDir = Join-Path $PSScriptRoot "logs"
if (-not (Test-Path $sandboxDir)) { New-Item -ItemType Directory -Path $sandboxDir -Force | Out-Null }
if (-not (Test-Path $logsDir)) { New-Item -ItemType Directory -Path $logsDir -Force | Out-Null }

$startedProcs = @()

try {
    Write-Host "============================================================" -ForegroundColor Cyan
    Write-Host " Starting 1-Click AI Bridge (OpenCode + Ollama Tunnels)" -ForegroundColor Cyan
    Write-Host "============================================================" -ForegroundColor Cyan

    # 1. Start OpenCode Server
    Write-Host "[1/4] Starting OpenCode Server on 127.0.0.1:$OpenCodePort ..." -ForegroundColor Gray
    $ocOut = Join-Path $logsDir "opencode.out.log"
    $ocErr = Join-Path $logsDir "opencode.err.log"
    $ocProc = Start-Process -FilePath $opencodeBin -ArgumentList @("serve", "--port", "$OpenCodePort", "--hostname", "127.0.0.1") -WorkingDirectory $sandboxDir -NoNewWindow -PassThru -RedirectStandardOutput $ocOut -RedirectStandardError $ocErr
    $startedProcs += $ocProc

    $authHdr = @{ Authorization = "Basic " + [Convert]::ToBase64String([Text.Encoding]::ASCII.GetBytes("opencode:$Password")) }
    $ocReady = $false
    for ($i = 0; $i -lt 30; $i++) {
        Start-Sleep -Milliseconds 500
        try {
            $info = Invoke-RestMethod "http://127.0.0.1:$OpenCodePort/api/info" -Headers $authHdr -TimeoutSec 2
            if ($info.version) { $ocReady = $true; break }
        } catch {}
    }
    if (-not $ocReady) {
        throw "OpenCode Server did not respond on http://127.0.0.1:$OpenCodePort/api/info within 15s."
    }
    Write-Host "      OpenCode ready (v$($info.version))" -ForegroundColor Green

    # 2. Start Cloudflare Tunnels
    Write-Host "[2/4] Starting Cloudflare Tunnels (Ollama + OpenCode) ..." -ForegroundColor Gray
    $olTunnelProc = Start-Process -FilePath $cloudflaredBin -ArgumentList @("tunnel", "--url", "http://localhost:$OllamaPort", "--http-host-header", "localhost", "--metrics", "127.0.0.1:20245") -NoNewWindow -PassThru -RedirectStandardOutput (Join-Path $logsDir "tunnel-ollama.out.log") -RedirectStandardError (Join-Path $logsDir "tunnel-ollama.err.log")
    $startedProcs += $olTunnelProc

    $ocTunnelProc = Start-Process -FilePath $cloudflaredBin -ArgumentList @("tunnel", "--url", "http://127.0.0.1:$OpenCodePort", "--http-host-header", "127.0.0.1", "--metrics", "127.0.0.1:20246") -NoNewWindow -PassThru -RedirectStandardOutput (Join-Path $logsDir "tunnel-opencode.out.log") -RedirectStandardError (Join-Path $logsDir "tunnel-opencode.err.log")
    $startedProcs += $ocTunnelProc

    $ollamaHost = ""
    $opencodeHost = ""
    for ($i = 0; $i -lt 50; $i++) {
        Start-Sleep -Milliseconds 500
        if (-not $ollamaHost) {
            try {
                $qt1 = Invoke-RestMethod "http://127.0.0.1:20245/quicktunnel" -TimeoutSec 2
                if ($qt1.hostname) { $ollamaHost = $qt1.hostname }
            } catch {}
        }
        if (-not $opencodeHost) {
            try {
                $qt2 = Invoke-RestMethod "http://127.0.0.1:20246/quicktunnel" -TimeoutSec 2
                if ($qt2.hostname) { $opencodeHost = $qt2.hostname }
            } catch {}
        }
        if ($ollamaHost -and $opencodeHost) { break }
    }
    if (-not $ollamaHost -or -not $opencodeHost) {
        throw "Failed to obtain Cloudflare Quick Tunnel hostnames within 25s."
    }

    $ollamaPublicUrl = "https://$ollamaHost"
    $opencodePublicUrl = "https://$opencodeHost"
    Write-Host "      Ollama Tunnel  : $ollamaPublicUrl" -ForegroundColor Green
    Write-Host "      OpenCode Tunnel: $opencodePublicUrl" -ForegroundColor Green

    # 3. Fetch live models
    Write-Host "[3/4] Fetching live models from Ollama & OpenCode ..." -ForegroundColor Gray
    $ollamaModels = @()
    try {
        $olTags = Invoke-RestMethod "http://127.0.0.1:$OllamaPort/api/tags" -TimeoutSec 4
        $ollamaModels = @($olTags.models | ForEach-Object { $_.name } | Where-Object { $_ })
    } catch {
        Write-Host "      [WARN] Local Ollama not reachable on port $OllamaPort, using default list." -ForegroundColor Yellow
    }
    if ($ollamaModels.Count -eq 0) {
        $ollamaModels = @("gemma3:4b", "qwen3:4b", "qwen2.5:3b")
    }
    $defaultOllamaModel = if ($ollamaModels -contains "gemma3:4b") { "gemma3:4b" } elseif ($ollamaModels -contains "qwen3:4b") { "qwen3:4b" } else { $ollamaModels[0] }

    $opencodeModels = @()
    try {
        $ocList = Invoke-RestMethod "http://127.0.0.1:$OpenCodePort/api/model" -Headers $authHdr -TimeoutSec 5
        $opencodeModels = @($ocList.data | Where-Object { $_.providerID -eq "opencode" } | ForEach-Object { "$($_.providerID)/$($_.modelID)" })
    } catch {}
    if ($opencodeModels.Count -eq 0) {
        $opencodeModels = @("opencode/deepseek-v4.1-flash-free", "opencode/big-pickle", "opencode/mimo-v2.6-flash-free")
    }
    $defaultOpenCodeModel = if ($opencodeModels -contains "opencode/deepseek-v4.1-flash-free") { "opencode/deepseek-v4.1-flash-free" } else { $opencodeModels[0] }

    # 4. Sync to Firebase settings/ai
    Write-Host "[4/4] Syncing settings to Firebase RTDB ..." -ForegroundColor Gray
    $now = [int][double]::Parse((Get-Date -UFormat %s))
    $patchObj = @{
        provider          = "opencode"
        ollama_url        = $ollamaPublicUrl
        ollama_model      = $defaultOllamaModel
        ollama_models     = $ollamaModels
        opencode_url      = $opencodePublicUrl
        opencode_password = $Password
        opencode_model    = $defaultOpenCodeModel
        opencode_models   = $opencodeModels
        updated_at        = $now
        updated_by        = "start-all-bridge"
    }
    $patchJson = $patchObj | ConvertTo-Json -Depth 5
    $null = Invoke-RestMethod -Uri $FirebaseUrl -Method Patch -ContentType "application/json; charset=utf-8" -Body ([Text.Encoding]::UTF8.GetBytes($patchJson)) -TimeoutSec 10

    Write-Host ""
    Write-Host "============================================================" -ForegroundColor Green
    Write-Host " ALL BRIDGES ONLINE & SYNCED TO FIREBASE!" -ForegroundColor Green
    Write-Host "============================================================" -ForegroundColor Green
    Write-Host " Active Provider  : opencode ($defaultOpenCodeModel)"
    Write-Host " OpenCode Tunnel  : $opencodePublicUrl"
    Write-Host " OpenCode Password: $Password"
    Write-Host " Ollama Tunnel    : $ollamaPublicUrl ($defaultOllamaModel)"
    Write-Host "============================================================" -ForegroundColor Green
    Write-Host " Leave this window open while playing on Vercel or Mobile." -ForegroundColor Yellow
    Write-Host ""

    Read-Host "Press ENTER to stop all bridges and close"
}
finally {
    Write-Host "Stopping bridge processes..." -ForegroundColor Yellow
    foreach ($p in $startedProcs) {
        if ($p -and -not $p.HasExited) {
            try { Stop-Process -Id $p.Id -Force -ErrorAction SilentlyContinue } catch {}
        }
    }
}
