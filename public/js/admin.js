/* Admin - PT Indo Aero Semesta
   Satu halaman (shell) dengan isi yang diganti lewat JS supaya animasi tidak terputus. */
(() => {
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const csrf = $('meta[name=csrf-token]').content;
    const wait = (ms) => new Promise((r) => setTimeout(r, ms));
    const debounce = (fn, ms = 300) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

    const body = document.body;
    const view = $('#view');
    const STATUS = { ditambahkan: 'Ditambahkan', dihapus: 'Dihapus', diubah: 'Diubah', diimpor: 'Diimpor' };

    /* ---------- API ---------- */
    async function api(url, { method = 'GET', data, form } = {}) {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
        let payload;
        if (form) payload = form;
        else if (data) { headers['Content-Type'] = 'application/json'; payload = JSON.stringify(data); }
        const res = await fetch(url, { method, headers, body: payload, credentials: 'same-origin' });
        if (res.status === 401 || res.status === 419) { location.href = '/admin/login'; throw new Error('session'); }
        const json = await res.json().catch(() => ({}));
        if (!res.ok) { const e = new Error(json.message || 'Terjadi kesalahan.'); e.status = res.status; e.body = json; throw e; }
        return json;
    }

    /* ---------- Toast & dialog ---------- */
    let toastTimer;
    function toast(text, bad = false) {
        const t = $('#toast');
        t.textContent = text;
        t.classList.toggle('bad', bad);
        t.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => t.classList.remove('show'), 3200);
    }

    const dialog = $('#dialog');
    let dialogResolve;
    function openDialog(html) {
        $('#dialogBody').innerHTML = html;
        dialog.classList.add('open');
        dialog.setAttribute('aria-hidden', 'false');
        return new Promise((resolve) => { dialogResolve = resolve; });
    }
    function closeDialog(result) {
        dialog.classList.remove('open');
        dialog.setAttribute('aria-hidden', 'true');
        dialogResolve?.(result);
        dialogResolve = null;
    }
    dialog.addEventListener('click', (e) => { if (e.target === dialog) closeDialog(null); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && dialog.classList.contains('open')) closeDialog(null); });

    function confirmDelete(part) {
        const p = openDialog(`
            <h3>Yakin menghapus part ini?</h3>
            <p><b>${esc(part.part_number)}</b> (rak ${esc(part.bin)}) akan dihapus dari data dan tidak tampil lagi di halaman Customer.</p>
            <div class="acts">
                <button class="btn btn-gray btn-sm" data-r="no">Batal</button>
                <button class="btn btn-red btn-sm" data-r="yes">Yakin</button>
            </div>`);
        $('[data-r=no]', dialog).onclick = () => closeDialog(false);
        $('[data-r=yes]', dialog).onclick = () => closeDialog(true);
        $('[data-r=no]', dialog).focus();
        return p;
    }

    function addPartDialog(defaultName = '') {
        const listId = 'names-dl';
        const p = openDialog(`
            <h3>Tambah Part</h3>
            <label>Nama Part</label>
            <input class="input" id="apName" list="${listId}" value="${esc(defaultName)}" placeholder="mis. PACKING">
            <datalist id="${listId}">${names.map((n) => `<option value="${esc(n.name)}">`).join('')}</datalist>
            <label>Nomor Part</label>
            <input class="input" id="apNumber" placeholder="mis. S8990-002">
            <label>Nomor Rak</label>
            <input class="input" id="apBin" placeholder="mis. A-01">
            <label>Jumlah (opsional)</label>
            <input class="input" id="apQty" type="number" min="0" value="0">
            <div class="fe" id="apErr"></div>
            <div class="acts">
                <button class="btn btn-gray btn-sm" data-r="no">Batal</button>
                <button class="btn btn-green btn-sm" id="apSave">Simpan</button>
            </div>`);
        $('[data-r=no]', dialog).onclick = () => closeDialog(null);
        $('#apSave').onclick = async () => {
            const btn = $('#apSave');
            btn.disabled = true;
            try {
                const part = await api('/admin/api/parts', { method: 'POST', data: {
                    description: $('#apName').value, part_number: $('#apNumber').value, bin: $('#apBin').value, qty: $('#apQty').value || 0,
                } });
                closeDialog(part);
            } catch (e) {
                const errs = e.body?.errors ? Object.values(e.body.errors).flat().join(' ') : e.message;
                $('#apErr').textContent = errs;
                btn.disabled = false;
            }
        };
        setTimeout(() => $(defaultName ? '#apNumber' : '#apName').focus(), 80);
        return p;
    }

    /* ---------- Menu samping ---------- */
    const menuBtn = $('#menuBtn');
    const setMenu = (open) => {
        body.classList.toggle('menu-open', open);
        menuBtn.setAttribute('aria-expanded', open);
    };
    menuBtn.addEventListener('click', () => setMenu(!body.classList.contains('menu-open')));
    $('#backdrop').addEventListener('click', () => setMenu(false));

    const sub = $('#sub');
    const detailToggle = $('#detailToggle');
    const setSub = (open) => { sub.classList.toggle('open', open); detailToggle.setAttribute('aria-expanded', open); };
    detailToggle.addEventListener('click', () => setSub(!sub.classList.contains('open')));

    $('#avatarBtn').addEventListener('click', (e) => { e.stopPropagation(); $('#userMenu').classList.toggle('open'); });
    document.addEventListener('click', () => $('#userMenu').classList.remove('open'));

    /* ---------- Daftar Nama Part (sidebar) ---------- */
    let names = [];
    async function loadNames() {
        names = await api('/admin/api/names');
        renderNames();
    }
    function renderNames() {
        const q = $('#nameFilter').value.trim().toUpperCase();
        const list = names.filter((n) => !q || n.name.includes(q));
        const current = currentRoute().name;
        $('#nameList').innerHTML = list.length
            ? list.map((n) => `<a class="sub-item ${n.name === current ? 'active' : ''}" href="#/detail/${encodeURIComponent(n.name)}"><span>${esc(n.name)}</span><small>${n.total}</small></a>`).join('')
            : '<div class="sub-empty">Tidak ada nama part.</div>';
        $('.sub-item.active', $('#nameList'))?.scrollIntoView({ block: 'nearest' });
    }
    $('#nameFilter').addEventListener('input', renderNames);

    /* ---------- Router ---------- */
    function currentRoute() {
        const [, page = 'home', arg] = location.hash.split('/');
        return { page: page || 'home', name: arg ? decodeURIComponent(arg) : null };
    }

    let routeToken = 0;
    async function route() {
        const { page, name } = currentRoute();
        const token = ++routeToken;
        const detail = page === 'detail' && name;

        $$('.item[data-nav]').forEach((i) => i.classList.toggle('active', i.dataset.nav === (detail ? 'detail' : page)));
        if (detail) setSub(true);
        renderNames();
        if (window.innerWidth <= 860) setMenu(false);

        // Transisi keluar-masuk halaman
        view.classList.add('leaving');
        await wait(170);
        if (token !== routeToken) return;
        view.innerHTML = '';
        view.classList.remove('leaving');
        view.style.animation = 'none'; view.offsetHeight; view.style.animation = '';

        const pages = { home: renderHome, catalog: renderCatalog, reports: renderReports, settings: renderSettings };
        try {
            if (detail) await renderDetail(name, token);
            else await (pages[page] || renderHome)(token);
        } catch (e) {
            if (e.message !== 'session') view.innerHTML = `<p class="muted">Gagal memuat halaman: ${esc(e.message)}</p>`;
        }
    }
    window.addEventListener('hashchange', route);

    /* ---------- Beranda ---------- */
    async function renderHome(token) {
        view.innerHTML = `
            <div class="home-grid">
                <section class="card">
                    <h3>Recently</h3>
                    <div class="recent-list" id="recent"><p class="muted">Memuat...</p></div>
                </section>
                <section>
                    <div class="tools">
                        <input class="input" id="homeSearch" type="search" placeholder="Cari nomor part atau rak...">
                        <button class="btn btn-green btn-sm" id="homeAdd">+ Tambah</button>
                    </div>
                    <div class="tbl home">
                        <div class="tbl-scroll" id="homeScroll">
                            <div class="tr th"><div>Parts</div><div>Rak</div></div>
                            <div id="homeRows"></div>
                            <p class="muted" id="homeMore" style="padding:10px 16px"></p>
                        </div>
                    </div>
                </section>
            </div>`;

        loadRecent();
        initHomeTable();
        $('#homeAdd').onclick = async () => {
            const part = await addPartDialog();
            if (part) { toast('Part ditambahkan.'); loadNames(); loadRecent(); initHomeTable(); }
        };
    }

    async function loadRecent() {
        const box = $('#recent');
        if (!box) return;
        const { recent } = await api('/admin/api/dashboard');
        box.innerHTML = recent.length ? recent.map((r, i) => `
            <div class="recent-row" style="animation-delay:${Math.min(i, 12) * 40}ms">
                <div class="nm" title="${esc(r.detail || '')}">${esc(r.name)}<small>${esc(r.detail || '')} · ${esc(r.time)}</small></div>
                <span class="st ${esc(r.action)}">${STATUS[r.action] || esc(r.action)}</span>
            </div>`).join('') : '<p class="muted">Belum ada aktivitas.</p>';
    }

    let homeState;
    function initHomeTable() {
        const rows = $('#homeRows'), scroll = $('#homeScroll'), more = $('#homeMore'), search = $('#homeSearch');
        if (!rows) return;
        const state = homeState = { page: 1, q: search.value.trim(), loading: false, done: false };

        const loadPage = async () => {
            if (state.loading || state.done || state !== homeState) return;
            state.loading = true;
            more.textContent = 'Memuat...';
            try {
                const res = await api(`/admin/api/parts?page=${state.page}&q=${encodeURIComponent(state.q)}`);
                if (state !== homeState) return;
                rows.insertAdjacentHTML('beforeend', res.data.map((p) => `<div class="tr"><div class="td">${esc(p.part_number)}</div><div class="td">${esc(p.bin)}</div></div>`).join(''));
                state.page++;
                state.done = !res.has_more;
                more.textContent = state.done ? (rows.children.length ? '' : 'Tidak ada part ditemukan.') : '';
            } finally { state.loading = false; }
            // isi sampai area scroll penuh
            if (!state.done && scroll.scrollHeight <= scroll.clientHeight + 40) loadPage();
        };

        scroll.onscroll = () => {
            if (scroll.scrollTop + scroll.clientHeight >= scroll.scrollHeight - 160) loadPage();
        };
        search.oninput = debounce(() => {
            if (search.value.trim() === state.q) return;
            rows.innerHTML = '';
            initHomeTable();
        }, 300);
        loadPage();
    }

    /* ---------- Detail Barang ---------- */
    async function renderDetail(name, token) {
        const parts = await api('/admin/api/names/parts?name=' + encodeURIComponent(name));
        if (token !== routeToken) return;
        let data = parts.map((p) => ({ ...p }));
        let editing = false;

        view.innerHTML = `
            <div id="detailRoot">
                <div class="detail-head">
                    <h2 class="page-title">${esc(name)}</h2>
                    <div class="edit-actions">
                        <button class="btn btn-gray btn-sm" id="cancelEdit">Batalkan</button>
                        <button class="btn btn-green btn-sm" id="doneEdit">Selesai</button>
                    </div>
                </div>

                <div class="del-wrap" id="delWrap"><div class="del-inner"><div class="del-panel">
                    <div class="search-row">
                        <input class="input" id="delQuery" type="search" placeholder="Cari nomor part atau nomor rak...">
                        <button class="btn btn-blue btn-sm" id="delSearch">Search</button>
                    </div>
                    <div class="del-results" id="delResults"></div>
                </div></div></div>

                <div class="dt"><div class="dt-scroll"><div class="dt-track" id="dtTrack"></div></div></div>

                <div class="toolbar">
                    <button class="btn btn-blue" id="btnEdit">Edit</button>
                    <button class="btn btn-red" id="btnDel">Hapus</button>
                    <button class="btn btn-green" id="btnAdd">+ Tambah</button>
                </div>
                <p class="muted" id="countInfo"></p>
            </div>`;

        const root = $('#detailRoot'), track = $('#dtTrack');

        const rowHtml = (p) => `
            <div class="tr" data-id="${p.id}">
                <div class="td"><div>${esc(p.part_number)}</div></div>
                <div class="td"><div>${esc(p.bin)}</div></div>
                <div class="td"><input class="cell-input" data-f="part_number" value="${esc(p.part_number)}" disabled></div>
                <div class="td"><input class="cell-input" data-f="bin" value="${esc(p.bin)}" disabled></div>
            </div>`;

        const renderTable = () => {
            track.innerHTML = `<div class="tr th"><div>Nomor Part</div><div>Nomor Rak</div><div>Nomor Part (ubah)</div><div>Nomor Rak (ubah)</div></div>`
                + (data.length ? data.map(rowHtml).join('') : '<p class="muted" style="padding:14px 16px">Belum ada part.</p>');
            $('#countInfo').textContent = `${data.length} part`;
            if (editing) $$('.cell-input', track).forEach((i) => (i.disabled = false));
        };
        renderTable();

        const setEditing = (on) => {
            editing = on;
            root.classList.toggle('editing', on);
            $$('.cell-input', track).forEach((i) => (i.disabled = !on));
            if (on) { setDelete(false); $('#dtTrack').parentElement.scrollTop = $('#dtTrack').parentElement.scrollTop; }
        };

        $('#btnEdit').onclick = () => {
            if (!data.length) return toast('Belum ada part untuk diedit.', true);
            setEditing(true);
            setTimeout(() => $('.cell-input', track)?.focus({ preventScroll: true }), 650);
        };

        $('#cancelEdit').onclick = () => {
            $$('.tr[data-id]', track).forEach((tr) => {
                const p = data.find((d) => d.id == tr.dataset.id);
                $$('.cell-input', tr).forEach((i) => { i.value = p[i.dataset.f]; i.classList.remove('err', 'changed'); i.title = ''; });
            });
            setEditing(false);
        };

        track.addEventListener('input', (e) => {
            const i = e.target.closest('.cell-input');
            if (!i) return;
            const p = data.find((d) => d.id == i.closest('.tr').dataset.id);
            i.classList.toggle('changed', i.value.trim() !== p[i.dataset.f]);
            i.classList.remove('err');
        });

        $('#doneEdit').onclick = async () => {
            const changes = [];
            $$('.tr[data-id]', track).forEach((tr) => {
                const p = data.find((d) => d.id == tr.dataset.id);
                const pn = $('[data-f=part_number]', tr).value.trim();
                const bn = $('[data-f=bin]', tr).value.trim().toUpperCase();
                if (pn !== p.part_number || bn !== p.bin) changes.push({ id: p.id, part_number: pn, bin: bn });
            });
            if (!changes.length) { setEditing(false); return toast('Tidak ada perubahan.'); }

            const btn = $('#doneEdit'); btn.disabled = true;
            try {
                let res;
                try { res = await api('/admin/api/parts/bulk', { method: 'PATCH', data: { rows: changes } }); }
                catch (e) { if (e.status === 422 && e.body?.errors) res = { saved: e.body.saved || [], errors: e.body.errors }; else throw e; }

                (res.saved || []).forEach((s) => Object.assign(data.find((d) => d.id == s.id), { part_number: s.part_number, bin: s.bin }));
                const errIds = Object.keys(res.errors || {});
                if (errIds.length) {
                    errIds.forEach((id) => {
                        const tr = $(`.tr[data-id="${id}"]`, track);
                        $$('.cell-input', tr).forEach((i) => { i.classList.add('err'); i.title = res.errors[id]; });
                    });
                    toast(`${errIds.length} baris belum valid: ${res.errors[errIds[0]]}`, true);
                    return;
                }
                const scrollTop = track.parentElement.scrollTop;
                renderTable();
                setEditing(false);
                track.parentElement.scrollTop = scrollTop;
                toast(`${res.saved.length} part diperbarui.`);
                loadNames(); loadRecent();
            } catch (e) { toast(e.message, true); }
            finally { btn.disabled = false; }
        };

        /* --- Mode Hapus --- */
        const delWrap = $('#delWrap'), delBtn = $('#btnDel');
        function setDelete(on) {
            delWrap.classList.toggle('open', on);
            delBtn.classList.toggle('on', on);
            delBtn.textContent = on ? 'Tutup Hapus' : 'Hapus';
            if (on) { renderResults(); setTimeout(() => $('#delQuery').focus({ preventScroll: true }), 450); }
        }
        delBtn.onclick = () => { if (editing) return; setDelete(!delWrap.classList.contains('open')); };

        function renderResults() {
            const q = $('#delQuery').value.trim().toUpperCase();
            const box = $('#delResults');
            if (!q) { box.innerHTML = '<p class="muted">Ketik nomor part atau nomor rak, lalu tekan Search.</p>'; return; }
            const found = data.filter((p) => p.part_number.toUpperCase().includes(q) || p.bin.toUpperCase().includes(q)).slice(0, 50);
            box.innerHTML = found.length ? found.map((p) => `
                <div class="del-row" data-id="${p.id}">
                    <span class="pn">${esc(p.part_number)}</span>
                    <span class="bn">${esc(p.bin)}</span>
                    <button class="btn btn-red btn-sm" data-del="${p.id}">Hapus</button>
                </div>`).join('') : '<p class="muted">Tidak ditemukan.</p>';
        }
        $('#delSearch').onclick = renderResults;
        $('#delQuery').addEventListener('input', debounce(renderResults, 200));
        $('#delQuery').addEventListener('keydown', (e) => { if (e.key === 'Enter') renderResults(); });

        $('#delResults').addEventListener('click', async (e) => {
            const b = e.target.closest('[data-del]');
            if (!b) return;
            const part = data.find((d) => d.id == b.dataset.del);
            if (!part || !(await confirmDelete(part))) return;
            try {
                await api(`/admin/api/parts/${part.id}`, { method: 'DELETE' });
            } catch (err) { return toast(err.message, true); }

            const rowEls = [$(`.del-row[data-id="${part.id}"]`), $(`.tr[data-id="${part.id}"]`, track)].filter(Boolean);
            rowEls.forEach((el) => el.classList.add('row-removing'));
            await wait(430);
            data = data.filter((d) => d.id !== part.id);
            rowEls.forEach((el) => el.remove());
            $('#countInfo').textContent = `${data.length} part`;
            toast(`Part ${part.part_number} dihapus.`);
            loadNames(); loadRecent();
            if (!$('#delResults .del-row')) renderResults();
        });

        /* --- Tambah --- */
        $('#btnAdd').onclick = async () => {
            const part = await addPartDialog(name);
            if (!part) return;
            toast('Part ditambahkan.');
            loadNames(); loadRecent();
            if (part.description === name) {
                data.push({ id: part.id, part_number: part.part_number, bin: part.bin });
                data.sort((a, b) => a.bin.localeCompare(b.bin) || a.part_number.localeCompare(b.part_number));
                renderTable();
            }
        };
    }

    /* ---------- Catalog ---------- */
    async function renderCatalog() {
        const { categories, customer_url } = await api('/admin/api/catalog');
        view.innerHTML = `
            <h2 class="page-title">Catalog</h2>
            <p class="muted" style="margin-bottom:14px">Kategori yang dilihat Customer. Kategori ditentukan otomatis dari nama part.</p>
            <a class="btn btn-blue btn-sm" style="text-decoration:none;display:inline-block" href="${esc(customer_url)}" target="_blank" rel="noopener">Lihat halaman Customer</a>
            <div class="cat-grid" style="margin-top:20px">
                ${categories.map((c, i) => `<div class="cat-item" style="animation-delay:${i * 60}ms"><img src="${esc(c.photo)}" alt="${esc(c.label)}"><div class="cn">${esc(c.label)}</div><div class="cc">${c.total.toLocaleString('id-ID')} part</div></div>`).join('')}
            </div>`;
    }

    /* ---------- Reports ---------- */
    async function renderReports() {
        const r = await api('/admin/api/reports');
        const max = Math.max(1, ...r.top_names.map((n) => n.total));
        const nf = (n) => Number(n).toLocaleString('id-ID');
        view.innerHTML = `
            <h2 class="page-title">Reports</h2>
            <div class="stats">
                ${[['Total part', r.totals.parts], ['Jumlah rak', r.totals.bins], ['Nama part', r.totals.names], ['Total stok (qty)', r.totals.qty], ['Stok kosong', r.out_of_stock]]
                    .map(([l, v], i) => `<div class="stat" style="animation-delay:${i * 60}ms"><b>${nf(v)}</b><span>${l}</span></div>`).join('')}
            </div>
            <div class="two-col">
                <section class="card">
                    <h3>10 Nama Part Terbanyak</h3>
                    ${r.top_names.map((n) => `<div class="bar-row"><span>${esc(n.name)}</span><div class="bar"><i data-w="${(n.total / max) * 100}"></i></div><b>${nf(n.total)}</b></div>`).join('')}
                </section>
                <section class="card">
                    <h3>Aktivitas Admin</h3>
                    <div class="bar-row" style="grid-template-columns:1fr auto"><span>Ditambahkan</span><b style="color:var(--green)">${nf(r.logs.ditambahkan)}</b></div>
                    <div class="bar-row" style="grid-template-columns:1fr auto"><span>Diubah</span><b style="color:#c27b00">${nf(r.logs.diubah)}</b></div>
                    <div class="bar-row" style="grid-template-columns:1fr auto"><span>Dihapus</span><b style="color:#c40d0d">${nf(r.logs.dihapus)}</b></div>
                    <a class="btn btn-blue btn-sm" style="text-decoration:none;display:inline-block;margin-top:14px" href="${esc(window.ADMIN.exportUrl)}">Export Excel</a>
                </section>
            </div>
            <section class="card" style="margin-top:20px">
                <h3>Stok Kosong (maks. 50)</h3>
                <div class="recent-list" style="max-height:260px">
                    ${r.out_list.length ? r.out_list.map((p) => `<div class="recent-row"><div class="nm">${esc(p.part_number)}<small>${esc(p.description)}</small></div><span>${esc(p.bin)}</span></div>`).join('') : '<p class="muted">Tidak ada.</p>'}
                </div>
            </section>`;
        requestAnimationFrame(() => requestAnimationFrame(() => $$('.bar i', view).forEach((b) => (b.style.width = b.dataset.w + '%'))));
    }

    /* ---------- Settings ---------- */
    async function renderSettings() {
        const userName = $('#userName').textContent;
        view.innerHTML = `
            <h2 class="page-title">Settings</h2>
            <div class="two-col">
                <form class="form-card" id="accForm">
                    <h3>Akun</h3>
                    <label>Nama</label><input class="input" name="name" value="${esc(userName)}" required>
                    <label>Username</label><input class="input" name="username" required>
                    <label>Password lama (isi jika ganti password)</label><input class="input" type="password" name="current_password" autocomplete="current-password">
                    <label>Password baru (min. 8 karakter)</label><input class="input" type="password" name="password" autocomplete="new-password">
                    <label>Ulangi password baru</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password">
                    <button class="btn btn-blue btn-sm" style="margin-top:16px" type="submit">Simpan</button>
                    <div class="msg" id="accMsg"></div>
                </form>

                <form class="form-card" id="impForm">
                    <h3>Import Excel</h3>
                    <p class="muted">Format kolom: PART NUMBER, DESCRIPTION, BIN, QTY, UNIT. Data yang sudah ada (nomor part + rak sama) akan diperbarui.</p>
                    <label>File (.xlsx / .xls)</label><input class="input" type="file" name="file" accept=".xlsx,.xls" required>
                    <label>Nama sheet</label><input class="input" name="sheet" value="Warehouse 02">
                    <label class="check"><input type="checkbox" name="replace" value="1"> Hapus semua data lama dulu (ganti total)</label>
                    <button class="btn btn-blue btn-sm" style="margin-top:16px" type="submit">Import</button>
                    <div class="msg" id="impMsg"></div>
                </form>
            </div>`;

        const showMsg = (el, text, ok) => { el.className = 'msg ' + (ok ? 'ok' : 'bad'); el.textContent = text; };

        $('[name=username]', view).value = window.ADMIN.username || '';

        $('#accForm').onsubmit = async (e) => {
            e.preventDefault();
            const fd = Object.fromEntries(new FormData(e.target));
            try {
                const r = await api('/admin/api/account', { method: 'POST', data: fd });
                $('#userName').textContent = r.name;
                $('#avatarBtn').textContent = r.name.charAt(0).toUpperCase();
                showMsg($('#accMsg'), r.message, true);
                ['current_password', 'password', 'password_confirmation'].forEach((n) => (e.target[n].value = ''));
            } catch (err) {
                const m = err.body?.errors ? Object.values(err.body.errors).flat().join(' ') : err.message;
                showMsg($('#accMsg'), m, false);
            }
        };

        $('#impForm').onsubmit = async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            if (fd.get('replace') && !confirm('Semua data part lama akan dihapus dan diganti isi file. Lanjutkan?')) return;
            const btn = e.target.querySelector('button'); btn.disabled = true; btn.textContent = 'Mengimpor...';
            try {
                const r = await api('/admin/api/import', { method: 'POST', form: fd });
                showMsg($('#impMsg'), r.message, true);
                loadNames(); toast('Import selesai.');
            } catch (err) {
                const m = err.body?.errors ? Object.values(err.body.errors).flat().join(' ') : err.message;
                showMsg($('#impMsg'), m, false);
            } finally { btn.disabled = false; btn.textContent = 'Import'; }
        };
    }

    /* ---------- Start ---------- */
    (async () => {
        await loadNames();
        route();
    })();
})();
