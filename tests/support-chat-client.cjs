const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { randomFillSync } = require('node:crypto');
const test = require('node:test');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../frontend/public/assets/js/landing-support-chat.js'), 'utf8');
const ticketKey = 'vynx-support-ticket-id';
const flush = async () => { for (let i = 0; i < 3; i++) await new Promise(resolve => setImmediate(resolve)); };
const success = data => ({ status: 'success', requires_identity: false, replies: [], ...data });
const reply = (id, message = 'Fixture reply') => ({ id, message, is_own: false, sender_name: 'Fixture support' });

class Element {
    constructor(tag = 'div', attributes = {}, document) {
        this.tagName = tag.toUpperCase();
        this.attributes = { ...attributes };
        this.dataset = {};
        this.document = document;
        this.children = [];
        this.listeners = new Map();
        this.style = {};
        this.hidden = false;
        this.disabled = false;
        this.value = '';
        this.scrollHeight = 100;
        this.scrollTop = 0;
        this.classes = new Set();
        this.classList = {
            add: (...names) => names.forEach(name => this.classes.add(name)),
            remove: (...names) => names.forEach(name => this.classes.delete(name)),
            contains: name => this.classes.has(name),
            toggle: (name, force) => {
                const active = force === undefined ? !this.classes.has(name) : force;
                active ? this.classes.add(name) : this.classes.delete(name);
                return active;
            }
        };
    }
    set className(value) { this.classes = new Set(value.split(/\s+/).filter(Boolean)); }
    get className() { return [...this.classes].join(' '); }
    set textContent(value) { this.children.forEach(child => child.parentNode = null); this.children = []; this.text = String(value); }
    get textContent() { return (this.text || '') + this.children.map(child => child.textContent).join(''); }
    set innerHTML(value) { this.textContent = ''; this.html = value; }
    get innerHTML() { return this.html || ''; }
    setAttribute(name, value) {
        this.attributes[name] = String(value);
        if (name === 'hidden') this.hidden = true;
        if (name === 'disabled') this.disabled = true;
    }
    getAttribute(name) { return this.attributes[name] ?? null; }
    removeAttribute(name) {
        delete this.attributes[name];
        if (name === 'hidden') this.hidden = false;
        if (name === 'disabled') this.disabled = false;
    }
    appendChild(child) { child.parentNode = this; this.children.push(child); return child; }
    append(...children) { children.forEach(child => this.appendChild(child)); }
    replaceChildren(...children) { this.textContent = ''; this.append(...children); }
    remove() {
        if (this.parentNode) this.parentNode.children = this.parentNode.children.filter(child => child !== this);
        this.parentNode = null;
    }
    matches(selector) {
        const exclusions = [...selector.matchAll(/:not\(\[([^\]]+)\]\)/g)].map(match => match[1]);
        if (exclusions.some(name => this[name] || this.getAttribute(name) !== null)) return false;
        selector = selector.replace(/:not\([^)]*\)/g, '');
        const tag = selector.match(/^[a-z]+/i);
        if (tag && this.tagName !== tag[0].toUpperCase()) return false;
        const classNames = [...selector.matchAll(/\.([\w-]+)/g)];
        if (classNames.some(match => !this.classes.has(match[1]))) return false;
        return [...selector.matchAll(/\[([\w-]+)(?:=["']?([^\]"']+)["']?)?\]/g)].every(([, name, value]) =>
            this.getAttribute(name) !== null && (value === undefined || this.getAttribute(name) === value));
    }
    querySelectorAll(selector) {
        const selectors = selector.split(',').map(value => value.trim());
        return this.children.flatMap(child => [
            ...(selectors.some(value => child.matches(value)) ? [child] : []),
            ...child.querySelectorAll(selector)
        ]);
    }
    querySelector(selector) { return this.querySelectorAll(selector)[0] || null; }
    closest(selector) { return this.matches(selector) ? this : this.parentNode?.closest(selector) || null; }
    addEventListener(name, listener, options) {
        const listeners = this.listeners.get(name) || [];
        listeners.push({ listener, once: !!options?.once });
        this.listeners.set(name, listeners);
    }
    removeEventListener(name, listener) {
        this.listeners.set(name, (this.listeners.get(name) || []).filter(entry => entry.listener !== listener));
    }
    emit(name, overrides = {}) {
        const event = { target: this, currentTarget: this, preventDefault() { this.defaultPrevented = true; }, ...overrides };
        for (const entry of [...(this.listeners.get(name) || [])]) {
            if (entry.once) this.removeEventListener(name, entry.listener);
            entry.listener(event);
        }
        return event;
    }
    click() { if (!this.disabled) this.emit('click'); }
    focus() { this.document.activeElement = this; }
    getBoundingClientRect() { return {top: 0, bottom: 100, left: 0, right: 300}; }
    getClientRects() {
        for (let element = this; element; element = element.parentNode) if (element.hidden) return [];
        return [{}];
    }
    reportValidity() { return true; }
    requestSubmit() { this.emit('submit'); }
}

function setup(options = {}) {
    const document = new Element('document');
    document.document = document;
    document.hidden = false;
    document.hasFocus = () => true;
    document.createElement = tag => new Element(tag, {}, document);
    document.createTextNode = text => { const node = new Element('text', {}, document); node.textContent = text; return node; };
    document.body = document.appendChild(new Element('body', {}, document));
    document.activeElement = document.body;
    const elements = {};
    const add = (name, parent = document.body, tag = 'div', attributes = {}) => {
        const element = new Element(tag, attributes, document);
        elements[name] = parent.appendChild(element);
        return element;
    };
    const data = name => ({ ['data-support-chat-' + name]: '' });
    const open = add('open', document.body, 'button', data('open'));
    add('unread', open, 'span', data('unread')).hidden = true;
    const widget = add('widget', document.body, 'div', { 'data-support-chat': '' });
    widget.hidden = true;
    const dialog = add('dialog', widget);
    dialog.className = 'landing-support-chat-dialog';
    const brand = add('brand', dialog);
    brand.className = 'landing-support-chat-brand';
    add('supportAvatar', brand, 'span', data('avatar'));
    add('supportTitle', dialog, 'strong', data('title'));
    add('supportDescription', dialog, 'small', data('description'));
    add('close', dialog, 'button', data('close'));
    add('backdrop', widget, 'button', data('close'));
    add('loading', dialog, 'div', data('loading'));
    const identity = add('identity', dialog, 'form', data('identity'));
    identity.hidden = true;
    add('name', identity, 'input', { name: 'guest_name' }).value = 'Fixture Guest';
    add('email', identity, 'input', { name: 'guest_email' }).value = 'guest@example.test';
    const conversation = add('conversation', dialog, 'div', data('conversation'));
    conversation.hidden = true;
    const messages = add('messages', conversation, 'div', data('messages'));
    add('intro', messages, 'div', data('intro'));
    add('notice', dialog, 'div', data('notice')).hidden = true;
    add('ticketLink', dialog, 'a', { 'data-support-ticket-link': '' }).hidden = true;
    const completion = add('completion', conversation, 'div', data('completion'));
    completion.hidden = true;
    add('continue', completion, 'button', data('continue'));
    add('end', completion, 'button', data('end'));
    const typing = add('typing', conversation, 'div', data('typing'));
    add('typingLabel', typing, 'span').hidden = true;
    const composer = add('composer', conversation, 'form', data('composer'));
    add('textarea', composer, 'textarea', { name: 'message' });
    add('send', composer, 'button', { type: 'submit' });
    const storage = options.storage || new Map();
    const sessionMemory = options.sessionMemory || new Map();
    const requests = [];
    const beacons = [];
    const pending = new Map();
    const timers = new Map();
    const sounds = [];
    let timerId = 0;
    let reloads = 0;
    let cryptoCalls = 0;
    let serverTicketId = options.responses?.bootstrap?.ticket_id || null;
    const bootstrapTemplate = options.responses?.bootstrap instanceof Promise ? {} : options.responses?.bootstrap || {};
    const window = new Element('window', {}, document);
    window.vynxSupportChatConfig = {
        endpoint: '/fixture/support', csrfToken: 'fixture-csrf', ticketBaseUrl: '/customer/ticket/view/',
        isAuthenticated: !!options.authenticated, userId: options.authenticated ? 7 : 0
    };
    window.localStorage = {
        getItem: key => { if (options.blockStorage) throw new Error('Storage blocked'); return storage.get(key) ?? null; },
        setItem: (key, value) => { if (options.blockStorage) throw new Error('Storage blocked'); storage.set(key, String(value)); },
        removeItem: key => { if (options.blockStorage) throw new Error('Storage blocked'); storage.delete(key); }
    };
    window.sessionStorage = {
        getItem: key => { if (options.blockStorage) throw new Error('Storage blocked'); return sessionMemory.get(key) ?? null; },
        setItem: (key, value) => { if (options.blockStorage) throw new Error('Storage blocked'); sessionMemory.set(key, String(value)); },
        removeItem: key => { if (options.blockStorage) throw new Error('Storage blocked'); sessionMemory.delete(key); }
    };
    window.crypto = { getRandomValues: bytes => { cryptoCalls++; return randomFillSync(bytes); } };
    window.location = { origin: 'http://127.0.0.1:18999', reload: () => reloads++ };
    window.VynxSounds = { playNotification: () => sounds.push('notification'), playSend: () => sounds.push('send') };
    const enqueue = (action, result) => {
        const queue = pending.get(action) || [];
        queue.push(result);
        pending.set(action, queue);
    };
    for (const [action, result] of Object.entries(options.responses || {})) enqueue(action, result);
    const fetch = async (url, init = {}) => {
        const body = new URLSearchParams(init.body);
        requests.push({ url, init, body, action: body.get('action') });
        const queue = pending.get(body.get('action'));
        const result = queue?.length ? await queue.shift() : success({
            ...(body.get('action') === 'bootstrap' ? bootstrapTemplate : {}),
            ticket_id: serverTicketId,
            ...(serverTicketId ? {} : { replies: [], ticket_status: null })
        });
        if (result instanceof Error) throw result;
        if (Object.hasOwn(result, 'ticket_id')) serverTicketId = result.ticket_id;
        if (body.get('action') === 'end') serverTicketId = null;
        return { ok: true, status: 200, json: async () => ({
            is_authenticated: !!options.authenticated, user_id: options.authenticated ? 7 : null, ...result
        }) };
    };
    window.fetch = fetch;
    const schedule = (fn, delay, repeat) => { timers.set(++timerId, { fn, delay, repeat }); return timerId; };
    window.setInterval = (fn, delay) => schedule(fn, delay, true);
    window.setTimeout = (fn, delay) => schedule(fn, delay, false);
    window.clearInterval = window.clearTimeout = id => timers.delete(id);
    const navigator = {};
    if (options.beacon !== 'missing') navigator.sendBeacon = (url, body) => {
        beacons.push({ url, rawBody: body, body: new URLSearchParams(body) });
        if (options.beacon === 'throws') throw new Error('Beacon blocked');
        return options.beacon !== false;
    };
    window.navigator = navigator;
    const context = {
        window, document, navigator, fetch, URL, URLSearchParams, Uint8Array, console,
        crypto: window.crypto, location: window.location,
        setInterval: window.setInterval, clearInterval: window.clearInterval,
        setTimeout: window.setTimeout, clearTimeout: window.clearTimeout
    };
    vm.runInNewContext(source, context, { filename: 'landing-support-chat.js' });
    const event = async (name, type = 'click', overrides) => { elements[name].emit(type, overrides); await flush(); };
    const tick = async delay => {
        for (const [id, task] of [...timers]) {
            if (task.delay !== delay || !timers.has(id)) continue;
            if (!task.repeat) timers.delete(id);
            task.fn();
        }
        await flush();
    };
    const rows = () => messages.querySelectorAll('.landing-support-message');
    const actions = action => requests.filter(request => request.action === action);
    return { elements, document, window, storage, sessionMemory, requests, beacons, timers, sounds, enqueue, event, tick, rows, actions,
        get reloads() { return reloads; }, get cryptoCalls() { return cryptoCalls; } };
}

async function withTicket(options = {}) {
    const h = setup({ ...options, responses: { bootstrap: success({ ticket_id: 41, ticket_status: 'open', replies: [reply(1)] }), ...options.responses } });
    await flush();
    await h.event('open');
    return h;
}

test('outgoing receipts advance sent / delivered / seen without regressing', async () => {
    const h = await withTicket({responses: {bootstrap: success({ticket_id: 41, replies: [{...reply(1), is_own: true}], chat_state: {available: true, delivered_id: 0, seen_id: 0}})}});
    const receipt = h.rows()[0].querySelector('.landing-support-message-receipt');
    assert.equal(receipt.textContent, 'Đã gửi');
    h.enqueue('fetch', success({ticket_id: 41, chat_state: {available: true, delivered_id: 1, seen_id: 0}}));
    await h.tick(5000);
    assert.equal(receipt.textContent, 'Đã nhận');
    h.enqueue('fetch', success({ticket_id: 41, chat_state: {available: true, delivered_id: 1, seen_id: 1}}));
    await h.tick(5000);
    assert.equal(receipt.textContent, 'Đã xem');
    h.enqueue('fetch', success({ticket_id: 41, chat_state: {available: true, delivered_id: 0, seen_id: 0}}));
    await h.tick(5000);
    assert.equal(receipt.textContent, 'Đã xem');
});

test('human typing is beside the composer, expires, and never uses the header notice', async () => {
    const h = await withTicket({responses: {bootstrap: success({ticket_id: 41, support_mode: 'human', replies: [reply(1)], chat_state: {available: true, typing: true}})}});
    assert.equal(h.elements.typingLabel.hidden, false);
    assert.equal(h.elements.notice.hidden, true);
    await h.tick(8000);
    assert.equal(h.elements.typingLabel.hidden, true);
    h.document.hidden = true;
    h.elements.textarea.value = 'Draft';
    await h.event('textarea', 'input');
    assert.equal(h.actions('presence').at(-1).body.get('seen_id'), '0');
});

test('AI pending uses compact typing and clears on reply or human takeover', async () => {
    const h = await withTicket({responses: {bootstrap: success({ticket_id: 41, support_mode: 'ai'})}});
    let resolve;
    h.enqueue('send', success({ticket_id: 41, support_mode: 'ai', reply: {...reply(2), is_own: true}, ai_request_id: 2}));
    h.enqueue('ai_reply', new Promise(done => { resolve = done; }));
    h.elements.textarea.value = 'Question';
    await h.event('composer', 'submit');
    assert.equal(h.elements.typingLabel.hidden, false);
    assert.equal(h.elements.notice.hidden, true);
    h.enqueue('fetch', success({ticket_id: 41, support_mode: 'human', chat_state: {available: true, typing: false}}));
    await h.tick(5000);
    assert.equal(h.elements.typingLabel.hidden, true);
    resolve(success({ticket_id: 41, support_mode: 'human', replies: []}));
    await flush();
    assert.equal(h.elements.typingLabel.hidden, true);
});

test('AI replies render named links without changing other users or own messages', async () => {
    const text = 'Mở [Bảo mật](https://vynxcloud.me/customer/security#account-password) nhé.';
    for (const [enabled, ai, own, count] of [[true,true,false,1],[false,true,false,0],[true,false,false,0],[true,true,true,0]]) {
        const h = await withTicket({ responses: { bootstrap: success({ ticket_id:41, basjoo_trial:enabled,
            replies:[{...reply(1,text),is_ai:ai,is_own:own}] }) } });
        const links = h.rows()[0].querySelectorAll('a');
        assert.equal(links.length,count);
        if (count) {
            assert.equal(links[0].textContent,'Bảo mật');
            assert.equal(links[0].href,'https://vynxcloud.me/customer/security#account-password');
            assert.equal(links[0].rel,'noopener noreferrer');
            assert.ok(!h.rows()[0].textContent.includes('https://'));
        } else assert.ok(h.rows()[0].textContent.includes(text));
    }
});

test('operational AI navigation works for member and guest without a trial label', async () => {
    const profile={user_id:10,sender_name:'Meow-AI',avatar_url:'/avatar.png'};
    for(const authenticated of [true,false]){
        const h=await withTicket({authenticated,responses:{bootstrap:success({ticket_id:41,ai_navigation:true,basjoo_trial:false,
            support_mode:'ai',support_profile:profile,replies:[{...reply(1,'Xem [Chính sách](https://vynxcloud.me/policies/payment-refund).'),is_ai:true,user_id:10}]})}});
        assert.equal(h.rows()[0].querySelectorAll('a').length,1);
        assert.equal(h.elements.supportTitle.textContent,'Meow-AI');
        assert.equal(h.elements.supportDescription.textContent,'Meow-AI hỗ trợ');
        assert.ok(!h.elements.widget.textContent.includes('thử nghiệm'));
    }
});

test('canary renderer never executes HTML or links to admin, external and escaped destinations', async () => {
    for (const text of ['<img src=x onerror=alert(1)>','[Admin](https://vynxcloud.me/cpanel)',
        '[External](https://evil.example/customer/profile)', '[Escaped](https://vynxcloud.me/customer/%2e%2e/cpanel)',
        '[Code](javascript:alert(1))']) {
        const h = await withTicket({ responses: { bootstrap: success({ ticket_id:41,basjoo_trial:true,
            replies:[{...reply(1,text),is_ai:true}] }) } });
        assert.equal(h.rows()[0].querySelectorAll('a').length,0);
        assert.equal(h.rows()[0].querySelectorAll('img').length,0);
        assert.ok(h.rows()[0].textContent.includes(text));
    }
});

test('bot identity updates header and old AI replies without resetting unchanged APNG nodes', async () => {
    const profile = { user_id: 10, sender_name: 'Mây hỗ trợ', avatar_url: '/upload/avatar.png', frame_url: '/assets/frame.png' };
    const aiReply = { ...reply(2), user_id: 10, is_ai: true, ...profile };
    const humanReply = { ...reply(1), user_id: 8, sender_name: 'Nhân viên Vynx' };
    const h = await withTicket({ responses: { bootstrap: success({ ticket_id: 41, support_mode: 'ai', support_profile: profile, replies: [humanReply, aiReply] }) } });
    assert.equal(h.elements.supportTitle.textContent, profile.sender_name);
    assert.equal(h.elements.supportDescription.textContent, 'Meow-AI hỗ trợ');
    assert.equal(h.elements.supportAvatar.querySelectorAll('img').length, 2);
    const headerFrame = h.elements.supportAvatar.children[1];
    const messageAvatar = h.rows()[1].querySelector('.landing-support-message-avatar');
    const messageFrame = messageAvatar.children[1];
    h.enqueue('fetch', success({ ticket_id: 41, support_mode: 'ai', support_profile: profile }));
    await h.tick(5000);
    assert.equal(h.elements.supportAvatar.children[1], headerFrame);
    assert.equal(messageAvatar.children[1], messageFrame);
    const renamed = { ...profile, sender_name: '<img onerror=alert(1)> Mây', avatar_url: '/assets/images/avt.png', frame_url: '' };
    h.enqueue('fetch', success({ ticket_id: 41, support_mode: 'ai', support_profile: renamed }));
    await h.tick(5000);
    assert.equal(h.elements.supportTitle.textContent, renamed.sender_name);
    assert.ok(h.rows()[1].textContent.includes(renamed.sender_name));
    assert.ok(h.rows()[0].textContent.includes('Nhân viên Vynx'));
    assert.equal(h.elements.supportAvatar.querySelectorAll('img').length, 1);
    assert.equal(messageAvatar.querySelectorAll('img').length, 1);
    assert.equal(h.rows().length, 2, 'Profile refresh never duplicates or removes messages');
    h.enqueue('fetch', success({ ticket_id: 41, support_mode: 'human', support_profile: renamed }));
    await h.tick(5000);
    assert.equal(h.elements.supportTitle.textContent, 'Chat hỗ trợ Vynx');
    assert.equal(h.elements.supportAvatar.querySelectorAll('img').length, 0);
    assert.equal(h.elements.supportDescription.textContent, 'Đội ngũ Vynx hỗ trợ');
    assert.ok(h.rows()[1].textContent.includes(renamed.sender_name), 'Human shift keeps historical bot identity');
    h.enqueue('fetch', success({ ticket_id: 41, support_mode: 'ai', support_profile: null }));
    await h.tick(5000);
    assert.equal(h.elements.supportTitle.textContent, 'Chat hỗ trợ Vynx');
    assert.equal(h.elements.supportAvatar.querySelectorAll('img').length, 0);
    assert.equal(h.elements.supportDescription.textContent, 'AI tạm thời chưa sẵn sàng');
});

function assertVisit(request, token) {
    assert.match(request.body.get('visit_token') || '', /^[a-f0-9]{64}$/i);
    if (token) assert.equal(request.body.get('visit_token'), token);
    assert.equal(request.body.get('csrf_token'), 'fixture-csrf');
    assert.equal(request.init.method, 'POST');
    assert.equal(request.init.credentials, 'same-origin');
}

test('lazy open registers a crypto visit; each page gets a fresh token', async () => {
    const storage = new Map();
    const first = setup({ storage });
    await flush();
    assert.equal(first.elements.widget.hidden, true);
    assert.equal(first.requests.length, 0, 'Idle visitors must not register visits');
    await first.event('open');
    assert.equal(first.actions('bootstrap').length, 2, 'Register, then bootstrap the opened widget');
    const token = first.actions('bootstrap')[0].body.get('visit_token');
    assertVisit(first.actions('bootstrap')[0]);
    assert.ok(first.cryptoCalls > 0, 'Use crypto.getRandomValues');
    const second = setup({ storage });
    await flush();
    assert.equal(second.requests.length, 0);
    await second.event('open');
    assertVisit(second.actions('bootstrap')[0]);
    assert.notEqual(second.actions('bootstrap')[0].body.get('visit_token'), token);
    assert.equal([...storage.values()].includes(token), false, 'Visit token must not survive a page reload');
});

test('guest identity, trimmed send, rendering, deduplication and request protocol', async () => {
    const h = setup({ responses: { bootstrap: success({ requires_identity: true, ticket_id: null }) } });
    await flush();
    await h.event('open');
    assert.equal(h.elements.identity.hidden, false);
    await h.event('identity', 'submit');
    assert.equal(h.elements.conversation.hidden, false);
    h.enqueue('send', success({ ticket_id: 41, reply: { ...reply(2, '<script>fixture</script>'), is_own: true } }));
    h.elements.textarea.value = '  Need fixture help  ';
    await h.event('composer', 'submit');
    assert.equal(h.actions('send').length, 1);
    assert.equal(h.actions('send')[0].body.get('message'), 'Need fixture help');
    assert.equal(h.actions('send')[0].body.get('guest_name'), 'Fixture Guest');
    assert.equal(h.actions('send')[0].body.get('guest_email'), 'guest@example.test');
    assert.equal(h.elements.textarea.value, '');
    assert.equal(h.elements.send.disabled, false);
    assert.equal(h.rows().length, 1);
    assert.ok(h.rows()[0].textContent.includes('<script>fixture</script>'), 'Render message as text');
    h.enqueue('fetch', success({ ticket_id: 41, replies: [reply(2), reply(3)] }));
    await h.tick(5000);
    assert.equal(h.rows().length, 2);
    assert.equal(h.actions('fetch')[0].body.get('ticket_id'), '41', 'Send updates the in-page ticket state');
    const token = h.actions('bootstrap')[0].body.get('visit_token');
    h.requests.forEach(request => assertVisit(request, token));
});

test('same-tab navigation restores the visit and server history without storing contacts or messages', async () => {
    const sessionMemory = new Map();
    const first = await withTicket({sessionMemory});
    const visit = first.actions('bootstrap')[0].body.get('visit_token');
    first.window.emit('pagehide');
    await flush();
    const second = setup({sessionMemory, responses: {bootstrap: success({ticket_id: 41, replies: [reply(1)]})}});
    await flush();
    await second.event('open');
    assert.equal(second.actions('bootstrap')[0].body.get('visit_token'), visit);
    assert.equal(second.rows().length, 1);
    const saved = [...sessionMemory.values()].join('');
    assert(!saved.includes('Fixture Guest') && !saved.includes('guest@example.test') && !saved.includes('Fixture reply'));
    await second.event('close'); await second.event('end');
    assert.equal(sessionMemory.size, 0);
});

test('a guest visit is never reused after switching to an authenticated account', async () => {
    const sessionMemory = new Map();
    const guest = await withTicket({sessionMemory});
    const visit = guest.actions('bootstrap')[0].body.get('visit_token');
    const member = setup({sessionMemory, authenticated: true});
    await flush(); await member.event('open');
    assert.notEqual(member.actions('bootstrap')[0].body.get('visit_token'), visit);
    assert.equal(member.rows().length, 0);
});

test('close and Escape show completion without deleting; continue restores composer', async () => {
    const h = await withTicket();
    await h.event('close');
    assert.equal(h.elements.widget.hidden, false, 'Completion stays visible in the widget');
    assert.equal(h.elements.completion.hidden, false);
    assert.equal(h.elements.composer.hidden, true);
    assert.equal(h.actions('end').length, 0);
    h.enqueue('continue', success({ ticket_id: 41, ticket_status: 'open' }));
    await h.event('continue');
    assert.equal(h.actions('continue').length, 1);
    assert.equal(h.elements.completion.hidden, true);
    assert.equal(h.elements.composer.hidden, false);
    h.document.emit('keydown', { key: 'Escape' });
    await flush();
    assert.equal(h.elements.completion.hidden, false);
    assert.equal(h.actions('end').length, 0);
});

test('closed ticket from backend hides composer until continue', async () => {
    const h = await withTicket();
    h.enqueue('fetch', success({ ticket_id: 41, ticket_status: 'closed', replies: [reply(4)] }));
    await h.tick(5000);
    assert.equal(h.elements.completion.hidden, false);
    assert.equal(h.elements.composer.hidden, true);
    h.elements.textarea.value = 'Must not send through completion';
    await h.event('composer', 'submit');
    assert.equal(h.actions('send').length, 0);
    h.enqueue('continue', success({ ticket_id: 41, ticket_status: 'open' }));
    await h.event('continue');
    assert.equal(h.elements.completion.hidden, true);
    assert.equal(h.elements.composer.hidden, false);
    assertVisit(h.actions('continue')[0], h.actions('bootstrap')[0].body.get('visit_token'));
});

test('No ends visit, clears messages/storage/link and reopens without the old ticket', async () => {
    const h = await withTicket({ authenticated: true });
    assert.equal(h.elements.ticketLink.hidden, false);
    await h.event('close');
    h.enqueue('end', success({ ticket_id: null, ended: true }));
    await h.event('end');
    assert.equal(h.actions('end').length, 1);
    assertVisit(h.actions('end')[0], h.actions('bootstrap')[0].body.get('visit_token'));
    assert.equal(h.elements.widget.hidden, true);
    assert.equal(h.rows().length, 0);
    assert.equal(h.storage.has(ticketKey), false);
    assert.equal(h.elements.ticketLink.hidden, true);
    assert.equal(h.elements.unread.hidden, true);
    assert.equal(h.elements.textarea.value, '');
    await h.event('open');
    const requestsAfterEnd = h.requests.slice(h.requests.indexOf(h.actions('end')[0]) + 1);
    assert.ok(requestsAfterEnd.length > 0, 'Reopen registers/bootstrap a new conversation');
    requestsAfterEnd.forEach(request => assert.equal(request.body.has('ticket_id'), false));
    const newToken = requestsAfterEnd[0].body.get('visit_token');
    assert.notEqual(newToken, h.actions('end')[0].body.get('visit_token'), 'No rotates the visit token');
    requestsAfterEnd.forEach(request => assertVisit(request, newToken));
    assert.equal(h.rows().length, 0);
});

test('explicit null ticket_id resets an active ticket and its DOM', async () => {
    const h = await withTicket();
    h.enqueue('fetch', success({ ticket_id: null }));
    await h.tick(5000);
    assert.equal(h.storage.has(ticketKey), false);
    assert.equal(h.rows().length, 0);
    assert.equal(h.elements.ticketLink.hidden, true);
    h.enqueue('send', success({ ticket_id: 51, reply: { ...reply(1), is_own: true } }));
    h.elements.textarea.value = 'New fixture conversation';
    await h.event('composer', 'submit');
    assert.equal(h.actions('send')[0].body.has('ticket_id'), false, 'Null fetch must discard the active ticket');
    h.enqueue('fetch', success({ ticket_id: 51, replies: [] }));
    await h.tick(5000);
    assert.equal(h.actions('fetch').at(-1).body.get('ticket_id'), '51');
});

test('pagehide remembers the visit without sending a destructive beacon', async () => {
    for (const options of [{}, { responses: { bootstrap: success({ ticket_id: 41 }) } }]) {
        const h = setup(options);
        await flush();
        await h.event('open');
        h.window.emit('pagehide', { persisted: true });
        await flush();
        assert.equal(h.beacons.length, 0);
        assert.equal(h.actions('end').length, 0);
        const saved = JSON.parse([...h.sessionMemory.values()][0]);
        assert.equal(saved.visitToken, h.actions('bootstrap')[0].body.get('visit_token'));
        assert.deepEqual(Object.keys(saved).sort(), ['version','owner','visitToken','guestToken','hasConversation'].sort());
        assert.equal([...h.timers.values()].some(timer => timer.repeat), false);
    }
});

test('never-opened page performs no registration, unload beacon or fallback fetch', async () => {
    for (const beacon of [true, false, 'missing']) {
        const h = setup({ beacon });
        await flush();
        await h.tick(10000);
        h.document.hidden = true;
        h.document.emit('visibilitychange');
        h.document.hidden = false;
        h.document.emit('visibilitychange');
        h.window.emit('pagehide');
        await flush();
        assert.equal(h.requests.length, 0);
        assert.equal(h.beacons.length, 0);
        assert.equal([...h.timers.values()].some(timer => timer.repeat), false);
    }
});

test('navigation never sends an end request even when beacon is unavailable', async () => {
    for (const beacon of [false, 'missing', 'throws']) {
        const h = setup({ beacon });
        await flush();
        await h.event('open');
        h.window.emit('pagehide');
        await flush();
        assert.equal(h.actions('end').length, 0, 'No destructive fallback when beacon is ' + beacon);
        assert.equal(h.beacons.length, 0);
    }
});

test('visibility changes do not end a visit; persisted pageshow reloads', async () => {
    const h = await withTicket();
    h.document.hidden = true;
    h.document.emit('visibilitychange');
    h.document.hidden = false;
    h.document.emit('visibilitychange');
    await flush();
    assert.equal(h.actions('end').length, 0);
    assert.equal(h.beacons.length, 0);
    h.window.emit('pageshow', { persisted: false });
    assert.equal(h.reloads, 0);
    h.window.emit('pageshow', { persisted: true });
    assert.equal(h.reloads, 1);
});

test('end blocks duplicate end, send and continue while request is in flight', async () => {
    const h = await withTicket();
    await h.event('close');
    let resolveEnd;
    h.enqueue('end', new Promise(resolve => resolveEnd = resolve));
    h.elements.end.emit('click');
    await flush();
    const continueCount = h.actions('continue').length;
    h.elements.textarea.value = 'Do not send during end';
    await h.event('composer', 'submit');
    await h.event('end');
    await h.event('continue');
    assert.equal(h.actions('end').length, 1);
    assert.equal(h.actions('send').length, 0);
    assert.equal(h.actions('continue').length, continueCount);
    resolveEnd(success({ ticket_id: null }));
    await flush();
    assert.equal(h.rows().length, 0);
    assert.equal(h.elements.widget.hidden, true);
});

test('stale bootstrap cannot restore a conversation after pagehide', async () => {
    let resolveBootstrap;
    const h = setup({ responses: { bootstrap: new Promise(resolve => resolveBootstrap = resolve) } });
    await flush();
    await h.event('open');
    await h.event('close');
    h.window.emit('pagehide');
    await flush();
    assert.equal(h.beacons.length, 0, 'In-flight registration must not be deleted on navigation');
    resolveBootstrap(success({ ticket_id: 99, replies: [reply(99, 'Stale bootstrap')] }));
    await flush();
    assert.equal(h.rows().length, 0);
    assert.equal(h.storage.has(ticketKey), false);
    assert.equal(h.elements.widget.hidden, true);
});

test('stale fetch and send cannot restore messages, ticket or sounds after end', async () => {
    for (const action of ['fetch', 'send']) {
        const h = await withTicket();
        let resolveRequest;
        h.enqueue(action, new Promise(resolve => resolveRequest = resolve));
        if (action === 'fetch') await h.tick(5000);
        else {
            h.elements.textarea.value = 'Pending send';
            await h.event('composer', 'submit');
        }
        if (action === 'send') {
            // Navigation invalidates the old page's responses, not the server conversation.
            h.window.emit('pagehide');
            await flush();
        } else {
            await h.event('close');
            await h.event('end');
        }
        const soundCount = h.sounds.length;
        resolveRequest(success({ ticket_id: 99, replies: [reply(99)], reply: { ...reply(99), is_own: true } }));
        await flush();
        assert.equal(h.rows().length, action === 'send' ? 1 : 0, 'Ignore stale ' + action);
        assert.equal(h.storage.has(ticketKey), false);
        assert.equal(h.elements.ticketLink.hidden, true);
        assert.equal(h.sounds.length, soundCount);
        if (action === 'fetch') assert.equal(h.elements.widget.hidden, true);
    }
});

test('stale continue response cannot reopen completion or restore a ticket after end', async () => {
    const h = await withTicket({ authenticated: true });
    await h.event('close');
    let resolveContinue;
    h.enqueue('continue', new Promise(resolve => resolveContinue = resolve));
    await h.event('continue');
    assert.equal(h.actions('continue').length, 1);
    await h.event('end');
    const soundCount = h.sounds.length;
    resolveContinue(success({ ticket_id: 41, replies: [reply(88)] }));
    await flush();
    assert.equal(h.elements.unread.hidden, true);
    assert.equal(h.storage.has(ticketKey), false);
    assert.equal(h.sounds.length, soundCount);
    assert.equal(h.rows().length, 0);
    assert.equal(h.elements.widget.hidden, true);
});

test('failed send preserves draft and unlocks controls; blocked storage does not break visit', async () => {
    const h = await withTicket({ blockStorage: true });
    h.enqueue('send', new Error('Fixture connection failed'));
    h.elements.textarea.value = 'Keep this draft';
    await h.event('composer', 'submit');
    assert.equal(h.elements.textarea.value, 'Keep this draft');
    assert.equal(h.elements.send.disabled, false);
    assert.equal(h.elements.textarea.disabled, false);
    assert.equal(h.elements.notice.dataset.type, 'error');
    assert.match(h.elements.notice.textContent, /Fixture connection failed/);
    assertVisit(h.actions('send')[0]);
});

test('auth mismatch and ownership reset invalidate a concurrent send response', async () => {
    for (const reset of [
        success({ ticket_id: null, is_authenticated: false, user_id: null }),
        { status: 'error', code: 403, reset_chat: true, msg: 'Fixture ownership changed' }
    ]) {
        const h = await withTicket({ authenticated: true });
        let resolveSend;
        h.enqueue('send', new Promise(resolve => resolveSend = resolve));
        h.elements.textarea.value = 'Old account pending send';
        await h.event('composer', 'submit');
        assert.equal(h.actions('send').length, 1);
        h.enqueue('fetch', reset);
        await h.tick(5000);
        assert.equal(h.rows().length, 0);
        assert.equal(h.storage.has(ticketKey), false);
        assert.equal(h.elements.ticketLink.hidden, true);
        const soundCount = h.sounds.length;
        resolveSend(success({ ticket_id: 41, reply: { ...reply(90), is_own: true } }));
        await flush();
        assert.equal(h.rows().length, 0, 'Generation must invalidate replies from the previous owner');
        assert.equal(h.storage.has(ticketKey), false);
        assert.equal(h.sounds.length, soundCount);
    }
});

test('duplicate/blank sends are blocked and Enter submits while Shift+Enter does not', async () => {
    const h = await withTicket();
    h.elements.textarea.value = '   ';
    await h.event('composer', 'submit');
    assert.equal(h.actions('send').length, 0);
    let resolveSend;
    h.enqueue('send', new Promise(resolve => resolveSend = resolve));
    h.elements.textarea.value = 'Keyboard fixture send';
    await h.event('textarea', 'keydown', { key: 'Enter', shiftKey: true });
    assert.equal(h.actions('send').length, 0);
    await h.event('textarea', 'keydown', { key: 'Enter', shiftKey: false });
    assert.equal(h.actions('send').length, 1);
    assert.equal(h.elements.send.disabled, true);
    await h.event('composer', 'submit');
    assert.equal(h.actions('send').length, 1);
    resolveSend(success({ ticket_id: 41, reply: { ...reply(5), is_own: true } }));
    await flush();
    assert.equal(h.elements.send.disabled, false);
    assert.equal(h.rows().length, 2);
});

test('completion focus trap skips hidden composer; No returns focus to launcher', async () => {
    const h = await withTicket();
    h.elements.open.focus();
    await h.event('open');
    await h.event('close');
    assert.equal(h.document.activeElement, h.elements.continue);
    h.elements.end.focus();
    const forward = h.document.emit('keydown', { key: 'Tab', shiftKey: false });
    assert.equal(forward.defaultPrevented, true);
    assert.equal(h.document.activeElement, h.elements.close);
    const backward = h.document.emit('keydown', { key: 'Tab', shiftKey: true });
    assert.equal(backward.defaultPrevented, true);
    assert.equal(h.document.activeElement, h.elements.end);
    await h.event('end');
    assert.equal(h.document.activeElement, h.elements.open);
});

test('ended backend result clears old data and shows the reload notice', async () => {
    const h = await withTicket();
    h.enqueue('fetch', success({ ticket_id: null, ended: true, replies: [] }));
    await h.tick(5000);
    assert.equal(h.rows().length, 0);
    assert.equal(h.storage.has(ticketKey), false);
    assert.equal(h.elements.notice.hidden, false);
    assert.equal(h.elements.notice.dataset.type, 'info');
    assert.ok(h.elements.notice.textContent.length > 0);
});
