(() => {
    'use strict';
    const root = document.getElementById('meow-admin');
    const dialog = document.getElementById('meow-appearance');
    if (!root || !dialog || !/^\d+$/.test(root.dataset.preferenceOwner || '')) return;
    const workspace = root.querySelector('.meow-workspace');
    const el = name => document.getElementById('meow-appearance-' + name);
    const key = 'vynx:meow-appearance:v1:' + root.dataset.preferenceOwner;
    const palettes = {
        light: {accent: '#C91649', background: '#FFFFFF', foreground: '#24272D'},
        dark: {accent: '#FF709B', background: '#111214', foreground: '#E8E9ED'},
        linear: {accent: '#606ACC', background: '#0F0F11', foreground: '#E3E4E6'}
    };
    const sizes = {inset: [8,120,24], text: [12,22,14], avatar: [24,64,32], name: [11,20,12], spacing: [12,48,22]};
    const colors = ['accent','background','foreground'];
    const canvas = document.createElement('canvas'); canvas.width = canvas.height = 1;
    const colorContext = canvas.getContext('2d', {willReadFrequently:true});
    const validColor = value => typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value);
    function normalize(value) {
        value = value && typeof value === 'object' ? value : {};
        const result = {preset: ['system','light','dark','linear','custom'].includes(value.preset) ? value.preset : 'system'};
        for (const name of colors) result[name] = validColor(value[name]) ? value[name].toUpperCase() : palettes.linear[name];
        for (const [name,[min,max,fallback]] of Object.entries(sizes)) result[name] = typeof value[name] === 'number' && Number.isFinite(value[name]) ? Math.min(max,Math.max(min,Math.round(value[name]))) : fallback;
        return result;
    }
    let preferences;
    try { preferences = normalize(JSON.parse(localStorage.getItem(key))); } catch { preferences = normalize(null); }
    function apply() {
        const system = preferences.preset === 'system';
        const palette = system ? null : preferences.preset === 'custom' ? preferences : palettes[preferences.preset];
        for (const name of colors) {
            const property = '--meow-' + (name === 'background' ? 'chat-background' : name === 'foreground' ? 'chat-foreground' : 'accent');
            if (palette) workspace.style.setProperty(property, palette[name]); else workspace.style.removeProperty(property);
            const fallback = getComputedStyle(workspace).getPropertyValue(property).trim();
            let hex = validColor(fallback) ? fallback : palettes.linear[name];
            if (!validColor(fallback) && colorContext) {
                // Để trình duyệt đổi màu OKLCH của giao diện sang sRGB cho các ô màu mẫu.
                colorContext.clearRect(0,0,1,1); colorContext.fillStyle = fallback; colorContext.fillRect(0,0,1,1);
                hex = '#' + [...colorContext.getImageData(0,0,1,1).data].slice(0,3).map(number=>number.toString(16).padStart(2,'0')).join('');
            }
            el(name).value = palette ? palette[name] : hex;
            el(name + '-hex').value = el(name).value.toUpperCase();
            el(name + '-hex').removeAttribute('aria-invalid');
        }
        for (const name of Object.keys(sizes)) {
            workspace.style.setProperty('--meow-' + name, preferences[name] + 'px');
            el(name).value = preferences[name]; el(name + '-value').value = preferences[name] + ' px';
        }
        el('preset').value = preferences.preset;
    }
    function save() {
        preferences = normalize(preferences);
        apply();
        try { localStorage.setItem(key, JSON.stringify(preferences)); el('status').textContent = 'Đã lưu'; }
        catch { el('status').textContent = 'Không lưu được trên trình duyệt này.'; }
    }
    el('open').addEventListener('click', () => { apply(); el('status').textContent = ''; dialog.showModal(); });
    el('close').addEventListener('click', () => dialog.close());
    el('reset').addEventListener('click', () => { preferences = normalize(null); save(); });
    el('preset').addEventListener('change', () => {
        preferences.preset = el('preset').value;
        if (preferences.preset === 'custom') for (const name of colors) preferences[name] = el(name).value;
        save();
    });
    function changeColor(name, value) {
        if (!validColor(value)) { el(name + '-hex').setAttribute('aria-invalid','true'); el('status').textContent = 'Mã màu cần có dạng #RRGGBB.'; return; }
        for (const color of colors) preferences[color] = el(color).value;
        preferences[name] = value.toUpperCase(); preferences.preset = 'custom'; save();
    }
    for (const name of colors) {
        el(name).addEventListener('input', () => changeColor(name,el(name).value));
        el(name + '-hex').addEventListener('change', () => changeColor(name,el(name + '-hex').value.trim()));
    }
    for (const name of Object.keys(sizes)) el(name).addEventListener('input', () => { preferences = normalize({...preferences,[name]:Number(el(name).value)}); save(); });
    new MutationObserver(() => { if (preferences.preset === 'system') apply(); }).observe(document.documentElement, {attributes:true,attributeFilter:['data-theme']});
    window.addEventListener('storage', event => {
        if (event.key !== key) return;
        try { preferences = normalize(JSON.parse(event.newValue)); apply(); } catch { /* Bỏ qua dữ liệu bộ nhớ không hợp lệ gửi từ tab khác. */ }
    });
    apply();
})();
