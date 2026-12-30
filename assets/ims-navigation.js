document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[type="password"]').forEach(input => {
        if (input.dataset.passwordToggle === 'off' || input.disabled) return;
        const wrapper = document.createElement('span');
        wrapper.className = 'ims-password-wrap';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const label = input.id
            ? Array.from(document.querySelectorAll('label[for]')).find(item => item.htmlFor === input.id)
            : null;
        const description = label ? label.textContent.trim() : (input.name || 'password');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'ims-password-toggle';
        button.setAttribute('aria-label', `Show ${description}`);
        button.setAttribute('aria-pressed', 'false');
        button.innerHTML = '<i class="fa-solid fa-eye" aria-hidden="true"></i>';
        button.addEventListener('click', () => {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(reveal));
            button.setAttribute('aria-label', `${reveal ? 'Hide' : 'Show'} ${description}`);
            button.innerHTML = `<i class="fa-solid ${reveal ? 'fa-eye-slash' : 'fa-eye'}" aria-hidden="true"></i>`;
            input.focus();
        });
        wrapper.appendChild(button);
    });

    document.querySelectorAll('[data-sidebar-toggle], [data-user-sidebar-toggle]').forEach(toggle => {
        const sidebarId = toggle.getAttribute('aria-controls');
        const sidebar = sidebarId ? document.getElementById(sidebarId) : null;
        if (!sidebar) return;

        const backdropSelector = toggle.hasAttribute('data-sidebar-toggle')
            ? '[data-sidebar-backdrop]'
            : '[data-user-sidebar-backdrop]';
        const backdrop = document.querySelector(backdropSelector);
        if (!backdrop) return;
        const mobileQuery = window.matchMedia('(max-width: 992px)');
        sidebar.setAttribute('aria-hidden', String(mobileQuery.matches));

        const closeMenu = () => {
            sidebar.classList.remove('is-open');
            backdrop.hidden = true;
            document.body.classList.remove('sidebar-open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Open navigation menu');
            sidebar.setAttribute('aria-hidden', String(mobileQuery.matches));
        };

        toggle.addEventListener('click', () => {
            const open = !sidebar.classList.contains('is-open');
            sidebar.classList.toggle('is-open', open);
            backdrop.hidden = !open;
            document.body.classList.toggle('sidebar-open', open);
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
            sidebar.setAttribute('aria-hidden', String(!open && mobileQuery.matches));
        });
        backdrop.addEventListener('click', closeMenu);
        sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeMenu();
        });
        mobileQuery.addEventListener('change', event => {
            if (!sidebar.classList.contains('is-open')) {
                sidebar.setAttribute('aria-hidden', String(event.matches));
            }
        });
    });
});
