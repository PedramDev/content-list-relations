(function ($) {
	'use strict';

	$(function () {
		$('.clr-delete-form').on('submit', function (event) {
			var message = $(this).data('confirm-message') || 'Are you sure?';

			if (!window.confirm(message)) {
				event.preventDefault();
			}
		});

		if ($.fn.select2) {
			$('.clr-select2').select2({
				width: '100%',
				placeholder:
					window.clrAdmin && window.clrAdmin.selectPlaceholder
						? window.clrAdmin.selectPlaceholder
						: 'Select items...',
				allowClear: true
			});
		}
	});
})(jQuery);