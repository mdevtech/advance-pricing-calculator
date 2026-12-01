/*
 * Plain jQuery replacement for the two Bootstrap JS widgets this plugin
 * actually used: the admin sub-tab switcher and the top-placement tooltip.
 * Replaces Scripts/bootstrap.min.js.
 */
(function ($) {
	'use strict';

	// admin sub-tabs: [data-pc-toggle="tab"] inside .pc-nav-tabs
	$(document).on('click', '[data-pc-toggle="tab"]', function (e) {
		e.preventDefault();

		var $link = $(this);
		var target = $link.attr('href');

		if (!target || target.charAt(0) !== '#') {
			return;
		}

		var $pane = $(target);

		if (!$pane.length) {
			return;
		}

		$link.closest('.pc-nav-tabs').find('> li').removeClass('pc-active');
		$link.closest('li').addClass('pc-active');

		$pane.siblings('.pc-tab-pane').removeClass('pc-active');
		$pane.addClass('pc-active');
	});

	// tooltip: [data-pc-toggle="tooltip"], top placement only
	window.pcInitTooltips = function ($scope) {
		var $context = $scope || $(document);

		$context.find('[data-pc-toggle="tooltip"]').each(function () {
			var $el = $(this);

			if ($el.data('pcTooltipBound')) {
				return;
			}
			$el.data('pcTooltipBound', true);

			var title = $el.attr('title');

			if (!title) {
				return;
			}

			$el.attr('data-pc-original-title', title).removeAttr('title');

			var $tip = null;

			function showTip() {
				$tip = $(
					'<div class="pc-tooltip pc-tooltip-top" role="tooltip">' +
						'<div class="pc-tooltip-arrow"></div>' +
						'<div class="pc-tooltip-inner"></div>' +
					'</div>'
				).appendTo(document.body);

				$tip.find('.pc-tooltip-inner').text($el.attr('data-pc-original-title'));

				var offset = $el.offset();
				var elWidth = $el.outerWidth();

				$tip.css({ top: 0, left: 0, display: 'block' });

				var tipWidth = $tip.outerWidth();
				var tipHeight = $tip.outerHeight();

				$tip.css({
					top: offset.top - tipHeight,
					left: offset.left + elWidth / 2 - tipWidth / 2
				});

				window.setTimeout(function () {
					if ($tip) {
						$tip.addClass('pc-in');
					}
				}, 0);
			}

			function hideTip() {
				if ($tip) {
					$tip.remove();
					$tip = null;
				}
			}

			$el.on('mouseenter focus', showTip);
			$el.on('mouseleave blur', hideTip);
		});
	};

	$(function () {
		window.pcInitTooltips();
	});
})(jQuery);
