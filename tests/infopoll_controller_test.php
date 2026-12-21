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
use wolfsblvt\advancedpolls\controller\infopoll;

class infopoll_controller_test extends TestCase
{
	public function test_non_ajax_request_is_rejected_without_querying_topic()
	{
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->expects($this->never())->method('sql_query');
		$request = $this->createMock(\phpbb\request\request_interface::class);
		$request->method('is_ajax')->willReturn(false);
		$controller = $this->controller($db, $this->createMock(\phpbb\auth\auth::class), $request);

		$response = $controller->details(12);

		$this->assertSame(400, $response->getStatusCode());
		$this->assertSame(array('error' => 'Invalid operation'), json_decode($response->getContent(), true));
		$this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
		$this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
		$this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
	}

	public function test_ajax_request_requires_read_and_moderator_voter_permissions()
	{
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->expects($this->once())
			->method('sql_query')
			->with($this->stringContains('WHERE t.topic_id = 12'))
			->willReturn(true);
		$db->expects($this->once())->method('sql_fetchrow')->with(true)->willReturn(array(
			'topic_id' => 12,
			'forum_id' => 2,
			'topic_first_post_id' => 24,
			'poll_title' => 'Question',
			'poll_max_options' => 1,
			'wolfsblvt_poll_max_value' => 1,
		));
		$db->expects($this->once())->method('sql_freeresult')->with(true);

		$auth = $this->createMock(\phpbb\auth\auth::class);
		$auth->expects($this->exactly(2))
			->method('acl_get')
			->willReturnCallback(function ($permission, $forum_id) {
				$this->assertSame(2, $forum_id);
				return $permission === 'f_read';
			});
		$request = $this->createMock(\phpbb\request\request_interface::class);
		$request->method('is_ajax')->willReturn(true);
		$controller = $this->controller($db, $auth, $request);

		$response = $controller->details(12);

		$this->assertSame(403, $response->getStatusCode());
		$this->assertSame(array('error' => 'Not authorised'), json_decode($response->getContent(), true));
	}

	public function test_scheduled_poll_details_are_not_exposed_before_start()
	{
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->expects($this->once())->method('sql_query')->willReturn(true);
		$db->expects($this->once())->method('sql_fetchrow')->willReturn(array(
			'topic_id' => 12,
			'forum_id' => 2,
			'topic_first_post_id' => 24,
			'poll_title' => 'Secret future question',
			'poll_max_options' => 1,
			'wolfsblvt_poll_scheduled_start' => time() + 3600,
		));
		$db->expects($this->once())->method('sql_freeresult')->with(true);
		$auth = $this->createMock(\phpbb\auth\auth::class);
		$auth->expects($this->never())->method('acl_get');
		$request = $this->createMock(\phpbb\request\request_interface::class);
		$request->method('is_ajax')->willReturn(true);

		$response = ($this->controller($db, $auth, $request))->details(12);

		$this->assertSame(404, $response->getStatusCode());
		$this->assertSame(array('error' => 'No topic'), json_decode($response->getContent(), true));
	}

	public function test_topic_visibility_is_required_before_loading_voter_information()
	{
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->expects($this->once())->method('sql_query')->willReturn(true);
		$db->expects($this->once())->method('sql_fetchrow')->willReturn([
			'topic_id' => 12,
			'forum_id' => 2,
			'topic_poster' => 7,
			'topic_visibility' => ITEM_APPROVED,
			'poll_title' => 'Question',
		]);
		$auth = $this->createMock(\phpbb\auth\auth::class);
		$auth->method('acl_get')->willReturn(true);
		$request = $this->createMock(\phpbb\request\request_interface::class);
		$request->method('is_ajax')->willReturn(true);
		$visibility = $this->createMock(\phpbb\content_visibility::class);
		$visibility->expects($this->once())->method('is_visible')->with('topic', 2, $this->isType('array'))->willReturn(false);
		$response = $this->controller($db, $auth, $request, $visibility)->details(12);
		$this->assertSame(403, $response->getStatusCode());
	}

	public function test_password_protected_forum_requires_existing_session_access()
	{
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->expects($this->exactly(2))->method('sql_query')->willReturn(true);
		$db->expects($this->exactly(2))->method('sql_fetchrow')->willReturnOnConsecutiveCalls([
			'topic_id' => 12,
			'forum_id' => 2,
			'topic_poster' => 7,
			'topic_visibility' => ITEM_APPROVED,
			'poll_title' => 'Question',
			'forum_password' => 'configured',
		], false);
		$db->expects($this->once())->method('sql_escape')->with('test-session')->willReturn('test-session');
		$auth = $this->createMock(\phpbb\auth\auth::class);
		$auth->method('acl_get')->willReturn(true);
		$request = $this->createMock(\phpbb\request\request_interface::class);
		$request->method('is_ajax')->willReturn(true);
		$visibility = $this->createMock(\phpbb\content_visibility::class);
		$visibility->method('is_visible')->willReturn(true);
		$user = $this->user();
		$user->data = ['user_id' => 8];
		$user->session_id = 'test-session';
		$response = $this->controller($db, $auth, $request, $visibility, $user)->details(12);
		$this->assertSame(403, $response->getStatusCode());
	}

	private function controller($db, $auth, $request, $visibility = null, $user = null)
	{
		return new infopoll($db, $auth, $user ?: $this->user(), $request,
			$this->createMock(\wolfsblvt\advancedpolls\core\multi_question_manager::class),
			$this->createMock(\wolfsblvt\advancedpolls\core\question_text_formatter::class),
			$visibility ?: $this->createMock(\phpbb\content_visibility::class));
	}

	private function user()
	{
		$user = $this->createMock(\phpbb\user::class);
		$user->lang = array(
			'NO_AUTH_OPERATION' => 'Invalid operation',
			'NO_TOPIC' => 'No topic',
			'NOT_AUTHORISED' => 'Not authorised',
		);

		return $user;
	}
}
