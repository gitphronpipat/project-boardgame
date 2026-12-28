# 🔗 ศูนย์รวมลิงก์โปรเจกต์ Board Game (Quick Links)

ไฟล์นี้รวบรวมลิงก์สำคัญทั้งหมดสำหรับเปิดใช้งานระบบเกม, Firebase, GitHub และ Deploy (สามารถเติมหรือแก้ไขลิงก์ Production / โน้ตเพิ่มเติมได้ในตารางด้านล่าง)

---

## 1. ลิงก์หลักของโปรเจกต์ (Main Links)

| รายการ | คำอธิบาย | ลิงก์ (คลิกเปิด / เติม URL ของคุณ) |
| :--- | :--- | :--- |
| **Production (Vercel)** | ลิงก์เว็บจริงที่ Deploy แล้ว *(เติม URL ของคุณ)* | `https://your-project.vercel.app` |
| **Localhost (XAMPP)** | ลิงก์ทดสอบบนเครื่องตัวเอง | `http://localhost/project_boardgame/boardgamev.2` |
| **GitHub Repository** | ซอร์สโค้ดหลักของโปรเจกต์ (Branch `master`) | https://github.com/gitphronpipat/project-boardgame |
| **Vercel Dashboard** | หน้าจัดการ Deploy และ Environment Variables | https://vercel.com/dashboard |

---

## 2. ลิงก์ Firebase (Database & Console)

> **Project ID:** `boardgame-4gr`

| รายการ | คำอธิบาย | ลิงก์ |
| :--- | :--- | :--- |
| **Firebase Console (Overview)** | หน้าหลักจัดการโปรเจกต์ Firebase | https://console.firebase.google.com/project/boardgame-4gr/overview |
| **Realtime Database (Data)** | ดู / แก้ไข / ลบข้อมูลสดใน RTDB | https://console.firebase.google.com/project/boardgame-4gr/database/boardgame-4gr-default-rtdb/data |
| **RTDB Endpoint URL** | URL ฐานข้อมูลที่ใช้เชื่อมต่อในระบบ | https://boardgame-4gr-default-rtdb.asia-southeast1.firebasedatabase.app |

**โครงสร้างโหนดหลักใน Realtime Database:**
- `presence/{username}` — สถานะออนไลน์ / กำลังเล่นเกม
- `lobbies/{room_id}` — ห้องรอเล่นก่อนเริ่มเกม
- `games/{game_key}/{room_id}` — สถานะกระดานเกมที่กำลังเล่น (`xo`, `uno`, `minesweeper`)
- `game/{game_key}/{username}` — สถิติชนะ / แพ้ / จำนวนครั้งที่เล่น
- `invitations/{to_username}` — คำเชิญเล่นเกม
- `chats/` & `unread_chats/` — ข้อความแชทและแจ้งเตือน

---

## 3. ลิงก์เข้าเล่นเกมและหน้าต่างๆ ในระบบ (Game & System Routes)

> แทนที่ `{BASE_URL}` ด้วย URL เว็บของคุณ (เช่น `http://localhost/project_boardgame/boardgamev.2` หรือลิงก์ Vercel)

| หน้า / เกม | คำอธิบาย | Route Path | ลิงก์ Localhost |
| :--- | :--- | :--- | :--- |
| **เข้าสู่ระบบ** | หน้า Login / สมัครสมาชิก | `/auth/login` | `http://localhost/project_boardgame/boardgamev.2/auth/login` |
| **หน้าเลือกเกม (Hub)** | รวมเกมทั้งหมด + ตาราง Ranking + แชทเพื่อน | `/player` | `http://localhost/project_boardgame/boardgamev.2/player` |
| **Admin Console** | หน้าจัดการผู้ใช้ ห้อง และล้างข้อมูลระบบ | `/home` | `http://localhost/project_boardgame/boardgamev.2/home` |
| **OX (Tic Tac Toe) — Lobby** | สร้างห้องล็อบบี้เกม OX | `/player/lobby/tictactoe` | `http://localhost/project_boardgame/boardgamev.2/player/lobby/tictactoe` |
| **OX — เข้าห้องตรง** | สร้างและเข้าห้องเล่น OX ทันที | `/xo` | `http://localhost/project_boardgame/boardgamev.2/xo` |
| **UNO — Lobby** | สร้างห้องล็อบบี้เกมไพ่ UNO (2–12 คน) | `/player/lobby/uno` | `http://localhost/project_boardgame/boardgamev.2/player/lobby/uno` |
| **UNO — เข้าห้องตรง** | สร้างและเข้าห้องเล่น UNO ทันที | `/uno` | `http://localhost/project_boardgame/boardgamev.2/uno` |
| **Minesweeper — Lobby** | สร้างห้องกู้ระเบิด (1–4 คน, เลือกโหมด/ธีม) | `/player/lobby/minesweeper` | `http://localhost/project_boardgame/boardgamev.2/player/lobby/minesweeper` |
| **Minesweeper — เข้าห้องตรง** | สร้างและเข้าห้อง Minesweeper ทันที | `/minesweeper` | `http://localhost/project_boardgame/boardgamev.2/minesweeper` |

---

## 4. พื้นที่โน้ต / ลิงก์เพิ่มเติม (Custom Notes)

| หัวข้อ | ลิงก์ / รายละเอียด | หมายเหตุ |
| :--- | :--- | :--- |
| *ตัวอย่าง: ลิงก์ส่งงาน / Demo* | *วางลิงก์ที่นี่* | *หมายเหตุเพิ่มเติม* |
| | | |
