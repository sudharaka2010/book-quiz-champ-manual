# Book Quiz Champ

Book Quiz Champ is a web-based educational IT quiz developed for **CIS046-3 Software for Enterprise**, part of the BSc (Hons) Software Engineering programme at the **University of Bedfordshire**, academic year **2026/2027**.

Players complete Easy, Medium and Hard computer quizzes, solve Banana puzzles for hints or bonus passes, and review their results and rankings. The application uses HTML, CSS, JavaScript, PHP and PostgreSQL, with Open Trivia Database, Banana API, PHPMailer and Mailpit integrations.

## Features

- Player registration and email OTP verification.
- Session-based login and logout.
- Dashboard and profile management, including a profile picture.
- Easy, Medium and Hard multiple-choice quizzes from Open Trivia Database.
- A shared quiz countdown timer.
- Banana hints, reward points and bonus challenges.
- Persistent quiz progress with pause and resume.
- Game results and question timing history, with past-game deletion.
- Replay Game, achievements and a player leaderboard.

## How to Play

1. Enter your name and email on the registration page. Request a code, open the local Mailpit inbox and verify the latest six-digit OTP within five minutes. Enter a password and matching confirmation, then register.
2. Log in using your verified email and password.
3. Choose an available difficulty from the dashboard and select **Start Quiz**.
4. Answer four multiple-choice IT questions within the **shared 120-second timer**. Select an option and submit each answer.
5. Optionally select **Get Hint** and solve a Banana puzzle to reveal the current IT answer. The timer continues during the challenge.
6. If you score 1/4 or 2/4, complete the eligible Banana Bonus Challenge before starting another difficulty.
7. Use **Pause Quiz** when needed, or **Back to Dashboard**, which pauses your quiz. Resume the saved quiz from the dashboard.
8. Finish all three difficulties in any order, then review your results, achievements and leaderboard rankings.
9. Select **Replay Game** to begin another game while retaining previous results.

A completed game requires finishing all three difficulties, not necessarily passing every difficulty. Completed difficulties stay locked until Replay Game. An unfinished quiz or pending bonus blocks starting another difficulty.

Reset Game at the bottom of the dashboard asks for confirmation before deleting your gameplay, results and Banana rewards and returning to Game 1. Your account, profile and login remain unchanged. Replay Game continues to preserve history.

Explicitly pause before leaving a quiz. Closing the browser or logging out does not automatically guarantee that the timer is paused.

## Game Rules and Scoring

### Main quiz

| Rule | Behavior |
|---|---|
| Difficulties | Easy, Medium and Hard |
| Questions | Four per difficulty; twelve per completed game |
| Time limit | Shared 120 seconds per difficulty, starting after question retrieval |
| Correct answer | One quiz mark |
| Normal pass | 3/4 or 4/4 |
| Bonus qualification | 1/4 or 2/4 |
| Failure | 0/4, or three unsuccessful bonus attempts |
| Bonus attempts | Maximum of three |
| Bonus success | Bonus Passed; original numerical score remains unchanged |
| Timer expiry | Unanswered questions receive no marks |

### Banana hints

| Rule | Behavior |
|---|---|
| Availability | One normal hint opportunity per difficulty, tied to the current question |
| Hint usage | Opening a hint counts as usage |
| Correct puzzle answer | Reveals the current IT answer and awards 10 Banana points |
| Incorrect puzzle answer | Deducts 10 seconds; retries remain possible while the question is active |
| Quiz timer | Continues during a normal hint challenge |
| Bonus challenges | Do not award normal Banana hint points |

### Leaderboard points

| Result | Easy | Medium | Hard |
|---|---:|---:|---:|
| Normal pass | 10 | 15 | 20 |
| Bonus pass | 5 | 8 | 10 |

A perfect normal quiz adds **5 overall points**. A normal pass without hints adds another **5 overall points**. The maximum overall score per completed game is **75**.

**Quiz marks** measure correct IT answers out of four. **Overall points** determine game rankings. **Banana points** accumulate separately from successful normal hint challenges.

The overall leaderboard uses each player's highest-scoring completed game, rather than adding every game's score together. Ranking categories are **Overall**, **Completed Levels**, **Quiz Passes**, **Perfect Scores**, **No Hints** and **Banana Points**.

## Technologies Used

| Technology | Purpose |
|---|---|
| HTML | Frontend page structure |
| CSS | Styling and responsive layout |
| JavaScript | Events, Fetch requests and dynamic interface updates |
| PHP | Backend processing and validation |
| PostgreSQL | Persistent application data |
| PDO | PHP database access |
| cURL | External API communication |
| PHPMailer | Email generation and delivery through SMTP |
| Mailpit | Local email testing |
| Composer | PHP dependency management |
| Git and GitHub | Version control and development integration |

## External API Integration

### Open Trivia Database

[Open Trivia Database](https://opentdb.com/) supplies IT and computer-related questions. PHP retrieves and validates JSON over HTTPS in `backend/trivia.php`. See the [API documentation](https://opentdb.com/api_config.php).

Each request uses `amount=4`, `category=18` (Science: Computers), `difficulty=easy`, `medium` or `hard`, and `type=multiple`:

- [Easy questions](https://opentdb.com/api.php?amount=4&category=18&difficulty=easy&type=multiple)
- [Medium questions](https://opentdb.com/api.php?amount=4&category=18&difficulty=medium&type=multiple)
- [Hard questions](https://opentdb.com/api.php?amount=4&category=18&difficulty=hard&type=multiple)

Answer options are shuffled once. The original question set, option order and correct answer positions persist in server-side storage for saved progress. PHP checks answers and only reveals them when the hint rules allow it.

External availability and rate limits can prevent question retrieval. The player receives a retry message and the quiz timer does not start. There are no automatic retries or guarantees that questions will never repeat across games.

The manual question bank has been removed. `backend/quiz.php` remains the internal endpoint for starting quizzes, answer submission, timing, pause/resume and completion.

### Banana API

The [Banana API endpoint](https://marcconrad.com/uob/banana/api.php?out=json) supplies mathematical puzzles for hints and bonus challenges. `backend/banana.php` retrieves the puzzle data, validates submitted answers and applies the game rewards and penalties.

Open Trivia Database supplies the IT questions; Banana API supplies the mathematical challenges.

## Application Architecture

```text
Browser: HTML, CSS and JavaScript
        |
        | Fetch over HTTP: JSON or multipart form data
        v
PHP Backend
        |-- PDO ----------------> PostgreSQL
        |-- HTTPS / JSON -------> Open Trivia Database
        |-- HTTPS / JSON -------> Banana API
        |-- PHPMailer / SMTP ---> Local Mailpit
```

Frontend presentation is separated from PHP processing. The backend handles authentication, game rules, server-side validation and database operations. The browser also loads validated Banana puzzle image URLs.

## Project Structure

```text
book-quiz-champ-manual/
├── frontend/
│   ├── css/
│   │   └── style.css
│   ├── images/
│   ├── js/
│   │   ├── auth.js
│   │   ├── pages.js
│   │   ├── dashboard.js
│   │   ├── profile.js
│   │   ├── leaderboard.js
│   │   ├── results.js
│   │   └── quiz.js
│   ├── index.html
│   ├── login.html
│   ├── dashboard.html
│   ├── profile.html
│   ├── leaderboard.html
│   ├── results.html
│   └── quiz.html
├── backend/
│   ├── auth.php
│   ├── config.php
│   ├── mail.php
│   ├── session.php
│   ├── pages.php
│   ├── dashboard.php
│   ├── profile.php
│   ├── leaderboard.php
│   ├── results.php
│   ├── quiz.php
│   ├── trivia.php
│   └── banana.php
├── database/
│   └── schema.sql
├── composer.json
├── composer.lock
├── .gitignore
└── README.md
```

`frontend/` contains the HTML interfaces, styles and event-handling scripts. `backend/` contains authentication, page-data endpoints, game processing and external-service integrations. `session.php` shares session, progress and scoring helpers; `config.php` connects to PostgreSQL; `mail.php` sends local verification messages. Composer installs PHPMailer into the ignored `vendor/` directory.

## Database

| Table | Purpose |
|---|---|
| `users` | Player accounts and profile information |
| `quiz_progress` | Active quiz questions and saved progress |
| `quiz_results` | Completed quiz results and timing history |
| `banana_rewards` | Earned Banana reward points |

External questions, shuffled options and private answer positions persist using JSONB. Apply the complete `database/schema.sql` file, including its trailing `ALTER` statements. Open Trivia Database integration required no additional schema migration. For the expanded 1/4 and 2/4 bonus eligibility, run the final constraint migration in this file as the table owner. It changes no historical result rows.

**Upgrade note:** unfinished quizzes from the old numeric-ID question bank cannot automatically resume with the external question source. Finish them using the previous application version before upgrading. Existing historical results remain preserved; missing historical timing or hint information is shown as **Not recorded**.

## Running the Project Locally

### Requirements

- PHP 8.1 or newer; PHP 8.2.12 was observed in the development environment.
- PDO with `pdo_pgsql`, cURL and Fileinfo, alongside standard PHP session and JSON support.
- PostgreSQL and its `psql` command-line client, or an equivalent database administration tool.
- Composer, Mailpit and a modern web browser.
- Internet access and working HTTPS certificate trust for the external APIs.
- Writable PHP session storage and permission to create the sibling `book-quiz-profile-images` directory outside the served project directory.

No Node.js or npm build is required. The commands below assume the relevant executables are on PATH.

### Clone and install dependencies

Repository access is required because the repository is private.

```powershell
git clone https://github.com/sudharaka2010/book-quiz-champ-manual.git
Set-Location book-quiz-champ-manual
composer install
```

### Database setup

These are example values for a new installation: database `book_quiz_champ`, role `book_quiz_app`, host `127.0.0.1` and port `5432`. Existing installations may use different values. The schema's grants reference `book_quiz_app`.

Open an administrator session:

```powershell
psql -h 127.0.0.1 -U postgres -d postgres
```

Create the role, set its password interactively and create a database owned by it:

```sql
CREATE ROLE book_quiz_app LOGIN;
\password book_quiz_app
CREATE DATABASE book_quiz_champ OWNER book_quiz_app;
\q
```

Apply the complete schema as the database owner from the project directory:

```powershell
psql -h 127.0.0.1 -U book_quiz_app -d book_quiz_champ -v ON_ERROR_STOP=1 -f .\database\schema.sql
```

Do not recreate an existing database. For an upgrade, review and apply the required additive statements as the table owner.

### Environment configuration

Set the database connection values in the same PowerShell session that will start PHP:

```powershell
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '5432'
$env:DB_NAME = 'book_quiz_champ'
$env:DB_USER = 'book_quiz_app'
$env:DB_PASSWORD = '<your-local-password>'
```

`backend/config.php` reads these through `getenv()`. PHP does not automatically load `.env` files. If using an ignored local `.env.local.ps1` script, load it manually before starting PHP:

```powershell
. .\.env.local.ps1
```

Keep credentials private and outside the served directory. Git ignoring a file does not prevent a web server from serving it.

### Mailpit

Start Mailpit in another terminal:

```powershell
mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025
```

`backend/mail.php` uses local SMTP at `127.0.0.1:1025`. Read verification messages at [http://127.0.0.1:8025](http://127.0.0.1:8025). Mailpit captures messages locally; this is not production email delivery.

### Starting the application

The existing development method runs PHP from the project root so both `/frontend/` and `/backend/` are accessible:

```powershell
php -S 127.0.0.1:8000
```

**This is a loopback-only development method, not a secure public deployment configuration.** Serving the repository root may expose non-public files, including local configuration, Git metadata and SQL. Sensitive local files must not be served: keep private configuration outside that root and load its environment values before startup. The repository supplies no router or access-denial configuration to protect other non-public paths. Proper hosting access controls are required before sharing or deploying the application. Serving only `frontend/` will break the existing backend paths.

Use a consistent application hostname:

- Registration: [http://127.0.0.1:8000/frontend/index.html](http://127.0.0.1:8000/frontend/index.html)
- Login: [http://127.0.0.1:8000/frontend/login.html](http://127.0.0.1:8000/frontend/login.html)
- Mailpit: [http://127.0.0.1:8025](http://127.0.0.1:8025)

## Software for Enterprise Concepts

### Version Control

Git and GitHub organize development through `main`, `develop` and feature branches, meaningful commits, pull requests, review comments, tags and releases. Changes integrate through `develop` before `main`, supporting traceability and manageable components. Review comments document checks and decisions; self-review comments are not independent formal approvals.

### Event-Driven Programming

JavaScript responds to form submissions, button clicks, answer submissions, countdown callbacks and pause/resume events. Asynchronous Fetch responses update the interface after PHP validates and processes each request.

### Interoperability

The browser communicates with PHP through HTTP and JSON or multipart form data. PHP uses PDO for PostgreSQL, HTTPS and JSON for Open Trivia Database and Banana API, and PHPMailer with SMTP for local Mailpit messages.

### Virtual Identity

Player identity uses accounts, email OTP verification, password hashing, PHP sessions and session cookies. Authentication, ownership checks and CSRF protection control access to player information and game history. Players have display IDs such as `BQC-0001`. Normal verified-account login uses a password and session authentication.

## Week 08 Tutor Improvements

### Improvement 01: Frontend and backend separation

Dashboard, profile, leaderboard and results pages were converted from PHP to HTML, with PHP processing retained in the backend. This separates presentation from processing and makes the components easier to maintain. Related pull requests: [#34](https://github.com/sudharaka2010/book-quiz-champ-manual/pull/34) and [#35](https://github.com/sudharaka2010/book-quiz-champ-manual/pull/35).

### Improvement 02: External Trivia API

Open Trivia Database replaced the manually maintained IT question bank, demonstrating external-service interoperability and removing manual question maintenance. Retrieved questions persist for consistent recovery. Related pull requests: [#36](https://github.com/sudharaka2010/book-quiz-champ-manual/pull/36) and [#37](https://github.com/sudharaka2010/book-quiz-champ-manual/pull/37).

Both improvements are integrated into `main`. This README documents the current integrated source; the earlier `Book_Quiz_Champ_v0.2.0` prerelease does not contain these improvements.

## AI Assistance and Acknowledgments

ChatGPT, OpenAI Codex and GitHub Copilot were used to assist with software development, debugging, refactoring, technical explanations, repository analysis and documentation where applicable. AI-assisted implementation was incorporated into the project. The student remains responsible for reviewing and understanding the final implementation. Relevant AI-generated or adapted contributions are acknowledged in source comments where their origin can be reliably identified.

## Third-Party Resources

- [Open Trivia Database](https://opentdb.com/): question data under [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/). The application decodes question text and shuffles answer options.
- [Banana API](https://marcconrad.com/uob/banana/): mathematical hint and bonus puzzles.
- [PHPMailer](https://github.com/PHPMailer/PHPMailer): verification email generation and SMTP delivery.
- [Mailpit](https://github.com/axllent/mailpit): local email testing.

These acknowledgments do not assign a licence to the entire Book Quiz Champ project.

## Author

Developed for the BSc (Hons) Software Engineering programme at the University of Bedfordshire.

**Repository:** https://github.com/sudharaka2010/book-quiz-champ-manual
