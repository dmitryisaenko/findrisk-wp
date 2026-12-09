/* The page of the plugin: collects the data from its own website, shows it and what is wrong, sends it when asked to. */
( function () {
	'use strict';

	var config = window.idvworksSiteRiskCheck;
	var root = document.querySelector( '[data-idvworks-site-risk-check]' );
	var checks = window.idvworksSiteRiskChecks;
	if ( ! config || ! root || ! checks ) {
		return;
	}

	var texts = config.texts;
	var find = function ( selector ) {
		return root.querySelector( selector );
	};
	var collectButton = find( '[data-collect]' );
	var form = find( '[data-send]' );
	var code = find( '#idvworks-code' );

	// The text that is shown and the text that is sent are one and the same string.
	var payload = null;

	// Files that say nothing ("Silence is golden") the uploads' list keeps (Idvworks_Site_Risk_Check_Files::MAX_SILENT).
	var MAX_SILENT = 500;

	// Cyrillic letters that look like the Latin ones of the code (its letters are Latin capitals and digits). Written
	// as escapes: the file stays ASCII, so a website in an old encoding cannot misread it and stop the whole page.
	var LOOKALIKE = {
		'\u0410': 'A', '\u0412': 'B', '\u0421': 'C', '\u0415': 'E', '\u041D': 'H', '\u0406': 'I', '\u041A': 'K',
		'\u041C': 'M', '\u041E': 'O', '\u0420': 'P', '\u0422': 'T', '\u0425': 'X', '\u0423': 'Y'
	};

	/**
	 * The code as typed, made fit for a header: a Cyrillic letter that looks like a Latin one (a Cyrillic A for A) or an
	 * invisible character copied with it broke the request itself, and the person read "FindRisk is not reachable"
	 * instead of "the code does not fit". The site still judges the code; anything not Latin goes.
	 */
	function typedCode( value ) {
		return value.toUpperCase().replace( /[\u0400-\u04FF]/g, function ( letter ) {
			return LOOKALIKE[ letter ] || '';
		} ).replace( /[^A-Z0-9 -]/g, '' ).trim();
	}

	function fill( text, values ) {
		var i = 0;
		// %s one after another, or %2$s by its number: a translation may change the order.
		return text.replace( /%(?:(\d)\$)?s/g, function ( whole, number ) {
			return values[ number ? number - 1 : i++ ];
		} );
	}

	function say( place, text, kind ) {
		var message = find( place );
		message.textContent = text;
		message.className = 'idvworks-message' + ( kind ? ' is-' + kind : '' );
	}

	function ask( part, seen, after, found ) {
		var body = new FormData();
		body.append( 'action', 'idvworks_site_risk_check' );
		body.append( 'nonce', config.nonce );
		body.append( 'part', part );
		body.append( 'seen', String( seen ) );
		body.append( 'after', after || '' );
		// Files with code listed so far: the limit of the list is of the whole walk (Idvworks_Site_Risk_Check_Files::uploads).
		body.append( 'found', String( found || 0 ) );
		return fetch( config.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( answer ) {
				if ( ! answer.ok ) {
					throw new Error( 'status ' + answer.status );
				}
				return answer.json();
			} )
			.then( function ( answer ) {
				if ( ! answer || answer.success !== true ) {
					throw new Error( 'refused' );
				}
				return answer.data;
			} );
	}

	/**
	 * All the portions of one walk, one after another: take() keeps each. A portion goes on after the name the
	 * previous one stopped at (`next`); "truncated" from ANY portion makes the whole walk truncated - a portion that
	 * hit its list's limit is not the last one.
	 */
	function walk( part, take, found ) {
		var cut = false;
		function next( seen, after ) {
			return ask( part, seen, after, found ? found() : 0 ).then( function ( data ) {
				take( data );
				cut = cut || data.truncated === true;
				if ( data.next === null ) {
					return cut;
				}
				if ( ! ( data.seen > seen ) || typeof data.next !== 'string' ) {
					throw new Error( 'no progress' );
				}
				say( '[data-collect-message]', fill( texts.working, [ String( data.seen ) ] ) );
				return next( data.seen, data.next );
			} );
		}
		return next( 0, '' );
	}

	function collect() {
		var result;
		var core = {};
		var uploads = [];
		return ask( 'site', 0, '' )
			.then( function ( site ) {
				result = site;
				return walk( 'core', function ( data ) {
					Object.assign( core, data.files );
				} );
			} )
			.then( function ( truncated ) {
				result.core_files = { truncated: truncated, files: core };
				return walk( 'uploads', function ( data ) {
					uploads = uploads.concat( data.found );
				}, function () {
					return uploads.filter( function ( file ) {
						return file.empty !== true;
					} ).length;
				} );
			} )
			.then( function ( truncated ) {
				// Files with code first (the PHP side holds their limit and says "truncated" past it); the files
				// that say nothing after them, at most MAX_SILENT: they are no finding, only the list's size.
				var code = uploads.filter( function ( file ) {
					return file.empty !== true;
				} );
				var silent = uploads.filter( function ( file ) {
					return file.empty === true;
				} );
				result.uploads_php = { truncated: truncated, files: code.concat( silent.slice( 0, MAX_SILENT ) ) };
				return result;
			} );
	}

	/**
	 * The official checksums: of the package's own language, else of the English one. Only the version and the
	 * language are told. null = none: the files stay unchecked, which is said.
	 */
	function official( wordpress ) {
		var languages = wordpress.locale === 'en_US' ? [ 'en_US' ] : [ wordpress.locale, 'en_US' ];
		function next() {
			var locale = languages.shift();
			if ( ! locale || ! wordpress.version ) {
				return Promise.resolve( null );
			}
			var stop = new AbortController();
			var timer = setTimeout( function () {
				stop.abort();
			}, 20000 );
			var query = '?version=' + encodeURIComponent( wordpress.version ) + '&locale=' + encodeURIComponent( locale );
			return fetch( config.checksums + query, { credentials: 'omit', referrerPolicy: 'no-referrer', signal: stop.signal } )
				.then( function ( answer ) {
					if ( ! answer.ok ) {
						throw new Error( 'status ' + answer.status );
					}
					return answer.json();
				} )
				.then( function ( answer ) {
					clearTimeout( timer );
					var sums = answer && answer.checksums;
					return sums && typeof sums === 'object' && Object.keys( sums ).length ? { locale: locale, sums: sums } : next();
				} );
		}
		say( '[data-collect-message]', texts.comparing );
		return next().catch( function () {
			return null;
		} );
	}

	function row( name, value, items ) {
		var tr = document.createElement( 'tr' );
		var th = document.createElement( 'th' );
		var td = document.createElement( 'td' );
		th.scope = 'row';
		th.textContent = name;
		td.textContent = value;
		if ( items && items.length ) {
			var list = document.createElement( 'ul' );
			items.forEach( function ( item ) {
				var li = document.createElement( 'li' );
				li.textContent = item;
				list.appendChild( li );
			} );
			td.appendChild( list );
		}
		tr.appendChild( th );
		tr.appendChild( td );
		return tr;
	}

	function component( item ) {
		return ( item.name || item.slug ) + ' ' + ( item.version || '(' + texts.no_version + ')' ) + ( item.active ? '' : ' - ' + texts.off );
	}

	function counted( items ) {
		var off = items.filter( function ( item ) {
			return ! item.active;
		} ).length;
		return off ? fill( texts.switched_off, [ String( items.length ), String( off ) ] ) : String( items.length );
	}

	var MAX_ITEMS = 50;

	function problem( one ) {
		var words = texts.problems[ one.id ];
		var level = one.severity === 'critical' || one.severity === 'high' ? 'high' : one.severity;
		var li = document.createElement( 'li' );
		var badge = document.createElement( 'span' );
		var title = document.createElement( 'strong' );
		var tip = document.createElement( 'p' );
		var list = document.createElement( 'ul' );
		badge.className = 'idvworks-badge is-' + level;
		badge.textContent = texts[ 'sev_' + level ];
		title.textContent = words[ 0 ];
		tip.textContent = words[ 1 ];
		one.items.slice( 0, MAX_ITEMS ).concat( one.items.length > MAX_ITEMS ? [ fill( texts.more, [ String( one.items.length - MAX_ITEMS ) ] ) ] : [] )
			.forEach( function ( item ) {
				var entry = document.createElement( 'li' );
				entry.textContent = one.ended ? item + ', ' + fill( texts.ended_on, [ one.ended.split( '-' ).reverse().join( '.' ) ] ) : item;
				list.appendChild( entry );
			} );
		li.setAttribute( 'data-problem', one.id );
		[ badge, title, tip, list ].forEach( function ( part ) {
			li.appendChild( part );
		} );
		return li;
	}

	function names( rows, state ) {
		return rows.filter( function ( one ) {
			return one.state === state;
		} ).map( function ( one ) {
			return texts.checks[ one.check ];
		} ).join( ', ' );
	}

	function showProblems( rows ) {
		var order = [ 'critical', 'high', 'medium', 'low' ];
		var found = [];
		rows.forEach( function ( one ) {
			found = found.concat( one.findings );
		} );
		found = order.reduce( function ( sorted, severity ) {
			return sorted.concat( found.filter( function ( one ) {
				return one.severity === severity;
			} ) );
		}, [] );
		var unknown = names( rows, 'unknown' );
		var fine = names( rows, 'ok' );
		find( '[data-found]' ).textContent = ( found.length ? fill( texts.found_some, [ String( found.length ) ] ) : texts.found_none )
			+ ( unknown ? ' ' + texts.not_all : '' );
		var list = find( '[data-problems]' );
		list.textContent = '';
		found.forEach( function ( one ) {
			list.appendChild( problem( one ) );
		} );
		find( '[data-unknown]' ).textContent = unknown ? fill( texts.is_unknown, [ unknown ] ) : '';
		find( '[data-fine]' ).textContent = fine ? fill( texts.is_ok, [ fine ] ) : '';
	}

	function show( data ) {
		var summary = find( '[data-summary]' );
		summary.textContent = '';
		[
			row( texts.row_wordpress, data.wordpress.version || '' ),
			row( texts.row_php, data.server.php ),
			row( texts.row_database, ( data.server.mariadb ? 'MariaDB ' : 'MySQL ' ) + ( data.server.database || '' ) ),
			row( texts.row_plugins, counted( data.plugins ), data.plugins.map( component ) ),
			row( texts.row_themes, counted( data.themes ), data.themes.map( component ) ),
			row( texts.row_core, String( Object.keys( data.core_files.files ).length ) ),
			row( texts.row_uploads, String( data.uploads_php.files.length ), data.uploads_php.files.map( function ( file ) {
				return file.name;
			} ) ),
			row( texts.row_admins, String( data.admins.count ), data.admins.list.map( function ( admin ) {
				return admin.login + ' (' + admin.created.split( '-' ).reverse().join( '.' ) + ')';
			} ) )
		].forEach( function ( tr ) {
			summary.appendChild( tr );
		} );
		find( '[data-raw]' ).textContent = payload;
		root.querySelectorAll( '[data-result]' ).forEach( function ( card ) {
			card.hidden = false;
		} );
	}

	collectButton.addEventListener( 'click', function () {
		collectButton.disabled = true;
		say( '[data-collect-message]', fill( texts.working, [ '...' ] ) );
		collect()
			.then( function ( data ) {
				return official( data.wordpress ).then( function ( sums ) {
					payload = JSON.stringify( data, null, 1 );
					showProblems( checks.judge( data, sums, new Date().toISOString().slice( 0, 10 ) ) );
					show( data );
				} );
			} )
			.then( function () {
				say( '[data-collect-message]', texts.collected, 'ok' );
			} )
			.catch( function () {
				say( '[data-collect-message]', texts.collect_fail, 'error' );
			} )
			.then( function () {
				collectButton.disabled = false;
			} );
	} );

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		if ( payload === null ) {
			return;
		}
		var button = form.querySelector( '[type="submit"]' );
		button.disabled = true;
		say( '[data-send-message]', texts.sending );
		fetch( config.endpoint, {
			method: 'POST',
			credentials: 'omit',
			referrerPolicy: 'no-referrer',
			headers: { 'Content-Type': 'application/json', 'X-FindRisk-Code': typedCode( code.value ) },
			body: payload
		} )
			.then( function ( answer ) {
				if ( answer.ok ) {
					say( '[data-send-message]', texts.sent, 'ok' );
					find( '[data-done]' ).hidden = false;
					code.value = '';
					return;
				}
				var text = texts.refused;
				if ( answer.status === 403 || answer.status === 404 || answer.status === 410 ) {
					text = texts.bad_code;
				} else if ( answer.status === 429 ) {
					text = texts.too_many;
				}
				say( '[data-send-message]', text, 'error' );
			} )
			.catch( function () {
				say( '[data-send-message]', texts.no_connection, 'error' );
			} )
			.then( function () {
				button.disabled = false;
			} );
	} );

	find( '[data-save]' ).addEventListener( 'click', function () {
		if ( payload === null ) {
			return;
		}
		var link = document.createElement( 'a' );
		link.href = URL.createObjectURL( new Blob( [ payload ], { type: 'application/json' } ) );
		link.download = config.file;
		document.body.appendChild( link );
		link.click();
		link.remove();
		setTimeout( function () {
			URL.revokeObjectURL( link.href );
		}, 1000 );
	} );
}() );
