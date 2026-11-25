/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Application design and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */
// Shared presentation helpers for the four protected HTML pages.
const Page = {
    async request(url, options = {}) {
        const response = await fetch(url, { cache: 'no-store', credentials: 'same-origin', ...options });
        if (response.status === 401) {
            document.querySelector('main').hidden = true;
            window.location.replace('login.html');
            throw new Error('Please log in first.');
        }
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Request failed. Please try again.');
        return data;
    },
    element(tag, className = '', text = '') {
        const element = document.createElement(tag);
        if (className) element.className = className;
        element.textContent = text;
        return element;
    },
    avatar(player, own = false) {
        if (player.image_url) {
            const image = Page.element('img', 'profile-avatar');
            image.src = player.image_url;
            image.alt = own ? 'Your profile picture' : 'Player profile picture';
            image.loading = 'lazy';
            return image;
        }
        const avatar = Page.element(own ? 'div' : 'span', 'profile-avatar default-avatar', '\u{1F464}');
        avatar.setAttribute('role', 'img');
        avatar.setAttribute('aria-label', 'Default avatar');
        return avatar;
    },
    async load(render) {
        try {
            await render();
            document.getElementById('pageStatus').hidden = true;
            document.querySelector('main').hidden = false;
        } catch (error) {
            document.getElementById('pageStatus').textContent = error.message;
        }
    }
};

window.addEventListener('pageshow', event => {
    if (event.persisted) {
        document.querySelector('main').hidden = true;
        window.location.reload();
    }
});
