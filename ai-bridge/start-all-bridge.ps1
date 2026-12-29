param(
    [int]$OpenCodePort = 4096,
    [int]$OllamaPort = 11434,
    [int]$OllamaProxyPort = 11435,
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

$sshBin = Find-Binary -Names @("ssh") -Candidates @("C:\Windows\System32\OpenSSH\ssh.exe")
if (-not $sshBin) {
    Write-Host "[ERROR] OpenSSH (ssh.exe) not found on this machine." -ForegroundColor Red
    exit 1
}

$nodeBin = Find-Binary -Names @("node") -Candidates @("C:\Program Files\nodejs\node.exe")
if (-not $nodeBin) {
    Write-Host "[ERROR] node.exe not found on this machine." -ForegroundColor Red
    exit 1
}

if (Test-PortOpen -HostName "127.0.0.1" -Port $OpenCodePort) {
    Write-Host "[WARNING] Port $OpenCodePort is already in use!" -ForegroundColor Yellow
    Write-Host "Please close any existing OpenCode/Bridge windows first, then re-run start-all-bridge.bat." -ForegroundColor Yellow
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
$proxyScript = Join-Path $PSScriptRoot "ollama-proxy.js"
if (-not (Test-Path $sandboxDir)) { New-Item -ItemType Directory -Path $sandboxDir -Force | Out-Null }
if (-not (Test-Path $logsDir)) { New-Item -ItemType Directory -Path $logsDir -Force | Out-Null }

$startedProcs = @()

try {
    Write-Host "============================================================" -ForegroundColor Cyan
    Write-Host " Starting 1-Click AI Bridge (OpenCode + Ollama via SSH)" -ForegroundColor Cyan
    Write-Host "============================================================" -ForegroundColor Cyan

    # 1. Start OpenCode Server
    Write-Host "[1/5] Starting OpenCode Server on 127.0.0.1:$OpenCodePort ..." -ForegroundColor Gray
    $ocProc = Start-Process -FilePath $opencodeBin -ArgumentList @("serve", "--port", "$OpenCodePort", "--hostname", "127.0.0.1") -WorkingDirectory $sandboxDir -NoNewWindow -PassThru -RedirectStandardOutput (Join-Path $logsDir "opencode.out.log") -RedirectStandardError (Join-Path $logsDir "opencode.err.log")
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

    # 2. Start Ollama Host-Header Proxy
    Write-Host "[2/5] Starting Ollama Host-Header Proxy on 127.0.0.1:$OllamaProxyPort ..." -ForegroundColor Gray
    $env:PROXY_PORT = "$OllamaProxyPort"
    $env:OLLAMA_PORT = "$OllamaPort"
    $pxProc = Start-Process -FilePath $nodeBin -ArgumentList @($proxyScript) -NoNewWindow -PassThru -RedirectStandardOutput (Join-Path $logsDir "ollama-proxy.out.log") -RedirectStandardError (Join-Path $logsDir "ollama-proxy.err.log")
    $startedProcs += $pxProc

    # 3. Start localhost.run SSH Tunnels
    Write-Host "[3/5] Starting localhost.run SSH Tunnels (Ollama + OpenCode) ..." -ForegroundColor Gray
    $olLog = Join-Path $logsDir "lhr-ollama.out.log"
    $ocLog = Join-Path $logsDir "lhr-opencode.out.log"
    Remove-Item $olLog, $ocLog -ErrorAction SilentlyContinue

    $olTunnelProc = Start-Process -FilePath $sshBin -ArgumentList @("-T", "-o", "StrictHostKeyChecking=no", "-o", "UserKnownHostsFile=NUL", "-o", "ServerAliveInterval=30", "-R", "80:127.0.0.1:$OllamaProxyPort", "nokey@localhost.run") -NoNewWindow -PassThru -RedirectStandardOutput $olLog -RedirectStandardError (Join-Path $logsDir "lhr-ollama.err.log")
    $startedProcs += $olTunnelProc

    $ocTunnelProc = Start-Process -FilePath $sshBin -ArgumentList @("-T", "-o", "StrictHostKeyChecking=no", "-o", "UserKnownHostsFile=NUL", "-o", "ServerAliveInterval=30", "-R", "80:127.0.0.1:$OpenCodePort", "nokey@localhost.run") -NoNewWindow -PassThru -RedirectStandardOutput $ocLog -RedirectStandardError (Join-Path $logsDir "lhr-opencode.err.log")
    $startedProcs += $ocTunnelProc

    $ollamaPublicUrl = ""
    $opencodePublicUrl = ""
    for ($i = 0; $i -lt 40; $i++) {
        Start-Sleep -Milliseconds 500
        if (-not $ollamaPublicUrl -and (Test-Path $olLog)) {
            $txt = Get-Content $olLog -Raw -ErrorAction SilentlyContinue
            if ($txt -match '(https://[a-z0-9]+\.lhr\.life)') { $ollamaPublicUrl = $Matches[1] }
        }
        if (-not $opencodePublicUrl -and (Test-Path $ocLog)) {
            $txt2 = Get-Content $ocLog -Raw -ErrorAction SilentlyContinue
            if ($txt2 -match '(https://[a-z0-9]+\.lhr\.life)') { $opencodePublicUrl = $Matches[1] }
        }
        if ($ollamaPublicUrl -and $opencodePublicUrl) { break }
    }
    if (-not $ollamaPublicUrl -or -not $opencodePublicUrl) {
        throw "Failed to obtain localhost.run URLs within 20s."
    }
    Write-Host "      Ollama Tunnel  : $ollamaPublicUrl" -ForegroundColor Green
    Write-Host "      OpenCode Tunnel: $opencodePublicUrl" -ForegroundColor Green

    # 4. Fetch live models & verify HTTP 200
    Write-Host "[4/5] Verifying HTTP 200 & fetching models ..." -ForegroundColor Gray
    $ollamaModels = @()
    try {
        $olTags = Invoke-RestMethod "$ollamaPublicUrl/api/tags" -TimeoutSec 10
        $ollamaModels = @($olTags.models | ForEach-Object { $_.name } | Where-Object { $_ })
        Write-Host "      Ollama HTTP 200 OK ($($ollamaModels.Count) models)" -ForegroundColor Green
    } catch {
        Write-Host "      [WARN] Ollama tunnel check failed: $($_.Exception.Message)" -ForegroundColor Yellow
    }
    if ($ollamaModels.Count -eq 0) {
        $ollamaModels = @("qwen3:4b", "gemma3:4b", "qwen2.5:3b")
    }
    $defaultOllamaModel = if ($ollamaModels -contains "qwen3:4b") { "qwen3:4b" } elseif ($ollamaModels -contains "gemma3:4b") { "gemma3:4b" } else { $ollamaModels[0] }

    $opencodeModels = @()
    try {
        $ocList = Invoke-RestMethod "$opencodePublicUrl/api/model" -Headers $authHdr -TimeoutSec 10
        $opencodeModels = @($ocList.data | Where-Object { $_.providerID -eq "opencode" } | ForEach-Object { "$($_.providerID)/$($_.modelID)" })
        Write-Host "      OpenCode HTTP 200 OK ($($opencodeModels.Count) free models)" -ForegroundColor Green
    } catch {
        Write-Host "      [WARN] OpenCode tunnel check failed: $($_.Exception.Message)" -ForegroundColor Yellow
    }
    if ($opencodeModels.Count -eq 0) {
        $opencodeModels = @("opencode/deepseek-v4.1-flash-free", "opencode/big-pickle", "opencode/mimo-v2.6-flash-free")
    }
    $defaultOpenCodeModel = if ($opencodeModels -contains "opencode/deepseek-v4.1-flash-free") { "opencode/deepseek-v4.1-flash-free" } else { $opencodeModels[0] }

    # 5. Sync to Firebase settings/ai
    Write-Host "[5/5] Syncing settings to Firebase RTDB ..." -ForegroundColor Gray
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
