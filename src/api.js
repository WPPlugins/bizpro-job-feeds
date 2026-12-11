import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';

const NS = '/bizpro-job-feeds/v1';

const get = ( path, query ) =>
	apiFetch( { path: addQueryArgs( NS + path, query ) } );
const post = ( path, data ) =>
	apiFetch( { path: NS + path, method: 'POST', data } );

export const api = {
	feeds: () => get( '/feeds' ),
	feed: ( id ) => get( `/feeds/${ id }` ),
	create: ( feed ) => post( '/feeds', { feed } ),
	save: ( id, feed ) => post( `/feeds/${ id }`, { feed } ),
	remove: ( id ) =>
		apiFetch( { path: `${ NS }/feeds/${ id }`, method: 'DELETE' } ),
	duplicate: ( id ) => post( `/feeds/${ id }/duplicate` ),
	rebuild: ( id ) => post( `/feeds/${ id }/rebuild` ),
	selftest: ( id ) => get( `/feeds/${ id }/selftest` ),
	runSelftest: ( id ) => post( `/feeds/${ id }/selftest` ),
	exportFeed: ( id ) => get( `/feeds/${ id }/export` ),
	importFeed: ( data, feedId ) =>
		post( '/import', { data, feed_id: feedId || '' } ),
	preview: ( feed, feedId ) =>
		post( '/preview', { feed, feed_id: feedId || '' } ),
	sources: ( postType, format ) =>
		get( '/sources', { post_type: postType, format } ),
	settings: () => get( '/settings' ),
	saveSettings: ( settings ) => post( '/settings', { settings } ),
	dismissOldCopies: () =>
		apiFetch( { path: `${ NS }/old-copies`, method: 'DELETE' } ),
};

/**
 * Human message from an apiFetch error.
 * @param error
 */
export function errorMessage( error ) {
	if ( error && error.message ) {
		return error.message;
	}
	return String( error || 'Unknown error' );
}
