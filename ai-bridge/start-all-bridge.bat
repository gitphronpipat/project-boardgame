@echo off
title AI Bridge 1-Click Launcher (OpenCode + Ollama Tunnels)
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0start-all-bridge.ps1" %*
if %errorlevel% neq 0 (
    echo.
    pause
)
