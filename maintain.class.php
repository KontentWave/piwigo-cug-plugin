<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

class community_upload_guard_maintain extends PluginMaintain
{
  function __construct($plugin_id)
  {
    parent::__construct($plugin_id);
  }

  function install($plugin_version, &$errors=array())
  {
  }

  function activate($plugin_version, &$errors=array())
  {
  }

  function deactivate()
  {
  }

  function update($old_version, $new_version, &$errors=array())
  {
    $this->install($new_version, $errors);
  }

  function uninstall()
  {
  }
}