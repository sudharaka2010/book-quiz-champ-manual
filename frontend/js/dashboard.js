/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Project design, game logic and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */
(() => {
    Page.load(async () => {
        const data = await Page.request('../backend/dashboard.php');
        const el = Page.element;
        document.querySelector('.dashboard-player').prepend(Page.avatar(data.player, true));
        document.getElementById('welcome').textContent = 'Welcome, ' + data.player.name + '!';
        document.getElementById('playerId').textContent = data.player.display_id;
        const stats = [
            [data.game.completed.length + '/3', 'Completed Difficulties'], [data.game.passed, 'Passed Quizzes'],
            [data.game.best === null ? '\u2014' : data.game.best + '/4', 'Best Quiz Score'],
            [data.game.overall_points, 'Overall Points' + (data.game.complete && !data.pending_bonus ? ' (Final)' : '')],
            [data.banana_points, 'Banana Points']
        ];
        stats.forEach(([value, label]) => {
            const item = el('p');
            item.append(el('strong', '', value), label);
            document.getElementById('playerStats').appendChild(item);
        });
        const content = document.getElementById('continueContent');
        const levelName = value => value[0].toUpperCase() + value.slice(1);
        const link = (text, href) => {
            const a = el('a', 'quiz-link quiz-secondary', text);
            a.href = href;
            return a;
        };
        if (data.pending_bonus) {
            const bonus = data.pending_bonus;
            content.append(el('p', '', levelName(bonus.difficulty) + ' \u00b7 Score ' + bonus.score + '/4 \u00b7 Bonus pending'),
                el('p', '', bonus.bonus_attempts + ' of 3 attempts used'),
                link('Resume Bonus Challenge', 'quiz.html?difficulty=' + encodeURIComponent(bonus.difficulty) + '&bonus=' + bonus.id));
        } else if (data.game.progress_conflict) {
            const warning = el('p', '', data.game.conflict_message);
            warning.setAttribute('role', 'alert');
            content.appendChild(warning);
        } else if (data.progress) {
            const progress = data.progress;
            const clock = el('p');
            clock.append(el('strong', '', progress.paused ? 'Paused' : 'In progress'), ' \u00b7 ' + progress.remaining + ' remaining');
            content.append(el('p', '', levelName(progress.difficulty) + ' \u00b7 Question ' + progress.number + ' of 4'), clock,
                link('Resume Quiz', 'quiz.html?difficulty=' + encodeURIComponent(progress.difficulty) + '&resume=1'));
        } else content.appendChild(el('p', '', data.game.complete ? 'All difficulties are completed. View your results or the leaderboard.' : 'No unfinished quiz. Choose a difficulty to start playing.'));
        const status = document.getElementById('gameStatus');
        status.textContent = data.can_replay ? 'Game Completed!' : data.active_difficulty ? 'Finish your current quiz or bonus before starting another difficulty.' : 'Choose a difficulty, then click Start Quiz.';
        if (data.can_replay) {
            status.className = 'game-complete-message';
            status.setAttribute('role', 'status');
        }
        if (data.active_difficulty) {
            document.getElementById('activeDifficulty').hidden = false;
            document.querySelector('#activeDifficulty strong').textContent = levelName(data.active_difficulty);
        }
        data.difficulties.forEach(difficulty => {
            const button = el('button', 'quiz-link difficulty-choice' + (difficulty.completed ? ' difficulty-completed' : ''));
            button.type = 'button';
            button.dataset.difficulty = difficulty.value;
            button.dataset.completed = String(difficulty.completed);
            button.disabled = difficulty.disabled;
            button.setAttribute('aria-pressed', String(difficulty.active));
            button.setAttribute('aria-label', difficulty.label + ', ' + difficulty.state);
            const label = el('span', 'difficulty-label', difficulty.label);
            label.appendChild(el('small', '', difficulty.active ? 'In Progress' : difficulty.completed ? 'Completed' : 'Available'));
            const icon = el('span', 'difficulty-icon', difficulty.active || difficulty.completed ? '\u2713' : difficulty.disabled ? '\u{1F512}' : '');
            icon.setAttribute('aria-hidden', 'true');
            button.append(label, icon);
            document.querySelector('.difficulty-options').appendChild(button);
        });
        document.getElementById('difficultyActions').hidden = !data.can_start;
        const replay = document.getElementById('replayForm');
        replay.hidden = !data.can_replay;
        replay.elements.csrf.value = data.csrf;
        replay.elements.game_id.value = data.game.game_id;
        replay.addEventListener('submit', async event => {
            event.preventDefault();
            const button = replay.querySelector('button');
            if (button.disabled) return;
            button.disabled = true;
            try {
                // Form-action lookup corrected with OpenAI Codex assistance.
                await Page.request(replay.getAttribute('action'), { method: 'POST', body: new FormData(replay) });
                window.location.replace('dashboard.html');
            } catch (error) {
                const message = document.getElementById('replayError');
                message.textContent = error.message;
                message.hidden = false;
                button.disabled = false;
            }
        });
        const top = document.getElementById('topPlayers');
        if (!data.top_players.length) top.appendChild(el('p', '', 'No rankings yet. Complete a game or earn Banana points to join!'));
        else {
            const list = el('ol', 'leaderboard-preview');
            data.top_players.forEach((player, index) => {
                const item = el('li', 'rank-' + (index + 1));
                const identity = el('div');
                identity.append(el('strong', '', player.name), el('small', '', player.display_id));
                const points = el('strong', '', player.overall_points);
                points.appendChild(el('small', '', 'points'));
                item.append(el('strong', 'leaderboard-rank', index + 1), Page.avatar(player), identity, points);
                list.appendChild(item);
            });
            top.appendChild(list);
        }
        const recent = document.getElementById('recentResults');
        if (!data.recent_results.length) recent.appendChild(el('p', '', 'No completed quizzes yet.'));
        else {
            const scroll = el('div', 'results-scroll');
            scroll.setAttribute('role', 'region');
            scroll.setAttribute('aria-label', 'Recent quiz results');
            scroll.tabIndex = 0;
            const table = el('table', 'results-table');
            const head = el('thead');
            const headings = el('tr');
            ['Level', 'Score', 'Result', 'Completed'].forEach(text => {
                const th = el('th', '', text);
                th.scope = 'col';
                headings.appendChild(th);
            });
            head.appendChild(headings);
            const body = el('tbody');
            const labels = { passed: '\u2713 Passed', bonus_passed: '\u2713 Bonus Passed', bonus_pending: 'Bonus Pending', not_passed: '\u2717 Not Passed' };
            data.recent_results.forEach(result => {
                const row = el('tr');
                const state = el('td');
                state.appendChild(el('span', 'result-status ' + (['passed', 'bonus_passed'].includes(result.result_status) ? 'passed' : 'not-passed'), labels[result.result_status]));
                const completed = el('td');
                if (result.completed_at !== null) {
                    const time = el('time', '', result.completed_date);
                    time.dateTime = result.completed_at.replace(' ', 'T');
                    time.append(el('br'), result.completed_time);
                    completed.appendChild(time);
                } else completed.textContent = 'Not recorded';
                row.append(el('td', '', levelName(result.difficulty)), el('td', '', result.score + '/4'), state, completed);
                body.appendChild(row);
            });
            table.append(head, body);
            scroll.appendChild(table);
            recent.append(scroll, el('p', 'results-note', 'View All Results shows your saved results grouped by game, including legacy attempts.'));
        }
        Object.entries(data.achievements).forEach(([label, earned]) => {
            document.getElementById('achievements').appendChild(el('span', 'achievement' + (earned ? ' earned' : ''), (earned ? '\u2713 ' : '') + label + (earned ? '' : ' (locked)')));
        });
        const howToPlayDialog = document.getElementById('howToPlayDialog');
        document.getElementById('howToPlayButton').addEventListener('click', () => howToPlayDialog.showModal());
        document.getElementById('closeHowToPlay').addEventListener('click', () => howToPlayDialog.close());

        const resetDialog = document.getElementById('resetGameDialog');
        const resetForm = document.getElementById('resetGameForm');
        const resetButton = document.getElementById('resetGameButton');
        const resetError = document.getElementById('resetGameError');
        resetForm.elements.csrf.value = data.csrf;
        resetButton.addEventListener('click', () => {
            resetError.hidden = true;
            resetDialog.showModal();
        });
        document.getElementById('cancelGameReset').addEventListener('click', () => resetDialog.close());
        resetForm.addEventListener('submit', async event => {
            event.preventDefault();
            const confirmButton = resetForm.querySelector('[type="submit"]');
            if (confirmButton.disabled) return;
            confirmButton.disabled = true;
            resetButton.disabled = true;
            try {
                await Page.request(resetForm.getAttribute('action'), { method: 'POST', body: new FormData(resetForm) });
                window.location.replace('dashboard.html');
            } catch (error) {
                resetDialog.close();
                resetError.textContent = error.message;
                resetError.hidden = false;
            } finally {
                confirmButton.disabled = false;
                resetButton.disabled = false;
            }
        });

        const difficultyForm = document.getElementById('difficultyForm');
        const difficultyChoices = difficultyForm.querySelectorAll('[data-difficulty]');
        const startQuizButton = document.getElementById('startQuizButton');
        const clearDifficulty = document.getElementById('clearDifficulty');
        const difficultyStatus = document.getElementById('difficultyStatus');
        let selectedDifficulty = '';
        let startingQuiz = false;

        function updateDifficultyControls() {
            difficultyChoices.forEach(button => {
                const selected = button.dataset.difficulty === selectedDifficulty;
                const completed = button.dataset.completed === 'true';
                const locked = Boolean(selectedDifficulty) && !selected;
                const label = button.dataset.difficulty[0].toUpperCase() + button.dataset.difficulty.slice(1);
                button.querySelector('.difficulty-label small').textContent = completed ? 'Completed' : selected ? 'Selected' : 'Available';
                button.setAttribute('aria-pressed', String(selected));
                button.setAttribute('aria-label', label + (completed ? ', completed' : selected ? ', selected' : locked ? ', locked' : ', available'));
                button.querySelector('.difficulty-icon').textContent = completed || selected ? '\u2713' : locked ? '\uD83D\uDD12' : '';
                button.disabled = startingQuiz || completed || locked;
            });
            startQuizButton.disabled = startingQuiz || !selectedDifficulty;
            clearDifficulty.disabled = startingQuiz || !selectedDifficulty;
        }

        if (data.can_start) {
            difficultyChoices.forEach(button => button.addEventListener('click', () => {
                if (startingQuiz || button.disabled || selectedDifficulty) return;
                selectedDifficulty = button.dataset.difficulty;
                difficultyStatus.textContent = '';
                updateDifficultyControls();
            }));
            clearDifficulty.addEventListener('click', () => {
                if (startingQuiz) return;
                selectedDifficulty = '';
                difficultyStatus.textContent = '';
                updateDifficultyControls();
            });
            difficultyForm.addEventListener('submit', async event => {
                event.preventDefault();
                if (startingQuiz || !selectedDifficulty) return;
                startingQuiz = true;
                updateDifficultyControls();
                difficultyStatus.textContent = 'Starting quiz...';
                try {
                    const token = await getCsrfToken();
                    const response = await fetch('../backend/quiz.php?action=start', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
                        body: JSON.stringify({ difficulty: selectedDifficulty })
                    });
                    const result = await response.json();
                    if (response.status === 401) {
                        window.location.href = 'login.html';
                        return;
                    }
                    if (response.status === 409) {
                        window.location.reload();
                        return;
                    }
                    if (!response.ok) throw new Error(result.message || 'Could not start the quiz. Please try again.');
                    window.location.href = 'quiz.html?difficulty=' + result.question.difficulty + '&resume=1';
                } catch (error) {
                    difficultyStatus.textContent = error instanceof TypeError || error instanceof SyntaxError
                        ? 'Could not confirm the quiz start. Refresh the Dashboard and try again.'
                        : error.message || 'Could not start the quiz. Please try again.';
                    startingQuiz = false;
                    updateDifficultyControls();
                }
            });
        }
    });
})();
