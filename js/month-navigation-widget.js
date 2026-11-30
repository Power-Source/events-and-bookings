(function () {
	'use strict';

	document.addEventListener('submit', function (event) {
		var form = event.target;
		var year;
		var month;
		var archiveUrl;

		if (!form.matches('form.eab-month-navigation')) {
			return;
		}

		year = form.querySelector('[name="year"]').value;
		month = form.querySelector('[name="month"]').value;
		archiveUrl = form.getAttribute('data-archive-url');

		if (!/^\d{4}$/.test(year) || !/^(?:[1-9]|1[0-2])$/.test(month) || !archiveUrl) {
			return;
		}

		event.preventDefault();
		window.location.assign(archiveUrl.replace(/\/?$/, '/') + year + '/' + month + '/');
	});
}());
