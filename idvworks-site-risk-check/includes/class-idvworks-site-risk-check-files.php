<?php
/**
 * Reads files in portions: a slow hosting stops a request that takes too long.
 *
 * @package Idvworks_Site_Risk_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Two walks: WordPress' own files (checksums) and PHP files among the uploads (names only).
 *
 * Nothing is kept between portions: the browser hands back the name of the last entry taken (`after`, hex: a name
 * in an old encoding is not JSON) and how many were taken (`seen`, for the limits). The order of the entries is fixed
 * (sorted byte by byte, folder by folder), so a portion goes straight down to where the previous one stopped,
 * skipping whole folders before it unopened. A count alone would make every portion walk the uploads from their start
 * again to skip it: on a big media library a slow disk would run the whole check into the hosting's time limit.
 */
final class Idvworks_Site_Risk_Check_Files {

	const SECONDS = 4;

	/** At least this many entries per portion, however slow the disk is: otherwise it would never end. */
	const AT_LEAST = 200;

	const MAX_CORE    = 20000;
	const MAX_UPLOADS = 500000;

	/**
	 * PHP files WITH code the whole walk lists (the browser hands back how many so far); past it the walk says
	 * "truncated". Files that say nothing ("Silence is golden") are listed apart, MAX_SILENT a portion, and never take
	 * a place here: otherwise hundreds of such index.php before a real shell.php would hide it behind "all fine".
	 */
	const MAX_FOUND  = 500;
	const MAX_SILENT = 500;

	/** A bigger file is not read, only named. WordPress' own biggest is 13 MB (7.1.5, vips/worker.min.js). */
	const MAX_BYTES = 67108864;

	/** A file that a web server may run as PHP. */
	const PHP_FILE = '/\.(php\d?|phtml|phps|pht|phar)$/i';

	/**
	 * A folder of the walk that could not be opened (another user's on a shared hosting, 0700): its files were not
	 * looked at, so the walk is cut - never "nothing there". Set by list_dir(), read once a portion is taken.
	 *
	 * @var bool
	 */
	private static $unopened = false;

	/**
	 * One portion of the checksums of WordPress' own files.
	 *
	 * @param int    $seen  How many entries the previous portions took.
	 * @param string $after The last entry they took, in hex; '' = from the start.
	 * @return array{files: array<string, string|null>, next: string|null, seen: int, truncated: bool}
	 */
	public static function core( $seen, $after = '' ) {
		$files          = array();
		self::$unopened = false;
		$portion        = self::portion(
			self::core_entries( self::cursor( $after ) ),
			$seen,
			self::MAX_CORE,
			function ( $relative, $path ) use ( &$files ) {
				// A copy of wp-config.php (wp-config-old.php, wp-config-backup.php) holds the same passwords: named as an
				// extra file, never read. WordPress' own sample is compared as any file of it.
				// Every PHP extension the walk takes (wp-config.phps, .phtml, .pht, .phar too), not .php alone.
				if ( 0 === stripos( $relative, 'wp-config' ) && false === strpos( $relative, '/' ) && 0 !== strcasecmp( $relative, 'wp-config-sample.php' ) ) {
					$files[ self::name( $relative ) ] = null;
					return;
				}
				$size = @filesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				$sum  = false !== $size && $size <= self::MAX_BYTES && is_readable( $path ) ? @md5_file( $path ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				// null = the file is there but could not be read.
				$files[ self::name( $relative ) ] = false === $sum ? null : $sum;
			}
		);

		$portion['truncated'] = $portion['truncated'] || self::$unopened;
		// Without wp-admin or wp-includes read, the files compared are the root's alone: not a whole check.
		$root = rtrim( ABSPATH, '/\\' );
		foreach ( array( 'wp-admin', 'wp-includes' ) as $dir ) {
			if ( ! is_dir( $root . '/' . $dir ) || ! is_readable( $root . '/' . $dir ) ) {
				$portion['truncated'] = true;
			}
		}

		return array( 'files' => $files ) + $portion;
	}

	/**
	 * One portion of the walk through the uploads: names of PHP files.
	 *
	 * @param int    $seen  How many entries the previous portions took.
	 * @param string $after The last entry they took, in hex; '' = from the start.
	 * @param int    $with_code How many files with code the previous portions listed (the limit is of the whole walk).
	 * @return array{found: array<int, array<string, mixed>>, next: string|null, seen: int, truncated: bool}
	 */
	public static function uploads( $seen, $after = '', $with_code = 0 ) {
		// wp_get_upload_dir(), not wp_upload_dir(): the latter creates the folder of the current month.
		$uploads = wp_get_upload_dir();
		$base    = isset( $uploads['basedir'] ) ? (string) $uploads['basedir'] : '';
		$found   = array();
		$code    = max( 0, (int) $with_code );
		$silent  = 0;
		$cut     = false;
		// The uploads folder itself may be a link (a deploy tool's shared folder): it is still the website's own uploads,
		// so it is walked; links inside it are not followed. A folder that is there but cannot be read (or a link the
		// host's open_basedir does not let us follow) is a walk not done, never "no PHP files".
		$there   = '' !== $base && is_dir( $base );
		$unread  = $there ? ! is_readable( $base ) : '' !== $base && is_link( $base );
		// Reset before the walk is built: the generator opens the folders only while the portion takes its entries.
		self::$unopened = false;
		$entries = $there ? self::walk( $base, '', self::cursor( $after ) ) : new ArrayIterator( array() );
		$portion = self::portion(
			$entries,
			$seen,
			self::MAX_UPLOADS,
			function ( $relative, $path ) use ( &$found, &$code, &$silent, &$cut ) {
				if ( ! preg_match( self::PHP_FILE, $relative ) ) {
					return;
				}
				$empty = self::says_nothing( $path );
				if ( $empty ? $silent >= self::MAX_SILENT : $code >= self::MAX_FOUND ) {
					// A silent file over its list is nothing to see; a file with code over it is a file NOT seen.
					$cut = $cut || ! $empty;
					return;
				}
				$empty ? ++$silent : ++$code;
				$found[] = array(
					'name'  => self::name( $relative ),
					'empty' => $empty,
				);
			}
		);
		$portion['truncated'] = $portion['truncated'] || $cut || $unread || self::$unopened;

		return array( 'found' => $found ) + $portion;
	}

	/**
	 * The `after` the browser handed back: the parts of a relative name, or null for the start.
	 *
	 * @param string $after The last relative name taken, in hex.
	 * @return string[]|null
	 */
	private static function cursor( $after ) {
		if ( ! is_string( $after ) || '' === $after ) {
			return null;
		}
		// Hex, not base64: a plugin decoding base64 reads as hiding code, to people and to the catalogue's checks.
		// A regular expression, not ctype_xdigit(): the ctype extension is not in every PHP build.
		$name = preg_match( '/^(?:[0-9a-fA-F]{2})+$/', $after ) ? hex2bin( $after ) : false;
		if ( false === $name || '' === $name || false !== strpos( $name, "\0" ) ) {
			return null;
		}
		$parts = explode( '/', $name );
		foreach ( $parts as $part ) {
			if ( '' === $part || '.' === $part || '..' === $part ) {
				return null;            // not a name this walk gives: from the start rather than anywhere else
			}
		}

		return $parts;
	}

	/**
	 * A file of the "Silence is golden" kind: no code, only a comment. Plugins put such files into their folders.
	 *
	 * @param string $path The file.
	 * @return bool
	 */
	public static function says_nothing( $path ) {
		$size = @filesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $size || $size > 2048 || ! is_readable( $path ) ) {
			return false;
		}
		// Reads the file without its comments; never runs it.
		$code = trim( (string) php_strip_whitespace( $path ) );

		return '' === $code ? 0 === $size : (bool) preg_match( '/^<\?php\s*(\?>)?$/', $code );
	}

	/**
	 * WordPress' own files: the PHP files of the root, then wp-admin, then wp-includes.
	 *
	 * @param string[]|null $after The parts of the last name taken; null = from the start.
	 * @return Generator relative name => full path
	 */
	private static function core_entries( $after ) {
		$root  = rtrim( ABSPATH, '/\\' );
		$order = array( '', 'wp-admin', 'wp-includes' );
		// Where the walk stopped: a root file has one part, a file below wp-admin or wp-includes starts with it.
		$from = null === $after ? 0 : ( 1 === count( $after ) ? 0 : array_search( $after[0], $order, true ) );
		if ( false === $from ) {
			return;                     // not a name of this walk: nothing is left after it
		}
		if ( 0 === $from ) {
			foreach ( self::list_dir( $root ) as $name ) {
				if ( null !== $after && strcmp( $name, $after[0] ) <= 0 ) {
					continue;
				}
				$path = $root . '/' . $name;
				// wp-config.php holds the passwords of the website: not even its checksum leaves it.
				if ( 'wp-config.php' === strtolower( $name ) || is_link( $path ) || ! is_file( $path ) ) {
					continue;
				}
				if ( preg_match( self::PHP_FILE, $name ) ) {
					yield $name => $path;
				}
			}
			$from  = 1;
			$after = null;
		}
		foreach ( array_slice( $order, $from ) as $dir ) {
			$path = $root . '/' . $dir;
			// The folder itself may be a link (one copy of WordPress shared by several websites): still the website's
			// own, walked; links inside it are not followed. Not there or not readable: core() says the walk is cut.
			if ( is_dir( $path ) ) {
				$rest = null !== $after && $after[0] === $dir ? array_slice( $after, 1 ) : null;
				// A generator handed on as it is would repeat keys from zero; ours are the relative names.
				foreach ( self::walk( $path, $dir . '/', $rest ) as $relative => $full ) {
					yield $relative => $full;
				}
			}
			$after = null;
		}
	}

	/**
	 * Every file under a folder, in the walk's order, after the given one. Links are not followed: they may lead out
	 * of the website.
	 *
	 * @param string        $dir    Full path of the folder.
	 * @param string        $prefix Its relative name, with a slash at the end.
	 * @param string[]|null $after  The parts, below this folder, of the last name taken; null = every file.
	 * @return Generator relative name => full path
	 */
	private static function walk( $dir, $prefix, $after = null ) {
		foreach ( self::list_dir( $dir ) as $name ) {
			$path = $dir . '/' . $name;
			$rest = null;
			if ( null !== $after ) {
				$order = strcmp( $name, $after[0] );
				if ( $order < 0 ) {
					continue;           // before the stop: a whole folder skipped unopened
				}
				$rest  = 0 === $order && count( $after ) > 1 ? array_slice( $after, 1 ) : null;
				$same  = 0 === $order;
				$after = null;          // everything after this name in the folder is new
				if ( $same && null === $rest ) {
					continue;           // the very entry taken last
				}
			}
			if ( is_link( $path ) ) {
				continue;
			}
			if ( is_dir( $path ) ) {
				foreach ( self::walk( $path, $prefix . $name . '/', $rest ) as $relative => $full ) {
					yield $relative => $full;
				}
			} elseif ( is_file( $path ) && null === $rest ) {
				yield $prefix . $name => $path;
			}
		}
	}

	/**
	 * Names in a folder, sorted byte by byte (the walk's stops compare so - not by the server's locale), without the
	 * dots.
	 *
	 * @param string $dir Full path.
	 * @return string[]
	 */
	private static function list_dir( $dir ) {
		$names = @scandir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_array( $names ) ) {
			self::$unopened = true;
			return array();
		}
		$names = array_values( array_diff( $names, array( '.', '..' ) ) );
		usort( $names, 'strcmp' );

		return $names;
	}

	/**
	 * Takes entries until the time is out; the walk already starts after the previous portion's last one.
	 *
	 * @param iterable $entries relative name => full path.
	 * @param int      $seen    Entries the previous portions took.
	 * @param int      $max     The limit for the whole walk.
	 * @param callable $take    Gets the relative name and the full path.
	 * @return array{next: string|null, seen: int, truncated: bool} next = the last name taken (hex), null when the
	 *                                                              walk is over.
	 */
	private static function portion( $entries, $seen, $max, $take ) {
		$started = microtime( true );
		$taken   = 0;
		$last    = null;
		foreach ( $entries as $relative => $path ) {
			if ( $seen >= $max ) {
				return array(
					'next'      => null,
					'seen'      => $seen,
					'truncated' => true,
				);
			}
			if ( $taken >= self::AT_LEAST && microtime( true ) - $started > self::SECONDS ) {
				return array(
					'next'      => bin2hex( $last ),
					'seen'      => $seen,
					'truncated' => false,
				);
			}
			call_user_func( $take, (string) $relative, $path );
			$last = (string) $relative;
			++$taken;
			++$seen;
		}

		return array(
			'next'      => null,
			'seen'      => $seen,
			'truncated' => false,
		);
	}

	/**
	 * A file name that JSON can carry: a name in an old encoding would make the whole answer fail.
	 *
	 * @param string $name Relative name.
	 * @return string
	 */
	private static function name( $name ) {
		return preg_match( '//u', $name ) ? $name : 'base64:' . base64_encode( $name ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}
}
