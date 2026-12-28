# ⚡ OpenCode AI Bridge (Sandbox)

โฟลเดอร์นี้ใช้สำหรับเปิด `opencode serve` ในโหมด Sandbox (`ai-bridge/sandbox/`) เพื่อไม่ให้ Agent มองเห็นไฟล์โค้ดหรือ Config ลับของโปรเจกต์

## วิธีใช้งาน
1. เปิด PowerShell แล้วรัน:
   ```powershell
   .\ai-bridge\start-opencode.ps1
   ```
   *(หรือใส่ `-Tunnel` เพื่อดูคำสั่งเปิด Cloudflare Tunnel สำหรับ Vercel)*
2. คัดลอก **URL** และ **Password** ที่แสดงบนหน้าจอไปใส่ในหน้า **Admin (`/home`) → แท็บ "ตั้งค่า AI"** → ส่วน **OpenCode Bridge**
3. กด **"บันทึกการตั้งค่า AI"** แล้วเลือกใช้ **⚡ OpenCode** ในหน้า Admin หรือหน้า Lobby เกม **AI D&D Adventure** ได้เลย
