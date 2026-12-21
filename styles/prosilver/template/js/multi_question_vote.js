/**
 * Advanced Polls multi-page ballot navigation and AJAX submission.
 *
 * @copyright (c) 2026 Leinad4Mind
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 */
/* global jQuery */
(function ($) {
	'use strict';

	var $container = $('#ap-multi-poll');
	var $native = $('form.topic_poll').first();
	if (!$container.length || !$native.length) {
		return;
	}

	// Keep the complete ballot ahead of any content inserted after the native poll.
	$container.insertAfter($native);

	var type = parseInt($container.data('type'), 10) || 0;
	var maxOptions = parseInt($container.data('max-options'), 10) || 1;
	var totalValue = parseInt($container.data('total-value'), 10) || 1;
	var rankPoints = String($container.data('rank-points') || '').split(',').filter(Boolean).map(Number);
	var $pages = $native.add($container.find('.ap-extra-page'));
	var pageIndex = 0;
	var submitting = false;
	var canVote = $container.find('.ap-poll-submit').length > 0;

	$native.removeAttr('data-ajax').off('submit').attr('data-question-id', 'primary').attr('data-required', $container.data('primary-required'));
	$native.find('.poll_vote').hide();

	function pageMaxOptions($page) {
		return parseInt($page.attr('data-max-options'), 10) || maxOptions;
	}

	function extraRankOrder($page) {
		var order = [];
		$page.find('.ap-multi-rank:checked').each(function () {
			order.push({
				id: parseInt($(this).data('option-id'), 10),
				value: parseInt($(this).attr('data-current-value'), 10) || 0
			});
		});
		order.sort(function (a, b) {
			return rankPoints.indexOf(a.value) - rankPoints.indexOf(b.value);
		});
		return order.map(function (item) { return item.id; });
	}

	$container.find('.ap-extra-page').each(function () {
		var $page = $(this);
		$page.data('rank-order', extraRankOrder($page));
	});

	$container.on('change', '.ap-multi-rank', function () {
		var $choice = $(this);
		var $page = $choice.closest('.ap-extra-page');
		var order = $page.data('rank-order') || [];
		var optionId = parseInt($choice.data('option-id'), 10);
		order = order.filter(function (id) { return id !== optionId; });
		if ($choice.prop('checked')) {
			if (order.length >= pageMaxOptions($page)) {
				$choice.prop('checked', false);
				showMessage($page.attr('data-ranking-error') || $container.data('ranking-error'), true);
			} else {
				order.push(optionId);
			}
		}
		$page.data('rank-order', order);
		$page.find('.ap-multi-rank').each(function () {
			var rank = order.indexOf(parseInt($(this).data('option-id'), 10));
			$(this).closest('.ap-ranking-choice').find('.ap-rank-badge').text(rank < 0 ? '' : rank + 1);
		});
	});

	function pageAnswer($page) {
		var answer = {};
		if ($page.is($native)) {
			if (type === 1) {
				$page.find('select[name^="vote_id["]').each(function () {
					var value = parseInt($(this).val(), 10) || 0;
					var match = this.name.match(/\[(\d+)\]/);
					if (value && match) { answer[match[1]] = value; }
				});
			} else if (type === 2) {
				$page.find('input.ap-rank-value').each(function () {
					var match = this.name.match(/\[(\d+)\]/);
					if (match) { answer[match[1]] = parseInt(this.value, 10) || 0; }
				});
			} else {
				$page.find('input[name="vote_id[]"]:checked').each(function () {
					var id = parseInt(this.value, 10);
					if (id > 0) { answer[id] = 1; }
				});
			}
		} else if (type === 1) {
			$page.find('.ap-multi-score').each(function () {
				var value = parseInt($(this).val(), 10) || 0;
				if (value) { answer[parseInt($(this).data('option-id'), 10)] = value; }
			});
		} else if (type === 2) {
			var order = $page.data('rank-order') || [];
			$.each(order, function (index, id) { answer[id] = rankPoints[index]; });
		} else {
			$page.find('.ap-multi-choice:checked').each(function () {
				answer[parseInt($(this).data('option-id'), 10)] = 1;
			});
		}
		return answer;
	}

	function validatePage($page) {
		if (!canVote) { return true; }
		var answer = pageAnswer($page);
		var values = Object.keys(answer).map(function (id) { return answer[id]; });
		var required = String($page.attr('data-required')) === '1';
		if (!values.length) {
			if (required) {
				showMessage($container.data('required-error'), true);
				return false;
			}
			return true;
		}
		if (type === 2 && values.length !== pageMaxOptions($page)) {
			showMessage($page.attr('data-ranking-error') || $container.data('ranking-error'), true);
			return false;
		}
		if (type === 1 && values.reduce(function (sum, value) { return sum + value; }, 0) > totalValue) {
			showMessage($container.data('total-error'), true);
			return false;
		}
		if (type === 1 && values.length > pageMaxOptions($page)) {
			showMessage($container.data('too-many-error'), true);
			return false;
		}
		if (type === 0 && values.length > pageMaxOptions($page)) {
			showMessage($container.data('too-many-error'), true);
			return false;
		}
		showMessage('', false);
		return true;
	}

	function showPage(index) {
		pageIndex = Math.max(0, Math.min(index, $pages.length - 1));
		$pages.each(function (position) {
			$(this).prop('hidden', position !== pageIndex).toggle(position === pageIndex);
		});
		$container.find('.ap-poll-previous').toggle(pageIndex > 0);
		$container.find('.ap-poll-next').toggle(pageIndex < $pages.length - 1);
		$container.find('.ap-poll-submit').toggle(canVote && pageIndex === $pages.length - 1);
		$container.find('.ap-poll-progress').text((pageIndex + 1) + ' / ' + $pages.length);
	}

	function showMessage(message, error) {
		$container.find('.ap-poll-message').text(message || '').toggleClass('error', !!error);
		if (error && message) {
			$.wolfsblvt.showPollAlert(message);
		}
	}

	function updateSelectedOptions(answers) {
		$pages.each(function () {
			var $page = $(this);
			var answer = answers[String($page.attr('data-question-id'))] || {};
			$page.find('[data-poll-option-id]').each(function () {
				var $option = $(this);
				var selected = Boolean(answer[$option.attr('data-poll-option-id')]);
				$option.toggleClass('voted', selected);
				$option.find('.poll_option_percent .badge').toggleClass('badge-info', selected);
			});
		});
	}

	function collectBallot() {
		var answers = {};
		$pages.each(function () {
			answers[String($(this).attr('data-question-id'))] = pageAnswer($(this));
		});
		return answers;
	}

	function hideResults() {
		$pages.find('[data-poll-option-id] .resultbar, .poll_option_percent, .poll_total_votes, .poll_voters_box, .poll_all_voters, .poll_abstainers_box, .ap-score-breakdown-widget').addClass('hidden');
	}

	function updateResultBar($option, percent, total, showPercent, relativePercent) {
		var $bar = $option.find('.resultbar > div').first();
		var $percentage = $option.find('.poll_option_percent').first();
		var level = Math.max(1, Math.min(5, Math.floor(percent / 20) + 1));
		$option.find('.resultbar').removeClass('hidden');
		$bar.removeClass('pollbar1 pollbar2 pollbar3 pollbar4 pollbar5').addClass('pollbar' + level);
		if ($bar.hasClass('progress-bar')) {
			var colours = ['progress-bar-danger', 'progress-bar-warning', 'progress-bar-info', 'progress-bar-primary', 'progress-bar-success active'];
			$bar.removeClass('progress-bar-danger progress-bar-warning progress-bar-info progress-bar-primary progress-bar-success active').addClass(colours[level - 1]);
			$bar.css('width', percent + '%').attr('aria-valuenow', percent).text(showPercent ? percent + '%' : '');
			var $badge = $percentage.removeClass('hidden').find('.badge').first();
			if (!$badge.find('.ap-score-breakdown-widget').length) {
				$badge.text(total);
			}
		} else {
			$bar.css('width', relativePercent + '%').text(total);
			$percentage.toggleClass('hidden', !showPercent).text(percent + '%');
		}
	}

	function updateResults(results) {
		$native.find('.poll_view_results').hide();
		$.each(results || {}, function (questionId, totals) {
			var $page = questionId === 'primary' ? $native : $container.find('[data-question-id="' + questionId + '"]');
			var sum = 0;
			var maximum = 0;
			$.each(totals, function (_, total) {
				var value = parseInt(total, 10) || 0;
				sum += value;
				maximum = Math.max(maximum, value);
			});
			$.each(totals, function (optionId, total) {
				var percent = sum ? Math.round(100 * total / sum) : 0;
				var $option = $page.find('[data-poll-option-id="' + optionId + '"]');
				updateResultBar($option, percent, total, true, maximum ? Math.round(100 * total / maximum) : 0);
			});
			$page.find('.poll_total_votes').removeClass('hidden').find('.poll_total_vote_cnt').text(sum);
		});
	}

	function updateBreakdowns(breakdowns) {
		$.each(breakdowns || {}, function (questionId, options) {
			var $page = questionId === 'primary' ? $native : $container.find('[data-question-id="' + questionId + '"]');
			var weightedTotal = 0;
			var ratingCount = 0;
			var maximumScore = 0;
			var averageMode = false;
			$.each(options, function (optionId, breakdown) {
				var $option = $page.find('[data-poll-option-id="' + optionId + '"]');
				var $widget = $option.find('.ap-score-breakdown-widget').first();
				if (!$widget.length) {
					$widget = $('<dd class="ap-score-breakdown-widget"><button type="button" class="ap-score-breakdown-trigger" aria-expanded="false"></button><span class="ap-score-breakdown-popup" role="tooltip"><strong></strong><span class="ap-score-breakdown-list"></span></span></dd>');
					$option.append($widget);
				}
				$widget.removeClass('hidden').find('.ap-score-breakdown-trigger').text(breakdown.total).attr('aria-label', breakdown.total + '. ' + breakdown.label);
				$widget.find('strong').text(breakdown.label);
				$widget.find('.ap-score-breakdown-list').html(breakdown.detail);
				if (breakdown.average_mode) {
					averageMode = true;
					weightedTotal += parseInt(breakdown.weighted_total, 10) || 0;
					ratingCount += parseInt(breakdown.rating_count, 10) || 0;
					maximumScore = parseInt(breakdown.maximum_score, 10) || maximumScore;
					updateResultBar($option, breakdown.bar_percent, breakdown.average, breakdown.show_percent, breakdown.bar_percent);
				}
			});
			if (averageMode) {
				var overall = ratingCount ? weightedTotal / ratingCount : 0;
				$page.find('.poll_total_vote_cnt').text(parseFloat(overall.toFixed(2)) + ' / ' + maximumScore);
			}
		});
	}

	function updateVoters(voters) {
		$.each(voters || {}, function (questionId, options) {
			var $page = questionId === 'primary' ? $native : $container.find('[data-question-id="' + questionId + '"]');
			$.each(options, function (optionId, names) {
				var $option = $page.find('[data-poll-option-id="' + optionId + '"]');
				var $box = $option.find('.poll_voters_box').first();
				if (!$box.length) { $box = $option.next('.poll_voters_box').first(); }
				if (!$box.length) {
					$box = $('<dd class="poll_voters_box"></dd>').append(document.createTextNode($container.data('voters-label') + ' ')).append('<span class="poll_voters"></span>');
					$option.append($box);
				}
				var $voterList = $box.removeClass('hidden').find('.poll_voters').empty();
				if (names) { $voterList.html(names); } else { $voterList.append($('<span>').attr('name', 'none').text($container.data('none-label'))); }
			});
		});
	}

	function submitBallot() {
		if (!canVote || submitting) { return; }
		for (var index = 0; index < $pages.length; index++) {
			if (!validatePage($pages.eq(index))) {
				showPage(index);
				return;
			}
		}
		submitting = true;
		var tokenData = {};
		$.each($native.serializeArray(), function (_, field) {
			if (field.name === 'form_token' || field.name === 'creation_time') {
				tokenData[field.name] = field.value;
			}
		});
		var answers = collectBallot();
		tokenData.answers = JSON.stringify(answers);
		$.ajax({
			url: $container.data('vote-url'),
			method: 'POST',
			dataType: 'json',
			data: tokenData
		}).done(function (response) {
			updateSelectedOptions(answers);
			showMessage(response.message, false);
			if (response.results_hidden) {
				hideResults();
			} else {
				updateResults(response.results);
				updateBreakdowns(response.breakdowns);
				updateVoters(response.voters);
			}
			canVote = Boolean(response.can_vote);
			if (!canVote) {
				$pages.find(':input').prop('disabled', true);
				$container.find('.ap-poll-submit').hide();
				$native.find('.poll_view_results').hide();
			}
		}).fail(function (xhr) {
			var response = xhr.responseJSON || {};
			showMessage(response.error || 'Error', true);
		}).always(function () {
			submitting = false;
		});
	}

	$container.on('click', '.ap-poll-previous', function () { showPage(pageIndex - 1); });
	$container.on('click', '.ap-poll-next', function () {
		if (validatePage($pages.eq(pageIndex))) { showPage(pageIndex + 1); }
	});
	$container.on('click', '.ap-poll-submit', submitBallot);
	$native.on('click.apMultiQuestion', '.poll_view_results a', function (event) {
		if (String($container.data('no-vote')) !== '1') {
			return;
		}
		event.preventDefault();
		var tokenData = {no_vote: 1};
		$.each($native.serializeArray(), function (_, field) {
			if (field.name === 'form_token' || field.name === 'creation_time') {
				tokenData[field.name] = field.value;
			}
		});
		$.ajax({
			url: $container.data('vote-url'),
			method: 'POST',
			dataType: 'json',
			data: tokenData
		}).done(function (response) {
			if (response.results_hidden) {
				hideResults();
			} else {
				updateResults(response.results);
				updateBreakdowns(response.breakdowns);
				updateVoters(response.voters);
			}
			canVote = Boolean(response.can_vote);
			if (!canVote) {
				$pages.find(':input').prop('disabled', true);
				$container.find('.ap-poll-submit').hide();
				$native.find('.poll_view_results').hide();
			}
			showMessage(response.message, false);
		}).fail(function (xhr) {
			var response = xhr.responseJSON || {};
			showMessage(response.error || 'Error', true);
		});
	});
	$('.ap-delete-vote').on('click.apMultiQuestion', function (event) {
		event.preventDefault();
		var tokenData = {delete_vote: 1};
		$.each($native.serializeArray(), function (_, field) {
			if (field.name === 'form_token' || field.name === 'creation_time') {
				tokenData[field.name] = field.value;
			}
		});
		$.ajax({
			url: $container.data('vote-url'),
			method: 'POST',
			dataType: 'json',
			data: tokenData
		}).done(function (response) {
			$pages.find('input:checkbox, input:radio').prop('checked', false);
			$pages.find('select').val('0');
			$pages.find('.ap-rank-badge').empty();
			$container.find('.ap-extra-page').data('rank-order', []);
			updateSelectedOptions({});
			if (response.results_hidden) {
				hideResults();
			} else {
				updateResults(response.results);
				updateBreakdowns(response.breakdowns);
				updateVoters(response.voters);
			}
			canVote = Boolean(response.can_vote);
			$pages.find(':input').prop('disabled', !canVote);
			if (String($container.data('no-vote')) === '1') { $native.find('.poll_view_results').show(); }
			showPage(pageIndex);
			showMessage(response.message, false);
		}).fail(function (xhr) {
			var response = xhr.responseJSON || {};
			showMessage(response.error || 'Error', true);
		});
	});
	$native.on('submit.apMultiQuestion', function (event) {
		event.preventDefault();
		if (pageIndex < $pages.length - 1) {
			if (validatePage($pages.eq(pageIndex))) { showPage(pageIndex + 1); }
		} else {
			submitBallot();
		}
	});
	showPage(0);
})(jQuery);
