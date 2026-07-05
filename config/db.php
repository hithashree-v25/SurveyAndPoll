<?php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'surveyflow');

$pdo = null;
$db_error = null;

// 1. Try MySQL on Port 3306
try {
    $dsn = "mysql:host=" . DB_HOST . ";port=3306;dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // 2. Try MySQL on Port 3307
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=3307;dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e2) {
        // 3. Fallback to SQLite
        try {
            $sqlitePath = __DIR__ . '/database.sqlite';
            $dsn = "sqlite:" . $sqlitePath;
            $pdo = new PDO($dsn, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e3) {
            die("Database connection failed. MySQL error: " . $e2->getMessage() . " | SQLite error: " . $e3->getMessage());
        }
    }
}

if ($pdo) {
    initialize_database($pdo);
}

function initialize_database($pdo) {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $shouldCreate = false;
    
    // Check if tables already exist
    if ($driver === 'sqlite') {
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
        if (!$stmt->fetch()) {
            $shouldCreate = true;
        }
    } else {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
            if (!$stmt->fetch()) {
                $shouldCreate = true;
            }
        } catch (Exception $ex) {
            $shouldCreate = true;
        }
    }
    
    // Create Tables
    if ($shouldCreate) {
        if ($driver === 'sqlite') {
            $pdo->exec("PRAGMA foreign_keys = ON;");
            
            $queries = [
            "CREATE TABLE IF NOT EXISTS users (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              name TEXT,
              email TEXT UNIQUE,
              pw_hash TEXT,
              avatar TEXT DEFAULT 'A',
              bio TEXT DEFAULT '',
              notify_login INTEGER DEFAULT 0,
              notify_response INTEGER DEFAULT 1,
              created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS surveys (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              user_id INTEGER,
              title TEXT,
              description TEXT,
              category TEXT,
              cover_color TEXT DEFAULT '#7C3AED',
              is_anonymous INTEGER DEFAULT 1,
              one_response INTEGER DEFAULT 1,
              show_results INTEGER DEFAULT 1,
              thank_you_msg TEXT DEFAULT 'Thank you! Your response has been recorded.',
              status TEXT DEFAULT 'draft',
              expires_at DATETIME DEFAULT NULL,
              created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS questions (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              survey_id INTEGER,
              question_text TEXT,
              question_type TEXT,
              sort_order INTEGER DEFAULT 0,
              FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS options (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              question_id INTEGER,
              option_text TEXT,
              sort_order INTEGER DEFAULT 0,
              FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS responses (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              survey_id INTEGER,
              session_token TEXT,
              submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS answers (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              response_id INTEGER,
              question_id INTEGER,
              option_id INTEGER DEFAULT NULL,
              text_answer TEXT DEFAULT NULL,
              rating_value INTEGER DEFAULT NULL,
              FOREIGN KEY (response_id) REFERENCES responses(id) ON DELETE CASCADE,
              FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
              FOREIGN KEY (option_id) REFERENCES options(id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS polls (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              user_id INTEGER,
              question TEXT,
              options TEXT,
              votes TEXT,
              duration_hours INTEGER DEFAULT 24,
              created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS poll_votes (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              poll_id INTEGER,
              user_id INTEGER NULL,
              option_index INTEGER,
              created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE,
              FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            )",
            "CREATE TABLE IF NOT EXISTS login_logs (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              user_id INTEGER,
              ip TEXT,
              user_agent TEXT,
              logged_at DATETIME DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )"
        ];
        
        foreach ($queries as $query) {
            $pdo->exec($query);
        }
    } else {
        // MySQL schema
        $queries = [
            "CREATE TABLE IF NOT EXISTS users (
              id INT AUTO_INCREMENT PRIMARY KEY,
              name VARCHAR(100),
              email VARCHAR(150) UNIQUE,
              pw_hash VARCHAR(255),
              avatar VARCHAR(10) DEFAULT 'A',
              bio TEXT DEFAULT NULL,
              notify_login TINYINT(1) DEFAULT 0,
              notify_response TINYINT(1) DEFAULT 1,
              created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS surveys (
              id INT AUTO_INCREMENT PRIMARY KEY,
              user_id INT,
              title VARCHAR(255),
              description TEXT,
              category VARCHAR(50),
              cover_color VARCHAR(20) DEFAULT '#7C3AED',
              is_anonymous TINYINT(1) DEFAULT 1,
              one_response TINYINT(1) DEFAULT 1,
              show_results TINYINT(1) DEFAULT 1,
              thank_you_msg TEXT,
              status ENUM('draft','active','expired') DEFAULT 'draft',
              expires_at DATETIME DEFAULT NULL,
              created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS questions (
              id INT AUTO_INCREMENT PRIMARY KEY,
              survey_id INT,
              question_text TEXT,
              question_type VARCHAR(50),
              sort_order INT DEFAULT 0,
              FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS options (
              id INT AUTO_INCREMENT PRIMARY KEY,
              question_id INT,
              option_text VARCHAR(255),
              sort_order INT DEFAULT 0,
              FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS responses (
              id INT AUTO_INCREMENT PRIMARY KEY,
              survey_id INT,
              session_token VARCHAR(64),
              submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS answers (
              id INT AUTO_INCREMENT PRIMARY KEY,
              response_id INT,
              question_id INT,
              option_id INT DEFAULT NULL,
              text_answer TEXT DEFAULT NULL,
              rating_value INT DEFAULT NULL,
              FOREIGN KEY (response_id) REFERENCES responses(id) ON DELETE CASCADE,
              FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
              FOREIGN KEY (option_id) REFERENCES options(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS polls (
              id INT AUTO_INCREMENT PRIMARY KEY,
              user_id INT,
              question VARCHAR(255),
              options TEXT,
              votes TEXT,
              duration_hours INT DEFAULT 24,
              created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS poll_votes (
              id INT AUTO_INCREMENT PRIMARY KEY,
              poll_id INT,
              user_id INT NULL,
              option_index INT,
              created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE,
              FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS login_logs (
              id INT AUTO_INCREMENT PRIMARY KEY,
              user_id INT,
              ip VARCHAR(45),
              user_agent VARCHAR(255),
              logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        ];
        
        foreach ($queries as $query) {
            $pdo->exec($query);
        }
    }
    }
    
    // Seed default user and polls if empty
    $userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($userCount === 0) {
        $pwd = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (name, email, pw_hash) VALUES (?, ?, ?)")
            ->execute(['Admin Creator', 'admin@surveyflow.com', $pwd]);
        $adminId = $pdo->lastInsertId();
        
        $polls = [
            [
                'question' => 'What is your favorite programming language for backend web development?',
                'options' => ['PHP', 'JavaScript/Node.js', 'Python', 'Go', 'Java'],
                'votes' => [342, 281, 195, 120, 84],
                'duration' => 72
            ],
            [
                'question' => 'Which UI framework do you prefer for high-performance frontend interfaces?',
                'options' => ['Vanilla CSS', 'Tailwind CSS', 'Bootstrap', 'Material UI', 'Custom Glassmorphism'],
                'votes' => [154, 412, 198, 92, 321],
                'duration' => 48
            ],
            [
                'question' => 'What is your primary choice of database for web applications?',
                'options' => ['MySQL / MariaDB', 'PostgreSQL', 'SQLite', 'MongoDB', 'Redis'],
                'votes' => [298, 381, 142, 190, 89],
                'duration' => 96
            ],
            [
                'question' => 'Do you think AI coding assistants will replace human developers?',
                'options' => ['Yes, within 5 years', 'No, they are just assistants', 'Yes, but in 10+ years', 'Maybe partially'],
                'votes' => [231, 620, 189, 412],
                'duration' => 120
            ]
        ];
        
        foreach ($polls as $p) {
            $pdo->prepare("INSERT INTO polls (user_id, question, options, votes, duration_hours) VALUES (?, ?, ?, ?, ?)")
                ->execute([
                    $adminId, 
                    $p['question'], 
                    json_encode($p['options']), 
                    json_encode($p['votes']), 
                    $p['duration']
                ]);
            $pollId = $pdo->lastInsertId();
            
            $pdo->beginTransaction();
            $vStmt = $pdo->prepare("INSERT INTO poll_votes (poll_id, user_id, option_index) VALUES (?, NULL, ?)");
            foreach ($p['votes'] as $optIdx => $voteCount) {
                for ($i = 0; $i < $voteCount; $i++) {
                    $vStmt->execute([$pollId, $optIdx]);
                }
            }
            $pdo->commit();
        }
    }
}
?>
