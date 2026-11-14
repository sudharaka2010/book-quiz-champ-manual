# Book Quiz Champ

Book Quiz Champ is a web-based educational quiz game developed for the **CIS046-3 Software for Enterprise** module as part of the BSc (Hons) Software Engineering programme at the University of Bedfordshire.

The game allows registered players to test their IT knowledge through different difficulty levels, solve Banana API puzzles for hints, and track their quiz achievements.

## Features

- **Player Registration and Login:** Email verification using OTP, password-based login and PHP sessions.
- **IT Quiz:** Easy, Medium and Hard levels, with four multiple-choice questions in each quiz.
- **Timed Questions:** A 45-second timer for each question.
- **Pause and Resume:** Players can save unfinished quizzes and continue after logging in again.
- **Banana API Hints:** Players solve an external Banana puzzle to unlock a hint.
- **Bonus Challenge:** Players scoring 2/4 can attempt a Banana challenge for a bonus pass.
- **Player Profile:** Unique Player ID, editable name and profile picture.
- **Dashboard:** Shows completed quizzes, passed quizzes, best score, Banana points and recent results.
- **Achievements and Rounds:** Tracks quiz achievements, completed attempts and passed rounds.
- **Leaderboard:** Displays player rankings, including overall points, passed rounds, quiz passes, perfect scores, no-hints passes and Banana points.

## Technologies Used

| Technology | Purpose |
|---|---|
| HTML and CSS | Web pages and responsive design |
| JavaScript | User interactions and game events |
| PHP | Backend logic and API endpoints |
| PostgreSQL | Player accounts, quiz results and saved progress |
| Banana API | External mathematical puzzles |
| PHPMailer | Sending verification emails |
| Mailpit | Local email testing |
| Composer | PHP dependency management |
| Git and GitHub | Version control and project development |

## Project Structure

```text
book-quiz-champ-manual/
│
├── frontend/
│   ├── css/
│   ├── js/
│   ├── images/
│   ├── index.html
│   ├── login.html
│   ├── dashboard.php
│   ├── profile.php
│   ├── quiz.html
│   └── leaderboard.php
│
├── backend/
│   ├── auth.php
│   ├── session.php
│   ├── config.php
│   ├── mail.php
│   ├── questions.php
│   ├── quiz.php
│   ├── banana.php
│   ├── profile.php
│   └── leaderboard.php
│
├── database/
│   └── schema.sql
│
├── composer.json
├── composer.lock
├── .gitignore
└── README.md
```

The frontend contains the game interface, while the PHP backend handles authentication, questions, scoring and saved progress. PostgreSQL stores player information and game records.

## Running the Project Locally

**Requirements:**

- PHP with the required PostgreSQL and cURL extensions
- PostgreSQL
- Composer
- Mailpit for local email verification
- A web browser

**Setup:**

1. Clone or download the GitHub repository.
2. Run `composer install` to install the PHP dependencies.
3. Create a PostgreSQL database and application user.
4. Run `database/schema.sql` with suitable database permissions.
5. Configure the existing local database and SMTP settings in accordance with `backend/config.php` and `backend/mail.php`.
6. Start Mailpit on SMTP port `1025`, with its web inbox on port `8025`.
7. Start the PHP development server from the project root:

   ```powershell
   php -S localhost:8000
   ```

8. Open:

   `http://localhost:8000/frontend/index.html`

Use the Mailpit inbox at `http://127.0.0.1:8025` to receive local verification codes.

Keep database passwords and local environment files private. Do not upload them to GitHub.

## Software for Enterprise Concepts

### 1. Version Control

Git and GitHub are used to manage the project through feature branches, meaningful commits, Pull Requests, code review checkpoints and release tags.

The `develop` branch is used for integrating changes, while `main` contains the stable project version.

### 2. Event-Driven Programming

JavaScript handles player actions such as registration, login, difficulty selection, answer submission, timers, hints and quiz navigation.

These events communicate with PHP endpoints to perform the required operations.

### 3. Interoperability

The application integrates the external Banana API to retrieve mathematical puzzles.

It also uses internal PHP JSON API endpoints for gameplay, PHPMailer for SMTP email delivery, and PostgreSQL for data storage.

### 4. Virtual Identity

Player identity is managed through verified registration, password hashing, PHP sessions and protected application pages.

Each registered player receives a unique ID, such as `BQC-0001`.

## Version Control

The project is maintained using GitHub branches and Pull Requests.

Feature changes are reviewed and merged into `develop` before being integrated into `main`.

Annotated Git tags identify important project versions, starting with `v0.1.0`.

## Development Notes

Book Quiz Champ is developed as a university learning project.

Mailpit is used for local email testing and is not a production email service. The game requires further security and deployment configuration before public use.

Third-party services and libraries used by the project include the Banana API and PHPMailer.

## AI Usage and Attribution

OpenAI ChatGPT and Codex were used to assist with project development, including understanding programming concepts, planning, implementing or improving source code, debugging and reviewing code, where applicable. AI-assisted implementation was incorporated into Book Quiz Champ. Git and GitHub were used to manage development history. Relevant AI-generated or adapted source-code contributions are acknowledged through comments where they can be reliably identified; no section-specific attribution has been added where its origin could not be verified.

## Author

Developed for the BSc (Hons) Software Engineering programme at the University of Bedfordshire.

**Repository:** https://github.com/sudharaka2010/book-quiz-champ-manual