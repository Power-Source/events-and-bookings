(function () {
	'use strict';

	function updateDependentFields(widget) {
		if (!widget) {
			return;
		}

		widget.querySelectorAll('[data-eab-depends-on]').forEach(function (field) {
			var dependency = field.getAttribute('data-eab-depends-on');
			var control = widget.querySelector('input[type="checkbox"][name$="[' + dependency + ']"]');
			field.hidden = !control || !control.checked;
		});
	}

	document.addEventListener('change', function (event) {
		if (!event.target.matches('input[type="checkbox"]')) {
			return;
		}

		updateDependentFields(event.target.closest('.widget-content'));
	});
}());
