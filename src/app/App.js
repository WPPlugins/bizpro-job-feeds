import {
	createInterpolateElement,
	useCallback,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';
import { Icon, Logo, Notice, useConfirm, Button } from '../ui';
import { api } from '../api';
import { config, readRoute, writeRoute } from './utils';
import FeedList from './FeedList';
import FeedEditor from './FeedEditor';
import Settings from './Settings';

const VENDOR_URL = 'https://bizproweb.net/';

/**
 * Link to the publisher's site, tagged so BIZPROWEB can tell visits from
 * the plugin apart. Nothing is sent anywhere unless the admin clicks it.
 *
 * @param {string} placement Where the link is: "header" or "footer".
 * @return {string} URL.
 */
const vendorUrl = ( placement ) =>
	addQueryArgs( VENDOR_URL, {
		utm_source: 'bizpro-job-feeds',
		utm_medium: 'wp-admin',
		utm_campaign: 'plugin',
		utm_content: placement,
	} );

export default function App() {
	const [ route, setRoute ] = useState( () => readRoute() );
	const [ title, setTitle ] = useState( '' );
	const dirtyRef = useRef( false );
	const confirm = useConfirm();

	useEffect( () => {
		const onPop = () => setRoute( readRoute() );
		window.addEventListener( 'popstate', onPop );
		return () => window.removeEventListener( 'popstate', onPop );
	}, [] );

	const navigate = useCallback(
		async ( next, { replace = false, force = false } = {} ) => {
			const leaving =
				next.feed !== route.feed || ( next.view || '' ) !== route.view;
			if ( ! force && dirtyRef.current && leaving ) {
				const leave = await confirm( {
					title: __( 'Discard unsaved changes?', 'bizpro-job-feeds' ),
					message:
						route.view === 'settings'
							? __(
									'Your settings have not been saved. Leaving now discards them.',
									'bizpro-job-feeds'
								)
							: __(
									'Your changes to this feed have not been saved. Leaving now discards them.',
									'bizpro-job-feeds'
								),
					confirmLabel: __( 'Discard changes', 'bizpro-job-feeds' ),
					danger: true,
				} );
				if ( ! leave ) {
					return;
				}
			}
			dirtyRef.current = false;
			writeRoute( next, replace );
			setRoute( next );
			window.scrollTo( { top: 0 } );
		},
		[ route.feed, route.view, confirm ]
	);

	const env = config.environment || {};
	const [ oldCopies, setOldCopies ] = useState( env.oldCopies || [] );
	const dismissOldCopies = () => {
		setOldCopies( [] );
		api.dismissOldCopies().catch( () => {} );
	};
	const inSettings = route.view === 'settings';
	const inEditor = ! inSettings && !! route.feed;
	const sections = [
		{
			view: '',
			icon: 'feed',
			label: __( 'Feeds', 'bizpro-job-feeds' ),
			url: window.bizproJobFeedsAdmin.pageUrl,
		},
		{
			view: 'settings',
			icon: 'settings',
			label: __( 'Settings', 'bizpro-job-feeds' ),
			url: window.bizproJobFeedsAdmin.pageUrl + '&view=settings',
		},
	];

	// Keep the dashboard's BizPro Job Feeds submenu in step with the app: highlight the
	// current entry, and switch views in place instead of reloading the page.
	useEffect( () => {
		const links = document.querySelectorAll(
			'#toplevel_page_bizpro-job-feeds .wp-submenu a'
		);
		const handlers = [];
		links.forEach( ( link ) => {
			const view = link.href.includes( 'view=settings' )
				? 'settings'
				: '';
			const active = view === route.view;
			link.classList.toggle( 'current', active );
			link.parentElement.classList.toggle( 'current', active );
			if ( active ) {
				link.setAttribute( 'aria-current', 'page' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
			const onClick = ( e ) => {
				if ( e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0 ) {
					return; // Let "open in new tab" work.
				}
				e.preventDefault();
				navigate( { view } );
			};
			link.addEventListener( 'click', onClick );
			handlers.push( [ link, onClick ] );
		} );
		return () =>
			handlers.forEach( ( [ link, onClick ] ) =>
				link.removeEventListener( 'click', onClick )
			);
	}, [ route.view, navigate ] );

	return (
		<div className="jr-app">
			<header className="jr-topbar">
				<div className="jr-topbar__inner">
					<a
						href={ window.bizproJobFeedsAdmin.pageUrl }
						className="jr-brand"
						onClick={ ( e ) => {
							e.preventDefault();
							navigate( { feed: '', tab: '' } );
						} }
					>
						<Logo height={ 30 } />
						<span className="jr-brand__version">
							v{ config.version }
						</span>
					</a>
					<nav
						className="jr-crumbs"
						aria-label={ __( 'Breadcrumb', 'bizpro-job-feeds' ) }
					>
						<span className="jr-crumbs__sep">/</span>
						{ inSettings && (
							<span aria-current="page">
								{ __( 'Settings', 'bizpro-job-feeds' ) }
							</span>
						) }
						{ inEditor && (
							<a
								href={ window.bizproJobFeedsAdmin.pageUrl }
								onClick={ ( e ) => {
									e.preventDefault();
									navigate( { feed: '', tab: '' } );
								} }
							>
								{ __( 'Feeds', 'bizpro-job-feeds' ) }
							</a>
						) }
						{ ! inSettings && ! inEditor && (
							<span aria-current="page">
								{ __( 'Feeds', 'bizpro-job-feeds' ) }
							</span>
						) }
						{ inEditor && (
							<>
								<span className="jr-crumbs__sep">/</span>
								<span
									aria-current="page"
									className="jr-crumbs__current"
								>
									{ title ||
										__( 'New feed', 'bizpro-job-feeds' ) }
								</span>
							</>
						) }
					</nav>
					<div className="jr-topbar__end">
						<nav
							className="jr-sections"
							aria-label={ __(
								'BizPro Job Feeds',
								'bizpro-job-feeds'
							) }
						>
							{ sections.map( ( section ) => {
								const active = section.view === route.view;
								return (
									<Button
										key={ section.view || 'feeds' }
										variant="ghost"
										size="sm"
										icon={ section.icon }
										href={ section.url }
										className={ active ? 'is-active' : '' }
										aria-current={
											active ? 'page' : undefined
										}
										onClick={ ( e ) => {
											e.preventDefault();
											navigate( { view: section.view } );
										} }
									>
										{ section.label }
									</Button>
								);
							} ) }
						</nav>
						<span
							className="jr-topbar__divider"
							aria-hidden="true"
						/>
						<a
							href={ vendorUrl( 'header' ) }
							className="jr-vendor"
							target="_blank"
							rel="noopener noreferrer"
						>
							<img
								src={ window.bizproJobFeedsAdmin.vendorLogo }
								alt={ __(
									'BIZPROWEB (opens in a new tab)',
									'bizpro-job-feeds'
								) }
								width="100"
								height="20"
							/>
						</a>
					</div>
				</div>
			</header>

			<main className="jr-main">
				{ env.oldPluginActive && (
					<div className="jr-banner">
						<Notice
							tone="warning"
							title={ __(
								'One last step: remove "Job Board Feeds"',
								'bizpro-job-feeds'
							) }
							actions={
								<Button size="sm" href={ env.pluginsUrl }>
									{ __(
										'Go to Plugins',
										'bizpro-job-feeds'
									) }
								</Button>
							}
						>
							{ env.migratedFeeds > 0 &&
								sprintf(
									/* translators: %d: number of feeds. */
									_n(
										'BizPro Job Feeds imported %d feed from Job Board Feeds, its earlier name, and its addresses have not changed.',
										'BizPro Job Feeds imported %d feeds from Job Board Feeds, its earlier name, and their addresses have not changed.',
										env.migratedFeeds,
										'bizpro-job-feeds'
									),
									env.migratedFeeds
								) + ' ' }
							{ __(
								'Deactivate and delete the old plugin to finish.',
								'bizpro-job-feeds'
							) }
						</Notice>
					</div>
				) }

				{ oldCopies.length > 0 && (
					<div className="jr-banner">
						<Notice
							tone="warning"
							title={ __(
								'Old static copies are no longer updated',
								'bizpro-job-feeds'
							) }
							actions={
								<Button size="sm" onClick={ dismissOldCopies }>
									{ __( 'Dismiss', 'bizpro-job-feeds' ) }
								</Button>
							}
						>
							<p>
								{ __(
									'An earlier version wrote static copies of your feeds to the files below. Static copies are now kept in their own folder, so these files are no longer updated, but they can still be downloaded. If a job board reads one of them, give it the new address from the feed’s Overview tab. Then delete the old file, for example with your host’s file manager. BizPro Job Feeds never deletes files outside its own folder.',
									'bizpro-job-feeds'
								) }
							</p>
							<ul className="jr-old-copies">
								{ oldCopies.map( ( copy ) => (
									<li key={ copy.path }>
										<a
											href={ copy.url }
											target="_blank"
											rel="noreferrer"
										>
											<code>{ copy.path }</code>
										</a>
									</li>
								) ) }
							</ul>
						</Notice>
					</div>
				) }

				{ inSettings && <Settings dirtyRef={ dirtyRef } /> }
				{ inEditor && (
					<FeedEditor
						key={ route.feed }
						feedId={ route.feed }
						tab={ route.tab }
						navigate={ navigate }
						onTitle={ setTitle }
						dirtyRef={ dirtyRef }
					/>
				) }
				{ ! inSettings && ! inEditor && (
					<FeedList navigate={ navigate } />
				) }
			</main>
			<footer className="jr-footer">
				<p className="jr-footer__note">
					<Icon name="feed" size={ 14 } />
					{ __(
						'Feeds are built live from your published jobs and refresh the moment a job changes.',
						'bizpro-job-feeds'
					) }
				</p>
				<p className="jr-footer__credit">
					{ createInterpolateElement(
						__(
							'Made with <heart /> in Miami Beach by <link>BIZPROWEB</link>',
							'bizpro-job-feeds'
						),
						{
							heart: (
								<span
									className="jr-heart"
									role="img"
									aria-label={ __(
										'love',
										'bizpro-job-feeds'
									) }
								>
									♥
								</span>
							),
							link: (
								// eslint-disable-next-line jsx-a11y/anchor-has-content -- text comes from the translated string.
								<a
									href={ vendorUrl( 'footer' ) }
									target="_blank"
									rel="noopener noreferrer"
								/>
							),
						}
					) }
				</p>
			</footer>
		</div>
	);
}
