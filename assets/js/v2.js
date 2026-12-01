// Enhancements share the existing API and session.
const theme = document.createElement('button');
theme.textContent = 'Ganti tema';
document.querySelector('nav').append(theme);
document.documentElement.dataset.theme = localStorage.getItem('laporin-theme') || 'light';
theme.onclick = () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    localStorage.setItem('laporin-theme', next);
};
async function enhance() {
    const current = await api('session');
    if (role && current.user?.role !== role) return;
    if (current.user && role) {
        const n = document.createElement('details');
        n.id = 'notifications';
        n.innerHTML = '<summary>Notifikasi perubahan status</summary>';
        const rows = await api('notifications');
        n.insertAdjacentHTML('beforeend', rows.map(r => `<p>${esc(r.judul)} — ${esc(r.aksi)} (${esc(r.dibuat)})</p>`).join('') || '<p>Belum ada notifikasi baru.</p>');
        document.querySelector('main').prepend(n);
    }
    if ($('stats')) {
        const rows = await api('stats');
        const max = Math.max(1,...rows.map(r => Number(r.jumlah)));
        $('stats').innerHTML = rows.map(r => `<article><strong>${esc(r.jumlah)}</strong><p>${esc(r.status)}</p><div class="statbar" style="width:${100*Number(r.jumlah)/max}%"></div></article>`).join('') || '<article>Belum ada laporan</article>';
    }
    if ($('reports')) {
        const rows = await api('reports');
        const bar = document.createElement('div');
        bar.className = 'toolbar';
        bar.innerHTML = '<input aria-label="Cari laporan" placeholder="Cari judul atau tiket"><select aria-label="Status"><option value="">Semua status</option></select><button type="button">Sebelumnya</button><button type="button">Berikutnya</button><span></span>';
        $('reports').before(bar);
        const [search, filter, prev, next, info] = bar.children;
        for (const status of new Set(rows.map(r=>r.status))) filter.add(new Option(status,status));
        let page=0;
        function render() {
            const list=rows.filter(r=>(r.judul+' '+r.tiket).toLowerCase().includes(search.value.toLowerCase())&&(!filter.value||r.status===filter.value));
            page=Math.min(page,Math.max(0,Math.ceil(list.length/8)-1));
            $('reports').innerHTML=list.slice(page*8,page*8+8).map(r=>`<article><h3>${esc(r.judul)}</h3><p>${esc(r.tiket)} · ${esc(r.status)}</p><a href="${role==='admin'?'pengaduan.html':'detail-pengaduan.html'}?id=${Number(r.id)}">Buka laporan</a></article>`).join('')||'Belum ada laporan';
            prev.disabled=page===0; next.disabled=(page+1)*8>=list.length; info.textContent=`Halaman ${page+1} · ${list.length} laporan`;
        }
        search.oninput=filter.onchange=()=>{page=0;render();}; prev.onclick=()=>{page--;render();}; next.onclick=()=>{page++;render();}; render();
        if(role==='admin' && $('print')) {
            const b=document.createElement('button'); b.textContent='Unduh CSV (Excel)'; bar.append(b);
            b.onclick=()=>{
                const cell=v=>'"'+String(v??'').replace(/^[\s]*[=+@-]/,"'$&").replace(/"/g,'""')+'"';
                const csv=['ID,Judul,Tiket,Status,Dibuat',...rows.map(r=>[r.id,r.judul,r.tiket,r.status,r.dibuat].map(cell).join(','))].join('\r\n');
                const url=URL.createObjectURL(new Blob(['\ufeff',csv],{type:'text/csv;charset=utf-8'})); const a=document.createElement('a'); a.href=url;a.download='laporan.csv';a.click();URL.revokeObjectURL(url);
            };
        }
    }
    if(current.user && ($('profile') || location.pathname.endsWith('/pengaturan.html'))) {
        const el=$('profile')||document.querySelector('main');
        el.insertAdjacentHTML('beforeend',`<form data-action="profile_save"><h2>Edit profil</h2><label>Nama<input name="nama" required value="${esc(current.user.nama)}"></label><label>Email<input type="email" name="email" required value="${esc(current.user.email)}"></label><button>Simpan profil</button></form><form data-action="password_save"><h2>Ubah password</h2><label>Password lama<input type="password" name="lama" required></label><label>Password baru<input type="password" name="baru" minlength="8" required></label><button>Ubah password</button></form>`);
    }
    if(role==='admin' && $('users')) {
        const rows=await api('users');
        $('users').innerHTML=rows.filter(r=>r.role===$('users').dataset.filter).map(r=>`<form data-action="user_edit"><input type="hidden" name="id" value="${Number(r.id)}"><label>Nama<input name="nama" value="${esc(r.nama)}" required></label><label>Email<input name="email" type="email" value="${esc(r.email)}" required></label><label><input type="checkbox" name="aktif" ${Number(r.aktif)?'checked':''}> Aktif</label><button>Simpan</button></form>`).join('');
    }
    for(const k of ['kategori','instansi']) if($(k)&&role==='admin') {
        const rows=await api(k==='kategori'?'categories':k);
        $(k).innerHTML=rows.map(r=>`<form data-action="master_edit"><input type="hidden" name="table" value="${k}"><input type="hidden" name="id" value="${Number(r.id)}"><input name="nama" value="${esc(r.nama)}" required><label><input type="checkbox" name="hapus"> Hapus data ini</label><button>Simpan</button></form>`).join('');
    }
    const id=new URLSearchParams(location.search).get('id');
    if(id && role==='masyarakat' && $('detail')) {
        const r=await api('detail&id='+encodeURIComponent(id));
        $('detail').insertAdjacentHTML('beforeend',`<div class="toolbar"><button onclick="window.print()">Cetak bukti</button><a target="_blank" rel="noopener" href="https://www.openstreetmap.org/search?query=${encodeURIComponent(r.lokasi)}">Cari lokasi di peta</a></div>`);
        if(r.status==='Selesai') $('detail').insertAdjacentHTML('beforeend',`<form data-action="rating"><input type="hidden" name="id" value="${Number(r.id)}"><label>Nilai pelayanan (1–5)<input type="number" name="nilai" min="1" max="5" required value="${Number(r.rating?.nilai||5)}"></label><label>Ulasan<textarea name="ulasan">${esc(r.rating?.ulasan||'')}</textarea></label><button>Simpan penilaian</button></form>`);
    }
}
window.addEventListener('load',()=>enhance().catch(e=>msg(e.message)));
