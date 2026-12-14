const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {join} = require('node:path');
const {test} = require('node:test');
const vm = require('node:vm');

const source = readFileSync(join(__dirname, '../../bin/Controls/SimpleGoogleMaps.js'), 'utf8');
const ref = 'shop/de/17';

function visit(category, accepted = new Set(), outdated = false) {
    const listeners = new Set();
    const qui = {
        addEvent(name, fn) {
            if (name === 'cookieCategoriesAccepted') {
                listeners.add(fn);
            }
        }
    };
    const GDPR = {
        manualCookieCategories: category ? {[ref]: category} : {},
        settings: {showBannerOnCookieChange: true},
        isCookieCategoryAccepted: key => accepted.has(key),
        areAcceptedCookiesOutdated: () => outdated,
        acceptCookieCategory(key) {
            accepted.add(key);
            listeners.forEach(fn => fn());
        }
    };
    let control;
    class Loader {
        inject() {}
        show() {}
        hide() {}
    }
    vm.runInNewContext(source, {
        window: {GDPR},
        Class: function (definition) { return definition; },
        define: (name, deps, factory) => { control = factory(qui, {}, Loader, {get: (group, key) => key}); },
        document: {createElement: tag => ({
            tag, style: {},
            addEventListener(name, fn) { this[name] = fn; },
            remove() { this.parent.children.delete(this); }
        })}
    });

    return function mount() {
        const container = {
            style: {},
            children: new Set(),
            querySelector() { return this; },
            getAttribute: name => name === 'data-qui-cookie' ? ref : 'https://example.test/map',
            appendChild(child) {
                child.parent = this;
                this.children.add(child);
            }
        };
        const map = Object.create(control);
        map.getElm = () => container;
        map.syncConsent = map.syncConsent.bind(map);
        map.showMapWrapper = () => {};
        map.$onImport();
        return {
            click: () => map.Button.click(),
            tags: () => [...container.children].map(element => element.tag)
        };
    };
}

test('one click activates linked maps once and the next visit uses the saved category', () => {
    const accepted = new Set(['statistics']);
    const mount = visit('preferences', accepted);
    const first = mount();
    const second = mount();
    assert.deepEqual(first.tags(), ['button']);
    assert.deepEqual(second.tags(), ['button']);
    first.click();
    assert.deepEqual(first.tags(), ['iframe']);
    assert.deepEqual(second.tags(), ['iframe']);
    assert.deepEqual(visit('preferences', accepted)().tags(), ['iframe']);
    assert.deepEqual(visit('marketing', accepted)().tags(), ['button']);
    assert.deepEqual(visit('preferences', accepted, true)().tags(), ['button']);
});

test('essential maps load immediately and deleted references allow only a local click', () => {
    const accepted = new Set();
    assert.deepEqual(visit('essential')().tags(), ['iframe']);
    const map = visit(null, accepted)();
    assert.deepEqual(map.tags(), ['button']);
    map.click();
    assert.deepEqual(map.tags(), ['iframe']);
    assert.equal(accepted.size, 0);
    assert.deepEqual(visit(null, accepted)().tags(), ['button']);
});
