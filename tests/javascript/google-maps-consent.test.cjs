const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {join} = require('node:path');
const {test} = require('node:test');
const vm = require('node:vm');

const source = readFileSync(join(__dirname, '../../bin/Controls/SimpleGoogleMaps.js'), 'utf8');
const ref = 'shop/de/17';

function element(tag, name) {
    const attributes = new Map();
    if (name) {
        attributes.set('data-name', name);
    }

    return {
        tag,
        style: {},
        children: new Set(),
        setAttribute(name, value) { attributes.set(name, value); },
        getAttribute(name) { return attributes.get(name) ?? null; },
        addEventListener(name, fn) { this[name] = fn; },
        appendChild(child) {
            child.parent = this;
            this.children.add(child);
        },
        querySelector(selector) {
            for (const child of this.children) {
                if (selector === `[data-name="${child.getAttribute('data-name')}"]`) {
                    return child;
                }
                const match = child.querySelector(selector);
                if (match) {
                    return match;
                }
            }
            return null;
        },
        remove() { this.parent.children.delete(this); }
    };
}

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
        show() { this.visible = true; }
        hide() { this.visible = false; }
    }
    const document = {
        activeElement: null,
        createElement(tag, name) {
            const node = element(tag, name);
            node.focus = () => { document.activeElement = node; };
            return node;
        }
    };
    vm.runInNewContext(source, {
        window: {GDPR},
        Class: function (definition) { return definition; },
        define: (name, deps, factory) => { control = factory(qui, {}, Loader, {get: (group, key) => key}); },
        document,
        moofx: () => ({animate: (styles, options) => options.callback()})
    });

    return function mount(layout = 'glass') {
        const root = element('div');
        const wrapper = element('div', 'mapWrapper');
        const container = element('div', 'map');
        const consent = element('div', 'consent');
        const button = document.createElement('button', 'consentButton');
        const label = element('span', 'consentLabel');
        root.setAttribute('data-qui-cookie', ref);
        root.setAttribute('data-qui-url', 'https://example.test/map');
        root.appendChild(wrapper);
        wrapper.appendChild(container);

        if (layout !== 'fallback') {
            if (layout === 'switch') {
                button.setAttribute('role', 'switch');
                button.setAttribute('aria-checked', 'false');
            }
            button.appendChild(label);
            consent.appendChild(button);
            container.appendChild(consent);
        }

        const map = Object.create(control);
        map.getElm = () => root;
        for (const name of control.Binds) {
            map[name] = map[name].bind(map);
        }
        map.showMapWrapper = () => {};
        map.$onImport();
        return {
            button,
            label,
            document,
            loader: map.Loader,
            get iframe() { return map.Iframe; },
            click() {
                map.Button.focus();
                map.Button.click();
            },
            load: () => map.Iframe.load({currentTarget: map.Iframe}),
            revoke: () => {
                accepted.delete(category);
                listeners.forEach(fn => fn());
            },
            tags: () => [...container.children]
                .filter(child => child.style.display !== 'none')
                .flatMap(child => child === consent ? [...child.children] : [child])
                .map(child => child.tag)
        };
    };
}

test('one click activates linked maps once and the next visit uses the saved category', () => {
    const accepted = new Set(['statistics']);
    const mount = visit('preferences', accepted);
    const first = mount();
    const second = mount();
    assert.equal(first.label.textContent, 'brick.control.simplegooglemaps.frontend.allowPreferences');
    assert.deepEqual(first.tags(), ['button']);
    assert.deepEqual(second.tags(), ['button']);
    first.click();
    assert.deepEqual(first.tags(), ['iframe']);
    assert.deepEqual(second.tags(), ['iframe']);
    assert.equal(first.document.activeElement, first.iframe);
    second.load();
    first.load();
    assert.equal(first.document.activeElement, first.iframe);
    assert.deepEqual(visit('preferences', accepted)().tags(), ['iframe']);
    assert.deepEqual(visit('marketing', accepted)().tags(), ['button']);
    assert.deepEqual(visit('preferences', accepted, true)().tags(), ['button']);
});

test('a delayed map load leaves focus on the next control', () => {
    const map = visit(null)();
    map.click();
    const next = map.document.createElement('button');
    next.focus();
    map.load();
    assert.equal(map.document.activeElement, next);
});

test('the switch returns to its initial state when consent is revoked', () => {
    const map = visit('marketing')('switch');
    map.click();
    const previous = map.iframe;
    assert.equal(map.button.getAttribute('aria-checked'), 'true');
    map.revoke();
    assert.deepEqual(map.tags(), ['button']);
    assert.equal(map.button.getAttribute('aria-checked'), 'false');
    map.click();
    assert.deepEqual(map.tags(), ['iframe']);
    previous.load({currentTarget: previous});
    assert.equal(map.loader.visible, true);
    map.load();
    assert.equal(map.loader.visible, false);
});

test('overridden templates without consent markup get a working fallback button', () => {
    const map = visit(null)('fallback');
    assert.deepEqual(map.tags(), ['button']);
    map.click();
    assert.deepEqual(map.tags(), ['iframe']);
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
