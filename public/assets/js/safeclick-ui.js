document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('scSidebar');
    const toggleBtn = document.getElementById('scSidebarToggle');
    const mobileBtn = document.getElementById('scMobileMenuToggle');

    let backdrop = null;
    if (sidebar) {
        backdrop = document.createElement('div');
        backdrop.className = 'sc-sidebar-backdrop';
        backdrop.setAttribute('aria-hidden', 'true');
        document.body.appendChild(backdrop);
    }

    const closeMobileSidebar = () => {
        if (!sidebar) {
            return;
        }
        sidebar.classList.remove('is-mobile-open');
        backdrop?.classList.remove('is-visible');
        mobileBtn?.setAttribute('aria-expanded', 'false');
    };

    if (sidebar && toggleBtn) {
        const storedState = window.localStorage.getItem('sc_sidebar_collapsed');
        if (storedState === '1' && window.innerWidth >= 1200) {
            sidebar.classList.add('is-collapsed');
            toggleBtn.setAttribute('aria-expanded', 'false');
        }

        toggleBtn.addEventListener('click', () => {
            if (window.innerWidth < 1200) {
                closeMobileSidebar();
                return;
            }
            const collapsed = sidebar.classList.toggle('is-collapsed');
            toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            window.localStorage.setItem('sc_sidebar_collapsed', collapsed ? '1' : '0');
        });
    }

    if (sidebar && mobileBtn) {
        mobileBtn.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('is-mobile-open');
            backdrop?.classList.toggle('is-visible', isOpen);
            mobileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        backdrop?.addEventListener('click', closeMobileSidebar);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebar.classList.contains('is-mobile-open')) {
                closeMobileSidebar();
                mobileBtn.focus();
            }
        });
    }

    // Progressive submit-loading guard on mutating portal/auth forms
    document.querySelectorAll('form').forEach((form) => {
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET' || form.hasAttribute('data-no-loading')) {
            return;
        }

        const action = (form.getAttribute('action') || '').toLowerCase();
        if (action.includes('export') || action.includes('download') || action.includes('template')) {
            return;
        }

        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented || form.dataset.scSubmitting === '1') {
                return;
            }

            const submitter = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
            if (!submitter || submitter.hasAttribute('data-no-loading')) {
                return;
            }

            form.dataset.scSubmitting = '1';
            submitter.setAttribute('aria-busy', 'true');
            submitter.classList.add('sc-btn-loading');
            window.setTimeout(() => {
                submitter.disabled = true;
            }, 0);

            window.setTimeout(() => {
                form.dataset.scSubmitting = '0';
                submitter.disabled = false;
                submitter.removeAttribute('aria-busy');
                submitter.classList.remove('sc-btn-loading');
            }, 6000);
        });
    });
});
