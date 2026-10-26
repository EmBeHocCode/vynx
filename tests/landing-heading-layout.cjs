const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { test } = require('node:test');
const css = fs.readFileSync(path.join(__dirname, '../frontend/public/assets/css/landing-v2.css'), 'utf8');

test('split heading gives text two bounded grid columns, not a shared flex row with the rule', () => {
  const rule = css.match(/\.landing-v2 \.landing-section-heading-split\s*\{([^}]+)\}/)[1];
  assert.match(rule, /display:\s*grid/);
  assert.match(rule, /grid-template-columns:\s*minmax\(0,\s*1fr\)\s+minmax\(0,\s*390px\)/);
});

test('animated divider spans a separate full-width row', () => {
  const rule = css.match(/\.landing-v2 \.landing-section-heading-split > \.v2-section-rule\s*\{([^}]+)\}/)[1];
  assert.match(rule, /grid-column:\s*1\s*\/\s*-1/);
  assert.match(rule, /margin-top:\s*0/);
});

test('tablet stacks columns and no mobile override restores the broken flex layout', () => {
  assert.match(css, /@media\s*\(max-width:900px\)\s*\{\s*\.landing-v2 \.landing-section-heading-split\s*\{\s*grid-template-columns:\s*minmax\(0,\s*1fr\)/);
  const rules = [...css.matchAll(/\.landing-v2 \.landing-section-heading-split\s*\{([^}]+)\}/g)];
  assert.equal(rules.some(rule => /display:\s*(flex|block)/.test(rule[1])), false);
});
