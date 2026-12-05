{{--
    🖼 Scene ki tasveer chunne ka saajha JS (server side: Concerns\PicksSceneImages).
      const IMG = SceneImages({ searchUrl, pickUrl, uploadUrl, aiUrl, post });
      IMG.best(query)   → sabse milti Pixabay tasveer ka apna URL, ya null (galat tasveer se behtar koi nahi)
      IMG.row({...})    → { el, set(url) } — thumbnail + search box + 🔍 12 vikalp + ✨ AI + ⬆ upload + ✕
    `post(url, body)` studio ka apna fetch helper hai (JSON ya FormData; { ok:false } par throw karta hai).
--}}
<script>
window.SceneImages = function ({ searchUrl, pickUrl, uploadUrl, aiUrl, post }) {
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const search = async query => (await post(searchUrl, { query })).results || [];
    const pick = async url => (await post(pickUrl, { url })).url;
    const ai = async subject => (await post(aiUrl, { subject })).url;
    const upload = async file => { const fd = new FormData(); fd.append('image', file); return (await post(uploadUrl, fd)).url; };

    /**
     * Search ke shabdon se sabse milti tasveer. Tag ka POORA shabd milna chahiye ("paan" ≠ "japan").
     * miss = kitne shabd chhoot sakte hain (0 = saare milne chahiye — jahan galat tasveer bhram paida kare,
     * jaise quiz ka jawab). Kuch na mile to null — Pixabay ke nateeje aksar vishay se hat kar hote hain.
     */
    async function best(query, miss = 1) {
        const words = String(query || '').toLowerCase().split(/\s+/).filter(w => w.length > 2);
        if (!words.length) return null;
        const need = Math.max(1, words.length - miss);
        const score = h => {
            const tags = new Set(String(h.tags || '').toLowerCase().split(/[\s,]+/).filter(Boolean));
            return words.filter(w => tags.has(w) || tags.has(w + 's') || tags.has(w.replace(/s$/, ''))).length;
        };
        const hits = (await search(query)).map((h, i) => ({ ...h, m: score(h), s: score(h) * 100 - i })).sort((a, b) => b.s - a.s);
        return hits[0] && hits[0].m >= need ? pick(hits[0].full) : null;
    }

    /**
     * Ek tasveer ka row. onPick(url | null) — nayi tasveer lagi ya hatayi gayi; onQuery(text) — search box badla.
     * Lautata hai { el, set(url) } — bahar se (jaise auto-tasveer) thumbnail badalne ke liye.
     */
    function row({ label, query = '', image = '', onPick, onQuery }) {
        const el = document.createElement('div');
        el.className = 'border border-slate-200 rounded-lg p-2';
        el.innerHTML = `
            <div class="flex items-center gap-2">
                <img class="thumb w-14 h-14 rounded object-cover bg-slate-100 ${image ? '' : 'invisible'}" src="${esc(image)}" alt="">
                <div class="flex-1 min-w-0">
                    <div class="font-semibold text-slate-600 truncate">${esc(label)}</div>
                    <div class="flex gap-1 mt-1">
                        <input type="text" class="q flex-1 min-w-0 rounded border border-slate-300 px-1.5 py-0.5 text-[11px]" value="${esc(query)}" placeholder="search (English)">
                        <button type="button" class="find px-1.5 rounded border border-violet-300 text-violet-700 hover:bg-violet-50" title="Pixabay par dhoondo">🔍</button>
                        <button type="button" class="ai px-1.5 rounded border border-amber-300 text-amber-700 hover:bg-amber-50" title="AI se vector tasveer banao (search ke shabdon se)">✨</button>
                        <label class="px-1.5 rounded border border-slate-300 text-slate-600 hover:bg-slate-50 cursor-pointer" title="Apni tasveer upload karo">⬆<input type="file" accept="image/*" class="up hidden"></label>
                        <button type="button" class="clear px-1.5 rounded border border-slate-300 text-slate-500 hover:bg-red-50" title="Tasveer hatao">✕</button>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-4 gap-1 mt-2 results hidden"></div>
            <div class="msg text-[11px] text-slate-500"></div>`;
        const q = el.querySelector('.q'), res = el.querySelector('.results'), msg = el.querySelector('.msg'), thumb = el.querySelector('.thumb');
        const set = url => { thumb.src = url || ''; thumb.classList.toggle('invisible', !url); };
        const apply = async (make, done) => {
            try { const url = await make(); set(url); await onPick(url); msg.textContent = done; }
            catch (e) { msg.textContent = '⚠️ ' + e.message; }
        };

        q.addEventListener('input', () => onQuery && onQuery(q.value));
        el.querySelector('.find').addEventListener('click', async () => {
            msg.textContent = '🔍 Dhoondh raha hai…';
            try {
                const hits = await search(q.value.trim() || query);
                res.innerHTML = '';
                res.classList.toggle('hidden', !hits.length);
                msg.textContent = hits.length ? 'Pasand ki tasveer par click karo' : 'Kuch nahi mila — doosre shabd likho (English)';
                hits.forEach(h => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.innerHTML = `<img src="${esc(h.preview)}" class="w-full h-16 object-cover rounded hover:ring-2 hover:ring-violet-500" alt="">`;
                    b.addEventListener('click', () => { msg.textContent = '⏳ Laga raha hai…'; apply(() => pick(h.full), '✅ Lag gayi').then(() => res.classList.add('hidden')); });
                    res.appendChild(b);
                });
            } catch (e) { msg.textContent = '⚠️ ' + e.message; }
        });
        el.querySelector('.ai').addEventListener('click', async ev => {
            const btn = ev.currentTarget;
            if (btn.disabled) return;
            btn.disabled = true;
            msg.textContent = '✨ AI vector tasveer ban rahi hai… (10–40 sec)';
            await apply(() => ai(q.value.trim() || query), '✅ AI tasveer lag gayi');
            btn.disabled = false;
        });
        el.querySelector('.up').addEventListener('change', async ev => {
            const file = ev.target.files[0];
            if (!file) return;
            msg.textContent = '⏳ Upload ho raha hai…';
            await apply(() => upload(file), '✅ Lag gayi');
            ev.target.value = '';
        });
        el.querySelector('.clear').addEventListener('click', () => { set(null); onPick(null); msg.textContent = 'Tasveer hata di'; });

        return { el, set };
    }

    return { search, pick, ai, upload, best, row };
};
</script>
