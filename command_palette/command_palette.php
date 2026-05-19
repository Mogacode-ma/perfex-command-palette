<?php
defined('BASEPATH') or exit('No direct script access allowed');
/*
Module Name: Command Palette
Description: Linear/Notion-style Cmd+K (Ctrl+K) command palette for Perfex CRM. Fuzzy-search clients, invoices, estimates, projects, tasks, tickets, leads, contracts, expenses. Quick actions to create new records or jump to common screens. Zero external dependencies — pure SQL + vanilla JS.
Author: MogaCode
Author URI: https://mogacode.ma
Module URI: https://github.com/onimperium/perfex-command-palette
Version: 1.0.1
Requires at least: 3.0.0
*/

define('CMDPAL_MODULE_NAME', 'command_palette');
define('CMDPAL_MODULE_VERSION', '1.0.1');

hooks()->add_action('admin_init', 'cmdpal_init');
hooks()->add_action('app_admin_head', 'cmdpal_admin_head');
hooks()->add_action('app_admin_footer', 'cmdpal_admin_footer');

function cmdpal_init()
{
    // No menu entry — purely a keyboard-triggered UI.
}

function cmdpal_admin_head()
{
    if (!is_staff_logged_in()) return;
    echo '<link rel="stylesheet" href="' . module_dir_url(CMDPAL_MODULE_NAME, 'assets/css/command_palette.css') . '?v=' . CMDPAL_MODULE_VERSION . '">';
}

function cmdpal_admin_footer()
{
    if (!is_staff_logged_in()) return;
    $CI = &get_instance();
    $CI->load->view(CMDPAL_MODULE_NAME . '/palette');
    echo '<script src="' . module_dir_url(CMDPAL_MODULE_NAME, 'assets/js/command_palette.js') . '?v=' . CMDPAL_MODULE_VERSION . '"></script>';
}

register_language_files(CMDPAL_MODULE_NAME, [CMDPAL_MODULE_NAME]);
