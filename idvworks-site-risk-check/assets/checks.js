/*
 * What is wrong with the website, judged in the browser from the data already collected. No network here.
 *
 * The rules are the same as FindRisk's server uses for the data sent to it; a test compares the two on the same data.
 *
 * window.idvworksSiteRiskChecks.judge( data, official, today ) gives rows { check, state, findings }:
 *   state     problem | ok | unknown (could not be checked: never shown as "all is well")
 *   findings  { id, severity, items, ended? }
 * official = { locale, sums } of WordPress.org, or null when there are none.
 */
( function () {
	'use strict';

	// The day the authors stop fixing security holes (php.net/supported-versions, endoflife.date; 02.12.2026).
	var PHP_END = { '8.1': '2025-12-31', '8.2': '2026-12-31', '8.3': '2027-12-31', '8.4': '2028-12-31', '8.5': '2029-12-31' };
	var MYSQL_END = { '5.7': '2023-10-31', '8.0': '2026-04-30', '8.4': '2032-04-30', '9.7': '2034-04-30' };
	var MARIADB_END = {
		'10.4': '2024-06-18', '10.5': '2025-06-24', '10.6': '2026-07-06', '10.11': '2028-02-16',
		'11.4': '2029-05-29', '11.8': '2028-06-04', '12.3': '2029-06-12'
	};

	var PHP_FILE = /\.(php\d?|phtml|phps|pht|phar)$/i;

	// A translated package differs from the English one in these by design.
	var OF_THE_PACKAGE = [ 'wp-config-sample.php', 'readme.html', 'license.txt' ];
	var TRANSLATED = OF_THE_PACKAGE.concat( [ 'wp-includes/version.php' ] );
	// Put in the root by a known plugin on purpose: Wordfence's firewall file, which .user.ini loads before every
	// request - "remove it" would take the whole site down. Spared only while that plugin is installed (switched off
	// too: the file stays): on a website without it the same name is a planted file. The server keeps the same list.
	// All In One WP Security and MalCare do the same.
	var KNOWN_EXTRA = {
		'wordfence-waf.php': 'wordfence',
		'aios-bootstrap.php': 'all-in-one-wp-security-and-firewall',
		'malcare-waf.php': 'malcare-security'
	};

	function spared( name, plugins ) {
		if ( ! Object.prototype.hasOwnProperty.call( KNOWN_EXTRA, name ) ) {
			return false;
		}
		return ( plugins || [] ).some( function ( plugin ) {
			return plugin && plugin.kind === 'plugin' && plugin.slug === KNOWN_EXTRA[ name ];
		} );
	}

	// More than this part of the files differs: not one planted file but the wrong files as a whole.
	var MISMATCH_SHARE = 0.2;

	function branch( version ) {
		var found = /^(\d+)\.(\d+)/.exec( version || '' );
		return found ? Number( found[ 1 ] ) * 100000 + Number( found[ 2 ] ) : null;
	}

	/** { ended: day | true | false } or null = not known to us (a version newer than the table, or none at all). */
	function support( version, ends, today ) {
		var ours = branch( version );
		var known = {};
		var newest = 0;
		Object.keys( ends ).forEach( function ( name ) {
			known[ branch( name ) ] = ends[ name ];
			newest = Math.max( newest, branch( name ) );
		} );
		if ( ours === null || ours > newest ) {
			return null;
		}
		if ( known[ ours ] ) {
			return { ended: known[ ours ] < today ? known[ ours ] : false };
		}
		// Older than the table, or a short lived branch between two of it: over.
		return { ended: true };
	}

	function finding( id, severity, items ) {
		return { id: id, severity: severity, items: items };
	}

	function row( check, findings, whole ) {
		return { check: check, state: findings.length ? 'problem' : ( whole === false ? 'unknown' : 'ok' ), findings: findings };
	}

	function coreFiles( data, official ) {
		var files = data.core_files.files;
		var changed = [];
		var extra = [];
		var compared = 0;
		var unread = 0;
		if ( ! official ) {
			return row( 'files', [], false );
		}
		var skip = data.wordpress.locale === official.locale ? OF_THE_PACKAGE : TRANSLATED;
		Object.keys( files ).sort().forEach( function ( name ) {
			if ( ! Object.prototype.hasOwnProperty.call( official.sums, name ) ) {
				if ( PHP_FILE.test( name ) && ! spared( name, data.plugins ) ) {
					extra.push( name );
				}
			} else if ( skip.indexOf( name ) === -1 ) {
				if ( files[ name ] === null ) {
					unread++;
					return;
				}
				compared++;
				if ( files[ name ] !== official.sums[ name ] ) {
					changed.push( name );
				}
			}
		} );
		var findings = [];
		if ( changed.length > compared * MISMATCH_SHARE ) {
			findings.push( finding( 'core-mismatch', 'medium', [ changed.length + ' / ' + compared ] ) );
		} else if ( changed.length ) {
			findings.push( finding( 'core-changed', 'high', changed ) );
		}
		if ( extra.length ) {
			findings.push( finding( 'core-extra', 'medium', extra ) );
		}
		return row( 'files', findings, compared > 0 && unread === 0 && ! data.core_files.truncated );
	}

	function uploads( data ) {
		var names = data.uploads_php.files.filter( function ( file ) {
			return file.empty !== true;
		} ).map( function ( file ) {
			return file.name;
		} );
		return row( 'uploads', names.length ? [ finding( 'uploads-php', 'medium', names ) ] : [], ! data.uploads_php.truncated );
	}

	// A network of websites (multisite): registration is the network's setting, a plugin off here may be
	// on at another site of it, and the administrators read are this site's - "not checked", never "all right".
	function network( data ) {
		return data.wordpress && data.wordpress.multisite === true;
	}

	function registration( data ) {
		var role = data.settings.new_user_role;
		if ( network( data ) ) {
			return row( 'registration', [], false );
		}
		var severity = { administrator: 'critical', editor: 'high', shop_manager: 'high', author: 'high' };
		if ( ! data.settings.anyone_can_register || ! role || role === 'subscriber' || role === 'customer' ) {
			return row( 'registration', [] );
		}
		return row( 'registration', [ finding( 'open-registration', severity[ role ] || 'medium', [ role ] ) ] );
	}

	function debug( data ) {
		if ( ! data.settings.debug ) {
			return row( 'debug', [] );
		}
		return row( 'debug', [ data.settings.debug_display
			? finding( 'debug-display', 'medium', [ 'WP_DEBUG' ] ) : finding( 'debug-on', 'low', [ 'WP_DEBUG' ] ) ] );
	}

	function unused( data ) {
		if ( network( data ) ) {
			return row( 'unused', [], false );
		}
		var off = data.plugins.filter( function ( plugin ) {
			return plugin.kind === 'plugin' && ! plugin.active;
		} ).map( function ( plugin ) {
			return ( plugin.slug + ' ' + ( plugin.version || '' ) ).trim();
		} );
		return row( 'unused', off.length ? [ finding( 'unused-plugins', 'low', off ) ] : [] );
	}

	function ended( check, id, severity, name, version, ends, today ) {
		var known = support( version, ends, today );
		if ( known === null ) {
			return row( check, [], false );
		}
		if ( known.ended === false ) {
			return row( check, [] );
		}
		var one = finding( id, severity, [ name + ' ' + version ] );
		one.ended = known.ended === true ? null : known.ended;
		return row( check, [ one ] );
	}

	function judge( data, official, today ) {
		var server = data.server;
		return [
			coreFiles( data, official ),
			uploads( data ),
			registration( data ),
			debug( data ),
			row( 'editor', data.settings.file_editor_off === false ? [ finding( 'file-editor', 'low', [ 'DISALLOW_FILE_EDIT' ] ) ] : [] ),
			row( 'updates', data.settings.updates_off ? [ finding( 'updates-off', 'low', [ 'AUTOMATIC_UPDATER_DISABLED' ] ) ] : [] ),
			row( 'admin', data.admins.named_admin ? [ finding( 'admin-login', 'low', [ 'admin' ] ) ] : [], ! network( data ) ),
			unused( data ),
			ended( 'php', 'php-ended', 'medium', 'PHP', server.php, PHP_END, today ),
			ended( 'database', 'database-ended', 'low', server.mariadb ? 'MariaDB' : 'MySQL', server.database, server.mariadb ? MARIADB_END : MYSQL_END, today )
		];
	}

	window.idvworksSiteRiskChecks = { judge: judge, tables: { PHP_END: PHP_END, MYSQL_END: MYSQL_END, MARIADB_END: MARIADB_END } };
}() );
