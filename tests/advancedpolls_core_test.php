<?php
/**
 *
 * Advanced Polls tests
 *
 * @copyright (c) 2026 Leinad4Mind
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 *
 */

namespace wolfsblvt\advancedpolls\tests;

use PHPUnit\Framework\TestCase;
use wolfsblvt\advancedpolls\core\advancedpolls;
use wolfsblvt\advancedpolls\core\poll_options;

class advancedpolls_core_test extends TestCase
{
	public function test_collapsible_posting_option_follows_global_setting()
	{
		$method = new \ReflectionMethod(advancedpolls::class, 'get_possible_options');
		$method->setAccessible(true);

		$disabled = $method->invoke($this->create_core());
		$this->assertArrayNotHasKey('wolfsblvt_poll_collapsible', $disabled);

		$enabled = $method->invoke($this->create_core(array(), array(
			'wolfsblvt.advancedpolls.activate_poll_collapsible' => 1,
		)));
		$this->assertArrayHasKey('wolfsblvt_poll_collapsible', $enabled);
		$this->assertFalse($enabled['wolfsblvt_poll_collapsible']);
	}

	public function test_invalid_visibility_or_vote_mode_is_rejected()
	{
		$core = $this->create_core(array(
			'wolfsblvt_poll_visibility' => 99,
			'wolfsblvt_poll_vote_mode' => poll_options::VOTE_MODE_NO_CHANGE,
		));
		$poll = array('poll_max_options' => 1);

		$this->assertSame(array('Invalid form'), $core->check_config_for_polls($poll));
	}

	public function test_scoring_limits_are_validated_and_single_scores_expand_total()
	{
		$request = $this->createMock(\phpbb\request\request::class);
		$request->method('variable')->willReturnCallback(function ($name, $default) {
			$values = array(
				'wolfsblvt_poll_visibility' => poll_options::VISIBILITY_DEFAULT,
				'wolfsblvt_poll_vote_mode' => poll_options::VOTE_MODE_NO_CHANGE,
				'wolfsblvt_poll_type' => poll_options::TYPE_SCORING,
				'wolfsblvt_poll_max_value' => 1,
				'wolfsblvt_poll_total_value' => 1,
			);
			return isset($values[$name]) ? $values[$name] : $default;
		});
		$request->expects($this->once())
			->method('overwrite')
			->with('wolfsblvt_poll_total_value', 3);
		$core = $this->create_core(array(), array(
			'wolfsblvt.advancedpolls.activate_poll_scoring' => 1,
		), null, $request);
		$poll = array('poll_max_options' => 3);

		$this->assertSame(array(), $core->check_config_for_polls($poll));

		$core = $this->create_core(array(
			'wolfsblvt_poll_visibility' => poll_options::VISIBILITY_DEFAULT,
			'wolfsblvt_poll_vote_mode' => poll_options::VOTE_MODE_NO_CHANGE,
			'wolfsblvt_poll_type' => poll_options::TYPE_SCORING,
			'wolfsblvt_poll_max_value' => 4,
			'wolfsblvt_poll_total_value' => 3,
		), array('wolfsblvt.advancedpolls.activate_poll_scoring' => 1));
		$poll = array('poll_max_options' => 1);
		$this->assertSame(array('Maximum exceeds total'), $core->check_config_for_polls($poll));

		$core = $this->create_core(array(
			'wolfsblvt_poll_visibility' => poll_options::VISIBILITY_DEFAULT,
			'wolfsblvt_poll_vote_mode' => poll_options::VOTE_MODE_NO_CHANGE,
			'wolfsblvt_poll_type' => poll_options::TYPE_SCORING,
			'wolfsblvt_poll_min_value' => 5,
			'wolfsblvt_poll_max_value' => 4,
			'wolfsblvt_poll_total_value' => 10,
		), array('wolfsblvt.advancedpolls.activate_poll_scoring' => 1));
		$this->assertSame(array('Invalid scoring values'), $core->check_config_for_polls($poll));
	}

	public function test_ranking_configuration_sets_weighted_limits_and_rejects_incremental_mode()
	{
		$request = $this->createMock(\phpbb\request\request::class);
		$request->method('variable')->willReturnCallback(function ($name, $default) {
			$values = array(
				'wolfsblvt_poll_visibility' => poll_options::VISIBILITY_DEFAULT,
				'wolfsblvt_poll_vote_mode' => poll_options::VOTE_MODE_NO_CHANGE,
				'wolfsblvt_poll_type' => poll_options::TYPE_RANKING,
				'wolfsblvt_poll_rank_points' => array(3, 2, 1),
			);
			return array_key_exists($name, $values) ? $values[$name] : $default;
		});
		$overwrites = array();
		$request->expects($this->exactly(3))->method('overwrite')->willReturnCallback(function ($name, $value) use (&$overwrites) {
			$overwrites[$name] = $value;
		});
		$core = $this->create_core(array(), array('wolfsblvt.advancedpolls.activate_poll_scoring' => 1), null, $request);
		$poll = array('poll_max_options' => 3, 'poll_options' => array('A', 'B', 'C', 'D'));
		$this->assertSame(array(), $core->check_config_for_polls($poll));
		$this->assertSame(array(
			'wolfsblvt_poll_max_value' => 3,
			'wolfsblvt_poll_min_value' => 1,
			'wolfsblvt_poll_total_value' => 6,
		), $overwrites);

		$core = $this->create_core(array(
			'wolfsblvt_poll_visibility' => poll_options::VISIBILITY_DEFAULT,
			'wolfsblvt_poll_vote_mode' => poll_options::VOTE_MODE_INCREMENTAL,
			'wolfsblvt_poll_type' => poll_options::TYPE_RANKING,
		), array('wolfsblvt.advancedpolls.activate_poll_scoring' => 1));
		$this->assertSame(array('Ranking cannot be incremental'), $core->check_config_for_polls($poll));
	}

	public function test_save_maps_new_modes_to_legacy_fields_and_rearms_future_notification()
	{
		$future = time() + 3600;
		$core = $this->create_core(array(
			'wolfsblvt_poll_visibility' => poll_options::VISIBILITY_PRIVATE,
			'wolfsblvt_poll_vote_mode' => poll_options::VOTE_MODE_CHANGE,
		));
		$sql_data = array(
			TOPICS_TABLE => array('sql' => array(
				'poll_start' => $future,
				'poll_length' => 86400,
			)),
		);

		$core->save_config_for_polls($sql_data);

		$this->assertSame(poll_options::VISIBILITY_PRIVATE, $sql_data[TOPICS_TABLE]['sql']['wolfsblvt_poll_visibility']);
		$this->assertSame(poll_options::VOTE_MODE_CHANGE, $sql_data[TOPICS_TABLE]['sql']['wolfsblvt_poll_vote_mode']);
		$this->assertSame(1, $sql_data[TOPICS_TABLE]['sql']['wolfsblvt_poll_votes_hide']);
		$this->assertSame(1, $sql_data[TOPICS_TABLE]['sql']['poll_vote_change']);
		$this->assertSame(0, $sql_data[TOPICS_TABLE]['sql']['wolfsblvt_poll_notified']);
	}

	public function test_ranking_configuration_is_serialised_without_storing_frontend_positions()
	{
		$core = $this->create_core(array(
			'wolfsblvt_poll_visibility' => poll_options::VISIBILITY_DEFAULT,
			'wolfsblvt_poll_vote_mode' => poll_options::VOTE_MODE_CHANGE,
			'wolfsblvt_poll_type' => poll_options::TYPE_RANKING,
			'wolfsblvt_poll_rank_points' => array(5, 3, 1),
			'wolfsblvt_poll_max_value' => 5,
			'wolfsblvt_poll_total_value' => 9,
		), array('wolfsblvt.advancedpolls.activate_poll_scoring' => 1));
		$sql_data = array(TOPICS_TABLE => array('sql' => array()));

		$core->save_config_for_polls($sql_data);

		$topic = $sql_data[TOPICS_TABLE]['sql'];
		$this->assertSame(poll_options::TYPE_RANKING, $topic['wolfsblvt_poll_type']);
		$this->assertSame('5,3,1', $topic['wolfsblvt_poll_rank_points']);
		$this->assertSame(5, $topic['wolfsblvt_poll_max_value']);
		$this->assertSame(9, $topic['wolfsblvt_poll_total_value']);
	}

	public function test_posting_template_uses_single_visibility_and_vote_mode_controls()
	{
		$core = $this->create_core(array(), array(
			'wolfsblvt.advancedpolls.default_poll_visibility' => poll_options::VISIBILITY_PRIVATE,
			'wolfsblvt.advancedpolls.default_poll_vote_mode' => poll_options::VOTE_MODE_CHANGE,
		));
		$post_data = array(
			'poll_length' => 0,
			'poll_title' => '',
			'poll_options' => array(),
		);
		$page_data = array('S_POLL_VOTE_CHANGE' => true);

		$core->config_for_polls_to_template($post_data, $page_data);

		$this->assertFalse($page_data['S_POLL_VOTE_CHANGE']);
		$this->assertSame(poll_options::VISIBILITY_PRIVATE, $page_data['WOLFSBLVT_POLL_VISIBILITY']);
		$this->assertSame(poll_options::VOTE_MODE_CHANGE, $page_data['WOLFSBLVT_POLL_VOTE_MODE']);
		$this->assertStringContainsString('<option value="3" selected="selected">Private</option>', $page_data['AP_POLL_VISIBILITY_OPTIONS']);
		$this->assertStringContainsString('<option value="2" selected="selected">Change</option>', $page_data['AP_POLL_VOTE_MODE_OPTIONS']);
	}

	public function test_posting_template_restores_ranking_type_and_point_controls()
	{
		$core = $this->create_core(array(), array('wolfsblvt.advancedpolls.activate_poll_scoring' => 1));
		$post_data = array(
			'poll_length' => 0,
			'poll_title' => 'Rank these',
			'poll_options' => array('A', 'B', 'C'),
			'wolfsblvt_poll_type' => poll_options::TYPE_RANKING,
			'wolfsblvt_poll_max_value' => 3,
			'wolfsblvt_poll_total_value' => 6,
			'wolfsblvt_poll_rank_points' => '3,2,1',
		);
		$page_data = array();

		$core->config_for_polls_to_template($post_data, $page_data);

		$this->assertTrue($page_data['AP_IS_RANKING']);
		$this->assertFalse($page_data['AP_IS_SCORING']);
		$this->assertStringContainsString('<option value="2" selected="selected">Ranking</option>', $page_data['AP_POLL_TYPE_OPTIONS']);
		$this->assertSame(3, substr_count($page_data['AP_RANK_POINT_INPUTS'], 'wolfsblvt_poll_rank_points[]'));
		$this->assertStringContainsString('value="3"', $page_data['AP_RANK_POINT_INPUTS']);
		$this->assertStringContainsString('value="1"', $page_data['AP_RANK_POINT_INPUTS']);
	}

	public function test_posting_template_never_renders_a_zero_options_per_user_field()
	{
		$core = $this->create_core(array(), array('wolfsblvt.advancedpolls.activate_poll_scoring' => 1));
		$post_data = array(
			'poll_length' => 0,
			'poll_title' => '',
			'poll_options' => array(),
		);
		// phpBB hands over topics.poll_max_options, which is 0 for a topic without a poll.
		$page_data = array('S_SHOW_POLL_BOX' => true, 'POLL_MAX_OPTIONS' => 0);

		$core->config_for_polls_to_template($post_data, $page_data);

		$this->assertSame(1, $page_data['POLL_MAX_OPTIONS']);
	}

	public function test_posting_template_keeps_configured_options_per_user_and_lifts_legacy_scoring_zeroes()
	{
		$core = $this->create_core(array(), array('wolfsblvt.advancedpolls.activate_poll_scoring' => 1));
		$post_data = array(
			'poll_length' => 0,
			'poll_title' => 'Pick three',
			'poll_options' => array('A', 'B', 'C', 'D'),
			'wolfsblvt_poll_type' => poll_options::TYPE_SCORING,
			'wolfsblvt_poll_min_value' => 0,
			'wolfsblvt_poll_max_value' => 5,
			'wolfsblvt_poll_total_value' => 0,
		);
		$page_data = array('S_SHOW_POLL_BOX' => true, 'POLL_MAX_OPTIONS' => 3);

		$core->config_for_polls_to_template($post_data, $page_data);

		$this->assertSame(3, $page_data['POLL_MAX_OPTIONS']);
		$this->assertSame(1, $page_data['WOLFSBLVT_POLL_MIN_VALUE']);
		$this->assertSame(5, $page_data['WOLFSBLVT_POLL_MAX_VALUE']);
		$this->assertSame(1, $page_data['WOLFSBLVT_POLL_TOTAL_VALUE']);
	}

	public function test_ajax_private_results_are_redacted_without_removing_own_votes()
	{
		$core = $this->create_core(array(), array(), true);
		$topic = $this->topic_data(poll_options::VISIBILITY_PRIVATE, poll_options::VOTE_MODE_CHANGE);
		$data = array(
			'user_votes' => array(4),
			'vote_counts' => array(4 => 7, 5 => 2),
			'total_votes' => 9,
			'score_breakdowns' => array(4 => array('total' => '7 votes', 'detail' => 'secret')),
		);

		$core->do_poll_ajax_modifications($topic, $data);

		$this->assertTrue($data['can_vote']);
		$this->assertSame(array(4), $data['user_votes']);
		$this->assertSame(array(4 => 0, 5 => 0), $data['vote_counts']);
		$this->assertSame(0, $data['total_votes']);
		$this->assertArrayNotHasKey('score_breakdowns', $data);
		$this->assertTrue($data['results_hidden']);
	}

	public function test_scoring_distribution_query_and_formatting()
	{
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->expects($this->once())
			->method('sql_query')
			->with($this->stringContains('GROUP BY poll_option_id, wolfsblvt_poll_option_value'))
			->willReturn(true);
		$db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(
			array('poll_option_id' => 4, 'score_value' => 1, 'voter_count' => 2),
			array('poll_option_id' => 4, 'score_value' => 2, 'voter_count' => 5),
			array('poll_option_id' => 4, 'score_value' => 3, 'voter_count' => 10),
			false
		);
		$db->expects($this->once())->method('sql_freeresult')->with(true);
		$core = $this->create_core(array(), array(), false, null, $db);

		$load = new \ReflectionMethod($core, 'get_score_distribution');
		$load->setAccessible(true);
		$distribution = $load->invoke($core, 12);
		$this->assertSame(array(4 => array(1 => 2, 2 => 5, 3 => 10)), $distribution);

		$format = new \ReflectionMethod($core, 'format_score_breakdowns');
		$format->setAccessible(true);
		$breakdowns = $format->invoke($core, $distribution, array(4 => 42));
		$this->assertSame('42 votes', $breakdowns[4]['total']);
		$this->assertStringContainsString('2 votes of 1 point', $breakdowns[4]['detail']);
		$this->assertStringContainsString('5 votes of 2 points', $breakdowns[4]['detail']);
		$this->assertStringContainsString('10 votes of 3 points', $breakdowns[4]['detail']);
		$this->assertSame('Vote breakdown', $breakdowns[4]['label']);

		$ranked = $format->invoke($core, $distribution, array(4 => 42), array(3, 2, 1));
		$this->assertSame('42 points', $ranked[4]['total']);
		$this->assertStringContainsString('10 votes in position 1', $ranked[4]['detail']);
		$this->assertStringContainsString('5 votes in position 2', $ranked[4]['detail']);
		$this->assertStringContainsString('2 votes in position 3', $ranked[4]['detail']);
		$this->assertSame('Ranking breakdown', $ranked[4]['label']);
	}

	public function test_scoring_average_uses_only_submitted_ratings_and_normalises_bar()
	{
		$core = $this->create_core();
		$format = new \ReflectionMethod($core, 'format_score_breakdowns');
		$format->setAccessible(true);

		$breakdowns = $format->invoke(
			$core,
			array(4 => array(3 => 1, 5 => 1)),
			array(4 => 8),
			array(),
			poll_options::SCORE_RESULT_AVERAGE,
			5
		);

		$this->assertSame('Average: 4 / 5', $breakdowns[4]['total']);
		$this->assertSame('4', $breakdowns[4]['average']);
		$this->assertSame(2, $breakdowns[4]['rating_count']);
		$this->assertSame(80, $breakdowns[4]['bar_percent']);
		$this->assertSame(4.0, $breakdowns[4]['order_value']);
		$this->assertTrue($breakdowns[4]['average_mode']);
	}

	public function test_explicit_end_date_must_be_in_the_future()
	{
		$past = array(
			'wolfsblvt_poll_duration' => 'wolfsblvt_poll_end',
			'wolfsblvt_poll_end_year' => 2000,
			'wolfsblvt_poll_end_mon' => 1,
			'wolfsblvt_poll_end_mday' => 1,
			'wolfsblvt_poll_end_hours' => 0,
			'wolfsblvt_poll_end_minutes' => 0,
		);
		$poll = array(
			'poll_start' => 0,
			'poll_length' => 0,
			'poll_max_options' => 1,
		);
		$core = $this->create_core($past, array(
			'wolfsblvt.advancedpolls.activate_poll_end' => 1,
		));

		$this->assertSame(array('Invalid end'), $core->check_config_for_polls($poll));

		$future_timestamp = time() + 86400;
		$future = array(
			'wolfsblvt_poll_duration' => 'wolfsblvt_poll_end',
			'wolfsblvt_poll_end_year' => (int) gmdate('Y', $future_timestamp),
			'wolfsblvt_poll_end_mon' => (int) gmdate('n', $future_timestamp),
			'wolfsblvt_poll_end_mday' => (int) gmdate('j', $future_timestamp),
			'wolfsblvt_poll_end_hours' => (int) gmdate('G', $future_timestamp),
			'wolfsblvt_poll_end_minutes' => (int) gmdate('i', $future_timestamp),
		);
		$poll = array(
			'poll_start' => 0,
			'poll_length' => 0,
			'poll_max_options' => 1,
		);
		$core = $this->create_core($future, array(
			'wolfsblvt.advancedpolls.activate_poll_end' => 1,
		));

		$this->assertSame(array(), $core->check_config_for_polls($poll));
		$this->assertGreaterThan(0, $poll['poll_length']);
	}

	public function test_scheduled_start_is_validated_saved_and_used_for_duration()
	{
		$scheduled_start = time() + 7200;
		$start_value = gmdate('Y-m-d\\TH:i', $scheduled_start);
		$expected_start = gmmktime(
			(int) gmdate('G', $scheduled_start),
			(int) gmdate('i', $scheduled_start),
			0,
			(int) gmdate('n', $scheduled_start),
			(int) gmdate('j', $scheduled_start),
			(int) gmdate('Y', $scheduled_start)
		);
		$core = $this->create_core(array(
			'wolfsblvt_poll_start' => $start_value,
			'wolfsblvt_poll_length_scale' => 1,
		), array(
			'wolfsblvt.advancedpolls.activate_poll_start' => 1,
			'wolfsblvt.advancedpolls.activate_poll_end' => 1,
		));
		$poll = array(
			'poll_start' => 0,
			'poll_length' => 2,
			'poll_max_options' => 1,
		);

		$this->assertSame(array(), $core->check_config_for_polls($poll));
		$this->assertSame($expected_start, $poll['wolfsblvt_poll_scheduled_start']);
		$this->assertSame($expected_start + 7200, (int) ($poll['poll_start'] + $poll['poll_length'] * 86400));

		$sql_data = array(TOPICS_TABLE => array('sql' => array(
			'poll_start' => $poll['poll_start'],
			'poll_length' => $poll['poll_length'] * 86400,
		)));
		$core->save_config_for_polls($sql_data);
		$this->assertSame($expected_start, $sql_data[TOPICS_TABLE]['sql']['wolfsblvt_poll_scheduled_start']);
	}

	public function test_invalid_or_past_scheduled_start_is_rejected()
	{
		$config = array('wolfsblvt.advancedpolls.activate_poll_start' => 1);
		$poll = array('poll_start' => 0, 'poll_length' => 0, 'poll_max_options' => 1);

		$core = $this->create_core(array('wolfsblvt_poll_start' => 'invalid'), $config);
		$this->assertSame(array('Invalid start'), $core->check_config_for_polls($poll));

		$core = $this->create_core(array('wolfsblvt_poll_start' => '2000-01-01T00:00'), $config);
		$this->assertSame(array('Invalid start'), $core->check_config_for_polls($poll));
	}

	public function test_text_edit_after_manual_close_preserves_the_exact_second()
	{
		$start = gmmktime(19, 0, 0, 12, 20, 2020);
		$core = $this->create_core([
			'wolfsblvt_poll_duration' => 'wolfsblvt_poll_length',
			'wolfsblvt_poll_end_year' => 2020,
			'wolfsblvt_poll_end_mon' => 12,
			'wolfsblvt_poll_end_mday' => 20,
			'wolfsblvt_poll_end_hours' => 21,
			'wolfsblvt_poll_end_minutes' => 0,
		], ['wolfsblvt.advancedpolls.activate_poll_end' => 1]);
		$poll = ['poll_start' => $start, 'poll_length' => 1, 'poll_max_options' => 1, 'ap_original_seconds' => 7237];
		$this->assertSame([], $core->check_config_for_polls($poll));
		$this->assertSame(7237, (int) round($poll['poll_length'] * 86400));
		$this->assertSame($start, $poll['poll_start']);
	}

	public function test_editing_a_closed_poll_keeps_its_schedule_and_notification_state()
	{
		$start = gmmktime(23, 59, 0, 12, 20, 2020);
		$core = $this->create_core([
			'wolfsblvt_poll_start' => '',
			'wolfsblvt_poll_duration' => 'wolfsblvt_poll_length',
			'wolfsblvt_poll_length_scale' => 24,
			'wolfsblvt_poll_end_year' => 2020,
			'wolfsblvt_poll_end_mon' => 12,
			'wolfsblvt_poll_end_mday' => 23,
			'wolfsblvt_poll_end_hours' => 23,
			'wolfsblvt_poll_end_minutes' => 59,
		], [
			'wolfsblvt.advancedpolls.activate_poll_start' => 1,
			'wolfsblvt.advancedpolls.activate_poll_end' => 1,
		]);
		$poll = [
			'poll_start' => $start,
			'poll_length' => 3,
			'poll_max_options' => 1,
			'wolfsblvt_poll_scheduled_start' => $start,
		];

		$this->assertSame([], $core->check_config_for_polls($poll));
		$sql_data = [TOPICS_TABLE => ['sql' => [
			'poll_start' => $poll['poll_start'],
			'poll_length' => (int) ($poll['poll_length'] * 86400),
			'wolfsblvt_poll_notified' => 1,
		]]];
		$core->save_config_for_polls($sql_data);
		$topic = $sql_data[TOPICS_TABLE]['sql'];
		$this->assertSame($start, (int) $topic['poll_start']);
		$this->assertSame($start, $topic['wolfsblvt_poll_scheduled_start']);
		$this->assertSame(3 * 86400, $topic['poll_length']);
		$this->assertSame(1, $topic['wolfsblvt_poll_notified']);
	}

	public function test_clearing_a_future_scheduled_start_still_cancels_it()
	{
		$core = $this->create_core(['wolfsblvt_poll_start' => ''], [
			'wolfsblvt.advancedpolls.activate_poll_start' => 1,
		]);
		$poll = [
			'poll_start' => 0,
			'poll_length' => 0,
			'poll_max_options' => 1,
			'wolfsblvt_poll_scheduled_start' => time() + 7200,
		];
		$this->assertSame([], $core->check_config_for_polls($poll));
		$this->assertSame(0, $poll['wolfsblvt_poll_scheduled_start']);
	}

	public function test_existing_scheduled_start_is_preserved_when_field_is_not_posted()
	{
		$scheduled_start = time() + 7200;
		$core = $this->create_core(array(), array(
			'wolfsblvt.advancedpolls.activate_poll_start' => 1,
		));
		$poll = array(
			'poll_start' => 0,
			'poll_length' => 0,
			'poll_max_options' => 1,
			'wolfsblvt_poll_scheduled_start' => $scheduled_start,
		);

		$this->assertSame(array(), $core->check_config_for_polls($poll));

		$sql_data = array(TOPICS_TABLE => array('sql' => array()));
		$core->save_config_for_polls($sql_data);
		$this->assertSame($scheduled_start, $sql_data[TOPICS_TABLE]['sql']['wolfsblvt_poll_scheduled_start']);
	}

	public function test_posting_template_restores_future_scheduled_start()
	{
		$scheduled_start = time() + 7200;
		$core = $this->create_core(array(), array(
			'wolfsblvt.advancedpolls.activate_poll_start' => 1,
		));
		$post_data = array(
			'poll_start' => 0,
			'poll_length' => 0,
			'poll_title' => 'Scheduled poll',
			'poll_options' => array('A', 'B'),
			'wolfsblvt_poll_scheduled_start' => $scheduled_start,
		);
		$page_data = array();

		$core->config_for_polls_to_template($post_data, $page_data);

		$this->assertTrue($page_data['WOLFSBLVT_POLL_START']);
		$this->assertSame(gmdate('Y-m-d\\TH:i', $scheduled_start), $page_data['WOLFSBLVT_POLL_START_VALUE']);
	}

	public function test_scheduled_poll_is_hidden_and_cannot_be_voted_early()
	{
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->expects($this->never())->method('sql_query');
		$core = $this->create_core(array(), array(), true, null, $db);
		$topic = $this->topic_data(poll_options::VISIBILITY_PUBLIC, poll_options::VOTE_MODE_CHANGE);
		$topic['wolfsblvt_poll_scheduled_start'] = time() + 3600;
		$vote_counts = array(1 => 0);
		$cur_voted_id = array();
		$voted_id = array(1);
		$poll_info = array(array('poll_option_id' => 1));
		$can_vote = true;
		$display_results = true;

		$core->do_poll_voting_modifications($topic, $vote_counts, $cur_voted_id, $voted_id, $poll_info, $can_vote, $display_results, '/topic');
		$this->assertFalse($can_vote);
		$this->assertFalse($display_results);
		$this->assertSame(array(), $voted_id);

		$template_data = array('S_HAS_POLL' => true, 'S_CAN_VOTE' => true, 'S_DISPLAY_RESULTS' => true);
		$options_data = array(array('POLL_OPTION_ID' => 1));
		$core->do_poll_template_modifications($topic, $vote_counts, $poll_info, $template_data, $options_data);
		$this->assertFalse($template_data['S_HAS_POLL']);
		$this->assertFalse($template_data['S_CAN_VOTE']);
		$this->assertFalse($template_data['S_DISPLAY_RESULTS']);
		$this->assertSame(array(), $options_data);
	}

	public function test_editing_existing_poll_restores_nonzero_end_year()
	{
		$core = $this->create_core(array(), array(
			'wolfsblvt.advancedpolls.activate_poll_end' => 1,
		));
		$start = gmmktime(12, 30, 0, 11, 15, 2028);
		$post_data = array(
			'poll_start' => $start,
			'poll_length' => 2,
			'poll_title' => 'Scheduled poll',
			'poll_options' => array('A', 'B'),
		);
		$page_data = array();

		$core->config_for_polls_to_template($post_data, $page_data);

		$this->assertSame(2028, $page_data['WOLFSBLVT_POLL_END_YEAR']);
		$this->assertSame(11, $page_data['WOLFSBLVT_POLL_END_MON']);
		$this->assertSame(17, $page_data['WOLFSBLVT_POLL_END_MDAY']);
		$this->assertSame(12, $page_data['WOLFSBLVT_POLL_END_HOURS']);
		$this->assertSame(30, $page_data['WOLFSBLVT_POLL_END_MINUTES']);
	}

	public function test_missing_voters_use_retained_name_or_deleted_user_fallback()
	{
		$core = $this->create_core();
		$retained_names = new \ReflectionProperty($core, 'retained_voter_names');
		$retained_names->setAccessible(true);
		$retained_names->setValue($core, array(7 => 'Former member'));
		$complete = new \ReflectionMethod($core, 'complete_voter_cache');
		$complete->setAccessible(true);

		$cache = $complete->invoke($core, array(
			7 => null,
			8 => null,
			9 => array('username' => 'Active', 'total_user_votes' => 2),
		));

		$this->assertSame('Former member', $cache[7]['username']);
		$this->assertSame('Deleted user', $cache[8]['username']);
		$this->assertTrue($cache[7]['is_deleted']);
		$this->assertSame(0, $cache[7]['total_user_votes']);
		$this->assertSame(array('username' => 'Active', 'total_user_votes' => 2), $cache[9]);
	}

	public function test_ajax_visibility_and_vote_modes_follow_policy()
	{
		$core = $this->create_core();
		$topic = $this->topic_data(poll_options::VISIBILITY_PUBLIC, poll_options::VOTE_MODE_NO_CHANGE);
		$data = array('user_votes' => array(), 'vote_counts' => array(4 => 7), 'total_votes' => 7);
		$core->do_poll_ajax_modifications($topic, $data);
		$this->assertFalse($data['can_vote']);
		$this->assertSame(7, $data['total_votes']);
		$this->assertArrayNotHasKey('results_hidden', $data);

		$topic = $this->topic_data(poll_options::VISIBILITY_VOTE_COMPLETED, poll_options::VOTE_MODE_INCREMENTAL);
		$data = array('user_votes' => array(4), 'vote_counts' => array(4 => 7), 'total_votes' => 7);
		$core->do_poll_ajax_modifications($topic, $data);
		$this->assertTrue($data['can_vote']);
		$this->assertTrue($data['results_hidden']);

		$data['user_votes'] = array(4, 5);
		$data['vote_counts'] = array(4 => 7, 5 => 3);
		$data['total_votes'] = 10;
		unset($data['results_hidden']);
		$core->do_poll_ajax_modifications($topic, $data);
		$this->assertFalse($data['can_vote']);
		$this->assertSame(10, $data['total_votes']);
		$this->assertArrayNotHasKey('results_hidden', $data);
	}

	public function test_completed_visibility_is_independent_of_vote_changes()
	{
		$core = $this->create_core([], [], true);
		foreach ([poll_options::VOTE_MODE_NO_CHANGE, poll_options::VOTE_MODE_INCREMENTAL, poll_options::VOTE_MODE_CHANGE] as $mode)
		{
			$topic = $this->topic_data(poll_options::VISIBILITY_VOTE_COMPLETED, $mode);
			$data = ['user_votes' => [4], 'vote_counts' => [4 => 7, 5 => 3], 'total_votes' => 10];
			$core->do_poll_ajax_modifications($topic, $data);
			$this->assertTrue($data['results_hidden']);
			$this->assertSame(0, $data['total_votes']);
			$data = ['user_votes' => [4, 5], 'vote_counts' => [4 => 7, 5 => 3], 'total_votes' => 10];
			$core->do_poll_ajax_modifications($topic, $data);
			$this->assertArrayNotHasKey('results_hidden', $data);
			$this->assertSame(10, $data['total_votes']);
		}
	}

	public function test_ended_private_poll_releases_ajax_results()
	{
		$core = $this->create_core();
		$topic = $this->topic_data(poll_options::VISIBILITY_PRIVATE, poll_options::VOTE_MODE_NO_CHANGE);
		$topic['poll_start'] = time() - 7200;
		$topic['poll_length'] = 3600;
		$data = array('user_votes' => array(), 'vote_counts' => array(4 => 7), 'total_votes' => 7);

		$core->do_poll_ajax_modifications($topic, $data);

		$this->assertSame(7, $data['total_votes']);
		$this->assertArrayNotHasKey('results_hidden', $data);
	}

	public function test_voters_limit_refuses_a_submitted_vote_from_a_member_who_has_not_posted()
	{
		list($core, $queries) = $this->create_voters_limit_core(array('user_id' => 5, 'is_registered' => true), false, 1, null, true);
		$can_vote = $this->submit_choice_vote($core, $this->voters_limit_topic());

		$this->assertFalse($can_vote, 'phpBB stores the vote when s_can_vote stays true');
		$this->assertCount(1, $queries->posts);
		$this->assertStringContainsString('poster_id = 5', $queries->posts[0]);
		$this->assertStringContainsString('topic_id = 12', $queries->posts[0]);
	}

	public function test_voters_limit_lets_a_member_who_has_posted_vote()
	{
		list($core) = $this->create_voters_limit_core(array('user_id' => 5, 'is_registered' => true), true);

		$this->assertTrue($this->submit_choice_vote($core, $this->voters_limit_topic()));
	}

	public function test_voters_limit_refuses_guests_even_when_a_guest_posted_in_the_topic()
	{
		list($core, $queries) = $this->create_voters_limit_core(array('user_id' => ANONYMOUS, 'is_registered' => false), true, 1, null, true);

		$this->assertFalse($this->submit_choice_vote($core, $this->voters_limit_topic()));
		$this->assertCount(0, $queries->posts, 'guests share one user id, so their posts are not looked up');
	}

	public function test_voters_limit_is_ignored_when_disabled_in_the_acp_or_on_the_poll()
	{
		list($core, $queries) = $this->create_voters_limit_core(array('user_id' => 5, 'is_registered' => true), false, 0);
		$this->assertTrue($this->submit_choice_vote($core, $this->voters_limit_topic()));

		list($core, $queries) = $this->create_voters_limit_core(array('user_id' => 5, 'is_registered' => true), false);
		$topic = $this->voters_limit_topic();
		$topic['wolfsblvt_poll_voters_limit'] = 0;
		$this->assertTrue($this->submit_choice_vote($core, $topic));
		$this->assertCount(0, $queries->posts);
	}

	public function test_voters_limit_check_runs_once_per_topic_and_honours_the_event()
	{
		$dispatcher = $this->createMock(\phpbb\event\dispatcher_interface::class);
		$dispatcher->expects($this->once())->method('trigger_event')
			->with('wolfsblvt.advancedpolls.modify_poll_limit', $this->callback(function ($vars) {
				return $vars['not_be_able_to_vote'] === true && $vars['has_posted'] === false;
			}))
			->willReturnCallback(function ($name, $vars) {
				$vars['not_be_able_to_vote'] = false;
				$vars['reason'] = '';
				return $vars;
			});
		list($core, $queries) = $this->create_voters_limit_core(array('user_id' => 5, 'is_registered' => true), false, 1, $dispatcher);

		$this->assertTrue($this->submit_choice_vote($core, $this->voters_limit_topic()), 'an extension may lift the limit');
		$check = new \ReflectionMethod($core, 'check_poll_voters_limit');
		$check->setAccessible(true);
		$this->assertSame(array(false, ''), $check->invoke($core, $this->voters_limit_topic()));
		$this->assertCount(1, $queries->posts, 'the form reuses the answer given to the vote');
	}

	public function test_poll_form_explains_a_vote_refused_by_the_voters_limit()
	{
		$source = file_get_contents(__DIR__ . '/../core/advancedpolls.php');

		$this->assertIsString($source);
		$this->assertStringContainsString('$voters_limit_blocked = !empty($this->voters_limit_blocked[(int) $topic_data[\'topic_id\']]);', $source);
		$this->assertStringContainsString('($poll_template_data[\'S_CAN_VOTE\'] || $voters_limit_blocked)', $source);
		$this->assertSame(2, substr_count($source, '$this->check_poll_voters_limit($topic_data)'));
		$this->assertSame(1, substr_count($source, 'FROM \' . POSTS_TABLE'));
	}

	private function voters_limit_topic()
	{
		$topic = $this->topic_data(poll_options::VISIBILITY_PUBLIC, poll_options::VOTE_MODE_NO_CHANGE);
		$topic['topic_id'] = 12;
		$topic['topic_status'] = 0;
		$topic['forum_status'] = 0;
		$topic['wolfsblvt_poll_voters_limit'] = 1;

		return $topic;
	}

	private function submit_choice_vote(advancedpolls $core, array $topic)
	{
		$vote_counts = array(1 => 0, 2 => 0);
		$cur_voted_id = array();
		$voted_id = array(1);
		$poll_info = array(array('poll_option_id' => 1), array('poll_option_id' => 2));
		$can_vote = false;
		$display_results = false;

		$core->do_poll_voting_modifications($topic, $vote_counts, $cur_voted_id, $voted_id, $poll_info, $can_vote, $display_results, '/topic');

		return $can_vote;
	}

	private function create_voters_limit_core(array $user_data, $has_posted, $acp_enabled = 1, $dispatcher = null, $submitted = false)
	{
		$queries = new \stdClass();
		$queries->posts = array();
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->method('sql_query')->willReturn('votes');
		$db->method('sql_query_limit')->willReturnCallback(function ($sql) use ($queries) {
			$queries->posts[] = $sql;
			return 'posts';
		});
		$db->method('sql_fetchrow')->willReturnCallback(function ($result) use ($has_posted) {
			return ($result === 'posts' && $has_posted) ? array('post_id' => 40) : false;
		});

		// Allowed votes go on to the form key check, which needs phpBB, so only refused ones are submitted
		$core = $this->create_core($submitted ? array('update' => true) : array(), array(
			'wolfsblvt.advancedpolls.activate_poll_voters_limit' => $acp_enabled,
		), true, null, $db, $dispatcher);
		$user = (new \ReflectionProperty($core, 'user'));
		$user->setAccessible(true);
		$user->getValue($core)->data = array_merge(array('is_bot' => false), $user_data);
		$user->getValue($core)->lang['AP_POLL_REASON_NOT_POSTED'] = 'You haven’t posted in this topic.';

		return array($core, $queries);
	}

	private function topic_data($visibility, $vote_mode)
	{
		return array(
			'forum_id' => 2,
			'poll_max_options' => 2,
			'poll_start' => time() - 60,
			'poll_length' => 86400,
			'wolfsblvt_poll_visibility' => $visibility,
			'wolfsblvt_poll_vote_mode' => $vote_mode,
		);
	}

	private function create_core(array $request_values = array(), array $config_values = array(), $acl = false, $request = null, $db = null, $dispatcher = null)
	{
		$db = $db ?: $this->createMock(\phpbb\db\driver\driver_interface::class);
		$config = new \phpbb\config\config(array_merge(array(
			'wolfsblvt.advancedpolls.default_poll_visibility' => poll_options::VISIBILITY_DEFAULT,
			'wolfsblvt.advancedpolls.default_poll_vote_mode' => poll_options::VOTE_MODE_NO_CHANGE,
			'wolfsblvt.advancedpolls.activate_poll_scoring' => 0,
			'wolfsblvt.advancedpolls.activate_poll_end' => 0,
			'wolfsblvt.advancedpolls.activate_poll_start' => 0,
		), $config_values));
		$template = $this->createMock(\phpbb\template\template::class);
		$user = $this->createMock(\phpbb\user::class);
		$user->lang = array(
			'FORM_INVALID' => 'Invalid form',
			'AP_POLL_TOTAL_LOWER_MAX_VOTES' => 'Maximum exceeds total',
			'AP_POLL_TOTAL_LOWER_MAX_OPTS' => 'Options exceed total',
			'AP_POLL_END_INVALID' => 'Invalid end',
			'AP_POLL_START_INVALID' => 'Invalid start',
			'AP_VISIBILITY_PUBLIC' => 'Public',
			'AP_VISIBILITY_DEFAULT' => 'Default',
			'AP_VISIBILITY_VOTE_COMPLETED' => 'Completed',
			'AP_VISIBILITY_PRIVATE' => 'Private',
			'AP_VOTE_MODE_NO_CHANGE' => 'No change',
			'AP_VOTE_MODE_INCREMENTAL' => 'Incremental',
			'AP_VOTE_MODE_CHANGE' => 'Change',
			'AP_DELETED_USER' => 'Deleted user',
			'AP_RANK_INCREMENTAL_UNSUPPORTED' => 'Ranking cannot be incremental',
			'AP_RANK_POSITIONS_INVALID' => 'Invalid ranking positions',
			'AP_RANK_POINTS_INCOMPLETE' => 'Incomplete ranking points',
			'AP_RANK_POINTS_INVALID' => 'Invalid ranking points',
			'AP_RANK_POINTS_ORDER' => 'Ranking points out of order',
			'AP_POLL_VALUES_INVALID' => 'Invalid scoring values',
			'AP_POLL_TYPE_CHOICE' => 'Choice',
			'AP_POLL_TYPE_SCORING' => 'Scoring',
			'AP_POLL_TYPE_RANKING' => 'Ranking',
			'AP_SCORE_BREAKDOWN' => 'Vote breakdown',
			'AP_SCORE_RESULT_TOTAL' => 'Total',
			'AP_SCORE_RESULT_AVERAGE' => 'Average',
			'AP_RANK_BREAKDOWN' => 'Ranking breakdown',
			'AP_RANK_POSITION' => 'Position %d',
		);
		$user->method('lang')->willReturnCallback(function ($key) use ($user) {
			$args = func_get_args();
			if ($key === 'AP_SCORE_TOTAL')
			{
				return $args[1] . ($args[1] === 1 ? ' vote' : ' votes');
			}
			if ($key === 'AP_SCORE_DISTRIBUTION_ENTRY')
			{
				return $args[1] . ($args[1] === 1 ? ' vote' : ' votes') . ' of '
					. $args[2] . ($args[2] === 1 ? ' point' : ' points');
			}
			if ($key === 'AP_SCORE_AVERAGE')
			{
				return 'Average: ' . $args[1] . ' / ' . $args[2];
			}
			if ($key === 'AP_SCORE_RATINGS')
			{
				return $args[1] . ($args[1] === 1 ? ' rating' : ' ratings');
			}
			if ($key === 'AP_RANK_TOTAL')
			{
				return $args[1] . ($args[1] === 1 ? ' point' : ' points');
			}
			if ($key === 'AP_RANK_DISTRIBUTION_ENTRY')
			{
				return $args[1] . ($args[1] === 1 ? ' vote' : ' votes') . ' in position ' . $args[2];
			}
			if ($key === 'AP_RANK_POSITION')
			{
				return 'Position ' . $args[1];
			}
			return isset($user->lang[$key]) ? $user->lang[$key] : $key;
		});
		$user->method('format_date')->willReturnCallback(function ($timestamp, $format) {
			return gmdate($format, $timestamp);
		});
		$user->method('get_timestamp_from_format')->willReturnCallback(function ($format, $date) {
			$value = \DateTimeImmutable::createFromFormat('!' . $format, $date, new \DateTimeZone('UTC'));
			return $value ? $value->getTimestamp() : 0;
		});
		$auth = $this->createMock(\phpbb\auth\auth::class);
		$auth->method('acl_get')->willReturn((bool) $acl);
		if ($request === null)
		{
			$request = $this->createMock(\phpbb\request\request::class);
			$request->method('variable')->willReturnCallback(function ($name, $default) use ($request_values) {
				return array_key_exists($name, $request_values) ? $request_values[$name] : $default;
			});
			$request->method('is_set_post')->willReturnCallback(function ($name) use ($request_values) {
				return array_key_exists($name, $request_values);
			});
		}
		if ($dispatcher === null)
		{
			$dispatcher = $this->createMock(\phpbb\event\dispatcher_interface::class);
			$dispatcher->method('trigger_event')->willReturnArgument(1);
		}
		$controller_helper = $this->createMock(\phpbb\controller\helper::class);
		$controller_helper->method('route')->willReturn('/app.php/advancedpolls/infopoll/12');

		return new advancedpolls($db, $config, $template, $user, $auth, $request, $dispatcher, $controller_helper);
	}
}
