<?php
defined('BASEPATH') or exit('No direct script access allowed');
$CI = &get_instance();
$prefix = db_prefix();

$CI->db->query("CREATE TABLE IF NOT EXISTS `{$prefix}cmdpal_recent` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `staffid` INT UNSIGNED NOT NULL,
  `type` VARCHAR(40) NOT NULL,
  `url` VARCHAR(255) NOT NULL,
  `label` VARCHAR(255) NOT NULL,
  `sub` VARCHAR(255) DEFAULT NULL,
  `icon` VARCHAR(80) DEFAULT NULL,
  `opened_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_staff_url` (`staffid`, `url`),
  KEY `idx_staff_opened` (`staffid`, `opened_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

// Default global option for the keyboard shortcut: 'cmd_k' (also Ctrl+K).
// Accepted values: 'cmd_k', 'cmd_p', 'alt_k', 'alt_space', 'ctrl_space'.
if (!get_option('cmdpal_shortcut')) {
    add_option('cmdpal_shortcut', 'cmd_k');
}
