@echo off
title Ollama Cloudflare Tunnel (For Vercel)
echo ============================================================
echo  Ollama Cloudflare Tunnel - Connect Local AI to Vercel
echo ============================================================
echo  1. Make sure Ollama is running (http://localhost:11434)
echo  2. Copy the https://....trycloudflare.com URL shown below
echo  3. Paste it into Admin (/home) -^> Ollama Base URL
echo ============================================================
echo.

where cloudflared >nul 2>nul
if %errorlevel% equ 0 (
    cloudflared tunnel --url http://localhost:11434 --http-host-header localhost
    goto :end
)

if exist "C:\Program Files (x86)\cloudflared\cloudflared.exe" (
    "C:\Program Files (x86)\cloudflared\cloudflared.exe" tunnel --url http://localhost:11434 --http-host-header localhost
    goto :end
)

if exist "C:\Program Files\cloudflared\cloudflared.exe" (
    "C:\Program Files\cloudflared\cloudflared.exe" tunnel --url http://localhost:11434 --http-host-header localhost
    goto :end
)

echo [ERROR] cloudflared.exe not found!
:end
echo.
pause
