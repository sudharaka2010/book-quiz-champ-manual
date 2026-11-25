/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Application design and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */
(() => {
    const select = document.getElementById('rankingCategory');
    const medals = ['\u{1F947}', '\u{1F948}', '\u{1F949}'];
    const form = document.getElementById('leaderboardFilter');
    select.addEventListener('change', () => form.requestSubmit());

    Page.load(async () => {
        const category = new URLSearchParams(window.location.search).get('category') || 'overall_points';
        const data = await Page.request('../backend/leaderboard.php?action=data&category=' + encodeURIComponent(category));
        Object.entries(data.categories).forEach(([value, label]) => {
            const option = Page.element('option', '', label);
            option.value = value;
            option.selected = value === data.category;
            select.appendChild(option);
        });
        const container = document.getElementById('rankings');
        if (!data.rankings.length) {
            container.appendChild(Page.element('p', 'leaderboard-empty', 'No players on the leaderboard yet. Complete a game or earn Banana points to join!'));
            return;
        }
        const podium = Page.element('section', 'leaderboard-podium');
        podium.setAttribute('aria-label', 'Top three players by ' + data.categories[data.category]);
        data.rankings.slice(0, 3).forEach((player, index) => {
            const card = Page.element('article', 'podium-card rank-' + (index + 1));
            const rank = Page.element('strong');
            const medal = Page.element('span', '', medals[index]);
            medal.setAttribute('aria-hidden', 'true');
            rank.append(medal, ' Rank ' + (index + 1));
            const score = Page.element('strong', 'podium-score', player[data.category]);
            score.appendChild(Page.element('small', '', data.category === 'overall_points' ? 'points' : data.categories[data.category]));
            card.append(rank, Page.avatar(player), Page.element('h3', '', player.name), Page.element('p', '', player.display_id), score);
            podium.appendChild(card);
        });
        const scroll = Page.element('div', 'leaderboard-scroll');
        scroll.setAttribute('role', 'region');
        scroll.setAttribute('aria-label', 'Player rankings');
        scroll.tabIndex = 0;
        const table = Page.element('table', 'leaderboard-table');
        table.appendChild(Page.element('caption', '', data.categories[data.category] + ' Rankings'));
        const head = document.createElement('thead');
        const headings = document.createElement('tr');
        ['Rank', 'Player', data.categories[data.category]].forEach(label => {
            const th = Page.element('th', '', label);
            th.scope = 'col';
            headings.appendChild(th);
        });
        head.appendChild(headings);
        const body = document.createElement('tbody');
        data.rankings.forEach((player, index) => {
            const row = document.createElement('tr');
            const current = player.id === data.player_id;
            if (current) {
                row.className = 'current-player';
                row.setAttribute('aria-current', 'true');
            }
            const rank = Page.element('td');
            if (index < 3) {
                const medal = Page.element('span', '', medals[index] + ' ');
                medal.setAttribute('aria-hidden', 'true');
                rank.appendChild(medal);
            }
            rank.append(Page.element('span', 'visually-hidden', 'Rank '), String(index + 1));
            const cell = document.createElement('td');
            const playerBox = Page.element('div', 'leaderboard-player');
            const identity = document.createElement('div');
            identity.appendChild(Page.element('strong', '', player.name));
            if (current) identity.append(' ', Page.element('span', 'you-label', 'You'));
            identity.appendChild(Page.element('small', '', player.display_id));
            playerBox.append(Page.avatar(player), identity);
            cell.appendChild(playerBox);
            row.append(rank, cell, Page.element('td', '', player[data.category]));
            body.appendChild(row);
        });
        table.append(head, body);
        scroll.appendChild(table);
        container.append(podium, scroll);
    });
})();
