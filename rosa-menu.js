(() => {
    const menu = document.querySelector('.rosa-menu');
    function chiudiFuori(evento) {
        if (menu.open && !menu.contains(evento.target)) menu.open = false;
    }

    document.addEventListener('click', chiudiFuori);
    document.addEventListener('focusin', chiudiFuori);
    document.addEventListener('keydown', evento => {
        if (menu.open && evento.key === 'Escape') {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
})();
