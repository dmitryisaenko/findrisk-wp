<?php
/**
 * The words of the page. English here, translations in languages/.
 *
 * @package Idvworks_Site_Risk_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every phrase in one place: the page and the script take them by name.
 */
final class Idvworks_Site_Risk_Check_Texts {

	const FOR_SCRIPT = array(
		'working',
		'collected',
		'collect_fail',
		'sending',
		'sent',
		'bad_code',
		'too_many',
		'refused',
		'no_connection',
		'row_wordpress',
		'row_php',
		'row_database',
		'row_plugins',
		'row_themes',
		'row_core',
		'row_uploads',
		'row_admins',
		'switched_off',
		'no_version',
		'off',
		'found_none',
		'found_some',
		'not_all',
		'sev_high',
		'sev_medium',
		'sev_low',
		'is_ok',
		'is_unknown',
		'ended_on',
		'more',
		'comparing',
		'problems',
		'checks',
	);

	/**
	 * The words of the current user's dashboard.
	 *
	 * @return array<string, mixed>
	 */
	private static function all() {
		return array(
			'open'          => __( 'Open', 'idvworks-site-risk-check' ),
			'lead'          => __( 'The plugin checks your website from the inside and shows at once what is worth fixing. It only reads. The collected data stays on your website until you send it yourself for a FindRisk report.', 'idvworks-site-risk-check' ),
			'reads_title'   => __( 'What the plugin reads', 'idvworks-site-risk-check' ),
			'never_title'   => __( 'What the plugin does not do', 'idvworks-site-risk-check' ),
			'reads'         => array(
				__( 'the versions of WordPress, PHP and the database;', 'idvworks-site-risk-check' ),
				__( 'the list of plugins and themes with their versions, switched off ones too;', 'idvworks-site-risk-check' ),
				__( 'checksums of WordPress\' own files, to find changed and extra ones;', 'idvworks-site-risk-check' ),
				__( 'names of PHP files in the uploads folder: normally there are none;', 'idvworks-site-risk-check' ),
				__( 'a few settings: debug mode, editing files from the dashboard, user registration;', 'idvworks-site-risk-check' ),
				__( 'how many administrators there are and when they were created. Logins are hidden: "dmytro" becomes "d***o".', 'idvworks-site-risk-check' ),
			),
			'never'         => array(
				__( 'it does not change, delete or write anything on your website;', 'idvworks-site-risk-check' ),
				__( 'it does not read passwords, keys or the wp-config.php file;', 'idvworks-site-risk-check' ),
				__( 'it does not read posts, orders, messages or customers\' data;', 'idvworks-site-risk-check' ),
				__( 'it does not run on the pages your visitors see;', 'idvworks-site-risk-check' ),
				__( 'it does not start by itself and does not open access to your website;', 'idvworks-site-risk-check' ),
				__( 'it sends the collected data nowhere except findrisk.com.ua, and only when you press the button. Your browser asks WordPress.org only for checksums of files and names the version and language of WordPress for that.', 'idvworks-site-risk-check' ),
			),
			'no_script'     => __( 'Please switch JavaScript on in your browser to use this page.', 'idvworks-site-risk-check' ),
			'step_collect'  => __( 'Check the website', 'idvworks-site-risk-check' ),
			'collect_note'  => __( 'This takes from a few seconds to a few minutes. Keep the page open. To compare the WordPress files, your browser asks WordPress.org for their checksums.', 'idvworks-site-risk-check' ),
			'collect'       => __( 'Check', 'idvworks-site-risk-check' ),
			'step_look'     => __( 'What was collected', 'idvworks-site-risk-check' ),
			'look_note'     => __( 'This data stays on your website. If you send it, exactly this will be sent, and nothing else.', 'idvworks-site-risk-check' ),
			'show_all'      => __( 'Show all the data', 'idvworks-site-risk-check' ),
			'step_send'     => __( 'Report by FindRisk', 'idvworks-site-risk-check' ),
			'send_note'     => __( 'The plugin does not know the vulnerabilities of plugins and themes and does not see your website from outside: FindRisk does that. If you have a code from your FindRisk account, send the data, and the report will become more exact. The code works once. Your browser sends the data, the code is not stored on your website\'s server.', 'idvworks-site-risk-check' ),
			'code'          => __( 'Code from your account', 'idvworks-site-risk-check' ),
			'send'          => __( 'Send', 'idvworks-site-risk-check' ),
			'save'          => __( 'Save as a file', 'idvworks-site-risk-check' ),
			'step_delete'   => __( 'The data has been received', 'idvworks-site-risk-check' ),
			'delete_note'   => __( 'The result will appear in your report. If you no longer need the plugin, you can delete it: nothing stays on your website.', 'idvworks-site-risk-check' ),
			'to_plugins'    => __( 'To the list of plugins', 'idvworks-site-risk-check' ),
			/* translators: %s: how many files were read so far */
			'working'       => __( 'Reading files: %s', 'idvworks-site-risk-check' ),
			'collected'     => __( 'Done. See the result below.', 'idvworks-site-risk-check' ),
			'collect_fail'  => __( 'The check did not work. Reload the page and try again.', 'idvworks-site-risk-check' ),
			'sending'       => __( 'Sending...', 'idvworks-site-risk-check' ),
			'sent'          => __( 'The data has been received. The result will appear in your report.', 'idvworks-site-risk-check' ),
			'bad_code'      => __( 'The code did not work: check it or get a new one in your account.', 'idvworks-site-risk-check' ),
			'too_many'      => __( 'Too many attempts. Please wait a few minutes.', 'idvworks-site-risk-check' ),
			'refused'       => __( 'FindRisk did not accept the data. Save it as a file and upload it in your account.', 'idvworks-site-risk-check' ),
			'no_connection' => __( 'FindRisk could not be reached. Save the data as a file and upload it in your account.', 'idvworks-site-risk-check' ),
			'row_wordpress' => 'WordPress',
			'row_php'       => 'PHP',
			'row_database'  => __( 'Database', 'idvworks-site-risk-check' ),
			'row_plugins'   => __( 'Plugins', 'idvworks-site-risk-check' ),
			'row_themes'    => __( 'Themes', 'idvworks-site-risk-check' ),
			'row_core'      => __( 'WordPress files', 'idvworks-site-risk-check' ),
			'row_uploads'   => __( 'PHP files in uploads', 'idvworks-site-risk-check' ),
			'row_admins'    => __( 'Administrators', 'idvworks-site-risk-check' ),
			/* translators: 1: how many plugins or themes, 2: how many of them are off */
			'switched_off'  => __( '%1$s, switched off: %2$s', 'idvworks-site-risk-check' ),
			'no_version'    => __( 'no version', 'idvworks-site-risk-check' ),
			'off'           => __( 'switched off', 'idvworks-site-risk-check' ),
			'step_found'    => __( 'What was found', 'idvworks-site-risk-check' ),
			'found_none'    => __( 'No problems found.', 'idvworks-site-risk-check' ),
			/* translators: %s: a number */
			'found_some'    => __( 'Problems found: %s.', 'idvworks-site-risk-check' ),
			'not_all'       => __( 'Not everything was checked, see below.', 'idvworks-site-risk-check' ),
			'limits'        => __( 'This is only a look from the inside. "No problems found" does not mean that the website is safe.', 'idvworks-site-risk-check' ),
			'sev_high'      => __( 'As soon as possible', 'idvworks-site-risk-check' ),
			'sev_medium'    => __( 'This week', 'idvworks-site-risk-check' ),
			'sev_low'       => __( 'Later', 'idvworks-site-risk-check' ),
			/* translators: %s: names of checks, separated by commas */
			'is_ok'         => __( 'All right: %s.', 'idvworks-site-risk-check' ),
			/* translators: %s: names of checks, separated by commas */
			'is_unknown'    => __( 'Not checked: %s.', 'idvworks-site-risk-check' ),
			/* translators: %s: a date */
			'ended_on'      => __( 'support ended on %s', 'idvworks-site-risk-check' ),
			/* translators: %s: a number */
			'more'          => __( 'and %s more', 'idvworks-site-risk-check' ),
			'cabinet'       => __( 'Get a code in your FindRisk account', 'idvworks-site-risk-check' ),
			'about'         => __( 'About FindRisk', 'idvworks-site-risk-check' ),
			'terms'         => __( 'Public offer', 'idvworks-site-risk-check' ),
			'comparing'     => __( 'Comparing the WordPress files...', 'idvworks-site-risk-check' ),
			'problems'      => array(
				'core-changed' => array(
					__( 'WordPress\' own files were changed', 'idvworks-site-risk-check' ),
					__( 'Reinstall the same version of WordPress and ask your developer to find out who changed these files and why.', 'idvworks-site-risk-check' ),
				),
				'core-extra' => array(
					__( 'There are extra PHP files among the WordPress files', 'idvworks-site-risk-check' ),
					__( 'Ask your developer to look at these files and delete those the website does not need.', 'idvworks-site-risk-check' ),
				),
				'core-mismatch' => array(
					__( 'The WordPress files do not match its version', 'idvworks-site-risk-check' ),
					__( 'Reinstall WordPress on the "Updates" page of the dashboard.', 'idvworks-site-risk-check' ),
				),
				'uploads-php' => array(
					__( 'There are PHP files in the uploads folder', 'idvworks-site-risk-check' ),
					__( 'Ask your developer to look at these files and to forbid running PHP in the uploads folder.', 'idvworks-site-risk-check' ),
				),
				'open-registration' => array(
					__( 'Anyone can register and gets more rights than they should', 'idvworks-site-risk-check' ),
					__( 'Turn open registration off, or give new users the "Subscriber" role.', 'idvworks-site-risk-check' ),
				),
				'debug-display' => array(
					__( 'Debug mode shows errors to visitors', 'idvworks-site-risk-check' ),
					__( 'Turn debug mode off: ask your developer to set WP_DEBUG to false.', 'idvworks-site-risk-check' ),
				),
				'debug-on' => array(
					__( 'Debug mode is on', 'idvworks-site-risk-check' ),
					__( 'If your developer is not looking for anything on the website now, turn this mode off.', 'idvworks-site-risk-check' ),
				),
				'file-editor' => array(
					__( 'The website\'s files can be edited right from the dashboard', 'idvworks-site-risk-check' ),
					__( 'Turn the file editor off: one line in wp-config.php.', 'idvworks-site-risk-check' ),
				),
				'updates-off' => array(
					__( 'Automatic updates are switched off', 'idvworks-site-risk-check' ),
					__( 'Turn automatic security updates on, or agree who updates the website every week.', 'idvworks-site-risk-check' ),
				),
				'admin-login' => array(
					__( 'An administrator is called "admin"', 'idvworks-site-risk-check' ),
					__( 'Create an administrator with another sign-in name and delete "admin".', 'idvworks-site-risk-check' ),
				),
				'unused-plugins' => array(
					__( 'Switched off plugins are still on the website', 'idvworks-site-risk-check' ),
					__( 'Delete the plugins the website does not use: switching them off is not enough.', 'idvworks-site-risk-check' ),
				),
				'php-ended' => array(
					__( 'This PHP version no longer gets security fixes', 'idvworks-site-risk-check' ),
					__( 'Move to a newer PHP version in the hosting panel, after checking the website on a copy.', 'idvworks-site-risk-check' ),
				),
				'database-ended' => array(
					__( 'This database version no longer gets security fixes', 'idvworks-site-risk-check' ),
					__( 'Ask the hosting whether it fixes this version by itself and when it will move to a newer one.', 'idvworks-site-risk-check' ),
				),
			),
			'checks'        => array(
				'files'        => _x( 'WordPress files', 'name of a check, in the middle of a sentence', 'idvworks-site-risk-check' ),
				'uploads'      => __( 'uploads folder', 'idvworks-site-risk-check' ),
				'registration' => __( 'registration', 'idvworks-site-risk-check' ),
				'debug'        => __( 'debug mode', 'idvworks-site-risk-check' ),
				'editor'       => __( 'file editor', 'idvworks-site-risk-check' ),
				'updates'      => __( 'automatic updates', 'idvworks-site-risk-check' ),
				'admin'        => __( 'administrator\'s name', 'idvworks-site-risk-check' ),
				'unused'       => __( 'switched off plugins', 'idvworks-site-risk-check' ),
				'php'          => __( 'PHP version', 'idvworks-site-risk-check' ),
				'database'     => __( 'database version', 'idvworks-site-risk-check' ),
			),
		);
	}

	/**
	 * The translation that comes with the plugin; WordPress prefers its own from WordPress.org when there is one.
	 */
	public static function load() {
		// Since WordPress 4.6 the directory's translations load by themselves, but ours is needed without the directory too.
		load_plugin_textdomain( 'idvworks-site-risk-check', false, dirname( plugin_basename( IDVWORKS_SITE_RISK_CHECK_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
	}

	/**
	 * One phrase.
	 *
	 * @param string $key Its name.
	 * @return string
	 */
	public static function get( $key ) {
		$all = self::all();

		return $all[ $key ];
	}

	/**
	 * A list of phrases.
	 *
	 * @param string $key Its name.
	 * @return string[]
	 */
	public static function items( $key ) {
		$all = self::all();

		return $all[ $key ];
	}

	/**
	 * A page of our website in the same language.
	 *
	 * @param string $page Its name, '' for the first one.
	 * @return string
	 */
	public static function site( $page ) {
		return rtrim( 'https://findrisk.com.ua/' . ( 0 === strpos( (string) get_user_locale(), 'uk' ) ? '' : 'en/' ) . $page, '/' );
	}

	/**
	 * The account on our website: one address for every language.
	 *
	 * @return string
	 */
	public static function cabinet() {
		return 'https://findrisk.com.ua/cabinet';
	}

	/**
	 * The phrases the script shows.
	 *
	 * @return array<string, string>
	 */
	public static function for_script() {
		return array_intersect_key( self::all(), array_flip( self::FOR_SCRIPT ) );
	}
}
