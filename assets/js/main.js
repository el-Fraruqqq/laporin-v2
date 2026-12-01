const root = document.body.dataset.root, role = document.body.dataset.role;
let session;
const $ = id => document.getElementById(id);
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
async function api(a, data) { const res = await fetch(root + 'backend/api.php?action=' + a, data ? { method: 'POST', body: data, headers: { 'X-CSRF-Token': session.csrf } } : {}); const j = await res.json(); if (!res.ok)
    throw Error(j.error || 'Gagal'); return j; }
function msg(s) { $('message').textContent = s; }
function detail(r) { $('detail').innerHTML = `<article><h2>${esc(r.judul)}</h2><p>Tiket: ${esc(r.tiket)}</p><p>Status: ${esc(r.status)}</p><p>Lokasi: ${esc(r.lokasi)}</p><p>${esc(r.isi)}</p>${r.mime ? `<img alt="Bukti laporan" src="${root}backend/api.php?action=photo&id=${Number(r.id)}">` : ''}${(r.tanggapan || []).map(t => `<p>${esc(t.nama)}: ${esc(t.isi)} (${esc(t.dibuat)})</p>`).join('')}</article>`; if (role === 'admin' || role === 'petugas') {
    $('detail').insertAdjacentHTML('beforeend', `<form data-action="update"><input type="hidden" name="id" value="${Number(r.id)}"><label>Status<select name="status">${['Dikirim', 'Menunggu verifikasi', 'Terverifikasi', 'Diproses', 'Selesai', 'Ditolak', 'Perlu revisi'].map(s => `<option ${s === r.status ? 'selected' : ''}>${s}</option>`).join('')}</select></label>${role === 'admin' ? '<label>ID petugas (lihat menu Petugas)<input name="petugas_id" type="number" min="1"></label>' : ''}<label>Tanggapan<textarea name="isi"></textarea></label><button>Simpan</button></form>`);
} }
document.addEventListener('submit', async (e) => { const f = e.target; if (!f.dataset.action)
    return; e.preventDefault(); try {
    const a = f.dataset.action, j = await api(a, new FormData(f));
    if (a === 'login')
        location.href = root + j.user.role + '/dashboard.html';
    else if (a === 'register')
        location.href = root + 'login.html';
    else if (a === 'track')
        detail(j);
    else if (a === 'create') {
        msg('Laporan terkirim. Kode tiket: ' + j.tiket);
        f.reset();
    }
    else
        location.reload();
}
catch (e) {
    msg(e.message);
} });
(async () => { try {
    session = await api('session');
    if (role && session.user?.role !== role) {
        location.href = root + 'login.html';
        return;
    }
    if ($('logout'))
        $('logout').onclick = async () => { await api('logout', new FormData()); location.href = root + 'index.html'; };
    if ($('print'))
        $('print').onclick = () => window.print();
    if ($('categories')) {
        if (!session.user) {
            location.href = root + 'login.html';
            return;
        }
        const rows = await api('categories');
        $('categories').innerHTML = rows.map(r => `<option value="${Number(r.id)}">${esc(r.nama)}</option>`).join('');
    }
    if ($('stats'))
        $('stats').innerHTML = (await api('stats')).map(r => `<article><strong>${esc(r.jumlah)}</strong><p>${esc(r.status)}</p></article>`).join('') || '<article>Belum ada laporan</article>';
    if ($('reports'))
        $('reports').innerHTML = (await api('reports')).map(r => `<article><h3>${esc(r.judul)}</h3><p>${esc(r.tiket)} · ${esc(r.status)}</p><a href="${root}tracking.html" >Lacak tiket</a> ${role !== 'admin' ? `<a href="detail-pengaduan.html?id=${Number(r.id)}">Detail</a>` : `<a href="pengaduan.html?id=${Number(r.id)}">Kelola</a>`}</article>`).join('') || 'Belum ada laporan';
    const id = new URLSearchParams(location.search).get('id');
    if (id && role) {
        if (!$('detail'))
            $('reports').insertAdjacentHTML('beforebegin', '<div id="detail"></div>');
        detail(await api('detail&id=' + encodeURIComponent(id)));
    }
    if ($('profile'))
        $('profile').textContent = session.user.nama + ' — ' + session.user.email;
    if ($('users'))
        $('users').innerHTML = (await api('users')).filter(r => r.role === $('users').dataset.filter).map(r => `<article>ID ${Number(r.id)} · ${esc(r.nama)} · ${esc(r.email)}</article>`).join('');
    for (const k of ['kategori', 'instansi'])
        if ($(k))
            $(k).innerHTML = (await api(k === 'kategori' ? 'categories' : k)).map(r => `<article>${esc(r.nama)}</article>`).join('');
}
catch (e) {
    msg(e.message);
} })();
