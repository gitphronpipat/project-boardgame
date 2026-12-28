@echo off
title OpenCode AI Bridge (Sandbox)
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0start-opencode.ps1" -Tunnel %*
echo.
pause
