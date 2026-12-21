<?php
/**
 *
 * Advanced Polls
 *
 * @copyright (c) 2026 Leinad4Mind
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 */

namespace wolfsblvt\advancedpolls\core;

/**
 * Format additional question text without changing its stored definition.
 */
class question_text_formatter
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var multi_question_manager */
	protected $manager;

	public function __construct(\phpbb\config\config $config, \phpbb\auth\auth $auth, multi_question_manager $manager)
	{
		$this->config = $config;
		$this->auth = $auth;
		$this->manager = $manager;
	}

	public function permissions(array $topic): array
	{
		$allow_bbcode = false;
		$allow_images = false;
		if (!empty($this->config['allow_bbcode']) && $this->manager->is_post_bbcode_enabled((int) $topic['topic_first_post_id']))
		{
			$permissions = $this->auth->acl_raw_data_single_user((int) $topic['topic_poster']);
			$forum_permissions = $permissions[(int) $topic['forum_id']] ?? [];
			$allow_bbcode = (int) ($forum_permissions[$this->auth->acl_options['id']['f_bbcode']] ?? ACL_NEVER) === ACL_YES;
			$allow_images = $allow_bbcode && (int) ($forum_permissions[$this->auth->acl_options['id']['f_img']] ?? ACL_NEVER) === ACL_YES;
		}
		return [$allow_bbcode, $allow_images];
	}

	public function render(string $text, bool $allow_bbcode, bool $allow_images): string
	{
		if (!$allow_bbcode || strpos($text, '[') === false)
		{
			return utf8_htmlspecialchars(censor_text($text));
		}

		$text = utf8_htmlspecialchars($text);
		$uid = $bitfield = '';
		$flags = 0;
		generate_text_for_storage($text, $uid, $bitfield, $flags, true, false, false, $allow_images, false, false, !empty($this->config['allow_post_links']), 'poll');
		return generate_text_for_display($text, $uid, $bitfield, $flags, true);
	}
}
