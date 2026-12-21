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
use wolfsblvt\advancedpolls\core\poll_options;

class poll_options_test extends TestCase
{
	public function test_option_values_are_validated()
	{
		$this->assertTrue(poll_options::is_valid_visibility(poll_options::VISIBILITY_PUBLIC));
		$this->assertTrue(poll_options::is_valid_visibility(poll_options::VISIBILITY_PRIVATE));
		$this->assertFalse(poll_options::is_valid_visibility(4));
		$this->assertTrue(poll_options::is_valid_vote_mode(poll_options::VOTE_MODE_INCREMENTAL));
		$this->assertFalse(poll_options::is_valid_vote_mode(-1));
	}

	public function test_public_results_are_always_visible()
	{
		$this->assertFalse(poll_options::results_are_hidden(poll_options::VISIBILITY_PUBLIC, false, false, false));
	}

	public function test_default_results_require_a_first_vote()
	{
		$this->assertTrue(poll_options::results_are_hidden(poll_options::VISIBILITY_DEFAULT, false, false, false));
		$this->assertFalse(poll_options::results_are_hidden(poll_options::VISIBILITY_DEFAULT, false, true, false));
	}

	public function test_vote_completed_results_require_all_votes()
	{
		$this->assertTrue(poll_options::results_are_hidden(poll_options::VISIBILITY_VOTE_COMPLETED, false, true, false));
		$this->assertFalse(poll_options::results_are_hidden(poll_options::VISIBILITY_VOTE_COMPLETED, false, true, true));
	}

	public function test_scoring_ballot_completes_when_points_or_capacity_are_exhausted()
	{
		$poll = [
			'wolfsblvt_poll_type' => poll_options::TYPE_SCORING,
			'poll_max_options' => 2,
			'wolfsblvt_poll_min_value' => 2,
			'wolfsblvt_poll_max_value' => 5,
			'wolfsblvt_poll_total_value' => 7,
		];
		$this->assertFalse(poll_options::votes_are_complete($poll, 1, 5));
		$this->assertFalse(poll_options::votes_are_complete($poll, 2, 6));
		$this->assertTrue(poll_options::votes_are_complete($poll, 2, 7));
		$poll['wolfsblvt_poll_total_value'] = 12;
		$this->assertTrue(poll_options::votes_are_complete($poll, 2, 10));
	}

	public function test_private_results_are_released_at_end_or_to_moderator()
	{
		$this->assertTrue(poll_options::results_are_hidden(poll_options::VISIBILITY_PRIVATE, false, true, true));
		$this->assertFalse(poll_options::results_are_hidden(poll_options::VISIBILITY_PRIVATE, true, false, false));
		$this->assertFalse(poll_options::results_are_hidden(poll_options::VISIBILITY_PRIVATE, false, false, false, true));
	}
}
