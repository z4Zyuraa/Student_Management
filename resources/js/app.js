// Close the header dropdowns when the user clicks outside them.
document.addEventListener('click', function (event) {
    const openMenus = document.querySelectorAll(
        '.notification-menu[open], .profile-menu[open], .mobile-more-menu[open]'
    );

    openMenus.forEach(function (menu) {
        if (!menu.contains(event.target)) {
            menu.removeAttribute('open');
        }
    });
});

// Allow the Escape key to close an open header dropdown.
document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll(
        '.notification-menu[open], .profile-menu[open], .mobile-more-menu[open]'
    ).forEach(function (menu) {
        menu.removeAttribute('open');
    });
});

// Localized confirmation prompts for destructive form actions.
document.addEventListener('submit', function (event) {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) {
        return;
    }

    if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});
