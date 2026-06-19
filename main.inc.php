<?php
/*
Plugin Name: Community Upload Guard
Version: 0.1.0
Description: Prevent direct photo uploads into Community user root albums while preserving child album uploads.
Plugin URI: https://github.com/marcel/community_upload_guard
Author: Marcel with GitHub Copilot
Author URI: https://github.com
Has Settings: false
*/

defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

if (basename(dirname(__FILE__)) != 'community_upload_guard')
{
  add_event_handler('init', 'cug_plugin_path_error');

  function cug_plugin_path_error()
  {
    global $page;

    $page['errors'][] = 'Community Upload Guard folder name is incorrect. Rename it to "community_upload_guard".';
  }

  return;
}

define('COMMUNITY_UPLOAD_GUARD_ID', basename(dirname(__FILE__)));
define('COMMUNITY_UPLOAD_GUARD_PATH', PHPWG_PLUGINS_PATH . COMMUNITY_UPLOAD_GUARD_ID . '/');

include_once(COMMUNITY_UPLOAD_GUARD_PATH . 'include/functions.inc.php');

add_event_handler('init', 'cug_init');
add_event_handler('loc_end_index', 'cug_apply_upload_guard', EVENT_HANDLER_PRIORITY_NEUTRAL - 10);
add_event_handler('loc_end_index', 'cug_append_upload_guard_notice', EVENT_HANDLER_PRIORITY_NEUTRAL + 10);
