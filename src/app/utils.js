import { __, _n, sprintf } from '@wordpress/i18n';

/** Data the PHP side prints before the app loads. */
export const boot = window.bizproJobFeedsAdmin || { bootstrap: {} };
export const config = boot.bootstrap;

export function formatById( id ) {
	return config.formats.find( ( f ) => f.id === id ) || config.formats[ 0 ];
}

export function postTypeLabel( name ) {
	const type = config.postTypes.find( ( t ) => t.name === name );
	return type ? type.label : name;
}

export function clone( value ) {
	return JSON.parse( JSON.stringify( value ) );
}

export function isEqual( a, b ) {
	return JSON.stringify( a ) === JSON.stringify( b );
}

/**
 * "3 minutes ago" style text for a Unix timestamp.
 * @param unix
 */
export function timeAgo( unix ) {
	if ( ! unix ) {
		return '—';
	}
	const seconds = Math.round( unix - Date.now() / 1000 );
	const units = [
		[ 'year', 31536000 ],
		[ 'month', 2592000 ],
		[ 'week', 604800 ],
		[ 'day', 86400 ],
		[ 'hour', 3600 ],
		[ 'minute', 60 ],
	];
	const rtf = new Intl.RelativeTimeFormat( undefined, { numeric: 'auto' } );
	for ( const [ unit, size ] of units ) {
		if ( Math.abs( seconds ) >= size ) {
			return rtf.format( Math.round( seconds / size ), unit );
		}
	}
	return __( 'just now', 'bizpro-job-feeds' );
}

export function dateTime( unix ) {
	if ( ! unix ) {
		return '';
	}
	return new Date( unix * 1000 ).toLocaleString( undefined, {
		dateStyle: 'medium',
		timeStyle: 'short',
	} );
}

/**
 * Short, recognizable name for a user agent string.
 * @param agent
 */
export function agentName( agent ) {
	if ( ! agent ) {
		return __( 'Unknown client', 'bizpro-job-feeds' );
	}
	const known = [
		[ /linkedin/i, 'LinkedIn' ],
		[ /indeed/i, 'Indeed' ],
		[ /ziprecruiter/i, 'ZipRecruiter' ],
		[ /glassdoor/i, 'Glassdoor' ],
		[ /googlebot|google/i, 'Google' ],
		[ /bingbot/i, 'Bing' ],
		[ /curl\//i, 'curl' ],
		[ /wget/i, 'Wget' ],
		[ /python/i, 'Python script' ],
		[
			/chrome|firefox|safari|edg/i,
			__( 'Web browser', 'bizpro-job-feeds' ),
		],
	];
	for ( const [ re, name ] of known ) {
		if ( re.test( agent ) ) {
			return name;
		}
	}
	return agent.split( /[\s/;(]/ )[ 0 ] || agent;
}

/**
 * Plain-text excerpt of an HTML value.
 * @param html
 * @param length
 */
export function excerpt( html, length = 90 ) {
	// DOMParser documents are inert: no scripts run and no images load.
	const doc = new window.DOMParser().parseFromString(
		String( html || '' ),
		'text/html'
	);
	const text = ( doc.body.textContent || '' ).replace( /\s+/g, ' ' ).trim();
	return text.length > length ? text.slice( 0, length - 1 ) + '…' : text;
}

export function download( filename, data ) {
	const blob = new window.Blob( [ JSON.stringify( data, null, 4 ) ], {
		type: 'application/json',
	} );
	const url = window.URL.createObjectURL( blob );
	const a = document.createElement( 'a' );
	a.href = url;
	a.download = filename;
	document.body.appendChild( a );
	a.click();
	a.remove();
	window.setTimeout( () => window.URL.revokeObjectURL( url ), 1000 );
}

export function randomKey( length = 24 ) {
	const chars = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	const bytes = new Uint8Array( length );
	window.crypto.getRandomValues( bytes );
	return Array.from( bytes, ( b ) => chars[ b % chars.length ] ).join( '' );
}

export function jobsLabel( count ) {
	return sprintf(
		/* translators: %d: number of jobs. */
		_n( '%d job', '%d jobs', count, 'bizpro-job-feeds' ),
		count
	);
}

/** Read/write ?feed= and ?tab= on the admin page URL. */
export function readRoute() {
	const params = new URLSearchParams( window.location.search );
	return {
		view: params.get( 'view' ) === 'settings' ? 'settings' : '',
		feed: params.get( 'feed' ) || '',
		tab: params.get( 'tab' ) || '',
	};
}

export function writeRoute( route, replace = false ) {
	const url = new URL( window.location.href );
	[ 'view', 'feed', 'tab' ].forEach( ( key ) => {
		if ( route[ key ] ) {
			url.searchParams.set( key, route[ key ] );
		} else {
			url.searchParams.delete( key );
		}
	} );
	// Drop notice params left over from the old PHP screens.
	url.searchParams.delete( 'bizpro_job_feeds_notice' );
	window.history[ replace ? 'replaceState' : 'pushState' ](
		route,
		'',
		url.toString()
	);
}
