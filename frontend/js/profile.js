/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Application design and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */
(() => {
    const form = document.getElementById('profileForm');
    async function loadProfile() {
        const data = await Page.request('../backend/profile.php?action=data');
        document.getElementById('playerId').textContent = data.player.display_id;
        document.getElementById('playerEmail').textContent = data.player.email;
        document.getElementById('emailLabel').textContent = data.player.email_verified ? 'Verified email:' : 'Email:';
        document.getElementById('playerJoined').textContent = data.player.joined;
        document.getElementById('profileAvatar').replaceChildren(Page.avatar(data.player, true));
        form.elements.name.value = data.player.name;
        form.elements.csrf.value = data.csrf;
        document.getElementById('message').textContent = data.message;
    }
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button');
        if (button.disabled) return;
        button.disabled = true;
        try {
            const result = await Page.request(form.action, { method: 'POST', body: new FormData(form) });
            await loadProfile();
            form.elements.profile_image.value = '';
            document.getElementById('message').textContent = result.message;
        } catch (error) {
            document.getElementById('message').textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
    Page.load(loadProfile);
})();
