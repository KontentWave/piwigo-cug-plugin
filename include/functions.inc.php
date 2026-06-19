<?php
defined('COMMUNITY_UPLOAD_GUARD_PATH') or die('Hacking attempt!');

function cug_init()
{
  load_language('plugin.lang', COMMUNITY_UPLOAD_GUARD_PATH);
}

function cug_is_community_add_photos_page()
{
  global $page, $tokens;

  if (defined('IN_ADMIN') and IN_ADMIN)
  {
    return false;
  }

  if (isset($page['section']) and 'add_photos' === $page['section'])
  {
    return true;
  }

  return isset($tokens[0]) and 'add_photos' === $tokens[0];
}

function cug_current_user_can_bypass_guard()
{
  if (function_exists('is_webmaster') and is_webmaster())
  {
    return true;
  }

  return function_exists('is_admin') and is_admin();
}

function cug_normalize_category_ids($category_ids)
{
  $normalized = array();

  foreach ((array) $category_ids as $category_id)
  {
    $category_id = (int) $category_id;

    if ($category_id > 0 and !in_array($category_id, $normalized, true))
    {
      $normalized[] = $category_id;
    }
  }

  return $normalized;
}

function cug_get_user_root_album_ids($user_id)
{
  $user_id = (int) $user_id;

  if ($user_id <= 0)
  {
    return array();
  }

  $query = '
SELECT id
  FROM '.CATEGORIES_TABLE.'
  WHERE community_user = '.$user_id.'
;';

  return cug_normalize_category_ids(array_from_query($query, 'id'));
}

function cug_filter_upload_categories_by_roots($upload_category_ids, $root_album_ids)
{
  $upload_category_ids = cug_normalize_category_ids($upload_category_ids);
  $root_album_ids = cug_normalize_category_ids($root_album_ids);

  if (empty($upload_category_ids) or empty($root_album_ids))
  {
    return $upload_category_ids;
  }

  return array_values(array_diff($upload_category_ids, $root_album_ids));
}

function cug_filter_upload_categories($upload_category_ids, $user_id)
{
  return cug_filter_upload_categories_by_roots(
    $upload_category_ids,
    cug_get_user_root_album_ids($user_id)
  );
}

function cug_apply_upload_guard()
{
  global $user, $page;

  if (!cug_is_community_add_photos_page())
  {
    return;
  }

  if (!defined('COMMUNITY_ID'))
  {
    return;
  }

  if (cug_current_user_can_bypass_guard())
  {
    return;
  }

  if (empty($user['community_permissions']) or !isset($user['community_permissions']['upload_categories']))
  {
    return;
  }

  $before = cug_normalize_category_ids($user['community_permissions']['upload_categories']);
  $root_album_ids = cug_get_user_root_album_ids((int) $user['id']);
  $after = cug_filter_upload_categories_by_roots($before, $root_album_ids);

  $page['community_upload_guard'] = array(
    'root_album_ids' => $root_album_ids,
    'removed_root_ids' => array_values(array_intersect($before, $root_album_ids)),
    'upload_categories_before' => $before,
    'upload_categories_after' => $after,
    'category_id_adjusted' => false,
    'has_available_targets' => count($after) > 0,
  );

  if ($before === $after)
  {
    return;
  }

  $user['community_permissions']['upload_categories'] = $after;

  if (isset($_GET['category_id']))
  {
    $requested_category_id = (int) $_GET['category_id'];

    if (!in_array($requested_category_id, $after, true))
    {
      if (!empty($after))
      {
        $_GET['category_id'] = $after[0];
        $_REQUEST['category_id'] = $after[0];
      }
      else
      {
        unset($_GET['category_id'], $_REQUEST['category_id']);
      }

      $page['community_upload_guard']['category_id_adjusted'] = true;
    }
  }
}

function cug_append_upload_guard_notice()
{
  global $page;

  if (!cug_is_community_add_photos_page())
  {
    return;
  }

  if (empty($page['community_upload_guard']['removed_root_ids']))
  {
    return;
  }

  if (!isset($page['infos']) or !is_array($page['infos']))
  {
    $page['infos'] = array();
  }

  if (empty($page['community_upload_guard']['has_available_targets']))
  {
    $page['infos'][] = cug_localized_notice('Your main album is a container. Please create or choose one of its subalbums for photo uploads.');
    return;
  }

  $page['infos'][] = cug_localized_notice('Your main album is a container. Please choose one of its subalbums for photo uploads.');

  if (!empty($page['community_upload_guard']['category_id_adjusted']))
  {
    $page['infos'][] = cug_localized_notice('The requested upload target was adjusted to the first allowed subalbum.');
  }
}

function cug_localized_notice($message_key)
{
  global $user;

  $message = l10n($message_key);
  $language = isset($user['language']) ? $user['language'] : '';

  $font_styles = array(
    'ru_RU' => 'font-family: "Noto Sans", "DejaVu Sans", "Segoe UI", Arial, sans-serif;',
    'uk_UA' => 'font-family: "Noto Sans", "DejaVu Sans", "Segoe UI", Arial, sans-serif;',
    'zh_CN' => 'font-family: "Noto Sans CJK SC", "Noto Sans SC", "Microsoft YaHei", "PingFang SC", "Heiti SC", SimSun, sans-serif;',
  );

  if (!isset($font_styles[$language]))
  {
    return $message;
  }

  $lang_attr = substr($language, 0, 2);

  return sprintf(
    '<span lang="%s" style="%s">%s</span>',
    $lang_attr,
    $font_styles[$language],
    $message
  );
}