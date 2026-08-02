-- Spotlight Awards - Database Schema Export Reference (SQLite Syntax)
-- Note: The system automatically self-heals and initializes this schema on the first page load in database/spotlight.db.
-- This file is for backup, reference, and manual inspection.

PRAGMA foreign_keys = ON;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ucp_username TEXT UNIQUE NOT NULL,
    role TEXT CHECK(role IN ('user', 'staff', 'admin')) NOT NULL DEFAULT 'user',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Businesses Table
CREATE TABLE IF NOT EXISTS businesses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    slug TEXT UNIQUE NOT NULL,
    category TEXT NOT NULL,
    description TEXT,
    ucp_owner TEXT DEFAULT NULL,
    logo_url TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Reviews Table
CREATE TABLE IF NOT EXISTS reviews (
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
    
    status_badge TEXT DEFAULT NULL, -- 'Recommended', 'Highly Recommended', 'Fair', 'Not Recommended'
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_reviews_business ON reviews(business_id);

-- Initial Admin Seeding (automatically seeded if empty)
INSERT INTO users (id, ucp_username, role) VALUES (1, 'fdimaso', 'admin');
INSERT INTO users (id, ucp_username, role) VALUES (2, 'SpotlightBoss', 'admin');
INSERT INTO users (id, ucp_username, role) VALUES (3, 'Reviewer_John', 'staff');
INSERT INTO users (id, ucp_username, role) VALUES (4, 'Reviewer_Alice', 'staff');
