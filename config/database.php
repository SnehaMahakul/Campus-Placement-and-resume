<?php

/**
 * Bootstrap schema and seed data for SQLite or PostgreSQL when empty.
 */
function bootstrap_non_mysql_schema(PDO $pdo, string $driver): void
{
    if ($driver === 'sqlite') {
        $exists = (bool) $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
        if ($exists) {
            return;
        }
        $statements = [
            "CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(190) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'student',
                branch VARCHAR(100) DEFAULT NULL,
                cgpa DECIMAL(4,2) DEFAULT NULL,
                graduation_year INTEGER DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE drives (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                company VARCHAR(150) NOT NULL,
                job_role VARCHAR(150) NOT NULL,
                description TEXT,
                eligible_branch VARCHAR(255) DEFAULT NULL,
                min_cgpa DECIMAL(4,2) NOT NULL DEFAULT 0,
                graduation_year INTEGER DEFAULT NULL,
                drive_date DATETIME NOT NULL,
                application_deadline DATETIME NOT NULL,
                created_by INTEGER NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
            )",
            "CREATE TABLE applications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER NOT NULL,
                drive_id INTEGER NOT NULL,
                resume_path VARCHAR(255) NOT NULL,
                resume_text TEXT,
                parsed_keywords TEXT,
                status VARCHAR(30) NOT NULL DEFAULT 'Applied',
                applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (student_id, drive_id),
                FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (drive_id) REFERENCES drives(id) ON DELETE CASCADE
            )",
            "CREATE TABLE application_rounds (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                application_id INTEGER NOT NULL,
                round_name VARCHAR(100) NOT NULL,
                round_number INTEGER NOT NULL,
                round_date DATETIME DEFAULT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Pending',
                remarks VARCHAR(500) DEFAULT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (application_id, round_number),
                FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
            )",
            "CREATE TABLE offers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                application_id INTEGER NOT NULL UNIQUE,
                package_lpa DECIMAL(8,2) DEFAULT NULL,
                offer_date DATE DEFAULT NULL,
                joining_date DATE DEFAULT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Pending',
                notes TEXT,
                FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
            )",
            "CREATE TABLE student_resumes (
                student_id INTEGER PRIMARY KEY,
                resume_path VARCHAR(255) NOT NULL,
                resume_text TEXT,
                parsed_keywords TEXT,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
            )",
        ];
    } else {
        // PostgreSQL
        $exists = (bool) $pdo->query("SELECT to_regclass('public.users')")->fetchColumn();
        if ($exists) {
            return;
        }
        $statements = [
            "CREATE TABLE users (
                id SERIAL PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(190) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'student',
                branch VARCHAR(100) DEFAULT NULL,
                cgpa NUMERIC(4,2) DEFAULT NULL,
                graduation_year INTEGER DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE drives (
                id SERIAL PRIMARY KEY,
                company VARCHAR(150) NOT NULL,
                job_role VARCHAR(150) NOT NULL,
                description TEXT,
                eligible_branch VARCHAR(255) DEFAULT NULL,
                min_cgpa NUMERIC(4,2) NOT NULL DEFAULT 0,
                graduation_year INTEGER DEFAULT NULL,
                drive_date TIMESTAMP NOT NULL,
                application_deadline TIMESTAMP NOT NULL,
                created_by INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE applications (
                id SERIAL PRIMARY KEY,
                student_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                drive_id INTEGER NOT NULL REFERENCES drives(id) ON DELETE CASCADE,
                resume_path VARCHAR(255) NOT NULL,
                resume_text TEXT,
                parsed_keywords TEXT,
                status VARCHAR(30) NOT NULL DEFAULT 'Applied',
                applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (student_id, drive_id)
            )",
            "CREATE TABLE application_rounds (
                id SERIAL PRIMARY KEY,
                application_id INTEGER NOT NULL REFERENCES applications(id) ON DELETE CASCADE,
                round_name VARCHAR(100) NOT NULL,
                round_number INTEGER NOT NULL,
                round_date TIMESTAMP DEFAULT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Pending',
                remarks VARCHAR(500) DEFAULT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (application_id, round_number)
            )",
            "CREATE TABLE offers (
                id SERIAL PRIMARY KEY,
                application_id INTEGER NOT NULL UNIQUE REFERENCES applications(id) ON DELETE CASCADE,
                package_lpa NUMERIC(8,2) DEFAULT NULL,
                offer_date DATE DEFAULT NULL,
                joining_date DATE DEFAULT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Pending',
                notes TEXT
            )",
            "CREATE TABLE student_resumes (
                student_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
                resume_path VARCHAR(255) NOT NULL,
                resume_text TEXT,
                parsed_keywords TEXT,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
        ];
    }

    foreach ($statements as $sql) {
        $pdo->exec($sql);
    }

    // Seed default placement cell admin and 4 active drives
    $adminStmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $adminStmt->execute([
        'Placement Cell',
        'admin@campus.edu',
        '$2y$12$dc0d5b0YGKWMgX1wy9a5vu5sa5ldYQcnjTeoKFPjXS90ikd0KT3NW',
        'admin',
    ]);
    $adminId = (int) $pdo->lastInsertId();

    $driveStmt = $pdo->prepare(
        'INSERT INTO drives (company, job_role, description, eligible_branch, min_cgpa, graduation_year, drive_date, application_deadline, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $seedDrives = [
        ['TCS', 'Associate Software Engineer', 'Campus hiring for entry-level software engineering roles covering web development, databases, and cloud fundamentals.', 'BCA, B.Tech, CSE, IT, MCA', 6.50, null, 17, 10],
        ['Infosys', 'Systems Engineer Trainee', 'Open campus drive for graduating students interested in full-stack engineering, testing, and enterprise applications.', null, 6.00, null, 21, 14],
        ['Wipro', 'Full Stack Web Developer', 'Hiring developers with skills in PHP, MySQL, JavaScript, HTML/CSS, and problem solving.', 'BCA, CSE, IT, MCA', 7.00, null, 25, 18],
        ['Accenture', 'Associate Software & Data Analyst', 'Entry-level technology consulting and analytics role with structured training.', null, 6.50, null, 28, 21],
    ];
    foreach ($seedDrives as $d) {
        $driveStmt->execute([
            $d[0],
            $d[1],
            $d[2],
            $d[3],
            $d[4],
            $d[5],
            date('Y-m-d H:i:s', strtotime('+' . $d[6] . ' days')),
            date('Y-m-d H:i:s', strtotime('+' . $d[7] . ' days')),
            $adminId,
        ]);
    }
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

$isRender = getenv('RENDER') !== false || getenv('RENDER_EXTERNAL_URL') !== false;
$dbUrl = getenv('DATABASE_URL') ?: getenv('MYSQL_URL');
$explicitDriver = strtolower((string) getenv('DB_DRIVER'));

// Decide database mode: SQLite (zero-config Render fallback or explicit DB_DRIVER=sqlite), PostgreSQL, or MySQL.
$useSqlite = ($explicitDriver === 'sqlite')
    || ($isRender && !$dbUrl && getenv('DB_HOST') === false);

if ($useSqlite) {
    $sqlitePath = getenv('DB_SQLITE_PATH') ?: dirname(__DIR__) . '/uploads/campus_placement_ats.sqlite';
    $sqliteDir = dirname($sqlitePath);
    if (!is_dir($sqliteDir)) {
        @mkdir($sqliteDir, 0755, true);
    }
    try {
        $pdo = new PDO('sqlite:' . $sqlitePath, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        bootstrap_non_mysql_schema($pdo, 'sqlite');
    } catch (PDOException $e) {
        error_log('SQLite database error: ' . $e->getMessage());
        exit('Database initialization failed.');
    }
} elseif ($dbUrl && in_array(strtolower((string) parse_url($dbUrl, PHP_URL_SCHEME)), ['postgres', 'postgresql'], true)) {
    $parts = parse_url($dbUrl);
    $pgHost = $parts['host'] ?? '127.0.0.1';
    $pgPort = (int) ($parts['port'] ?? 5432);
    $pgUser = isset($parts['user']) ? urldecode($parts['user']) : '';
    $pgPass = isset($parts['pass']) ? urldecode($parts['pass']) : '';
    $pgDb   = !empty($parts['path']) ? ltrim($parts['path'], '/') : 'postgres';
    $pgDsn  = "pgsql:host=$pgHost;port=$pgPort;dbname=$pgDb";
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $q);
        if (!empty($q['sslmode'])) {
            $pgDsn .= ';sslmode=' . $q['sslmode'];
        }
    } elseif ($isRender) {
        $pgDsn .= ';sslmode=require';
    }
    try {
        $pdo = new PDO($pgDsn, $pgUser, $pgPass, $options);
        bootstrap_non_mysql_schema($pdo, 'pgsql');
    } catch (PDOException $e) {
        error_log('PostgreSQL connection error: ' . $e->getMessage());
        exit('Database connection failed (' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . ').');
    }
} else {
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = (int) (getenv('DB_PORT') ?: 3307);
    $db   = getenv('DB_NAME') ?: 'campus_placement_ats';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
    $charset = 'utf8mb4';
    $sslRequired = in_array(strtolower((string) getenv('DB_SSL')), ['1', 'true', 'required'], true);

    if ($dbUrl) {
        $parts = parse_url($dbUrl);
        if ($parts !== false) {
            $host = $parts['host'] ?? $host;
            $port = (int) ($parts['port'] ?? 3306);
            $user = isset($parts['user']) ? urldecode($parts['user']) : $user;
            $pass = isset($parts['pass']) ? urldecode($parts['pass']) : $pass;
            if (!empty($parts['path'])) {
                $db = ltrim($parts['path'], '/');
            }
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $queryParams);
                $sslMode = strtolower((string) ($queryParams['ssl-mode'] ?? $queryParams['sslmode'] ?? ''));
                if (in_array($sslMode, ['required', 'require', 'verify_ca', 'verify_identity'], true)) {
                    $sslRequired = true;
                }
            }
        }
    }

    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
    $sslCa = getenv('DB_SSL_CA');
    if ($sslCa && is_file($sslCa) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    } elseif ($sslRequired) {
        $systemCa = '/etc/ssl/certs/ca-certificates.crt';
        if (is_file($systemCa) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $systemCa;
        }
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
    }

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        if ($isRender) {
            exit('Database connection failed (' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '). Check Render Environment Variables.');
        }
        exit('Database connection failed. Check config/database.php and import database.sql.');
    }

    $schemaFile = dirname(__DIR__) . '/database.sql';
    if (is_file($schemaFile)) {
        $hasUsersTable = (bool) $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
        if (!$hasUsersTable) {
            $sqlRaw = file_get_contents($schemaFile);
            if ($sqlRaw !== false) {
                $lines = preg_split('/\R/', $sqlRaw);
                $cleanLines = [];
                foreach ($lines as $line) {
                    $trimmed = ltrim($line);
                    if ($trimmed === '' || strpos($trimmed, '--') === 0) {
                        continue;
                    }
                    if (preg_match('/^(CREATE DATABASE|USE)\b/i', $trimmed)) {
                        continue;
                    }
                    $cleanLines[] = $line;
                }
                $statements = array_filter(array_map('trim', preg_split('/;\s*(?:\R|$)/', implode("\n", $cleanLines))));
                foreach ($statements as $stmtSql) {
                    if ($stmtSql !== '') {
                        $pdo->exec($stmtSql);
                    }
                }
            }
        }
    }
}
