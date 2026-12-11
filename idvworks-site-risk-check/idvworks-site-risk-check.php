<?php
/**
 * Plugin Name:       IDV-Works Site Risk Check
 * Plugin URI:        https://findrisk.com.ua/en/plugin
 * Description:       Checks your WordPress from the inside and shows what is worth fixing: changed files, old PHP, risky settings. Reads only, changes nothing.
 * Version:           0.3.1
 * Requires at least: 5.0
 * Requires PHP:      7.0
 * Author:            IDV-Works
 * Author URI:        https://idvworks.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       idvworks-site-risk-check
 * Domain Path:       /languages
 *
 * What this plugin promises, and what the tests in tests/ hold it to:
 *  - it writes nothing: no options, no tables, no files, no scheduled tasks;
 *  - its PHP makes no network requests. The administrator's BROWSER asks WordPress.org for the official checksums when
 *    they press "Check", and sends the data to findrisk.com.ua only when they enter a code and press "Send";
 *  - it opens no public address: everything is behind the administrator's capability and a nonce;
 *  - it does not run on the pages visitors see.
 *
 * @package Idvworks_Site_Risk_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Nothing of ours is loaded for a visitor. admin-ajax.php counts as the admin side.
if ( ! is_admin() ) {
	return;
}

define( 'IDVWORKS_SITE_RISK_CHECK_VERSION', '0.3.1' );
define( 'IDVWORKS_SITE_RISK_CHECK_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-idvworks-site-risk-check-mask.php';
require_once __DIR__ . '/includes/class-idvworks-site-risk-check-files.php';
require_once __DIR__ . '/includes/class-idvworks-site-risk-check-collector.php';
require_once __DIR__ . '/includes/class-idvworks-site-risk-check-texts.php';
require_once __DIR__ . '/includes/class-idvworks-site-risk-check-page.php';

Idvworks_Site_Risk_Check_Page::register();
