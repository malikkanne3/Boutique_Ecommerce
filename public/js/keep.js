/* Garde la position des menus (et de la page après un formulaire) d'une page à l'autre. */
(() => {
    const store = {
        get: k => { try { return JSON.parse(sessionStorage.getItem(k)); } catch (e) { return null; } },
        set: (k, v) => { try { sessionStorage.setItem(k, JSON.stringify(v)); } catch (e) {} },
    };
    const menus = 'aside, aside *, nav, nav *';
    // clé stable d'un bloc : sa balise, ses classes (hors états) et son rang
    const name = el => el.tagName + '.' + [...el.classList].filter(c => !/^(open|show|active|on)$/.test(c)).join('.');
    const key = el => 'keep:' + name(el) + ':' + [...document.querySelectorAll(el.tagName)].filter(x => name(x) === name(el)).indexOf(el);
    const scrollable = el => el.scrollHeight > el.clientHeight + 4 || el.scrollWidth > el.clientWidth + 4;
    const all = () => [...document.querySelectorAll(menus)].filter(scrollable);
    const save = () => all().forEach(el => store.set(key(el), [el.scrollLeft, el.scrollTop]));

    const restore = () => {
        document.querySelectorAll(menus).forEach(el => {
            const p = store.get(key(el));
            if (p) { el.style.scrollBehavior = 'auto'; el.scrollLeft = p[0]; el.scrollTop = p[1]; el.style.scrollBehavior = ''; }
        });
        // la rubrique ouverte reste visible, même en arrivant par un autre lien
        all().forEach(box => {
            const on = box.querySelector('a.active, a.on');
            if (!on) return;
            const b = box.getBoundingClientRect(), a = on.getBoundingClientRect();
            if (a.top < b.top || a.bottom > b.bottom) box.scrollTop += a.top - b.top - box.clientHeight / 2;
            if (a.left < b.left || a.right > b.right) box.scrollLeft += a.left - b.left - box.clientWidth / 2;
        });
    };

    restore();
    addEventListener('load', restore);
    addEventListener('pagehide', save);
    document.addEventListener('click', e => { if (e.target.closest('a, button')) save(); }, true);

    // après l'envoi d'un formulaire qui revient sur la même page, on reste au même endroit
    document.addEventListener('submit', () => store.set('keep:page', { path: location.pathname, y: scrollY }), true);
    const page = store.get('keep:page');
    if (page) {
        sessionStorage.removeItem('keep:page');
        if (page.path === location.pathname && !location.hash) addEventListener('load', () => scrollTo({ top: page.y, behavior: 'instant' }));
    }
})();
