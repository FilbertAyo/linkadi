function systemPrefersDark() {
    // Pages can opt out of following OS preference (e.g. admin defaults to light).
    if (document.documentElement.dataset.themeDefault === 'light') {
        return false;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

function applyTheme() {
    const theme = localStorage.getItem('theme');
    if (theme === 'dark') {
        document.documentElement.classList.add('dark');
    } else if (theme === 'light') {
        document.documentElement.classList.remove('dark');
    } else if (systemPrefersDark()) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
}

function updateAriaStates() {
    const isDark = document.documentElement.classList.contains('dark');
    document.querySelectorAll('.theme-toggle').forEach((toggle) => {
        toggle.setAttribute('aria-checked', String(isDark));
        toggle.setAttribute('aria-label', isDark ? 'Light mode' : 'Dark mode');
    });
}

export function initTheme() {
    applyTheme();
    updateAriaStates();

    document.querySelectorAll('.theme-toggle').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const isDark = document.documentElement.classList.contains('dark');
            if (isDark) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
            updateAriaStates();
        });
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (!localStorage.getItem('theme')) {
            applyTheme();
            updateAriaStates();
        }
    });
}
