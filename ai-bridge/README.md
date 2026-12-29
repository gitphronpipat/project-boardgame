# ⚡ AI Bridge (OpenCode + Ollama Cloudflare Tunnel)

โฟลเดอร์นี้ใช้สำหรับเปิด **OpenCode Sandbox (`ai-bridge/sandbox/`)** และ **Cloudflare Tunnel** เพื่อให้เว็บบน **Vercel / มือถือ** เรียกใช้งาน AI ในเครื่องได้โดยอัตโนมัติ

## วิธีใช้งานแบบ 1-Click (แนะนำ)
1. ดับเบิลคลิกไฟล์ **`start-all-bridge.bat`** (ปิดหน้าต่าง bridge เก่าก่อนถ้าเปิดค้างไว้)
2. สคริปต์จะเปิดทั้ง **OpenCode Server**, **Ollama Tunnel** (`--http-host-header localhost` แก้ 403), และ **OpenCode Tunnel** ให้อัตโนมัติ
3. เมื่อเชื่อมต่อสำเร็จ สคริปต์จะอัปเดต URL และ Password ลง **Firebase `settings/ai`** ให้เองทันที — เปิดเว็บเล่นได้เลยไม่ต้องก๊อปปี้วางเอง!

## วิธีใช้งานแบบแยกหน้าต่าง (Manual)
1. **`start-opencode.bat`**: เปิด OpenCode Sandbox ที่ `http://127.0.0.1:4096`
2. **`start-ollama-tunnel.bat`**: เปิด Cloudflare Tunnel ให้ Ollama (`http://localhost:11434`) พร้อม `--http-host-header localhost`
3. สำหรับ OpenCode บน Vercel ให้รัน `cloudflared tunnel --url http://127.0.0.1:4096 --http-host-header 127.0.0.1` เพิ่มอีกหน้าต่าง แล้วนำ URL + Password ไปกรอกในหน้า **Admin (`/home`) → แท็บ "ตั้งค่า AI"**
