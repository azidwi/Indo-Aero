(function () {
    const $ = (s, r = document) => r.querySelector(s);

    // ---- Modal kontak ----
    const contactModal = $('#contactModal');
    const open = (m) => { m.style.display = 'block'; };
    const close = (m) => { m.style.display = 'none'; };

    $('#contactBtn')?.addEventListener('click', (e) => { e.preventDefault(); open(contactModal); });
    $('.close-contact')?.addEventListener('click', () => close(contactModal));
    $('.close-contact-btn')?.addEventListener('click', () => close(contactModal));

    // ---- Modal detail part (event delegation, tetap jalan setelah hasil diganti) ----
    const modal = $('#modal');
    if (modal) {
        document.addEventListener('click', (e) => {
            const card = e.target.closest('.part-card');
            if (card) {
                $('#modalPart').textContent = card.dataset.number;
                $('#modalDesc').textContent = card.dataset.description;
                open(modal);
            }
        });
        $('.close', modal)?.addEventListener('click', () => close(modal));
        $('.close-btn', modal)?.addEventListener('click', () => close(modal));
    }
    window.addEventListener('click', (e) => {
        if (e.target === modal) close(modal);
        if (e.target === contactModal) close(contactModal);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { modal && close(modal); contactModal && close(contactModal); }
    });

    // ---- Pencarian langsung tanpa reload halaman ----
    const form = $('#searchForm');
    const input = $('#searchInput');
    if (form && input) {
        let timer, controller;

        const load = async (url) => {
            controller?.abort();
            controller = new AbortController();
            try {
                const res = await fetch(url, { signal: controller.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                const fresh = doc.querySelector('#catalogResults');
                if (fresh) {
                    $('#catalogResults').innerHTML = fresh.innerHTML;
                    history.replaceState(null, '', url);
                }
            } catch (err) {
                if (err.name !== 'AbortError') window.location.href = url;
            }
        };

        const buildUrl = () => {
            const params = new URLSearchParams(new FormData(form));
            if (!params.get('search')) params.delete('search');
            const qs = params.toString();
            return form.action + (qs ? '?' + qs : '');
        };

        input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(buildUrl()), 300); });
        form.addEventListener('submit', (e) => { e.preventDefault(); load(buildUrl()); });

        // Klik kategori / paginasi: ganti hasil saja (tanpa reload) dan pertahankan kata pencarian
        $('#catalogResults').addEventListener('click', (e) => {
            const link = e.target.closest('.cat-card, .floating-pagination a');
            if (!link) return;
            e.preventDefault();
            const url = new URL(link.href);
            if (link.classList.contains('cat-card')) {
                const cat = url.searchParams.get('category');
                let hidden = $('input[name=category]', form);
                if (cat) {
                    if (!hidden) { hidden = Object.assign(document.createElement('input'), { type: 'hidden', name: 'category' }); form.appendChild(hidden); }
                    hidden.value = cat;
                } else hidden?.remove();
            }
            load(link.href).then(() => {
                if (link.classList.contains('floating-pagination') || link.closest('.floating-pagination')) {
                    $('#parts')?.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    }
})();
