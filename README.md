# RecallMate — AI 輔助深度閱讀與主動回想學習系統

RecallMate 是一套結合 **主動回想（Active Recall）**、**SM-2 間隔重複演算法（Spaced Repetition）** 與 **Gemini API** 的個人知識學習網頁系統。

## 技術架構
- **Frontend**: React 18 (Vite) + Bootstrap 5 (RWD) + PWA (`manifest.json` / `sw.js`)
- **Backend**: PHP 8.x RESTful API + PDO
- **Database**: MySQL 8.0 / MariaDB
- **AI API**: Google Gemini API (`gemini-2.5-flash`)

## 快速啟動步驟

### 1. 建立資料庫
1. 啟動 MySQL（可使用 XAMPP、MAMP 或 Docker）。
2. 建立資料庫並匯入 `database/schema.sql`：
   ```bash
   mysql -u root -p < database/schema.sql
   ```

### 2. 設定與啟動 PHP 後端
1. 複製設定檔並填入資料庫帳密與 Gemini API Key：
   ```bash
   cp backend/config.example.php backend/config.php
   ```
   > 提示：若暫時未設定 `GEMINI_API_KEY`，系統會自動啟用內建的離線示範生成器，仍可完整測試筆記建立與卡片複習流程。
2. 啟動 PHP 內建伺服器（或放置於 XAMPP `htdocs`）：
   ```bash
   php -S localhost:8000 -t backend
   ```

### 3. 啟動 React 前端
```bash
cd frontend
npm install
npm run dev
```
開啟瀏覽器前往 `http://localhost:5173` 即可使用。

## 專案目錄結構
- `database/schema.sql`：MySQL 資料表結構與示範資料
- `backend/`：PHP RESTful API（`notes.php`、`flashcards.php`、`review.php`、`stats.php`、`sm2.php`、`gemini.php`）
- `frontend/`：React + Bootstrap 5 RWD + PWA 前端專案
