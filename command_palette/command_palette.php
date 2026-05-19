<?php
defined('BASEPATH') or exit('No direct script access allowed');
/*
Module Name: Command Palette
Description: Linear/Notion-style Cmd+K (Ctrl+K) command palette for Perfex CRM. Fuzzy-search across clients, invoices, estimates, proposals, credit notes, projects, tasks, tickets, leads, contracts, expenses — including deep matches in invoice line items, project notes, and ticket replies. Quick actions, server-side recent, configurable shortcut, hook for custom actions from other modules. Zero external dependencies.
Author: MogaCode
Author URI: https://mogacode.ma
Module URI: https://github.com/onimperium/perfex-command-palette
Version: 1.1.0
Requires at least: 3.0.0
*/

define('CMDPAL_MODULE_NAME', 'command_palette');
define('CMDPAL_MODULE_VERSION', '1.1.0');

hooks()->add_action('admin_init', 'cmdpal_init_menu');
hooks()->add_action('app_admin_head', 'cmdpal_admin_head');
hooks()->add_action('app_admin_footer', 'cmdpal_admin_footer');

function cmdpal_init_menu()
{
    $CI = &get_instance();
    if (is_admin()) {
        $CI->app_menu->add_setup_menu_item('command_palette_settings', [
            'name'     => _l('cmdpal_settings_menu'),
            'href'     => admin_url('command_palette/settings'),
            'position' => 50,
            'icon'     => 'fa-solid fa-keyboard',
        ]);
    }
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
    $CI->load->view(CMDPAL_MODULE_NAME . '/palette', [
        'shortcut' => get_option('cmdpal_shortcut') ?: 'cmd_k',
    ]);
    echo '<script src="' . module_dir_url(CMDPAL_MODULE_NAME, 'assets/js/command_palette.js') . '?v=' . CMDPAL_MODULE_VERSION . '"></script>';
}

register_activation_hook(CMDPAL_MODULE_NAME, 'cmdpal_activation_hook');
function cmdpal_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

register_language_files(CMDPAL_MODULE_NAME, [CMDPAL_MODULE_NAME]);
