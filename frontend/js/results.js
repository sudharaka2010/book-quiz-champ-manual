/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Project design, game logic and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */
(() => {
    const dialog = document.getElementById('deleteHistoryDialog');
    const form = document.getElementById('deleteHistoryForm');
    const errorMessage = document.getElementById('deleteError');
    document.getElementById('cancelHistoryDelete').addEventListener('click', () => dialog.close());
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('[type="submit"]');
        if (button.disabled) return;
        button.disabled = true;
        try {
            // Form-action lookup corrected with OpenAI Codex assistance.
            await Page.request(form.getAttribute('action'), { method: 'POST', body: new FormData(form) });
            window.location.replace('results.html');
        } catch (error) {
            dialog.close();
            errorMessage.textContent = error.message;
            errorMessage.hidden = false;
        } finally {
            button.disabled = false;
        }
    });

    Page.load(async () => {
        const data = await Page.request('../backend/results.php');
        document.getElementById('playerName').textContent = data.player.name;
        document.getElementById('playerId').textContent = data.player.display_id;
        form.elements.csrf.value = data.csrf;
        const stats = [
            ['Completed difficulties', data.game.completed.length + '/3'], ['Passed quizzes', data.game.passed],
            ['Overall points', data.game.overall_points], ['Best quiz score', data.game.best === null ? 'Not recorded' : data.game.best + '/4']
        ];
        stats.forEach(([label, value]) => {
            const item = document.createElement('div');
            item.append(Page.element('dt', '', label), Page.element('dd', '', value));
            document.getElementById('historyStats').appendChild(item);
        });
        document.getElementById('summaryNote').textContent = 'Summary: current Game ' + data.game.game_id + '. Leaderboard statistics use your highest-scoring completed game. Dates show quiz submission time.';
        const history = document.getElementById('history');
        if (!data.history.length) history.appendChild(Page.element('p', '', 'No quiz results yet.'));
        data.history.forEach(game => {
            const section = document.createElement('section');
            section.setAttribute('aria-label', 'Game ' + game.id + ' results');
            const heading = Page.element('div', 'history-game-heading');
            heading.appendChild(Page.element('h3', '', 'Game ' + game.id + (game.current ? ' (Current)' : '')));
            if (game.can_delete) {
                const button = Page.element('button', 'history-delete');
                button.type = 'button';
                button.dataset.game = game.id;
                button.title = 'Delete Game ' + game.id + ' history';
                button.setAttribute('aria-label', button.title);
                const icon = Page.element('span', '', '\u{1F5D1}');
                icon.setAttribute('aria-hidden', 'true');
                button.appendChild(icon);
                button.addEventListener('click', () => {
                    form.elements.game_id.value = game.id;
                    document.getElementById('deleteHistoryMessage').textContent = 'Delete Game ' + game.id + ' history? This action cannot be undone.';
                    dialog.showModal();
                });
                heading.appendChild(button);
            }
            const levels = Page.element('div', 'history-levels');
            game.results.forEach(result => {
                const card = Page.element('article', 'history-level');
                card.append(Page.element('h4', '', result.difficulty), Page.element('p', '', result.score + '/4 · ' + result.status),
                    Page.element('p', 'history-time', result.completed), Page.element('p', '', 'Hint used: ' + result.hint_used),
                    Page.element('p', '', 'Total quiz time: ' + result.duration), Page.element('p', '', 'Hint unlocked: ' + result.hint_unlocked),
                    Page.element('p', '', 'Bonus used: ' + result.bonus_used + ' · Bonus passed: ' + result.bonus_passed));
                if (result.answers.length) {
                    const timings = Page.element('details', 'history-timing');
                    timings.appendChild(Page.element('summary', '', 'Question timings'));
                    result.answers.forEach(answer => timings.appendChild(Page.element('p', '', 'Question ' + answer.number + ' — ' + answer.duration + ' · ' + answer.outcome)));
                    card.appendChild(timings);
                } else card.appendChild(Page.element('p', '', 'Question timings: Not recorded'));
                if (result.bonus_attempts !== null) card.appendChild(Page.element('p', '', 'Bonus attempts: ' + result.bonus_attempts + '/3'));
                levels.appendChild(card);
            });
            section.append(heading, levels);
            history.appendChild(section);
        });
    });
})();
