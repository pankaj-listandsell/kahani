{{-- User-wise menu access. $user optional (create par null). --}}
@php
    $u        = $user ?? null;
    $allMenus = old('menus_all', $u ? ($u->menus === null ? '1' : '') : '1') === '1';
    $picked   = old('menus', $u?->menus ?? []);
@endphp
<div id="menu-access" class="rounded-lg border border-slate-200 p-4 space-y-3">
    <div>
        <p class="text-sm font-medium">Menu Access</p>
        <p class="text-xs text-slate-500">Dashboard, Analytics, Instagram, YouTube, Facebook, Settings sabko hamesha dikhte hain. Admin ko saare menu dikhte hain.</p>
    </div>

    <input type="hidden" name="menus_all" value="0">
    <label class="flex items-center gap-2 text-sm font-medium">
        <input type="checkbox" name="menus_all" value="1" id="menus-all" @checked($allMenus) class="rounded text-rose-600">
        Saare menu (aage aane wale naye menu bhi)
    </label>

    <div id="menus-list" class="grid grid-cols-1 sm:grid-cols-2 gap-2 {{ $allMenus ? 'opacity-40 pointer-events-none' : '' }}">
        @foreach (\App\Support\Menu::restrictable() as $key => $m)
            <label class="flex items-center gap-2 text-sm rounded-md border border-slate-200 px-2 py-1.5 hover:bg-slate-50">
                <input type="checkbox" name="menus[]" value="{{ $key }}" @checked(in_array($key, $picked, true)) class="rounded text-rose-600">
                <span>{{ $m['icon'] }}</span> {{ $m['label'] }}
            </label>
        @endforeach
    </div>
</div>

<script>
(() => {
    const box = document.getElementById('menu-access');
    const all = document.getElementById('menus-all');
    const list = document.getElementById('menus-list');
    const role = box.closest('form').querySelector('select[name="role"]');
    const sync = () => {
        list.classList.toggle('opacity-40', all.checked);
        list.classList.toggle('pointer-events-none', all.checked);
        if (role) box.classList.toggle('hidden', role.value === 'admin');
    };
    all.addEventListener('change', sync);
    role?.addEventListener('change', sync);
    sync();
})();
</script>
