<?php
// 資料庫連線設定
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'recallmate');
define('DB_USER', 'root');
define('DB_PASS', '');

// Google Gemini API Key（若留空則自動使用離線示範生成器）
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
define('GEMINI_MODEL', 'gemini-2.5-flash');
