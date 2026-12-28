# ⚡ OpenCode AI Bridge (Sandbox)

โฟลเดอร์นี้ใช้สำหรับเปิด `opencode serve` ในโหมด Sandbox (`ai-bridge/sandbox/`) เพื่อไม่ให้ Agent มองเห็นไฟล์โค้ดหรือ Config ลับของโปรเจกต์

## วิธีใช้งาน (ดับเบิลคลิกได้เลย)
1. ดับเบิลคลิกไฟล์ **`start-opencode.bat`** (ไม่ต้องพิมพ์คำสั่ง PowerShell เอง)
2. นำ **URL** และ **Password** ที่แสดงบนหน้าต่างไปใส่ในหน้า **Admin (`/home`) → แท็บ "ตั้งค่า AI"** → ส่วน **OpenCode Bridge**
3. หากเล่นผ่าน **Vercel / มือถือ** ให้เปิดอีกหน้าต่างแล้วรันคำสั่ง `cloudflared tunnel --url http://127.0.0.1:4096` ตามที่แสดงบนหน้าจอ แล้วนำลิงก์ที่ได้ไปใส่ในช่อง OpenCode URL
4. กด **"บันทึกการตั้งค่า AI"** แล้วเลือกใช้ **⚡ OpenCode** ในหน้า Admin หรือหน้า Lobby เกม **AI D&D Adventure** ได้เลย
