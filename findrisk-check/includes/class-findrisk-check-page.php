<?php
/**
 * The page in "Tools" and the two requests it makes to its own website.
 *
 * @package FindRisk_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only for those who manage the whole website; on a network of websites - those who manage the network.
 */
final class FindRisk_Check_Page {

	const SLUG = 'findrisk-check';

	/** Where the administrator's browser sends the data. The PHP of this plugin never calls it. */
	const ENDPOINT = 'https://findrisk.com.ua/api/inside';

	/** Where the browser asks for the official checksums of WordPress. Never called by the PHP either. */
	const CHECKSUMS = 'https://api.wordpress.org/core/checksums/1.0/';

	/**
	 * Hooks of the admin side only.
	 */
	public static function register() {
		add_action( 'init', array( 'FindRisk_Check_Texts', 'load' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		// No wp_ajax_nopriv_ twin: a visitor gets nothing.
		add_action( 'wp_ajax_findrisk_check', array( __CLASS__, 'ajax' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FINDRISK_CHECK_FILE ), array( __CLASS__, 'action_link' ) );
	}

	/**
	 * Who may use the plugin.
	 *
	 * @return string
	 */
	public static function capability() {
		return is_multisite() ? 'manage_network_options' : 'manage_options';
	}

	/**
	 * Tools -> FindRisk Check.
	 */
	public static function menu() {
		add_management_page( 'FindRisk Check', 'FindRisk Check', self::capability(), self::SLUG, array( __CLASS__, 'show' ) );
	}

	/**
	 * A link to the page in the list of plugins.
	 *
	 * @param string[] $links The plugin's links.
	 * @return string[]
	 */
	public static function action_link( $links ) {
		if ( current_user_can( self::capability() ) ) {
			$link = '<a href="' . esc_url( admin_url( 'tools.php?page=' . self::SLUG ) ) . '">' . esc_html( FindRisk_Check_Texts::get( 'open' ) ) . '</a>';
			array_unshift( $links, $link );
		}

		return $links;
	}

	/**
	 * The script and the styles, on our own page only.
	 *
	 * @param string $hook The page.
	 */
	public static function assets( $hook ) {
		if ( 'tools_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( self::SLUG, plugins_url( 'assets/page.css', FINDRISK_CHECK_FILE ), array(), FINDRISK_CHECK_VERSION );
		wp_enqueue_script( self::SLUG . '-checks', plugins_url( 'assets/checks.js', FINDRISK_CHECK_FILE ), array(), FINDRISK_CHECK_VERSION, true );
		wp_enqueue_script( self::SLUG, plugins_url( 'assets/page.js', FINDRISK_CHECK_FILE ), array( self::SLUG . '-checks' ), FINDRISK_CHECK_VERSION, true );
		$data = array(
			'ajax'      => admin_url( 'admin-ajax.php' ),
			'nonce'     => wp_create_nonce( self::SLUG ),
			'endpoint'  => self::ENDPOINT,
			'checksums' => self::CHECKSUMS,
			'file'      => 'findrisk-check.json',
			'texts'     => FindRisk_Check_Texts::for_script(),
		);
		wp_add_inline_script( self::SLUG, 'var findriskCheck = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * One part of the data for the page: the website itself or a portion of its files.
	 */
	public static function ajax() {
		if ( ! current_user_can( self::capability() ) || ! check_ajax_referer( self::SLUG, 'nonce', false ) ) {
			wp_send_json_error( null, 403 );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked above.
		$part = isset( $_POST['part'] ) && is_string( $_POST['part'] ) ? sanitize_key( $_POST['part'] ) : '';
		$seen  = isset( $_POST['seen'] ) && is_string( $_POST['seen'] ) ? absint( $_POST['seen'] ) : 0;
		$found = isset( $_POST['found'] ) && is_string( $_POST['found'] ) ? absint( $_POST['found'] ) : 0;
		$after = isset( $_POST['after'] ) && is_string( $_POST['after'] ) ? sanitize_text_field( wp_unslash( $_POST['after'] ) ) : '';
		// phpcs:enable
		// The name the previous portion stopped at, as FindRisk_Check_Files::portion gave it: hex, nothing else.
		if ( ! preg_match( '/^[0-9a-f]{0,16384}$/', $after ) ) {
			$after = '';
		}
		nocache_headers();
		switch ( $part ) {
			case 'site':
				wp_send_json_success( FindRisk_Check_Collector::site() );
				break;
			case 'core':
				wp_send_json_success( FindRisk_Check_Files::core( $seen, $after ) );
				break;
			case 'uploads':
				wp_send_json_success( FindRisk_Check_Files::uploads( $seen, $after, $found ) );
				break;
			default:
				wp_send_json_error( null, 400 );
		}
	}

	/**
	 * The page. Everything that changes on it is filled in by assets/page.js.
	 */
	public static function show() {
		if ( ! current_user_can( self::capability() ) ) {
			return;
		}
		$t = array( 'FindRisk_Check_Texts', 'get' );
		?>
		<div class="wrap findrisk-check" data-findrisk-check>
			<h1>FindRisk</h1>
			<p class="findrisk-lead"><?php echo esc_html( $t( 'lead' ) ); ?></p>
			<p><a href="<?php echo esc_url( FindRisk_Check_Texts::site( '' ) ); ?>" target="_blank" rel="noopener noreferrer">findrisk.com.ua</a></p>

			<div class="findrisk-columns">
				<div class="findrisk-card">
					<h2><?php echo esc_html( $t( 'reads_title' ) ); ?></h2>
					<ul>
						<?php foreach ( FindRisk_Check_Texts::items( 'reads' ) as $item ) : ?>
							<li><?php echo esc_html( $item ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div class="findrisk-card">
					<h2><?php echo esc_html( $t( 'never_title' ) ); ?></h2>
					<ul>
						<?php foreach ( FindRisk_Check_Texts::items( 'never' ) as $item ) : ?>
							<li><?php echo esc_html( $item ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>

			<noscript><p class="findrisk-message is-error"><?php echo esc_html( $t( 'no_script' ) ); ?></p></noscript>

			<div class="findrisk-card">
				<h2><?php echo esc_html( $t( 'step_collect' ) ); ?></h2>
				<p><?php echo esc_html( $t( 'collect_note' ) ); ?></p>
				<p><button type="button" class="button button-primary" data-collect><?php echo esc_html( $t( 'collect' ) ); ?></button></p>
				<p class="findrisk-message" data-collect-message role="status" aria-live="polite"></p>
			</div>

			<div class="findrisk-card" data-result hidden>
				<h2><?php echo esc_html( $t( 'step_found' ) ); ?></h2>
				<p class="findrisk-found" data-found></p>
				<ul class="findrisk-problems" data-problems></ul>
				<p data-unknown></p>
				<p data-fine></p>
				<p class="description"><?php echo esc_html( $t( 'limits' ) ); ?></p>
			</div>

			<div class="findrisk-card" data-result hidden>
				<h2><?php echo esc_html( $t( 'step_look' ) ); ?></h2>
				<p><?php echo esc_html( $t( 'look_note' ) ); ?></p>
				<table class="widefat striped findrisk-summary"><tbody data-summary></tbody></table>
				<details>
					<summary><?php echo esc_html( $t( 'show_all' ) ); ?></summary>
					<pre data-raw tabindex="0"></pre>
				</details>
			</div>

			<div class="findrisk-card" data-result hidden>
				<h2><?php echo esc_html( $t( 'step_send' ) ); ?></h2>
				<p><?php echo esc_html( $t( 'send_note' ) ); ?></p>
				<p>
					<a href="<?php echo esc_url( FindRisk_Check_Texts::cabinet() ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $t( 'cabinet' ) ); ?></a>,
					<a href="<?php echo esc_url( FindRisk_Check_Texts::site( '' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $t( 'about' ) ); ?></a>,
					<a href="<?php echo esc_url( FindRisk_Check_Texts::site( 'terms' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $t( 'terms' ) ); ?></a>
				</p>
				<form data-send>
					<p>
						<label for="findrisk-code"><?php echo esc_html( $t( 'code' ) ); ?></label>
						<input type="text" id="findrisk-code" class="regular-text" autocomplete="off" spellcheck="false" maxlength="64" required>
					</p>
					<p>
						<button type="submit" class="button button-primary"><?php echo esc_html( $t( 'send' ) ); ?></button>
						<button type="button" class="button" data-save><?php echo esc_html( $t( 'save' ) ); ?></button>
					</p>
				</form>
				<p class="findrisk-message" data-send-message role="status" aria-live="polite"></p>
			</div>

			<div class="findrisk-card" data-done hidden>
				<h2><?php echo esc_html( $t( 'step_delete' ) ); ?></h2>
				<p><?php echo esc_html( $t( 'delete_note' ) ); ?></p>
				<p><a class="button" href="<?php echo esc_url( self_admin_url( 'plugins.php' ) ); ?>"><?php echo esc_html( $t( 'to_plugins' ) ); ?></a></p>
			</div>
		</div>
		<?php
	}
}
