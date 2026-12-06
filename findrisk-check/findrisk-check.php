<?php
/**
 * Plugin Name:       FindRisk Check
 * Plugin URI:        https://findrisk.com.ua/en/plugin
 * Description:       Checks your WordPress from the inside and shows what is worth fixing: changed files, old PHP, risky settings. Reads only, changes nothing.
 * Version:           0.2.5
 * Requires at least: 5.0
 * Requires PHP:      7.0
 * Author:            FindRisk
 * Author URI:        https://findrisk.com.ua/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       findrisk-check
 * Domain Path:       /languages
 *
 * What this plugin promises, and what the tests in tests/ hold it to:
 *  - it writes nothing: no options, no tables, no files, no scheduled tasks;
 *  - its PHP makes no network requests. The administrator's BROWSER asks WordPress.org for the official checksums when
 *    they press "Check", and sends the data to findrisk.com.ua only when they enter a code and press "Send";
 *  - it opens no public address: everything is behind the administrator's capability and a nonce;
 *  - it does not run on the pages visitors see.
 *
 * @package FindRisk_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Nothing of ours is loaded for a visitor. admin-ajax.php counts as the admin side.
if ( ! is_admin() ) {
	return;
}

define( 'FINDRISK_CHECK_VERSION', '0.2.5' );
define( 'FINDRISK_CHECK_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-findrisk-check-mask.php';
require_once __DIR__ . '/includes/class-findrisk-check-files.php';
require_once __DIR__ . '/includes/class-findrisk-check-collector.php';
require_once __DIR__ . '/includes/class-findrisk-check-texts.php';
require_once __DIR__ . '/includes/class-findrisk-check-page.php';

FindRisk_Check_Page::register();
