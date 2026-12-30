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
use wolfsblvt\advancedpolls\controller\multi_question;
use wolfsblvt\advancedpolls\core\multi_question_manager;

class multi_question_controller_test extends TestCase
{
	public function test_ballots_require_a_visible_open_topic_and_forum_access()
	{
		$visibility = $this->createMock(\phpbb\content_visibility::class);
		$visibility->method('is_visible')->willReturnCallback(static function ($type, $forum_id, $topic) {
			return !empty($topic['topic_visibility']);
		});
		$auth = $this->createMock(\phpbb\auth\auth::class);
		$auth->method('acl_get')->willReturn(true);
		$user = $this->createMock(\phpbb\user::class);
		$user->data = array('is_bot' => false);
		$controller = new multi_question(
			$this->createMock(\phpbb\db\driver\driver_interface::class),
			$auth,
			$user,
			$this->createMock(\phpbb\request\request_interface::class),
			new \phpbb\config\config(array()),
			$this->createMock(multi_question_manager::class),
			'phpbb_',
			$visibility
		);
		$can_vote = new \ReflectionMethod($controller, 'can_vote');
		$can_vote->setAccessible(true);

		$topic = [
			'forum_id' => 2,
			'forum_status' => 0,
			'topic_status' => 0,
			'topic_visibility' => 1,
			'poll_start' => time(),
			'poll_length' => 0,
		];
		$this->assertTrue($can_vote->invoke($controller, $topic));
		$this->assertFalse($can_vote->invoke($controller, $topic + ['wolfsblvt_poll_scheduled_start' => time() + 3600]));
		$this->assertFalse($can_vote->invoke($controller, ['topic_visibility' => 0] + $topic));
		$topic['forum_password'] = 'protected';
		$this->assertFalse($can_vote->invoke($controller, $topic));
		$this->assertTrue($can_vote->invoke($controller, $topic + ['unlocked_forum' => 2]));
	}
}
