import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	Badge,
	Button,
	CopyButton,
	EmptyState,
	Icon,
	Menu,
	Spinner,
	useConfirm,
	useToast,
} from '../ui';
import { api, errorMessage } from '../api';
import { agentName, download, timeAgo, dateTime } from './utils';
import ImportDialog from './ImportDialog';
import FormatMark from './FormatMark';

export default function FeedList( { navigate } ) {
	const [ feeds, setFeeds ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ importing, setImporting ] = useState( false );
	const toast = useToast();
	const confirm = useConfirm();

	const load = useCallback( () => {
		api.feeds()
			.then( ( list ) => {
				setFeeds( list );
				setError( '' );
			} )
			.catch( ( e ) => setError( errorMessage( e ) ) );
	}, [] );

	useEffect( load, [ load ] );

	const edit = ( id, tab = '' ) => navigate( { feed: id, tab } );

	const duplicate = async ( feed ) => {
		try {
			const res = await api.duplicate( feed.id );
			toast.success(
				__( 'Feed duplicated', 'bizpro-job-feeds' ),
				__(
					'Give the copy its own name and address.',
					'bizpro-job-feeds'
				)
			);
			edit( res.feed.id, 'delivery' );
		} catch ( e ) {
			toast.error(
				__( 'Could not duplicate the feed', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
		}
	};

	const exportFeed = async ( feed ) => {
		try {
			const res = await api.exportFeed( feed.id );
			download( res.filename, res.data );
		} catch ( e ) {
			toast.error(
				__( 'Could not download the settings', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
		}
	};

	const remove = async ( feed ) => {
		const ok = await confirm( {
			title: sprintf(
				/* translators: %s: feed name. */ __(
					'Delete “%s”?',
					'bizpro-job-feeds'
				),
				feed.title
			),
			message: feed.hasLegacy
				? __(
						'This feed also answers at old feed addresses. Job boards reading this feed or those addresses will get an error. This cannot be undone.',
						'bizpro-job-feeds'
					)
				: __(
						'Job boards reading this feed will get an error. This cannot be undone.',
						'bizpro-job-feeds'
					),
			confirmLabel: __( 'Delete feed', 'bizpro-job-feeds' ),
			danger: true,
		} );
		if ( ! ok ) {
			return;
		}
		try {
			await api.remove( feed.id );
			setFeeds( ( list ) => list.filter( ( f ) => f.id !== feed.id ) );
			toast.success( __( 'Feed deleted', 'bizpro-job-feeds' ) );
		} catch ( e ) {
			toast.error(
				__( 'Could not delete the feed', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
		}
	};

	const header = (
		<div className="jr-page-head">
			<div>
				<h1 className="jr-page-title">
					{ __( 'Feeds', 'bizpro-job-feeds' ) }
				</h1>
				<p className="jr-page-sub">
					{ __(
						'XML job feeds for job boards, built live from your published jobs.',
						'bizpro-job-feeds'
					) }
				</p>
			</div>
			<div className="jr-page-actions">
				<Button icon="upload" onClick={ () => setImporting( true ) }>
					{ __( 'Import', 'bizpro-job-feeds' ) }
				</Button>
				<Button
					variant="primary"
					icon="plus"
					onClick={ () => edit( 'new' ) }
				>
					{ __( 'New feed', 'bizpro-job-feeds' ) }
				</Button>
			</div>
		</div>
	);

	let body;
	if ( error ) {
		body = (
			<div className="jr-card">
				<EmptyState
					icon="alert"
					title={ __(
						'Could not load your feeds',
						'bizpro-job-feeds'
					) }
					actions={
						<Button onClick={ load }>
							{ __( 'Try again', 'bizpro-job-feeds' ) }
						</Button>
					}
				>
					{ error }
				</EmptyState>
			</div>
		);
	} else if ( null === feeds ) {
		body = (
			<div className="jr-loading">
				<Spinner size={ 20 } />
			</div>
		);
	} else if ( ! feeds.length ) {
		body = (
			<div className="jr-card">
				<EmptyState
					title={ __( 'Create your first feed', 'bizpro-job-feeds' ) }
					actions={
						<>
							<Button
								variant="primary"
								icon="plus"
								onClick={ () => edit( 'new' ) }
							>
								{ __( 'New feed', 'bizpro-job-feeds' ) }
							</Button>
							<Button
								icon="upload"
								onClick={ () => setImporting( true ) }
							>
								{ __( 'Import settings', 'bizpro-job-feeds' ) }
							</Button>
						</>
					}
				>
					{ __(
						'Pick the post type that holds your jobs, match each feed element to a field, and your feed is live. It updates itself whenever a job changes.',
						'bizpro-job-feeds'
					) }
				</EmptyState>
			</div>
		);
	} else {
		body = (
			<div className="jr-feed-list">
				{ feeds.map( ( feed ) => (
					// The whole card is a mouse shortcut; the title link is the keyboard path.
					// eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-noninteractive-element-interactions
					<article
						key={ feed.id }
						className="jr-feed-row"
						onClick={ ( e ) => {
							if (
								! e.target.closest(
									'button, a, .jr-url, .jr-menu'
								)
							) {
								edit( feed.id );
							}
						} }
					>
						<div className="jr-feed-row__main">
							<FormatMark format={ feed.format } />
							<div className="jr-feed-row__titles">
								<h2 className="jr-feed-row__title">
									<a
										href={ `?page=bizpro-job-feeds&feed=${ encodeURIComponent( feed.id ) }` }
										onClick={ ( e ) => {
											e.preventDefault();
											edit( feed.id );
										} }
									>
										{ feed.title }
									</a>
								</h2>
								<p className="jr-feed-row__meta">
									<span>{ feed.formatLabel }</span>
									<span className="jr-dot-sep" />
									<span>{ feed.postTypeLabel }</span>
									{ feed.filters > 0 && (
										<>
											<span className="jr-dot-sep" />
											<span>
												{ sprintf(
													/* translators: %d: number of filter rules. */
													_n(
														'%d filter',
														'%d filters',
														feed.filters,
														'bizpro-job-feeds'
													),
													feed.filters
												) }
											</span>
										</>
									) }
									{ feed.hasLegacy && (
										<>
											<span className="jr-dot-sep" />
											<span>
												{ __(
													'Answers at old URLs',
													'bizpro-job-feeds'
												) }
											</span>
										</>
									) }
								</p>
							</div>
						</div>

						<div className="jr-feed-row__stat">
							<span className="jr-feed-row__num">
								{ feed.build ? feed.build.count : '—' }
							</span>
							<span className="jr-feed-row__label">
								{ __( 'jobs', 'bizpro-job-feeds' ) }
							</span>
						</div>

						<div
							className="jr-feed-row__request"
							title={
								feed.lastRequest
									? dateTime( feed.lastRequest.time )
									: ''
							}
						>
							{ feed.lastRequest ? (
								<>
									<Badge tone="success" dot>
										{ timeAgo( feed.lastRequest.time ) }
									</Badge>
									<span className="jr-feed-row__agent">
										{ sprintf(
											/* translators: %s: client name, e.g. LinkedIn. */ __(
												'Read by %s',
												'bizpro-job-feeds'
											),
											agentName( feed.lastRequest.agent )
										) }
									</span>
								</>
							) : (
								<>
									<Badge>
										{ __(
											'Not requested yet',
											'bizpro-job-feeds'
										) }
									</Badge>
									<span className="jr-feed-row__agent">
										{ __(
											'Waiting for a job board',
											'bizpro-job-feeds'
										) }
									</span>
								</>
							) }
						</div>

						<div className="jr-feed-row__url">
							<div className="jr-url">
								<code
									className="jr-url__text"
									title={ feed.url }
								>
									{ feed.url.replace( /^https?:\/\//, '' ) }
								</code>
								<div className="jr-url__actions">
									<CopyButton text={ feed.url } />
								</div>
							</div>
						</div>

						<div className="jr-feed-row__actions">
							<Menu
								items={ [
									{
										label: __( 'Edit', 'bizpro-job-feeds' ),
										icon: 'edit',
										onClick: () => edit( feed.id ),
									},
									{
										label: __(
											'Open feed',
											'bizpro-job-feeds'
										),
										icon: 'external',
										href: feed.url,
										target: '_blank',
									},
									{
										label: __(
											'Duplicate',
											'bizpro-job-feeds'
										),
										icon: 'duplicate',
										onClick: () => duplicate( feed ),
									},
									{
										label: __(
											'Download settings',
											'bizpro-job-feeds'
										),
										icon: 'download',
										onClick: () => exportFeed( feed ),
									},
									{ separator: true },
									{
										label: __(
											'Delete',
											'bizpro-job-feeds'
										),
										icon: 'trash',
										danger: true,
										onClick: () => remove( feed ),
									},
								] }
							/>
							<Icon
								name="chevronDown"
								size={ 16 }
								className="jr-feed-row__chevron"
							/>
						</div>
					</article>
				) ) }
			</div>
		);
	}

	return (
		<div className="jr-page">
			{ header }
			{ body }
			<ImportDialog
				open={ importing }
				onClose={ () => setImporting( false ) }
				onImported={ ( res ) => {
					setImporting( false );
					toast.success(
						__( 'Feed imported', 'bizpro-job-feeds' ),
						__(
							'It is live now. Check the mapping and URLs.',
							'bizpro-job-feeds'
						)
					);
					edit( res.feed.id );
				} }
			/>
		</div>
	);
}
