
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email_verified BOOLEAN NOT NULL DEFAULT FALSE,
    profile_image VARCHAR(64),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE IF NOT EXISTS quiz_results (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id),
    difficulty VARCHAR(10) NOT NULL
        CHECK (difficulty IN ('easy', 'medium', 'hard')),
    score INTEGER NOT NULL
        CHECK (score BETWEEN 0 AND 4),
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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
    hint_unlocked BOOLEAN NOT NULL DEFAULT FALSE,
    banana_state JSONB,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

BEGIN;
ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_image VARCHAR(64);
CREATE TABLE IF NOT EXISTS quiz_progress (
    user_id INTEGER PRIMARY KEY REFERENCES users(id),
    difficulty VARCHAR(10) NOT NULL CHECK (difficulty IN ('easy', 'medium', 'hard')),
    question_index INTEGER NOT NULL CHECK (question_index BETWEEN 0 AND 3),
    score INTEGER NOT NULL CHECK (score BETWEEN 0 AND question_index),
    deadline DOUBLE PRECISION NOT NULL,
    hint_unlocked BOOLEAN NOT NULL DEFAULT FALSE,
    banana_state JSONB,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
-- Run as the table owner in pgAdmin. The application role needs these rights.
GRANT SELECT, INSERT, UPDATE, DELETE ON quiz_progress TO book_quiz_app;
COMMIT;
