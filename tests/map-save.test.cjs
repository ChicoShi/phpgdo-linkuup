'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = name => fs.readFileSync(path.join(__dirname, '../js/lup-' + name + '.js'), 'utf8');
const flush = () => new Promise(resolve => setImmediate(resolve));
class Target {
  addEventListener(event, fn) { this[event] = fn; }
  addListener(event, fn) { this[event] = fn; }
  setEditable() {}
  setDraggable() {}
  setMap() {}
}

test('Visibility cost is available before maps and follows the field when maps fail', () => {
  const input = new Target(), cost = {}, map = {};
  input.value = '1,25';
  const document = {querySelector: () => input, getElementById: id => id.endsWith('cost') ? cost : map};
  const window = {LUP_VISIBILITY_BOOKING: {view: 1, creditsPerKm: 100}};
  vm.runInNewContext(source('visibility-booking'), {window, document, setTimeout: fn => fn()});
  assert.equal(map.hidden, true);
  assert.match(cost.textContent, /25 Credits$/);
  input.value = '1.50';
  input.input();
  assert.match(cost.textContent, /50 Credits$/);
  input.value = '';
  input.input();
  assert.equal(cost.textContent, '–');
});

async function editor() {
  const controls = {}, posts = [], navigated = [], timers = new Map();
  const document = {
    getElementById: id => controls[id] ||= new Target(), querySelector: () => null
  };
  const path = new Target();
  const google = {maps: {
    MapTypeId: {}, Marker: Target, LatLngBounds: class { extend() {} },
    Map: class extends Target { fitBounds() {} },
    Circle: class extends Target {getRadius() {return 1000;}},
    Polygon: class extends Target {
      constructor(options) {
        super();
        const points = options.paths.map(p => ({lat: () => p.lat, lng: () => p.lng}));
        path.getArray = () => points;
        path.forEach = fn => points.forEach(fn);
      }
      getPath() { return path; }
    }
  }};
  const window = {addEventListener(key, fn) { this[key] = fn; }, google, LUP_LOCATION_MAP: {selectedRoom: 5, roomUrl: '/read?', saveUrl: '/save'},
    location: {href: 'https://example.test/edit?room=5', assign: url => navigated.push(url)}};
  const fetch = (url, opts) => {
    if (url !== '/save') return Promise.resolve({ok: true, json: () => ({data: {id: 5, lat: 52, lng: 10}})});
    return new Promise((resolve, reject) => {
      opts.signal.addEventListener('abort', () => reject({name: 'AbortError'}));
      posts.push({body: JSON.parse(opts.body), reply: data => resolve({ok: true, json: () => data})});
    });
  };
  vm.runInNewContext(source('location-map'), {window, google, document, fetch, URL, AbortController,
    setTimeout(fn) {timers.set(fn, fn); return fn;}, clearTimeout(fn) {timers.delete(fn);}});
  await flush();
  return {window, change: () => path.set_at(), select: id => controls.room_search['gdo-completion']({detail: {id}}),
    run() {for (const fn of [...timers.keys()]) { timers.delete(fn); fn(); }},
    posts, navigated, save: controls['lup-location-map-save']};
}

test('Do not leave until all edits of the previous location are confirmed', async () => {
  const x = await editor();
  x.change();
  x.select(6);
  assert.equal(x.posts[0].body.room, '5');
  x.change();
  x.select(7);
  assert.equal(x.posts.length, 1);
  assert.equal(x.navigated.length, 0);
  x.posts[0].reply({data: {ok: true, room_id: 5}});
  await flush();
  x.run();
  assert.equal(x.posts.length, 2);
  assert.equal(x.navigated.length, 0);
  x.posts[1].reply({ok: true, room_id: 5});
  await flush();
  assert.deepEqual(x.navigated, ['https://example.test/edit?room=7']);
});

test('Failed, malformed or wrong-location receipts retain unsaved edits and allow retry', async () => {
  for (const receipt of [{ok: false, room_id: 5}, {}, {ok: true, room_id: 6}]) {
    const x = await editor();
    x.change();
    x.select(6);
    x.posts[0].reply(receipt);
    await flush();
    x.run();
    assert.equal(x.save.disabled, false);
    assert.equal(x.posts.length, 1);
    assert.deepEqual(x.navigated, []);
    x.save.click();
    x.posts[1].reply({data: {ok: true, room_id: 5}});
    await flush();
    assert.equal(x.save.disabled, true);
    assert.deepEqual(x.navigated, []);
  }
});

test('Unconfirmed edits warn on reload, and timeouts never switch to a different room', async () => {
  const x = await editor();
  let warnings = 0;
  const event = {preventDefault() { warnings++; }};
  x.window.beforeunload(event);
  assert.equal(warnings, 0);
  x.change();
  x.select(6);
  x.window.beforeunload(event);
  assert.equal(warnings, 1);
  x.run();
  await flush();
  assert.equal(x.save.disabled, false);
  assert.deepEqual(x.navigated, []);
  x.save.click();
  x.save.click();
  assert.equal(x.posts.length, 2);
  x.posts[1].reply({ok: true, room_id: 5});
  await flush();
  x.window.beforeunload(event);
  assert.equal(warnings, 1);
});
