<?php
/**
 * The parts that need no WordPress: the mask and the walk in portions. Run by tests/run.mjs inside both stands
 * (PHP 7.2 and 8.3): php /tests/unit.php <plugin folder>
 */

error_reporting( E_ALL );
set_error_handler(
	function ( $level, $text, $file, $line ) {
		if ( error_reporting() & $level ) {
			throw new ErrorException( $text, 0, $level, $file, $line );
		}
		return true;
	}
);

$plugin = $argv[1];
$root   = sys_get_temp_dir() . '/findrisk-unit-' . getmypid();
define( 'ABSPATH', $root . '/site/' );

function wp_get_upload_dir() {
	return array( 'basedir' => $GLOBALS['root'] . '/site/wp-content/uploads' );
}

$failed = 0;
function same( $expected, $got, $name ) {
	global $failed;
	if ( $expected !== $got ) {
		++$failed;
		echo "FAILED $name\n  expected: " . var_export( $expected, true ) . "\n  got: " . var_export( $got, true ) . "\n";
	}
}

function put( $name, $text = '<?php echo 1;' ) {
	$path = $GLOBALS['root'] . '/' . $name;
	if ( ! is_dir( dirname( $path ) ) ) {
		mkdir( dirname( $path ), 0777, true );
	}
	file_put_contents( $path, $text );
}

require $plugin . '/includes/class-idvworks-site-risk-check-mask.php';

same( 'd***o', Idvworks_Site_Risk_Check_Mask::login( 'dmytro' ), 'mask' );
same( 'a***n', Idvworks_Site_Risk_Check_Mask::login( 'a-very-long-login-of-an-admin-n' ), 'mask hides the length' );
same( 'Д***о', Idvworks_Site_Risk_Check_Mask::login( 'Дмитро' ), 'mask of another alphabet' );
same( 'b***', Idvworks_Site_Risk_Check_Mask::login( 'bob' ), 'a short login is not shown almost whole' );
same( 'b***', Idvworks_Site_Risk_Check_Mask::login( 'b' ), 'one character' );
same( '***', Idvworks_Site_Risk_Check_Mask::login( '' ), 'empty' );
same( '***', Idvworks_Site_Risk_Check_Mask::login( "\xff\xfe" ), 'broken encoding' );

// The walk: a portion as small as possible, so every stop and every start is met.
$source = file_get_contents( $plugin . '/includes/class-idvworks-site-risk-check-files.php' );
$source = str_replace(
	array( '<?php', 'const SECONDS = 4;', 'const AT_LEAST = 200;', 'const MAX_FOUND  = 500;', 'const MAX_SILENT = 500;', 'const MAX_CORE    = 20000;' ),
	array( '', 'const SECONDS = 0;', 'const AT_LEAST = 3;', 'const MAX_FOUND  = 4;', 'const MAX_SILENT = 4;', 'const MAX_CORE    = 30;' ),
	$source,
	$replaced
);
same( 6, $replaced, 'the limits of the walk were replaced' );
eval( $source );

/**
 * Every portion of one walk, each going on after the name the previous one stopped at.
 *
 * @return array{0: int, 1: bool} how many portions, truncated by any of them
 */
function whole_walk( $part, $take ) {
	$seen  = 0;
	$after = '';
	$steps = 0;
	$cut   = false;
	$code  = 0;
	do {
		// The uploads' walk gets how many files with code it listed so far, as page.js hands it back.
		$data = 'uploads' === $part
			? Idvworks_Site_Risk_Check_Files::uploads( $seen, $after, $code )
			: Idvworks_Site_Risk_Check_Files::core( $seen, $after );
		foreach ( isset( $data['found'] ) ? $data['found'] : array() as $file ) {
			$code += $file['empty'] ? 0 : 1;
		}
		$take( $data );
		$cut   = $cut || $data['truncated'];
		$after = $data['next'];
		$seen  = $data['seen'];
		++$steps;
	} while ( null !== $after && $steps < 200 );
	return array( $steps, $cut );
}

put( 'site/index.php' );
put( 'site/wp-config.php', '<?php define( "DB_PASSWORD", "secret" );' );
put( 'site/shell.PHTML' );
put( 'site/notes.txt' );
put( 'site/10.php' );
put( 'site/wp-admin/a.php' );
put( 'site/wp-admin/b/c.css', 'x' );
put( 'site/wp-includes/z.php' );
put( 'site/wp-content/plugins/p.php' );
put( 'outside/secret.php' );
$links = @symlink( $root . '/outside', $root . '/site/wp-includes/linked' ) && @symlink( $root . '/outside/secret.php', $root . '/site/link.php' );
same( true, $links, 'the links of the test were made' );

$all = array();
list( $steps, $cut ) = whole_walk(
	'core',
	function ( $data ) use ( &$all ) {
		$all += $data['files'];
	}
);
$names = array_map( 'strval', array_keys( $all ) );
sort( $names );
same( array( '10.php', 'index.php', 'shell.PHTML', 'wp-admin/a.php', 'wp-admin/b/c.css', 'wp-includes/z.php' ), $names, 'core files, no wp-config.php, no links, no wp-content' );
same( 2, $steps, 'the walk took two portions' );
same( md5( 'x' ), $all['wp-admin/b/c.css'], 'checksum' );
same( false, $cut, 'not truncated' );

// Going on after a name, not after a count: every portion a few entries, through folders whose names
// sort around "/" ("a" < "a-c" < "a.d" by bytes, yet "a/..." walks right after "a"). Each file exactly once.
$deep = array( 'a/b.js', 'a/c/d.js', 'a/c/e.js', 'a-c.js', 'a-c/f.js', 'a.d/g.js', 'aa.js', 'b/h.js', 'b/i/j/k.js', 'b/i/l.js', 'Z.js' );
foreach ( $deep as $name ) {
	put( 'site/wp-includes/deep/' . $name, 'x' );
}
$all = array();
$order = array();
list( $steps, $cut ) = whole_walk(
	'core',
	function ( $data ) use ( &$all, &$order ) {
		foreach ( $data['files'] as $name => $sum ) {
			$order[] = (string) $name;
		}
		$all += $data['files'];
	}
);
$deep_seen = array_values( array_filter( $order, function ( $n ) { return 0 === strpos( $n, 'wp-includes/deep/' ); } ) );
same( count( $order ), count( array_unique( $order ) ), 'no entry taken twice' );
same( count( $deep ), count( $deep_seen ), 'no entry lost' );
same( true, $steps > 4, 'in many portions' );

// A stop that is no name of this walk is the start, not "anywhere": never past wp-config.php, never outside.
foreach ( array( '', 'not hex!', 'abc', bin2hex( '../outside/secret.php' ), bin2hex( "a\0b" ), bin2hex( '/etc/passwd' ) ) as $junk ) {
	$first = Idvworks_Site_Risk_Check_Files::core( 0, $junk );
	same( true, isset( $first['files']['10.php'] ), 'a strange stop means the start: ' . var_export( $junk, true ) );
}

// wp-includes itself a link (one copy of WordPress shared by websites): still the website's own, walked, and the
// links inside it still not followed. A past bug: it was skipped, and the files row said "all fine".
mkdir( $root . '/shared' );
rename( $root . '/site/wp-includes', $root . '/shared/wp-includes' );
symlink( $root . '/shared/wp-includes', $root . '/site/wp-includes' );
$all = array();
list( $steps, $cut ) = whole_walk(
	'core',
	function ( $data ) use ( &$all ) {
		$all += $data['files'];
	}
);
same( true, isset( $all['wp-includes/z.php'] ), 'a linked wp-includes is walked' );
same( false, isset( $all['wp-includes/linked/secret.php'] ), 'a link inside it is still not followed' );
same( false, $cut, 'a linked wp-includes is a whole walk' );
unlink( $root . '/site/wp-includes' );
rename( $root . '/shared/wp-includes', $root . '/site/wp-includes' );
// wp-admin not there (or not readable): the root's files alone are not a whole check.
rename( $root . '/site/wp-admin', $root . '/shared/wp-admin' );
list( $steps, $cut ) = whole_walk( 'core', function () {} );
same( true, $cut, 'no wp-admin read: truncated, never "all fine"' );
rename( $root . '/shared/wp-admin', $root . '/site/wp-admin' );

for ( $i = 0; $i < 40; $i++ ) {
	put( "site/wp-includes/many/$i.js", 'x' );
}
$got = 0;
list( $steps, $cut ) = whole_walk(
	'core',
	function ( $data ) use ( &$got ) {
		$got += count( $data['files'] );
	}
);
same( true, $cut, 'the limit is told' );
same( 30, $got, 'the limit holds' );

$base = 'site/wp-content/uploads/';
put( $base . '2026/12/photo.jpg', 'x' );
put( $base . '2026/12/shell.php' );
put( $base . 'index.php', "<?php\n// Silence is golden.\n" );
put( $base . 'empty.php', '' );
put( $base . 'short.php5', '<?=1;' );
put( $base . 'photo.php.jpg', 'x' );
put( $base . "cp\xe0.phtml" );
put( $base . 'zzz.php' );
$found = array();
whole_walk(
	'uploads',
	function ( $data ) use ( &$found ) {
		$found = array_merge( $found, $data['found'] );
	}
);
$by = array();
foreach ( $found as $file ) {
	$by[ $file['name'] ] = $file['empty'];
}
ksort( $by );
same(
	array(
		'2026/12/shell.php'                  => false,
		'base64:' . base64_encode( "cp\xe0.phtml" ) => false,
		'empty.php'                          => true,
		'index.php'                          => true,
		'short.php5'                         => false,
		'zzz.php'                            => false,
	),
	$by,
	'PHP files among the uploads'
);
same( true, is_string( json_encode( $found ) ), 'a name in an old encoding does not break the answer' );

// A past bug: "Silence is golden" files took the places of the list, and the shell.php after them was never seen -
// with "truncated" false, so the uploads were "all fine". Silent ones now have a list of their own.
for ( $i = 0; $i < 9; $i++ ) {
	put( $base . "m$i/index.php", "<?php\n// Silence is golden.\n" );
}
$by = array(
	'silent' => array(),
	'code'   => array(),
);
whole_walk(
	'uploads',
	function ( $data ) use ( &$by ) {
		foreach ( $data['found'] as $file ) {
			$by[ $file['empty'] ? 'silent' : 'code' ][] = $file['name'];
		}
	}
);
same( true, in_array( 'zzz.php', $by['code'], true ), 'a file with code after many silent ones is seen' );
same( 11, count( $by['silent'] ), 'every silent one is listed, each portion holding at most its limit' );

for ( $i = 0; $i < 9; $i++ ) {
	put( $base . "a$i.php" );
}
$code = 0;
list( $steps, $cut ) = whole_walk(
	'uploads',
	function ( $data ) use ( &$code ) {
		foreach ( $data['found'] as $file ) {
			$code += $file['empty'] ? 0 : 1;
		}
	}
);
same( true, $cut, 'more files with code than the list holds: truncated, never "all fine"' );

// The uploads folder itself a link (a deploy tool's shared folder): still the website's uploads, walked. A past bug:
// it was skipped with "truncated" false, so a shell.php in it was "all fine".
exec( 'rm -rf ' . escapeshellarg( $root . '/site/wp-content/uploads' ) );
put( 'shared/uploads/2026/shell.php' );
symlink( $root . '/shared/uploads', $root . '/site/wp-content/uploads' );
$names = array();
list( $steps, $cut ) = whole_walk(
	'uploads',
	function ( $data ) use ( &$names ) {
		foreach ( $data['found'] as $file ) {
			$names[] = $file['name'];
		}
	}
);
same( array( '2026/shell.php' ), $names, 'a linked uploads folder is walked' );
same( false, $cut, 'a linked uploads folder is a whole walk' );
// A link that leads nowhere readable (gone, or past the host's open_basedir): a walk not done.
unlink( $root . '/site/wp-content/uploads' );
symlink( $root . '/nowhere', $root . '/site/wp-content/uploads' );
list( $steps, $cut ) = whole_walk( 'uploads', function () {} );
same( true, $cut, 'a link to nothing: truncated, never "all fine"' );
unlink( $root . '/site/wp-content/uploads' );
list( $steps, $cut ) = whole_walk( 'uploads', function () {} );
same( false, $cut, 'no uploads folder at all: nothing to find, a whole walk' );

// A copy of wp-config.php holds the same passwords: named, never read; WordPress' sample is read.
put( 'site/wp-config-old.php', '<?php define( "DB_PASSWORD", "secret" );' );
put( 'site/wp-config.phps', '<?php define( "DB_PASSWORD", "secret" );' );
put( 'site/WP-CONFIG-backup.phtml', '<?php define( "DB_PASSWORD", "secret" );' );
put( 'site/wp-config-sample.php', 'sample' );
$all = array();
whole_walk(
	'core',
	function ( $data ) use ( &$all ) {
		$all += $data['files'];
	}
);
same( true, array_key_exists( 'wp-config-old.php', $all ) && null === $all['wp-config-old.php'], 'a copy of wp-config.php is named, its sum not taken' );
same( true, array_key_exists( 'wp-config.phps', $all ) && null === $all['wp-config.phps'], 'a copy with another PHP extension is named, its sum not taken' );
same( true, array_key_exists( 'WP-CONFIG-backup.phtml', $all ) && null === $all['WP-CONFIG-backup.phtml'], 'a copy in capitals is named, its sum not taken' );
same( md5( 'sample' ), isset( $all['wp-config-sample.php'] ) ? $all['wp-config-sample.php'] : null, 'the sample is compared as any file of WordPress' );
unlink( $root . '/site/wp-config-old.php' );
unlink( $root . '/site/wp-config.phps' );
unlink( $root . '/site/WP-CONFIG-backup.phtml' );
unlink( $root . '/site/wp-config-sample.php' );

// A folder inside the uploads that cannot be opened (another user's on a shared hosting, 0700): it was
// taken as empty, and a shell.php in it was "all fine". Only the top folders were checked.
put( 'site/wp-content/uploads/2024/05/shell.php' );
put( 'site/wp-content/uploads/2024/06/ok.jpg', 'x' );
chmod( $root . '/site/wp-content/uploads/2024/05', 0000 );
same( false, is_readable( $root . '/site/wp-content/uploads/2024/05' ), 'the test runs as a user a 0000 folder stops' );
list( $steps, $cut ) = whole_walk( 'uploads', function () {} );
same( true, $cut, 'a folder inside the uploads that cannot be opened: truncated, never "all fine"' );
chmod( $root . '/site/wp-content/uploads/2024/05', 0755 );
list( $steps, $cut ) = whole_walk( 'uploads', function () {} );
same( false, $cut, 'the same folder opened: a whole walk' );
// The same in WordPress' own folders.
chmod( $root . '/site/wp-includes/many', 0000 );
list( $steps, $cut ) = whole_walk( 'core', function () {} );
same( true, $cut, 'a folder inside wp-includes that cannot be opened: truncated' );
chmod( $root . '/site/wp-includes/many', 0755 );
exec( 'rm -rf ' . escapeshellarg( $root . '/site/wp-content/uploads' ) );

// "Silence" that is not: code behind the comment, or a long file.
put( 'x1.php', "<?php // Silence is golden.\nsystem( 'id' );" );
put( 'x2.php', '<?php // ' . str_repeat( 'x', 3000 ) );
put( 'x3.php', "Silence is golden." );
put( 'x4.php', "<?php\n/* Silence */\n?>" );
same( false, Idvworks_Site_Risk_Check_Files::says_nothing( $root . '/x1.php' ), 'code after a comment' );
same( false, Idvworks_Site_Risk_Check_Files::says_nothing( $root . '/x2.php' ), 'too long to be silence' );
same( false, Idvworks_Site_Risk_Check_Files::says_nothing( $root . '/x3.php' ), 'text outside PHP' );
same( true, Idvworks_Site_Risk_Check_Files::says_nothing( $root . '/x4.php' ), 'closed tag' );

exec( 'rm -rf ' . escapeshellarg( $root ) );
echo $failed ? "unit: $failed failed\n" : 'unit: ok (PHP ' . PHP_VERSION . ")\n";
exit( $failed ? 1 : 0 );
