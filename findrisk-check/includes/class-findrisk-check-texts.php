<?php
/**
 * The words of the page. English here, translations in languages/.
 *
 * @package FindRisk_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every phrase in one place: the page and the script take them by name.
 */
final class FindRisk_Check_Texts {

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
			'open'          => __( 'Open', 'findrisk-check' ),
			'lead'          => __( 'The plugin checks your website from the inside and shows at once what is worth fixing. It only reads. The collected data stays on your website until you send it yourself for a FindRisk report.', 'findrisk-check' ),
			'reads_title'   => __( 'What the plugin reads', 'findrisk-check' ),
			'never_title'   => __( 'What the plugin does not do', 'findrisk-check' ),
			'reads'         => array(
				__( 'the versions of WordPress, PHP and the database;', 'findrisk-check' ),
				__( 'the list of plugins and themes with their versions, switched off ones too;', 'findrisk-check' ),
				__( 'checksums of WordPress\' own files, to find changed and extra ones;', 'findrisk-check' ),
				__( 'names of PHP files in the uploads folder: normally there are none;', 'findrisk-check' ),
				__( 'a few settings: debug mode, editing files from the dashboard, user registration;', 'findrisk-check' ),
				__( 'how many administrators there are and when they were created. Logins are hidden: "dmytro" becomes "d***o".', 'findrisk-check' ),
			),
			'never'         => array(
				__( 'it does not change, delete or write anything on your website;', 'findrisk-check' ),
				__( 'it does not read passwords, keys or the wp-config.php file;', 'findrisk-check' ),
				__( 'it does not read posts, orders, messages or customers\' data;', 'findrisk-check' ),
				__( 'it does not run on the pages your visitors see;', 'findrisk-check' ),
				__( 'it does not start by itself and does not open access to your website;', 'findrisk-check' ),
				__( 'it sends the collected data nowhere except findrisk.com.ua, and only when you press the button. Your browser asks WordPress.org only for checksums of files and names the version and language of WordPress for that.', 'findrisk-check' ),
			),
			'no_script'     => __( 'Please switch JavaScript on in your browser to use this page.', 'findrisk-check' ),
			'step_collect'  => __( 'Check the website', 'findrisk-check' ),
			'collect_note'  => __( 'This takes from a few seconds to a few minutes. Keep the page open. To compare the WordPress files, your browser asks WordPress.org for their checksums.', 'findrisk-check' ),
			'collect'       => __( 'Check', 'findrisk-check' ),
			'step_look'     => __( 'What was collected', 'findrisk-check' ),
			'look_note'     => __( 'This data stays on your website. If you send it, exactly this will be sent, and nothing else.', 'findrisk-check' ),
			'show_all'      => __( 'Show all the data', 'findrisk-check' ),
			'step_send'     => __( 'Report by FindRisk', 'findrisk-check' ),
			'send_note'     => __( 'The plugin does not know the vulnerabilities of plugins and themes and does not see your website from outside: FindRisk does that. If you have a code from your FindRisk account, send the data, and the report will become more exact. The code works once. Your browser sends the data, the code is not stored on your website\'s server.', 'findrisk-check' ),
			'code'          => __( 'Code from your account', 'findrisk-check' ),
			'send'          => __( 'Send', 'findrisk-check' ),
			'save'          => __( 'Save as a file', 'findrisk-check' ),
			'step_delete'   => __( 'The data has been received', 'findrisk-check' ),
			'delete_note'   => __( 'The result will appear in your report. If you no longer need the plugin, you can delete it: nothing stays on your website.', 'findrisk-check' ),
			'to_plugins'    => __( 'To the list of plugins', 'findrisk-check' ),
			/* translators: %s: how many files were read so far */
			'working'       => __( 'Reading files: %s', 'findrisk-check' ),
			'collected'     => __( 'Done. See the result below.', 'findrisk-check' ),
			'collect_fail'  => __( 'The check did not work. Reload the page and try again.', 'findrisk-check' ),
			'sending'       => __( 'Sending...', 'findrisk-check' ),
			'sent'          => __( 'The data has been received. The result will appear in your report.', 'findrisk-check' ),
			'bad_code'      => __( 'The code did not work: check it or get a new one in your account.', 'findrisk-check' ),
			'too_many'      => __( 'Too many attempts. Please wait a few minutes.', 'findrisk-check' ),
			'refused'       => __( 'FindRisk did not accept the data. Save it as a file and upload it in your account.', 'findrisk-check' ),
			'no_connection' => __( 'FindRisk could not be reached. Save the data as a file and upload it in your account.', 'findrisk-check' ),
			'row_wordpress' => 'WordPress',
			'row_php'       => 'PHP',
			'row_database'  => __( 'Database', 'findrisk-check' ),
			'row_plugins'   => __( 'Plugins', 'findrisk-check' ),
			'row_themes'    => __( 'Themes', 'findrisk-check' ),
			'row_core'      => __( 'WordPress files', 'findrisk-check' ),
			'row_uploads'   => __( 'PHP files in uploads', 'findrisk-check' ),
			'row_admins'    => __( 'Administrators', 'findrisk-check' ),
			/* translators: 1: how many plugins or themes, 2: how many of them are off */
			'switched_off'  => __( '%1$s, switched off: %2$s', 'findrisk-check' ),
			'no_version'    => __( 'no version', 'findrisk-check' ),
			'off'           => __( 'switched off', 'findrisk-check' ),
			'step_found'    => __( 'What was found', 'findrisk-check' ),
			'found_none'    => __( 'No problems found.', 'findrisk-check' ),
			/* translators: %s: a number */
			'found_some'    => __( 'Problems found: %s.', 'findrisk-check' ),
			'not_all'       => __( 'Not everything was checked, see below.', 'findrisk-check' ),
			'limits'        => __( 'This is only a look from the inside. "No problems found" does not mean that the website is safe.', 'findrisk-check' ),
			'sev_high'      => __( 'As soon as possible', 'findrisk-check' ),
			'sev_medium'    => __( 'This week', 'findrisk-check' ),
			'sev_low'       => __( 'Later', 'findrisk-check' ),
			/* translators: %s: names of checks, separated by commas */
			'is_ok'         => __( 'All right: %s.', 'findrisk-check' ),
			/* translators: %s: names of checks, separated by commas */
			'is_unknown'    => __( 'Not checked: %s.', 'findrisk-check' ),
			/* translators: %s: a date */
			'ended_on'      => __( 'support ended on %s', 'findrisk-check' ),
			/* translators: %s: a number */
			'more'          => __( 'and %s more', 'findrisk-check' ),
			'cabinet'       => __( 'Get a code in your FindRisk account', 'findrisk-check' ),
			'about'         => __( 'About FindRisk', 'findrisk-check' ),
			'terms'         => __( 'Public offer', 'findrisk-check' ),
			'comparing'     => __( 'Comparing the WordPress files...', 'findrisk-check' ),
			'problems'      => array(
				'core-changed' => array(
					__( 'WordPress\' own files were changed', 'findrisk-check' ),
					__( 'Reinstall the same version of WordPress and ask your developer to find out who changed these files and why.', 'findrisk-check' ),
				),
				'core-extra' => array(
					__( 'There are extra PHP files among the WordPress files', 'findrisk-check' ),
					__( 'Ask your developer to look at these files and delete those the website does not need.', 'findrisk-check' ),
				),
				'core-mismatch' => array(
					__( 'The WordPress files do not match its version', 'findrisk-check' ),
					__( 'Reinstall WordPress on the "Updates" page of the dashboard.', 'findrisk-check' ),
				),
				'uploads-php' => array(
					__( 'There are PHP files in the uploads folder', 'findrisk-check' ),
					__( 'Ask your developer to look at these files and to forbid running PHP in the uploads folder.', 'findrisk-check' ),
				),
				'open-registration' => array(
					__( 'Anyone can register and gets more rights than they should', 'findrisk-check' ),
					__( 'Turn open registration off, or give new users the "Subscriber" role.', 'findrisk-check' ),
				),
				'debug-display' => array(
					__( 'Debug mode shows errors to visitors', 'findrisk-check' ),
					__( 'Turn debug mode off: ask your developer to set WP_DEBUG to false.', 'findrisk-check' ),
				),
				'debug-on' => array(
					__( 'Debug mode is on', 'findrisk-check' ),
					__( 'If your developer is not looking for anything on the website now, turn this mode off.', 'findrisk-check' ),
				),
				'file-editor' => array(
					__( 'The website\'s files can be edited right from the dashboard', 'findrisk-check' ),
					__( 'Turn the file editor off: one line in wp-config.php.', 'findrisk-check' ),
				),
				'updates-off' => array(
					__( 'Automatic updates are switched off', 'findrisk-check' ),
					__( 'Turn automatic security updates on, or agree who updates the website every week.', 'findrisk-check' ),
				),
				'admin-login' => array(
					__( 'An administrator is called "admin"', 'findrisk-check' ),
					__( 'Create an administrator with another sign-in name and delete "admin".', 'findrisk-check' ),
				),
				'unused-plugins' => array(
					__( 'Switched off plugins are still on the website', 'findrisk-check' ),
					__( 'Delete the plugins the website does not use: switching them off is not enough.', 'findrisk-check' ),
				),
				'php-ended' => array(
					__( 'This PHP version no longer gets security fixes', 'findrisk-check' ),
					__( 'Move to a newer PHP version in the hosting panel, after checking the website on a copy.', 'findrisk-check' ),
				),
				'database-ended' => array(
					__( 'This database version no longer gets security fixes', 'findrisk-check' ),
					__( 'Ask the hosting whether it fixes this version by itself and when it will move to a newer one.', 'findrisk-check' ),
				),
			),
			'checks'        => array(
				'files'        => _x( 'WordPress files', 'name of a check, in the middle of a sentence', 'findrisk-check' ),
				'uploads'      => __( 'uploads folder', 'findrisk-check' ),
				'registration' => __( 'registration', 'findrisk-check' ),
				'debug'        => __( 'debug mode', 'findrisk-check' ),
				'editor'       => __( 'file editor', 'findrisk-check' ),
				'updates'      => __( 'automatic updates', 'findrisk-check' ),
				'admin'        => __( 'administrator\'s name', 'findrisk-check' ),
				'unused'       => __( 'switched off plugins', 'findrisk-check' ),
				'php'          => __( 'PHP version', 'findrisk-check' ),
				'database'     => __( 'database version', 'findrisk-check' ),
			),
		);
	}

	/**
	 * The translation that comes with the plugin; WordPress prefers its own from WordPress.org when there is one.
	 */
	public static function load() {
		// Since WordPress 4.6 the directory's translations load by themselves, but ours is needed without the directory too.
		load_plugin_textdomain( 'findrisk-check', false, dirname( plugin_basename( FINDRISK_CHECK_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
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
