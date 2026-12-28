# 🔗 ศูนย์รวมลิงก์โปรเจกต์ Board Game (Quick Links)

ไฟล์นี้รวบรวมลิงก์สำคัญทั้งหมดสำหรับเปิดใช้งานระบบเกม, Firebase, GitHub และ Vercel (คลิกลิงก์เพื่อเปิดใช้งานได้ทันที)

---

## 1. ลิงก์หลักของโปรเจกต์ (Main Links)

| รายการ | คำอธิบาย | ลิงก์ (คลิกเปิดได้เลย) |
| :--- | :--- | :--- |
| **Production (Vercel)** | ลิงก์เว็บออนไลน์สำหรับเล่นบนมือถือ / คอม | [เปิดเว็บเกม (Vercel)](https://project-boardgame-gitphronpipat.vercel.app) |
| **Vercel Branch URL** | ลิงก์ตรงของ Branch `master` | [เปิด Branch Master](https://project-boardgame-git-master-gitphronpipat.vercel.app) |
| **Vercel Dashboard** | หน้าจัดการ Deploy, Logs และ Env Vars | [เปิด Vercel Project](https://vercel.com/gitphronpipat/project-boardgame) |
| **Localhost (XAMPP)** | ลิงก์ทดสอบบนเครื่องตัวเอง | [เปิด Localhost](http://localhost/project_boardgame/boardgamev.2) |
| **GitHub Repository** | ซอร์สโค้ดหลักของโปรเจกต์ (Branch `master`) | [เปิด GitHub Repo](https://github.com/gitphronpipat/project-boardgame) |

---

## 2. ลิงก์ Firebase (Database & Console)

> **Project ID:** `boardgame-4gr`

| รายการ | คำอธิบาย | ลิงก์ |
| :--- | :--- | :--- |
| **Firebase Console (Overview)** | หน้าหลักจัดการโปรเจกต์ Firebase | [เปิด Firebase Console](https://console.firebase.google.com/project/boardgame-4gr/overview) |
| **Realtime Database (Data)** | ดู / แก้ไข / ลบข้อมูลสดใน RTDB | [เปิด Realtime Database](https://console.firebase.google.com/project/boardgame-4gr/database/boardgame-4gr-default-rtdb/data) |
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

| หน้า / เกม | คำอธิบาย | ลิงก์ออนไลน์ (Vercel) | ลิงก์ Localhost (XAMPP) |
| :--- | :--- | :--- | :--- |
| **เข้าสู่ระบบ** | หน้า Login / สมัครสมาชิก | [Login (Vercel)](https://project-boardgame-gitphronpipat.vercel.app/auth/login) | [Login (Local)](http://localhost/project_boardgame/boardgamev.2/auth/login) |
| **หน้าเลือกเกม (Hub)** | รวมเกมทั้งหมด + ตาราง Ranking + แชทเพื่อน | [Hub (Vercel)](https://project-boardgame-gitphronpipat.vercel.app/player) | [Hub (Local)](http://localhost/project_boardgame/boardgamev.2/player) |
| **Admin Console** | หน้าจัดการผู้ใช้ ห้อง และล้างข้อมูลระบบ | [Admin (Vercel)](https://project-boardgame-gitphronpipat.vercel.app/home) | [Admin (Local)](http://localhost/project_boardgame/boardgamev.2/home) |
| **OX (Tic Tac Toe) — Lobby** | สร้างห้องล็อบบี้เกม OX | [OX Lobby (Vercel)](https://project-boardgame-gitphronpipat.vercel.app/player/lobby/tictactoe) | [OX Lobby (Local)](http://localhost/project_boardgame/boardgamev.2/player/lobby/tictactoe) |
| **OX — เข้าห้องตรง** | สร้างและเข้าห้องเล่น OX ทันที | [OX Room (Vercel)](https://project-boardgame-gitphronpipat.vercel.app/xo) | [OX Room (Local)](http://localhost/project_boardgame/boardgamev.2/xo) |
| **UNO — Lobby** | สร้างห้องล็อบบี้เกมไพ่ UNO (2–12 คน) | [UNO Lobby (Vercel)](https://project-boardgame-gitphronpipat.vercel.app/player/lobby/uno) | [UNO Lobby (Local)](http://localhost/project_boardgame/boardgamev.2/player/lobby/uno) |
| **UNO — เข้าห้องตรง** | สร้างและเข้าห้องเล่น UNO ทันที | [UNO Room (Vercel)](https://project-boardgame-gitphronpipat.vercel.app/uno) | [UNO Room (Local)](http://localhost/project_boardgame/boardgamev.2/uno) |
| **Minesweeper — Lobby** | สร้างห้องกู้ระเบิด (1–4 คน, เลือกโหมด/ธีม) | [Minesweeper Lobby (Vercel)](https://project-boardgame-gitphronpipat.vercel.app/player/lobby/minesweeper) | [Minesweeper Lobby (Local)](http://localhost/project_boardgame/boardgamev.2/player/lobby/minesweeper) |
| **Minesweeper — เข้าห้องตรง** | สร้างและเข้าห้อง Minesweeper ทันที | [Minesweeper Room (Vercel)](https://project-boardgame-gitphronpipat.vercel.app/minesweeper) | [Minesweeper Room (Local)](http://localhost/project_boardgame/boardgamev.2/minesweeper) |

---

## 4. พื้นที่โน้ต / ลิงก์เพิ่มเติม (Custom Notes)

| หัวข้อ | ลิงก์ / รายละเอียด | หมายเหตุ |
| :--- | :--- | :--- |
| *ตัวอย่าง: ลิงก์ส่งงาน / Demo* | *วางลิงก์ที่นี่* | *หมายเหตุเพิ่มเติม* |
| | | |
