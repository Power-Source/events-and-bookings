define([
	'scripts/upfront/element-settings/settings',
	'scripts/upfront/element-settings/root-settings-panel',
	'scripts/upfront/preset-settings/util',
	'text!' + Upfront.data.events_upfront.style_template
], function (ElementSettings, RootSettingsPanel, PresetUtil, styleTpl) {
	var data = Upfront.data.events_upfront,
		l10n = Upfront.Settings.l10n.events_upfront;

	function notice(message, error) {
		return '<p role="' + (error ? 'alert' : 'status') + '">' + _.escape(message) + '</p>';
	}

	var viewMethods = {
		initialize: function () {
			this.constructor.__super__.initialize.apply(this, arguments);
			this.requestVersion = 0;
			this.listenTo(this.model, 'events:preview', this.preview);
			this.listenTo(this.model, 'events:preview:clear', this.clearPreview);
		},
		skip_dummy_render: function () { return true; },
		get_content_markup: function () {
			var me = this, values = {}, key,
				className = 'upfront-events-content upfront-events-' + _.escape(this.model.get_property_value_by_name('events_type')) + '-content';
			_.each(['events_type', 'events_category', 'events_limit', 'events_weeks', 'events_navigation'], function (name) {
				values[name] = me.previewValues && _.has(me.previewValues, name) ? me.previewValues[name] : me.model.get_property_value_by_name(name);
			});
			key = JSON.stringify(values);
			if (data.error) return '<div class="' + className + '">' + notice(data.error, true) + '</div>';
			if (this.previewKey !== key) {
				this.previewKey = key;
				this.previewMarkup = notice(l10n.loading, false);
				var version = ++this.requestVersion;
				function update(markup) {
					if (me.removed || version !== me.requestVersion) return;
					me.previewMarkup = markup;
					me.render();
				}
				Upfront.Util.post({action: 'eab_upfront_preview', nonce: data.nonce, options: key})
					.done(function (response) {
						update(response && response.success && response.data && typeof response.data.html === 'string' ?
							response.data.html : notice(l10n.error, true));
					})
					.fail(function (xhr) {
						var response = xhr && xhr.responseJSON, message = response && response.data && response.data.message;
						update(notice(typeof message === 'string' ? message : l10n.error, true));
					});
			}
			return '<div class="' + className + ' upfront-events-preview" aria-live="polite">' + this.previewMarkup + '</div>';
		},
		preview: function (name, value) {
			this.previewValues = this.previewValues || {};
			this.previewValues[name] = value;
			this.render();
		},
		clearPreview: function () {
			delete this.previewValues;
			delete this.previewKey;
			this.render();
		},
		remove: function () {
			this.removed = true;
			this.requestVersion++;
			return Upfront.Views.ObjectView.prototype.remove.apply(this, arguments);
		}
	};

	var Panel = RootSettingsPanel.extend({
		initialize: function (options) {
			var model = this.model, kind = model.get_property_value_by_name('events_type'),
				label = data.types[kind].label, saved = String(model.get_property_value_by_name('events_category')),
				values = [{label: l10n.all, value: '0'}],
				preview = function (name) {
					return function (value) { model.trigger('events:preview', name, value); };
				};
			_.each(data.categories, function (category) { values.push({label: _.escape(category.name), value: category.id}); });
			if (saved !== '0' && !_.find(data.categories, function (category) { return category.id === saved; })) {
				values.push({label: l10n.unavailable, value: _.escape(saved)});
			}
			this.options = _.extend({}, options, {title: label});
			var fields = [new Upfront.Views.Editor.Field.Select({
				model: model, property: 'events_category', label: l10n.category, values: values,
				change: preview('events_category')
			})];
			if (kind === 'list') {
				fields.push(new Upfront.Views.Editor.Field.Select({
					model: model, property: 'events_limit', label: l10n.limit,
					values: _.map(['3', '5', '10', '20'], function (value) { return {label: value, value: value}; }),
					change: preview('events_limit')
				}));
				fields.push(new Upfront.Views.Editor.Field.Select({
					model: model, property: 'events_weeks', label: l10n.weeks,
					values: _.map(['4', '12', '26', '52'], function (value) { return {label: value + ' ' + l10n.week_label, value: value}; }),
					change: preview('events_weeks')
				}));
			} else {
				fields.push(new Upfront.Views.Editor.Field.Checkboxes({
					model: model, property: 'events_navigation', values: [{label: l10n.navigation, value: '1'}],
					change: preview('events_navigation')
				}));
			}
			this.settings = _([new Upfront.Views.Editor.Settings.Item({model: model, title: label, fields: fields})]);
		},
		get_title: function () { return data.types[this.model.get_property_value_by_name('events_type')].label; },
		get_label: function () { return this.get_title(); },
		cleanUp: function () {
			this.model.trigger('events:preview:clear');
			RootSettingsPanel.prototype.cleanUp.apply(this, arguments);
		}
	});

	_.each(data.types, function (config, kind) {
		var Model = Upfront.Models.ObjectModel.extend({
			init: function () {
				var properties = {};
				_.each(config.defaults, function (value, name) { properties[name] = _.isArray(value) ? value.slice() : value; });
				properties.element_id = Upfront.Util.get_unique_id(properties.id_slug + '-object');
				this.init_properties(properties);
			}
		});
		var View = Upfront.Views.ObjectView.extend(viewMethods);
		var Element = Upfront.Views.Editor.Sidebar.Element.extend({
			priority: kind === 'list' ? 40 : 41,
			draggable: true,
			render: function () {
				this.$el.addClass('upfront-icon-element upfront-events-element upfront-events-element-' + kind);
				this.$el.text(config.label);
			},
			add_element: function () {
				this.add_module(new Upfront.Models.Module({
					name: '',
					properties: [
						{name: 'element_id', value: Upfront.Util.get_unique_id('module')},
						{name: 'class', value: 'c12 upfront-events-module'},
						{name: 'has_settings', value: 0},
						{name: 'row', value: Upfront.Util.height_to_row(kind === 'calendar' ? 420 : 230)}
					],
					objects: [new Model()]
				}));
			}
		});
		var selectorRoot = '.upfront-events-' + kind + '-content',
			presetType = 'events_' + kind,
			selectors = {};
		selectors[selectorRoot] = {label: l10n.container};
		_.each(kind === 'calendar' ? {
			'.eab-monthly_calendar': l10n.table,
			'.eab-calendar-title': l10n.month_header,
			'.eab-calendar-title h4': l10n.month_title,
			'.eab-monthly_calendar thead th': l10n.weekdays,
			'.eab-monthly_calendar tbody td': l10n.day_cells,
			'.eab-monthly_calendar td.today': l10n.today,
			'.eab-monthly_calendar td.eab-has_events': l10n.event_days,
			'.eab-date-ordinal': l10n.day_number,
			'.eab-date-full': l10n.full_date,
			'a.psourceevents-calendar-event': l10n.calendar_event,
			'a.psourceevents-calendar-event:hover': l10n.calendar_hover,
			'.psourceevents-calendar-event-info': l10n.tooltip,
			'.psourceevents-calendar-event-info time': l10n.tooltip_time,
			'.eab-navigation-prev': l10n.previous,
			'.eab-navigation-next': l10n.next
		} : {
			'.eab-events-archive': l10n.list,
			'.eab-event': l10n.card,
			'.eab-event:hover': l10n.card_hover,
			'.eab-event > h4': l10n.title,
			'.eab-event-body': l10n.body,
			'.psourceevents-date': l10n.dates,
			'.psourceevents-date_format-start': l10n.start,
			'.psourceevents-date_format-end': l10n.end,
			'.eab-date_format-date': l10n.date,
			'.eab-date_format-time': l10n.time,
			'.psourceevents-location': l10n.venue,
			'.psourceevents-price': l10n.price,
			'a.psourceevents-viewevent': l10n.event_link,
			'.psourceevents-buttons [class*="-submit"]': l10n.booking_buttons,
			'.psourceevents-buttons [class*="-submit"]:hover': l10n.booking_hover
		}, function (label, selector) {
			selectors[selectorRoot + ' ' + selector] = {label: label};
		});
		var colors = [
			{name: 'bgcolor', label: l10n.background},
			{name: 'title_color', label: l10n.title}
		];
		if (kind === 'calendar') {
			colors = colors.concat([
				{name: 'weekdays_bg', label: l10n.weekdays + ': ' + l10n.background},
				{name: 'weekdays_color', label: l10n.weekdays + ': ' + l10n.text_color},
				{name: 'today_bg', label: l10n.today},
				{name: 'event_bg', label: l10n.calendar_event + ': ' + l10n.background},
				{name: 'event_hover_bg', label: l10n.calendar_hover + ': ' + l10n.background},
				{name: 'event_color', label: l10n.calendar_event + ': ' + l10n.text_color},
				{name: 'tooltip_bg', label: l10n.tooltip + ': ' + l10n.background},
				{name: 'tooltip_color', label: l10n.tooltip + ': ' + l10n.text_color}
			]);
		} else {
			colors.push({name: 'date_color', label: l10n.dates});
		}
		PresetUtil.generatePresetsToPage(presetType, styleTpl);
		Upfront.Application.LayoutEditor.add_object('Events' + kind, {
			Model: Model, View: View, PluginElement: Element,
			Settings: ElementSettings.extend({
				panels: {
					Settings: Panel,
					Appearance: {
						mainDataCollection: presetType + 'Presets',
						styleElementPrefix: presetType + '-preset',
						ajaxActionSlug: presetType,
						panelTitle: l10n.appearance,
						presetDefaults: Upfront.mainData.presetDefaults[presetType],
						styleTpl: styleTpl,
						stateModules: {Global: [
							{moduleType: 'Colors', options: {title: l10n.colors, single: true, abccolors: colors}},
							{moduleType: 'Typography', options: {
								state: 'static', title: l10n.typography,
								fields: {typeface: 'fontface', fontstyle: 'fontstyle', weight: 'fontstyle_weight',
									style: 'fontstyle_style', size: 'fontsize', line_height: 'lineheight', color: 'color'}
							}},
							{moduleType: 'Border', options: {
								state: 'static', fields: {use: 'useborder', width: 'borderwidth', type: 'bordertype', color: 'bordercolor'}
							}},
							{moduleType: 'Radius', options: {
								state: 'static', max_value: 100,
								fields: {use: 'useradius', lock: 'borderradiuslock', radius: 'radius', radius_number: 'radius_number',
									radius1: 'borderradius1', radius2: 'borderradius2', radius3: 'borderradius3', radius4: 'borderradius4'}
							}}
						]}
					}
				},
				title: config.label
			}),
			cssSelectors: selectors,
			cssSelectorsId: config.defaults.type,
			cssEditorType: {
				label: config.label, id: config.defaults.id_slug,
				preset_scope: ' .upfront-events-' + kind + '-content', preset_container: true
			}
		});
		Upfront.Models[config.defaults.type] = Model;
		Upfront.Views[config.defaults.view_class] = View;
	});
});
