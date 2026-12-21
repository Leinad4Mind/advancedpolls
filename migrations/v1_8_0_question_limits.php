<?php
/**
 *
 * Advanced Polls
 *
 * @copyright (c) 2026 Leinad4Mind
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 *
 */

namespace wolfsblvt\advancedpolls\migrations;

class v1_8_0_question_limits extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\wolfsblvt\\advancedpolls\\migrations\\v1_7_2_poll_list_order'];
	}

	public function update_schema()
	{
		return [
			'add_columns' => [
				$this->table_prefix . 'advancedpolls_questions' => [
					'question_max_options' => ['UINT:3', 0],
				],
			],
		];
	}

	public function revert_schema()
	{
		return [
			'drop_columns' => [
				$this->table_prefix . 'advancedpolls_questions' => ['question_max_options'],
			],
		];
	}
}
