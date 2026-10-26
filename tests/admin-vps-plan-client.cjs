const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { test } = require('node:test');
const source = fs.readFileSync(path.join(__dirname, '../frontend/pages/admin/vps/plan.php'), 'utf8');
const script = source.match(/<script>\s*([\s\S]*?)<\/script>/)[1];
function fixture() {
  const notices = [];
  const handlers = {};
  let request;
  const chain = {};
  for (const method of ['done', 'fail', 'always']) chain[method] = callback => { handlers[method] = callback; return chain; };
  const context = { csrf_token: 'fixture-token', VynxAdminFeedback: { show: (...args) => notices.push(args) }, $: { ajax: options => { request = options; return chain; } } };
  vm.createContext(context);
  vm.runInContext(script, context);
  return { context, notices, handlers, request: () => request };
}
test('visibility request sends CSRF and disables the select while pending', () => {
  const f = fixture();
  const select = { value: '0', dataset: { status: '1' }, disabled: false };
  f.context.updateStatus(7, select);
  assert.equal(select.disabled, true);
  assert.equal(f.request().data.id, 7);
  assert.equal(f.request().data.status, '0');
  assert.equal(f.request().data.csrf_token, 'fixture-token');
});
test('success remembers the new state and unlocks the control', () => {
  const f = fixture();
  const select = { value: '0', dataset: { status: '1' } };
  f.context.updateStatus(7, select);
  f.handlers.done({ status: 'success' });
  f.handlers.always();
  assert.equal(select.dataset.status, '0');
  assert.equal(select.disabled, false);
  assert.equal(f.notices.length, 0);
});
test('rejected or failed request restores previous state and shows an error', () => {
  for (const outcome of ['done', 'fail']) {
    const f = fixture();
    const select = { value: '0', dataset: { status: '1' } };
    f.context.updateStatus(7, select);
    f.handlers[outcome]({ status: 'error', msg: 'fixture rejection' });
    f.handlers.always();
    assert.equal(select.value, '1');
    assert.equal(select.disabled, false);
    assert.equal(f.notices[0][1], 'error');
  }
});
