<script>
    const menu = document.querySelector('#menu');
    const mobile = matchMedia('(max-width: 850px)');
    function syncMenu() { menu.open = !mobile.matches; }
    syncMenu();
    mobile.addEventListener('change', syncMenu);
    const chapters = [...menu.querySelectorAll('a')];
    function highlight() {
        const atEnd = window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2;
        const active = atEnd ? chapters.at(-1) : chapters.filter(link => document.querySelector(link.hash).getBoundingClientRect().top <= 135).pop();
        for (const link of chapters) {
            if (link === active) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        }
    }
    document.addEventListener('scroll', highlight, {passive: true});
    highlight();
    document.addEventListener('click', event => {
        if (mobile.matches && !event.target.closest('summary')) menu.open = false;
    });

    const dialog = document.querySelector('dialog');
    const search = document.querySelector('#search');
    const input = dialog.querySelector('input');
    const results = dialog.querySelector('#results');
    const index = [...document.querySelectorAll('article :is(h1,h2,h3)')].map(heading => {
        const lines = [];
        for (let el = heading.nextElementSibling; el && !el.matches('h2,h3'); el = el.nextElementSibling) {
            if (!el.matches('nav,pre')) lines.push(el.textContent.trim());
        }
        return {heading, text: lines.join(' ').replace(/\s+/g, ' ')};
    });
    function findSections() {
        const term = input.value.trim().toLowerCase();
        results.replaceChildren();
        for (const {heading, text} of index) {
            const pos = text.toLowerCase().indexOf(term);
            if (pos < 0 && !heading.textContent.toLowerCase().includes(term)) continue;
            const link = document.createElement('a');
            link.href = '#' + heading.id;
            link.textContent = heading.textContent;
            if (term && pos >= 0) {
                const snippet = document.createElement('small');
                snippet.textContent = (pos > 32 ? '…' : '') + text.slice(Math.max(0, pos - 32), pos + 84);
                link.append(snippet);
            }
            link.onclick = () => dialog.close();
            results.append(link);
        }
        if (!results.childElementCount) results.textContent = 'No matches. Try “checkout” or “stock”.';
        results.scrollTop = 0;
    }
    search.hidden = false;
    search.onclick = () => {
        input.value = '';
        findSections();
        dialog.showModal();
        input.focus();
    };
    input.oninput = findSections;
    input.onkeydown = event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            results.querySelector('a')?.click();
        }
    };
    document.addEventListener('keydown', event => {
        if (event.key === '/' && !dialog.open && !event.ctrlKey && !event.metaKey) {
            event.preventDefault();
            search.click();
        }
        if (event.key === 'Escape' && mobile.matches) menu.open = false;
    });

    for (const block of document.querySelectorAll('pre')) {
        if (!navigator.clipboard) break;
        const button = document.createElement('button');
        button.textContent = 'Copy';
        button.onclick = async () => {
            try {
                await navigator.clipboard.writeText(block.querySelector('code').textContent);
                button.textContent = 'Copied';
            } catch {
                button.textContent = 'Select text to copy';
            }
            setTimeout(() => button.textContent = 'Copy', 2000);
        };
        block.prepend(button);
    }
</script>
