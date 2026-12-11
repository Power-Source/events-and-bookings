// Uses Upfront's existing underscore dependency through NODE_PATH.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const {execFileSync} = require('node:child_process');
const {test} = require('node:test');
const _ = require('underscore');
const {JSDOM} = require('jsdom');

function load() {
	function Base(options = {}) {
		this.options = options;
		this.model = options.model;
		this.values = {};
		this.listeners = {};
		if (this.initialize) this.initialize(options);
	}
	Base.prototype.initialize = function () { if (this.init) this.init(); };
	Base.prototype.cleanUp = function () {};
	Base.prototype.remove = function () {};
	Base.prototype.render = function () { this.markup = this.get_content_markup(); };
	Base.prototype.init_properties = function (values) { this.values = {...values, ...this.values}; };
	Base.prototype.get_property_value_by_name = function (key) { return this.values[key]; };
	Base.prototype.on = function (name, callback) { this.listeners[name] = callback; };
	Base.prototype.trigger = function (name, ...args) { if (this.listeners[name]) this.listeners[name](...args); };
	Base.prototype.listenTo = function (model, name, callback) { model.on(name, callback.bind(this)); };
	Base.extend = function (definition) {
		const Parent = this;
		function Child(...args) { Parent.apply(this, args); }
		Child.prototype = Object.assign(Object.create(Parent.prototype), definition, {constructor: Child});
		Child.extend = Parent.extend;
		Child.__super__ = Parent.prototype;
		return Child;
	};
	const definitions = {}, requests = [], types = {};
	for (const kind of ['list', 'calendar']) {
		types[kind] = {label: kind, defaults: {
			type: 'Events' + (kind === 'list' ? 'List' : 'Calendar') + 'Model',
			view_class: 'Events' + (kind === 'list' ? 'List' : 'Calendar') + 'View',
			id_slug: 'events-' + kind, class: 'c24 upfront-events-object',
			events_type: kind, events_category: '0', events_limit: '5', events_weeks: '12', events_navigation: ['1']
		}};
	}
	const data = {types, categories: [{id: '7', name: '<Workshops>'}], nonce: 'test', error: ''};
	const Upfront = {
		data: {events_upfront: data},
		mainData: {presetDefaults: {events_list: {}, events_calendar: {}}},
		Settings: {l10n: {events_upfront: {all: 'All', unavailable: 'Unavailable', loading: 'Loading', error: 'Request failed'}}},
		Models: {ObjectModel: Base, Module: function (value) { this.data = value; }},
		Views: {ObjectView: Base, Editor: {
			Sidebar: {Element: Base}, Settings: {Item: function (value) { this.fields = value.fields; }},
			Field: {Select: Base, Checkboxes: Base, Button: Base}
		}},
		Util: {
			get_unique_id: value => value + '-1', height_to_row: value => value,
			post: payload => {
				const request = {
					payload,
					done(callback) { this.success = callback; return this; },
					fail(callback) { this.failure = callback; return this; },
					resolve(html) { this.success({success: true, data: {html}}); },
					reject(message) { this.failure(message ? {responseJSON: {data: {message}}} : {}); }
				};
				requests.push(request);
				return request;
			}
		},
		Application: {
			user_can: () => true,
			LayoutEditor: {add_object: (name, value) => { definitions[name] = value; }}
		}
	};
	vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../lib/integrations/upfront/element.js'), 'utf8'), {
		_, Upfront, define: (deps, factory) => factory(Base, Base, {generatePresetsToPage() {}}, '')
	});
	return {definitions, requests, data, application: Upfront.Application};
}

test('both elements create normal modules and isolate mutable navigation defaults', () => {
	const {definitions} = load();
	for (const definition of Object.values(definitions)) {
		const element = new definition.PluginElement({});
		element.add_module = module => { element.module = module; };
		element.add_element();
		const first = element.module.data.objects[0], second = new definition.Model();
		assert.match(first.values.class, /^c24 /);
		assert.ok(element.module.data.properties.some(p => p.name === 'class' && /^c12 /.test(p.value)));
		first.values.events_navigation.push('test');
		assert.equal(second.values.events_navigation.length, 1);
	}
});

test('settings preview exact query options, reject stale replies and restore canceled values', () => {
	const {definitions, requests} = load(), definition = definitions.Eventslist;
	const model = new definition.Model(), view = new definition.View({model});
	view.render();
	requests[0].resolve('<p>Original events</p>');
	const Panel = definition.Settings.prototype.panels.Settings, panel = new Panel({model});
	const fields = panel.settings.value()[0].fields;
	assert.equal(fields[0].options.values[1].label, '&lt;Workshops&gt;');
	fields[0].options.change('7');
	fields[1].options.change('3');
	fields[2].options.change('26');
	assert.equal(JSON.parse(requests.at(-1).payload.options).events_weeks, '26');
	assert.equal(JSON.parse(requests.at(-1).payload.options).events_limit, '3');
	assert.equal(JSON.parse(requests.at(-1).payload.options).events_category, '7');
	requests.at(-1).resolve('<p>Filtered events</p>');
	requests[1].resolve('<p>Stale events</p>');
	assert.ok(view.markup.includes('Filtered events'));
	assert.equal(model.values.events_category, '0');
	panel.cleanUp();
	const restored = requests.at(-1);
	assert.equal(JSON.parse(restored.payload.options).events_category, '0');
	requests[2].resolve('<p>Another stale reply</p>');
	restored.resolve('<p>Restored events</p>');
	assert.ok(view.markup.includes('Restored events'));
	model.values.events_category = '7';
	panel.cleanUp();
	assert.equal(JSON.parse(requests.at(-1).payload.options).events_category, '7');
});

test('missing categories remain selectable and request failures replace loading with escaped errors', () => {
	const {definitions, requests} = load(), definition = definitions.Eventslist;
	const model = new definition.Model();
	model.values.events_category = '99';
	const view = new definition.View({model}), Panel = definition.Settings.prototype.panels.Settings;
	const options = new Panel({model}).settings.value()[0].fields[0].options.values;
	assert.ok(options.some(value => value.value === '99' && value.label === 'Unavailable'));
	view.render();
	requests[0].reject('<Unavailable>');
	assert.ok(view.markup.includes('role="alert"'));
	assert.ok(view.markup.includes('&lt;Unavailable&gt;'));
	assert.ok(!view.markup.includes('Loading'));
	assert.equal(model.values.events_category, '99');
	view.clearPreview();
	requests.at(-1).reject();
	assert.ok(view.markup.includes('Request failed'));
	view.clearPreview();
	const pending = requests.at(-1), before = view.markup;
	view.remove();
	pending.resolve('<p>Removed view</p>');
	assert.equal(view.markup, before);
});

test('calendar navigation previews without changing its saved value; malformed responses surface errors', () => {
	const {definitions, requests, data} = load(), definition = definitions.Eventscalendar;
	const model = new definition.Model(), view = new definition.View({model});
	const Panel = definition.Settings.prototype.panels.Settings, panel = new Panel({model});
	panel.settings.value()[0].fields[1].options.change([]);
	assert.equal(JSON.parse(requests[0].payload.options).events_navigation.length, 0);
	assert.equal(model.values.events_navigation.length, 1);
	requests[0].success({success: true, data: {}});
	assert.ok(view.markup.includes('Request failed'));
	data.error = 'Categories unavailable';
	view.render();
	assert.ok(view.markup.includes('Categories unavailable'));
	assert.equal(requests.length, 1);
});

test('changing presets retains the rendered events and type-specific styling scope without refetching', () => {
	const {definitions, requests} = load();
	for (const definition of Object.values(definitions)) {
		const model = new definition.Model(), view = new definition.View({model});
		view.render();
		requests.at(-1).resolve('<p>Loaded events</p>');
		const count = requests.length;
		model.values.preset = 'dark';
		view.render();
		assert.equal(requests.length, count);
		assert.ok(view.markup.includes('Loaded events'));
		assert.ok(view.markup.includes('upfront-events-' + model.values.events_type + '-content'));
	}
});

test('bundled sidebar colors reach list and calendar content in PHP and JS output', () => {
	const directory = path.join(__dirname, '../lib/integrations/upfront');
	const presets = JSON.parse(execFileSync('php', ['-r', `
		define('ABSPATH', __DIR__);
		function __($value, $domain = '') { return $value; }
		abstract class Upfront_Plugin_Presets_Server {}
		require $argv[1];
		$result = array();
		foreach (array('Eab_Upfront_List_Presets_Server', 'Eab_Upfront_Calendar_Presets_Server') as $class) {
			$server = new $class();
			$method = new ReflectionMethod($server, 'get_bundled_presets');
			$method->setAccessible(true);
			foreach ($method->invoke($server) as $preset) {
				$properties = array_merge($class::get_preset_defaults(), $preset);
				ob_start(); include $argv[2]; $css = ob_get_clean();
				$result[] = array('properties' => $properties, 'css' => $css);
			}
		}
		echo json_encode($result);
	`, path.join(directory, 'class-eab-upfront-presets-server.php'), path.join(directory, 'preset-style.html')], {encoding: 'utf8'}));
	const template = _.template(fs.readFileSync(path.join(directory, 'preset-style.html'), 'utf8'), {
		interpolate: /<\?php echo (.+?) \?>/g, evaluate: /<\?php (.+?) \?>/g
	});
	for (const {properties, css} of presets) {
		const kind = properties.events_kind;
		const content = kind === 'list' ?
			'<article class="eab-event"><h4><a>Title</a></h4><div class="eab-event-body"><p>Description</p></div><div class="psourceevents-date"><span>Date</span><a>Time</a></div></article>' :
			`<div class="eab-calendar-title"><h4>Month</h4><a>Next</a></div><table class="eab-monthly_calendar">
				<thead><tr><th>Weekday</th></tr></thead><tbody><tr><td><p>Day</p></td><td class="today">
				<a class="psourceevents-calendar-event">Event<div class="psourceevents-calendar-event-info"><h4>Title</h4><p>Details</p></div></a>
				</td></tr></tbody></table>`;
		for (const rendered of [css, template({$properties: properties, empty: value => !value})]) {
			const dom = new JSDOM(`<style>#page p, #page h4, #page a { color: purple; } ${rendered}</style><div id="page">
				<div class="${properties.id}"><div class="upfront-editable_entity"><div class="upfront-events-${kind}-content">${content}</div></div></div>
				<div class="${properties.id} upfront-output-events-${kind}"><div class="upfront-events-${kind}-content">${content}</div></div></div>`);
			try {
				const document = dom.window.document;
				const checks = [
					[`.upfront-events-${kind}-content, .eab-event, tbody td:not(.today)`, 'backgroundColor', 'bgcolor'],
					['.eab-event-body p, tbody td > p', 'color', 'color'],
					['.eab-event > h4 a, .eab-calendar-title h4, .eab-calendar-title a', 'color', 'title_color'],
					['.psourceevents-date span, .psourceevents-date a', 'color', 'date_color'],
					['thead th', 'backgroundColor', 'weekdays_bg'],
					['thead th', 'color', 'weekdays_color'],
					['td.today', 'backgroundColor', 'today_bg'],
					['a.psourceevents-calendar-event', 'backgroundColor', 'event_bg'],
					['a.psourceevents-calendar-event', 'color', 'event_color'],
					['.psourceevents-calendar-event-info', 'backgroundColor', 'tooltip_bg'],
					['.psourceevents-calendar-event-info p, .psourceevents-calendar-event-info h4', 'color', 'tooltip_color']
				];
				for (const [selector, attribute, property] of checks) {
					const expected = document.createElement('span');
					expected.style.color = properties[property];
					assert.ok(expected.style.color, `${properties.id}: ${property} must be a defined color`);
					for (const node of document.querySelectorAll(selector)) {
						assert.equal(dom.window.getComputedStyle(node)[attribute], expected.style.color, `${kind}/${properties.id}: ${property} on ${node.outerHTML}`);
					}
				}
			} finally { dom.window.close(); }
		}
	}
});
