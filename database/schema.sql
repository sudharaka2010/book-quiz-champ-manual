
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email_verified BOOLEAN NOT NULL DEFAULT FALSE,
    profile_image VARCHAR(64),
    question_history JSONB NOT NULL DEFAULT '{}'::jsonb,
    current_round INTEGER CHECK (current_round > 0),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE IF NOT EXISTS quiz_results (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id),
    difficulty VARCHAR(10) NOT NULL
        CHECK (difficulty IN ('easy', 'medium', 'hard')),
    score INTEGER NOT NULL
        CHECK (score BETWEEN 0 AND 4),
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    result_status TEXT CHECK (result_status IN ('passed', 'bonus_pending', 'bonus_passed', 'not_passed')),
    bonus_attempts INTEGER NOT NULL DEFAULT 0 CHECK (bonus_attempts BETWEEN 0 AND 3),
    bonus_state JSONB,
    hint_used BOOLEAN,
    CONSTRAINT quiz_results_result_status_score_check CHECK (result_status IS NULL OR
        (result_status = 'passed' AND score >= 3) OR
        (result_status IN ('bonus_pending', 'bonus_passed') AND score = 2) OR
        (result_status = 'not_passed' AND score < 3))
);


CREATE TABLE IF NOT EXISTS banana_rewards (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id),
    points INTEGER NOT NULL DEFAULT 10
        CHECK (points > 0),
    earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS quiz_progress (
    user_id INTEGER PRIMARY KEY REFERENCES users(id),
    difficulty VARCHAR(10) NOT NULL CHECK (difficulty IN ('easy', 'medium', 'hard')),
    question_index INTEGER NOT NULL CHECK (question_index BETWEEN 0 AND 3),
    score INTEGER NOT NULL CHECK (score BETWEEN 0 AND question_index),
    deadline DOUBLE PRECISION NOT NULL,
    paused_at DOUBLE PRECISION,
    hint_unlocked BOOLEAN NOT NULL DEFAULT FALSE,
    hint_used BOOLEAN,
    banana_state JSONB,
    question_ids JSONB,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- The database and book_quiz_app role must already exist.
-- Run as the table owner in pgAdmin. The application role needs these rights.
GRANT SELECT, INSERT, UPDATE, DELETE ON quiz_progress TO book_quiz_app;
GRANT SELECT, INSERT, UPDATE ON quiz_results TO book_quiz_app;

-- Additive migration for an existing book_quiz_champDB (run as table owner).
-- NULL question_ids preserves the original fixed question order on first load.
ALTER TABLE users ADD COLUMN IF NOT EXISTS question_history JSONB NOT NULL DEFAULT '{}'::jsonb;
ALTER TABLE quiz_progress ADD COLUMN IF NOT EXISTS question_ids JSONB;

-- Manual round advancement: NULL is initialised from unchanged result history
-- on the player's first dashboard/API visit, preserving an unfinished quiz.
ALTER TABLE users ADD COLUMN IF NOT EXISTS current_round INTEGER CHECK (current_round > 0);
