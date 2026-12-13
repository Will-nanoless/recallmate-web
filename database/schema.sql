CREATE DATABASE IF NOT EXISTS recallmate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE recallmate;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL DEFAULT 1,
  title VARCHAR(200) NOT NULL,
  content TEXT NOT NULL,
  summary TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS flashcards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  note_id INT NOT NULL,
  question TEXT NOT NULL,
  answer TEXT NOT NULL,
  ease_factor DECIMAL(4,2) NOT NULL DEFAULT 2.50,
  interval_days INT NOT NULL DEFAULT 0,
  repetitions INT NOT NULL DEFAULT 0,
  next_review_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_reviewed_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (note_id) REFERENCES notes(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS tags (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS note_tags (
  note_id INT NOT NULL,
  tag_id INT NOT NULL,
  PRIMARY KEY (note_id, tag_id),
  FOREIGN KEY (note_id) REFERENCES notes(id) ON DELETE CASCADE,
  FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS review_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  flashcard_id INT NOT NULL,
  quality TINYINT NOT NULL,
  reviewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (flashcard_id) REFERENCES flashcards(id) ON DELETE CASCADE
);

-- 示範使用者與初始筆記資料
INSERT IGNORE INTO users (id, name, email) VALUES (1, 'Demo Student', 'student@example.com');

INSERT IGNORE INTO notes (id, user_id, title, content, summary) VALUES
(1, 1, 'HTTP 與 RESTful API 基礎概念',
 'RESTful API 透過 HTTP 動詞（GET、POST、PUT、DELETE）對應資源的 CRUD 操作，並以無狀態（Stateless）方式傳輸 JSON 格式資料。常見狀態碼包含 200 OK、201 Created、400 Bad Request 與 404 Not Found。',
 '介紹 RESTful API 的 HTTP 方法、無狀態特性與常見狀態碼。');

INSERT IGNORE INTO flashcards (id, note_id, question, answer, ease_factor, interval_days, repetitions, next_review_at) VALUES
(1, 1, 'RESTful API 中主要使用哪四個 HTTP 動詞對應 CRUD 操作？', 'GET（讀取）、POST（新增）、PUT（更新）、DELETE（刪除）。', 2.50, 0, 0, NOW()),
(2, 1, '什麼是 REST 架構中的無狀態（Stateless）原則？', '伺服器不保存客戶端的工作階段狀態，每次請求都必須包含處理該請求所需的完整資訊。', 2.50, 0, 0, NOW());

INSERT IGNORE INTO tags (id, name) VALUES (1, 'Web開發'), (2, 'RESTful API'), (3, 'HTTP');
INSERT IGNORE INTO note_tags (note_id, tag_id) VALUES (1, 1), (1, 2), (1, 3);
