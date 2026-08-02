<?php

require_once __DIR__ . '/config.php';

class Database {
    private static $conn = null;

    public static function getConnection() {
        if (self::$conn === null) {
            
            $db_dir = dirname(DB_PATH);
            if (!is_dir($db_dir)) {
                mkdir($db_dir, 0777, true);
            }

            try {
                self::$conn = new PDO("sqlite:" . DB_PATH);
                self::$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

                self::initializeSchema();

                self::healSchema();
            } catch (PDOException $e) {
                die("Database Connection Error: " . $e->getMessage());
            }
        }
        return self::$conn;
    }

    private static function healSchema() {
        $db = self::$conn;
        
        try {
            $tableCheck = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='reviews'")->fetchColumn();
            if ($tableCheck) {
                $columns = $db->query("PRAGMA table_info(reviews)")->fetchAll(PDO::FETCH_COLUMN, 1);
                if ($columns && !in_array('custom_cat1_name', $columns)) {
                    $db->exec("ALTER TABLE reviews ADD COLUMN custom_cat1_name TEXT DEFAULT NULL");
                }
                if ($columns && !in_array('custom_cat1_score', $columns)) {
                    $db->exec("ALTER TABLE reviews ADD COLUMN custom_cat1_score REAL DEFAULT NULL");
                }
            }

            $usersSql = $db->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
            if ($usersSql && strpos($usersSql, "'owner'") === false) {
                $db->exec("CREATE TABLE IF NOT EXISTS users_temp AS SELECT * FROM users");
                $db->exec("DROP TABLE users");
                $db->exec("CREATE TABLE users (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    ucp_username TEXT UNIQUE NOT NULL,
                    role TEXT CHECK(role IN ('user', 'staff', 'admin', 'owner')) NOT NULL DEFAULT 'user',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");
                $db->exec("INSERT INTO users (id, ucp_username, role, created_at) SELECT id, ucp_username, role, created_at FROM users_temp");
                $db->exec("DROP TABLE users_temp");
            }
            
            $userCols = $db->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);
            if ($userCols && !in_array('active_character', $userCols)) {
                $db->exec("ALTER TABLE users ADD COLUMN active_character TEXT DEFAULT NULL");
            }
            if ($userCols && !in_array('available_characters', $userCols)) {
                $db->exec("ALTER TABLE users ADD COLUMN available_characters TEXT DEFAULT NULL");
            }
            if ($userCols && !in_array('character_roles', $userCols)) {
                $db->exec("ALTER TABLE users ADD COLUMN character_roles TEXT DEFAULT NULL");
            }
            if ($userCols && !in_array('character_businesses', $userCols)) {
                $db->exec("ALTER TABLE users ADD COLUMN character_businesses TEXT DEFAULT NULL");
            }
            if ($userCols && !in_array('is_muted', $userCols)) {
                $db->exec("ALTER TABLE users ADD COLUMN is_muted INTEGER DEFAULT 0");
            }
            if ($userCols && !in_array('mute_until', $userCols)) {
                $db->exec("ALTER TABLE users ADD COLUMN mute_until DATETIME DEFAULT NULL");
            }
            if ($userCols && !in_array('is_suspended', $userCols)) {
                $db->exec("ALTER TABLE users ADD COLUMN is_suspended INTEGER DEFAULT 0");
            }
            if ($userCols && !in_array('reviewer_alias', $userCols)) {
                $db->exec("ALTER TABLE users ADD COLUMN reviewer_alias TEXT DEFAULT NULL");
            }
            if ($userCols && !in_array('character_aliases', $userCols)) {
                $db->exec("ALTER TABLE users ADD COLUMN character_aliases TEXT DEFAULT NULL");
            }

            $bizCols = $db->query("PRAGMA table_info(businesses)")->fetchAll(PDO::FETCH_COLUMN, 1);
            if ($bizCols && !in_array('status', $bizCols)) {
                $db->exec("ALTER TABLE businesses ADD COLUMN status TEXT DEFAULT 'Active'");
            }
            if ($bizCols && !in_array('location', $bizCols)) {
                $db->exec("ALTER TABLE businesses ADD COLUMN location TEXT DEFAULT NULL");
            }
            if ($bizCols && !in_array('cover_url', $bizCols)) {
                $db->exec("ALTER TABLE businesses ADD COLUMN cover_url TEXT DEFAULT NULL");
            }
            if ($bizCols && !in_array('updated_at', $bizCols)) {
                $db->exec("ALTER TABLE businesses ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP");
            }

            try {
                $db->exec("UPDATE businesses SET category = 'Restaurant & Dining' WHERE category IS NULL OR category = '' OR TRIM(category) = ''");
            } catch (Exception $ex) {}

            $revCols = $db->query("PRAGMA table_info(reviews)")->fetchAll(PDO::FETCH_COLUMN, 1);
            if ($revCols) {
                $colsToAdd = [
                    'status' => "TEXT DEFAULT 'published'",
                    'version_number' => "INTEGER DEFAULT 1",
                    'reviewer_notes' => "TEXT DEFAULT NULL",
                    'question_scores' => "TEXT DEFAULT NULL",
                    'calculated_score' => "REAL DEFAULT NULL",
                    'score_override_reason' => "TEXT DEFAULT NULL",
                    'rating_override_reason' => "TEXT DEFAULT NULL",
                    'character_name' => "TEXT DEFAULT NULL",
                    'is_edited' => "INTEGER DEFAULT 0",
                    'updated_at' => "DATETIME DEFAULT CURRENT_TIMESTAMP",
                    'gallery_images' => "TEXT DEFAULT NULL"
                ];
                foreach ($colsToAdd as $cName => $cDef) {
                    if (!in_array($cName, $revCols)) {
                        try {
                            $db->exec("ALTER TABLE reviews ADD COLUMN {$cName} {$cDef}");
                        } catch (Exception $ex) {}
                    }
                }
            }

            try {
                $db->exec("CREATE TABLE IF NOT EXISTS business_claims (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    business_id INTEGER NOT NULL,
                    user_id INTEGER NOT NULL,
                    ucp_username TEXT NOT NULL,
                    character_name TEXT NOT NULL,
                    proof_image_url TEXT NOT NULL,
                    status TEXT DEFAULT 'pending',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");
            } catch (Exception $ex) {}

            try {
                $db->exec("CREATE TABLE IF NOT EXISTS comments (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    business_id INTEGER NOT NULL,
                    author_id INTEGER NOT NULL,
                    author_username TEXT NOT NULL,
                    content TEXT NOT NULL,
                    status TEXT DEFAULT 'active',
                    is_owner_comment INTEGER DEFAULT 0,
                    is_pinned INTEGER DEFAULT 0,
                    is_edited INTEGER DEFAULT 0,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");
                $cmtCols = $db->query("PRAGMA table_info(comments)")->fetchAll(PDO::FETCH_COLUMN, 1);
                if ($cmtCols) {
                    if (!in_array('is_owner_comment', $cmtCols)) {
                        $db->exec("ALTER TABLE comments ADD COLUMN is_owner_comment INTEGER DEFAULT 0");
                    }
                    if (!in_array('is_pinned', $cmtCols)) {
                        $db->exec("ALTER TABLE comments ADD COLUMN is_pinned INTEGER DEFAULT 0");
                    }
                    if (!in_array('is_edited', $cmtCols)) {
                        $db->exec("ALTER TABLE comments ADD COLUMN is_edited INTEGER DEFAULT 0");
                    }
                }
            } catch (PDOException $ex) {}

            try {
                $bizCols = $db->query("PRAGMA table_info(businesses)")->fetchAll(PDO::FETCH_COLUMN, 1);
                if ($bizCols && !in_array('comments_disabled', $bizCols)) {
                    $db->exec("ALTER TABLE businesses ADD COLUMN comments_disabled INTEGER DEFAULT 0");
                }
            } catch (PDOException $ex) {}

            try {
                $catCols = $db->query("PRAGMA table_info(categories)")->fetchAll(PDO::FETCH_COLUMN, 1);
                if ($catCols && !in_array('rereview_price', $catCols)) {
                    $db->exec("ALTER TABLE categories ADD COLUMN rereview_price REAL DEFAULT NULL");
                }
            } catch (Exception $ex) {}

            try {
                $rrCols = $db->query("PRAGMA table_info(rereview_requests)")->fetchAll(PDO::FETCH_COLUMN, 1);
                if ($rrCols) {
                    if (!in_array('assigned_inspector_id', $rrCols)) {
                        $db->exec("ALTER TABLE rereview_requests ADD COLUMN assigned_inspector_id INTEGER DEFAULT NULL");
                    }
                    if (!in_array('assigned_inspector_name', $rrCols)) {
                        $db->exec("ALTER TABLE rereview_requests ADD COLUMN assigned_inspector_name TEXT DEFAULT NULL");
                    }
                }
            } catch (Exception $ex) {}

            try {
                $db->exec("CREATE TABLE IF NOT EXISTS settings (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    setting_key TEXT UNIQUE NOT NULL,
                    setting_value TEXT NOT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");
                $defaults = [
                    'rereview_default_price' => '10000.00',
                    'rereview_cooldown_days' => '7',
                    'rating_band_exceptional' => '9.0',
                    'rating_band_recommended' => '8.0',
                    'rating_band_passable' => '6.0',
                    'reviewer_visits_notification' => '2'
                ];
                foreach ($defaults as $sk => $sv) {
                    $db->exec("INSERT OR IGNORE INTO settings (setting_key, setting_value) VALUES ('{$sk}', '{$sv}')");
                }
            } catch (Exception $ex) {}

            try {
                $db->exec("CREATE TABLE IF NOT EXISTS comment_reports (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    comment_id INTEGER NOT NULL,
                    reporter_id INTEGER NOT NULL,
                    reporter_name TEXT,
                    reason TEXT,
                    status TEXT DEFAULT 'pending',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");
            } catch (Exception $ex) {}

            try {
                $db->exec("CREATE TABLE IF NOT EXISTS audit_logs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER,
                    user_name TEXT,
                    action TEXT,
                    affected_record TEXT DEFAULT NULL,
                    previous_value TEXT DEFAULT NULL,
                    new_value TEXT DEFAULT NULL,
                    reason TEXT DEFAULT NULL,
                    details TEXT DEFAULT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");
                $alCols = $db->query("PRAGMA table_info(audit_logs)")->fetchAll(PDO::FETCH_COLUMN, 1);
                if ($alCols) {
                    if (!in_array('affected_record', $alCols)) $db->exec("ALTER TABLE audit_logs ADD COLUMN affected_record TEXT DEFAULT NULL");
                    if (!in_array('previous_value', $alCols)) $db->exec("ALTER TABLE audit_logs ADD COLUMN previous_value TEXT DEFAULT NULL");
                    if (!in_array('new_value', $alCols)) $db->exec("ALTER TABLE audit_logs ADD COLUMN new_value TEXT DEFAULT NULL");
                    if (!in_array('reason', $alCols)) $db->exec("ALTER TABLE audit_logs ADD COLUMN reason TEXT DEFAULT NULL");
                }
            } catch (Exception $ex) {}

            try {
                $db->exec("CREATE TABLE IF NOT EXISTS notifications (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    title TEXT NOT NULL,
                    message TEXT NOT NULL,
                    link TEXT DEFAULT NULL,
                    is_read INTEGER DEFAULT 0,
                    is_admin_only INTEGER DEFAULT 0,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");
                $nCols = $db->query("PRAGMA table_info(notifications)")->fetchAll(PDO::FETCH_COLUMN, 1);
                if ($nCols && !in_array('is_admin_only', $nCols)) {
                    $db->exec("ALTER TABLE notifications ADD COLUMN is_admin_only INTEGER DEFAULT 0");
                }
            } catch (Exception $ex) {}

            $db->exec("UPDATE reviews SET business_id = (
                SELECT id FROM businesses b WHERE LOWER(b.name) = (
                    SELECT LOWER(b2.name) FROM businesses b2 WHERE b2.id = reviews.business_id
                ) ORDER BY id DESC LIMIT 1
            ) WHERE business_id IN (SELECT id FROM businesses)");

            $db->exec("DELETE FROM businesses WHERE id NOT IN (SELECT MAX(id) FROM businesses GROUP BY LOWER(name))");
        } catch (PDOException $e) {
            
        }
    }

    private static function initializeSchema() {
        $db = self::$conn;

        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ucp_username TEXT UNIQUE NOT NULL,
            role TEXT CHECK(role IN ('user', 'staff', 'admin', 'owner')) NOT NULL DEFAULT 'user',
            active_character TEXT DEFAULT NULL,
            available_characters TEXT DEFAULT NULL,
            character_roles TEXT DEFAULT NULL,
            character_businesses TEXT DEFAULT NULL,
            is_muted INTEGER DEFAULT 0,
            mute_until DATETIME DEFAULT NULL,
            is_suspended INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS businesses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT UNIQUE NOT NULL,
            category TEXT NOT NULL,
            description TEXT,
            ucp_owner TEXT DEFAULT NULL,
            logo_url TEXT DEFAULT NULL,
            location TEXT DEFAULT NULL,
            cover_url TEXT DEFAULT NULL,
            status TEXT DEFAULT 'Active',
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            author_id INTEGER NOT NULL,
            review_type TEXT CHECK(review_type IN ('official', 'public')) NOT NULL,
            score REAL NOT NULL,
            summary TEXT NOT NULL,
            content TEXT,
            
            -- Metadata fields matching the scorecard mockup
            business_type TEXT DEFAULT NULL,
            review_type_label TEXT DEFAULT NULL,
            review_date TEXT DEFAULT NULL,
            num_reviewers INTEGER DEFAULT 1,
            rereview_status TEXT DEFAULT 'Current',
            review_id_code TEXT DEFAULT NULL,
            review_validity TEXT DEFAULT NULL,
            
            -- 6 Fixed detailed scorecard subscores
            score_first_impression REAL DEFAULT NULL,
            score_interior REAL DEFAULT NULL,
            score_service REAL DEFAULT NULL,
            score_staff REAL DEFAULT NULL,
            score_price REAL DEFAULT NULL,
            score_professionalism REAL DEFAULT NULL,
            
            -- 3 Dynamic custom categories
            custom_cat1_name TEXT DEFAULT NULL,
            custom_cat1_score REAL DEFAULT NULL,
            custom_cat2_name TEXT DEFAULT NULL,
            custom_cat2_score REAL DEFAULT NULL,
            custom_cat3_name TEXT DEFAULT NULL,
            custom_cat3_score REAL DEFAULT NULL,
            
            status_badge TEXT DEFAULT NULL, -- 'Recommended', 'Highly Recommended', 'Not Recommended'
            status TEXT DEFAULT 'published', -- 'draft', 'pending_approval', 'published', 'archived'
            version_number INTEGER DEFAULT 1,
            reviewer_notes TEXT DEFAULT NULL,
            question_scores TEXT DEFAULT NULL,
            calculated_score REAL DEFAULT NULL,
            score_override_reason TEXT DEFAULT NULL,
            rating_override_reason TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS comments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            author_id INTEGER NOT NULL,
            author_username TEXT NOT NULL,
            content TEXT NOT NULL,
            status TEXT DEFAULT 'active',
            is_owner_comment INTEGER DEFAULT 0,
            is_pinned INTEGER DEFAULT 0,
            is_edited INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS rereview_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            owner_id INTEGER NOT NULL,
            owner_username TEXT NOT NULL,
            notes TEXT,
            amount REAL DEFAULT 5000.00,
            payment_status TEXT CHECK(payment_status IN ('pending', 'paid', 'completed', 'cancelled')) NOT NULL DEFAULT 'pending',
            transaction_id TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
            FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT UNIQUE NOT NULL,
            description TEXT,
            rereview_price REAL DEFAULT NULL,
            status TEXT CHECK(status IN ('Active', 'Archived')) NOT NULL DEFAULT 'Active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS settings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            setting_key TEXT UNIQUE NOT NULL,
            setting_value TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $db->exec("INSERT OR IGNORE INTO settings (setting_key, setting_value) VALUES ('rereview_default_price', '10000.00')");
        $db->exec("INSERT OR IGNORE INTO settings (setting_key, setting_value) VALUES ('rereview_cooldown_days', '7')");

        $db->exec("CREATE TABLE IF NOT EXISTS category_questions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            question_text TEXT NOT NULL,
            guidance TEXT DEFAULT NULL,
            order_index INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        )");

        $db->exec("CREATE INDEX IF NOT EXISTS idx_reviews_business ON reviews(business_id)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_rereview_business ON rereview_requests(business_id)");

        $count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($count == 0) {
            self::seedInitialData();
        }
    }

    public static function seedDefaultCategories() {
        $db = self::$conn;
        $catCount = $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        if ($catCount == 0) {
            $cats = [
                ['name' => 'Restaurant & Dining', 'desc' => 'Eateries, fine dining, cafes, and food venues.'],
                ['name' => 'Nightclub & Bar', 'desc' => 'Bars, lounges, nightclubs, and music venues.'],
                ['name' => 'Retail & Services', 'desc' => 'Shops, boutiques, vehicle dealerships, and commercial services.']
            ];
            $stmtCat = $db->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmtQ = $db->prepare("INSERT INTO category_questions (category_id, question_text, guidance, order_index) VALUES (?, ?, ?, ?)");

            foreach ($cats as $c) {
                $stmtCat->execute([$c['name'], $c['desc']]);
                $catId = $db->lastInsertId();

                if ($c['name'] === 'Restaurant & Dining') {
                    $stmtQ->execute([$catId, 'First Impression & Welcome', 'Initial greeting, reservation check, and host reception', 1]);
                    $stmtQ->execute([$catId, 'Interior Atmosphere & Decor', 'Cleanliness, lighting, seating comfort, and ambiance', 2]);
                    $stmtQ->execute([$catId, 'Food Quality & Taste', 'Flavor profile, freshness, presentation, and temperature', 3]);
                    $stmtQ->execute([$catId, 'Staff & Service Speed', 'Server attentiveness, menu knowledge, and order timing', 4]);
                    $stmtQ->execute([$catId, 'Pricing & Value', 'Fairness of prices relative to portion size and quality', 5]);
                    $stmtQ->execute([$catId, 'Professionalism & Hygiene', 'Overall staff decorum and dining area hygiene', 6]);
                } elseif ($c['name'] === 'Nightclub & Bar') {
                    $stmtQ->execute([$catId, 'First Impression & Entry', 'Door control, bouncer demeanor, and queue management', 1]);
                    $stmtQ->execute([$catId, 'Interior Atmosphere & Lighting', 'Sound quality, lighting effects, dancefloor, and VIP areas', 2]);
                    $stmtQ->execute([$catId, 'Bar Service & Drinks', 'Bartender speed, cocktail quality, and drink presentation', 3]);
                    $stmtQ->execute([$catId, 'Staff & Security', 'Security vigilance, staff friendliness, and crowd control', 4]);
                    $stmtQ->execute([$catId, 'Pricing & Entry Value', 'Cover charge and drink price fairness', 5]);
                    $stmtQ->execute([$catId, 'Overall Professionalism', 'General venue safety and operational professionalism', 6]);
                } else {
                    $stmtQ->execute([$catId, 'First Impression & Storefront', 'Window display, entrance cleanliness, and atmosphere', 1]);
                    $stmtQ->execute([$catId, 'Interior Layout & Stock', 'Product arrangement, stock variety, and store cleanliness', 2]);
                    $stmtQ->execute([$catId, 'Customer Service', 'Sales assistant friendliness and helpfulness', 3]);
                    $stmtQ->execute([$catId, 'Product Quality & Variety', 'Condition and range of merchandise offered', 4]);
                    $stmtQ->execute([$catId, 'Pricing & Value', 'Competitive pricing and value for money', 5]);
                    $stmtQ->execute([$catId, 'Transaction Professionalism', 'Checkout speed, receipt processing, and professionalism', 6]);
                }
            }
        }
    }

    private static function seedInitialData() {
        $db = self::$conn;

        $users = [
            ['ucp_username' => 'fdimaso', 'role' => 'admin'],
            ['ucp_username' => 'ROZE', 'role' => 'admin'],
            ['ucp_username' => 'afragola', 'role' => 'admin'],
            ['ucp_username' => 'SpotlightBoss', 'role' => 'admin'],
            ['ucp_username' => 'Reviewer_John', 'role' => 'staff'],
            ['ucp_username' => 'Reviewer_Alice', 'role' => 'staff']
        ];

        $stmtUser = $db->prepare("INSERT INTO users (ucp_username, role) VALUES (:ucp_username, :role)");
        foreach ($users as $u) {
            $stmtUser->execute($u);
        }

        self::seedDefaultCategories();
    }
}

class Notification {
    public static function send($user_id, $title, $message, $link = null, $is_admin_only = 0) {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, link, is_admin_only) VALUES (?, ?, ?, ?, ?)");
            return $stmt->execute([$user_id, $title, $message, $link, $is_admin_only ? 1 : 0]);
        } catch (Exception $e) {
            return false;
        }
    }

    public static function getUnreadCount($user_id) {
        try {
            $db = Database::getConnection();

            $db->exec("DELETE FROM notifications WHERE created_at < datetime('now', '-5 minutes')");
            
            $isAdmin = class_exists('Auth') ? Auth::isAdmin() : false;
            if ($isAdmin) {
                $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                $stmt->execute([$user_id]);
            } else {
                $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0 AND (is_admin_only IS NULL OR is_admin_only = 0) AND title NOT IN ('Review Submitted for Editorial', 'New Paid Re-Review Request', 'New Reported Comment', 'New Business Ownership Claim')");
                $stmt->execute([$user_id]);
            }
            return intval($stmt->fetchColumn());
        } catch (Exception $e) {
            return 0;
        }
    }

    public static function getUserNotifications($user_id, $limit = 3) {
        try {
            $db = Database::getConnection();

            $db->exec("DELETE FROM notifications WHERE created_at < datetime('now', '-5 minutes')");
            
            $isAdmin = class_exists('Auth') ? Auth::isAdmin() : false;
            if ($isAdmin) {
                $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
                $stmt->execute([$user_id, $limit]);
            } else {
                $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? AND (is_admin_only IS NULL OR is_admin_only = 0) AND title NOT IN ('Review Submitted for Editorial', 'New Paid Re-Review Request', 'New Reported Comment', 'New Business Ownership Claim') ORDER BY created_at DESC LIMIT ?");
                $stmt->execute([$user_id, $limit]);
            }
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public static function markAllAsRead($user_id) {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
            return $stmt->execute([$user_id]);
        } catch (Exception $e) {
            return false;
        }
    }

    public static function sendToAdmins($title, $message, $link = null) {
        try {
            $db = Database::getConnection();
            $adminIds = $db->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
            $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, link, is_admin_only) VALUES (?, ?, ?, ?, 1)");
            foreach ($adminIds as $aid) {
                $stmt->execute([$aid, $title, $message, $link]);
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}

function getSpotlightRatingBand($score) {
    $score = floatval($score);
    if ($score >= 9.5) {
        return [
            'title' => 'Spotlight Elite',
            'desc' => 'Highest recognition tier.'
        ];
    } elseif ($score >= 9.0) {
        return [
            'title' => 'Outstanding',
            'desc' => 'Excellent and award-contending.'
        ];
    } elseif ($score >= 8.0) {
        return [
            'title' => 'Highly Recommended',
            'desc' => 'Strong public recommendation.'
        ];
    } elseif ($score >= 7.0) {
        return [
            'title' => 'Recommended',
            'desc' => 'Good overall standard.'
        ];
    } elseif ($score >= 6.0) {
        return [
            'title' => 'Fair',
            'desc' => 'Acceptable, but not yet premium.'
        ];
    } elseif ($score >= 5.0) {
        return [
            'title' => 'Mixed Experience',
            'desc' => 'Some strengths, some concerns.'
        ];
    } else {
        return [
            'title' => 'Needs Improvement',
            'desc' => 'Clear rework required.'
        ];
    }
}
