import {
	useCallback,
	useEffect,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	Badge,
	Button,
	EmptyState,
	Menu,
	Spinner,
	Tabs,
	useConfirm,
	useToast,
} from '../ui';
import { api, errorMessage } from '../api';
import {
	clone,
	download,
	formatById,
	isEqual,
	postTypeLabel,
	writeRoute,
} from './utils';
import ImportDialog from './ImportDialog';
import Overview from './tabs/Overview';
import JobsTab from './tabs/Jobs';
import MappingTab from './tabs/Mapping';
import DeliveryTab from './tabs/Delivery';
import PreviewTab from './tabs/Preview';
import FormatMark from './FormatMark';

const PREVIEW_DELAY = 450;

export default function FeedEditor( {
	feedId,
	tab: routeTab,
	navigate,
	onTitle,
	dirtyRef,
} ) {
	const isNew = feedId === 'new';
	const toast = useToast();
	const confirm = useConfirm();

	const [ saved, setSaved ] = useState( null );
	const [ status, setStatus ] = useState( null );
	const [ draft, setDraft ] = useState( () =>
		isNew ? clone( formatById( 'linkedin' ).defaults ) : null
	);
	const [ loadError, setLoadError ] = useState( '' );
	const [ saving, setSaving ] = useState( false );
	const [ busyKeys, setBusyKeys ] = useState( {} );
	const [ sources, setSources ] = useState( {} );
	const [ preview, setPreview ] = useState( null );
	const [ previewing, setPreviewing ] = useState( false );
	const [ sampleIndex, setSampleIndex ] = useState( 0 );
	const [ importing, setImporting ] = useState( false );
	const [ tab, setTab ] = useState(
		routeTab || ( isNew ? 'jobs' : 'overview' )
	);

	const initial = useRef(
		isNew ? clone( formatById( 'linkedin' ).defaults ) : null
	);
	const fieldsTouched = useRef( false );
	const previewSeq = useRef( 0 );

	/* ----- Load ----- */
	useEffect( () => {
		if ( isNew ) {
			return;
		}
		api.feed( feedId )
			.then( ( res ) => {
				setSaved( res.feed );
				setStatus( res.status );
				setDraft( clone( res.feed ) );
			} )
			.catch( ( e ) => setLoadError( errorMessage( e ) ) );
	}, [ feedId, isNew ] );

	const base = saved || initial.current;
	const dirty = !! draft && !! base && ! isEqual( base, draft );

	useEffect( () => {
		dirtyRef.current = dirty;
	}, [ dirty, dirtyRef ] );

	useEffect( () => {
		onTitle( draft ? draft.title : '' );
	}, [ draft?.title, onTitle ] ); // eslint-disable-line react-hooks/exhaustive-deps

	useEffect( () => {
		if ( ! dirty ) {
			return undefined;
		}
		const warn = ( e ) => {
			e.preventDefault();
			e.returnValue = '';
		};
		window.addEventListener( 'beforeunload', warn );
		return () => window.removeEventListener( 'beforeunload', warn );
	}, [ dirty ] );

	/* ----- Sources (custom fields, taxonomies) for the chosen post type ----- */
	const postType = draft?.post_type;
	const formatId = draft?.format;
	useEffect( () => {
		if ( ! postType || sources[ postType ] ) {
			return;
		}
		api.sources( postType, formatId )
			.then( ( res ) => {
				setSources( ( s ) => ( { ...s, [ postType ]: res } ) );
				// A brand-new feed starts from a mapping matched to this post type's fields.
				if ( isNew && ! fieldsTouched.current ) {
					setDraft( ( d ) => ( { ...d, fields: res.suggested } ) );
					initial.current = {
						...initial.current,
						post_type: postType,
						fields: res.suggested,
					};
				}
			} )
			.catch( () =>
				setSources( ( s ) => ( {
					...s,
					[ postType ]: {
						meta: [],
						taxonomies: [],
						published: 0,
						suggested: [],
					},
				} ) )
			);
	}, [ postType, formatId, isNew ] ); // eslint-disable-line react-hooks/exhaustive-deps

	/* ----- Live preview of the draft ----- */
	useEffect( () => {
		if ( ! draft ) {
			return undefined;
		}
		const seq = ++previewSeq.current;
		setPreviewing( true );
		const timer = window.setTimeout(
			() => {
				api.preview( draft, isNew ? '' : feedId )
					.then( ( res ) => {
						if ( seq === previewSeq.current ) {
							setPreview( res );
							setPreviewing( false );
						}
					} )
					.catch(
						() =>
							seq === previewSeq.current && setPreviewing( false )
					);
			},
			preview ? PREVIEW_DELAY : 0
		);
		return () => window.clearTimeout( timer );
	}, [ draft ] ); // eslint-disable-line react-hooks/exhaustive-deps

	/* ----- Editing ----- */
	const set = useCallback(
		( key, value ) => setDraft( ( d ) => ( { ...d, [ key ]: value } ) ),
		[]
	);
	const setFields = useCallback( ( fn ) => {
		fieldsTouched.current = true;
		setDraft( ( d ) => ( {
			...d,
			fields: typeof fn === 'function' ? fn( d.fields ) : fn,
		} ) );
	}, [] );
	const setFilters = useCallback(
		( fn ) =>
			setDraft( ( d ) => ( {
				...d,
				filters: typeof fn === 'function' ? fn( d.filters ) : fn,
			} ) ),
		[]
	);

	const changeFormat = ( id ) => {
		const format = formatById( id );
		setDraft( ( d ) => ( {
			...d,
			format: id,
			fields: clone( format.defaults.fields ),
		} ) );
	};

	const changeTab = ( next ) => {
		setTab( next );
		writeRoute( { feed: feedId, tab: next }, true );
	};

	/* ----- Saving ----- */
	const save = useCallback( async () => {
		if ( ! draft || saving ) {
			return;
		}
		if ( ! isNew && ! dirty ) {
			return;
		}
		setSaving( true );
		try {
			if ( isNew ) {
				const res = await api.create( draft );
				dirtyRef.current = false;
				toast.success(
					__( 'Feed created and live', 'bizpro-job-feeds' ),
					__(
						'Give the feed URL to your job board.',
						'bizpro-job-feeds'
					)
				);
				navigate(
					{ feed: res.feed.id, tab: 'overview' },
					{ replace: true, force: true }
				);
				return;
			}
			const res = await api.save( feedId, draft );
			setSaved( res.feed );
			setStatus( res.status );
			setDraft( clone( res.feed ) );
			toast.success(
				__( 'Changes saved', 'bizpro-job-feeds' ),
				__( 'The feed was rebuilt and is live.', 'bizpro-job-feeds' )
			);
		} catch ( e ) {
			toast.error(
				__( 'Could not save the feed', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
		} finally {
			setSaving( false );
		}
	}, [ draft, saving, isNew, dirty, feedId, toast, navigate, dirtyRef ] );

	useEffect( () => {
		const onKey = ( e ) => {
			if ( ( e.metaKey || e.ctrlKey ) && e.key.toLowerCase() === 's' ) {
				e.preventDefault();
				save();
			}
		};
		document.addEventListener( 'keydown', onKey );
		return () => document.removeEventListener( 'keydown', onKey );
	}, [ save ] );

	/**
	 * Switch settings save on their own on a live feed.
	 * @param key
	 * @param value
	 * @param message
	 */
	const autosave = async ( key, value, message ) => {
		if ( isNew ) {
			set( key, value );
			return;
		}
		setBusyKeys( ( b ) => ( { ...b, [ key ]: true } ) );
		try {
			const res = await api.save( feedId, { [ key ]: value } );
			setSaved( res.feed );
			setStatus( res.status );
			setDraft( ( d ) => ( { ...d, [ key ]: res.feed[ key ] } ) );
			toast.success(
				message,
				__( 'Saved and live.', 'bizpro-job-feeds' )
			);
		} catch ( e ) {
			toast.error(
				__( 'Could not save that setting', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
		} finally {
			setBusyKeys( ( b ) => ( { ...b, [ key ]: false } ) );
		}
	};

	const discard = async () => {
		const ok = await confirm( {
			title: __( 'Discard unsaved changes?', 'bizpro-job-feeds' ),
			message: __(
				'The feed goes back to its last saved settings.',
				'bizpro-job-feeds'
			),
			confirmLabel: __( 'Discard changes', 'bizpro-job-feeds' ),
			danger: true,
		} );
		if ( ok ) {
			setDraft( clone( saved ) );
		}
	};

	/* ----- Actions menu ----- */
	const resetMapping = async () => {
		const ok = await confirm( {
			title: __( 'Reset the field mapping?', 'bizpro-job-feeds' ),
			message: __(
				'Every element goes back to the job board format’s default. Nothing changes on the live feed until you save.',
				'bizpro-job-feeds'
			),
			confirmLabel: __( 'Reset mapping', 'bizpro-job-feeds' ),
		} );
		if ( ok ) {
			const src = sources[ draft.post_type ];
			setFields(
				clone(
					src && src.suggested.length
						? src.suggested
						: formatById( draft.format ).defaults.fields
				)
			);
			changeTab( 'mapping' );
			toast.info(
				__( 'Mapping reset', 'bizpro-job-feeds' ),
				__( 'Review it, then save to publish.', 'bizpro-job-feeds' )
			);
		}
	};

	const duplicate = async () => {
		try {
			const res = await api.duplicate( feedId );
			toast.success(
				__( 'Feed duplicated', 'bizpro-job-feeds' ),
				__(
					'Give the copy its own name and address.',
					'bizpro-job-feeds'
				)
			);
			navigate( { feed: res.feed.id, tab: 'delivery' } );
		} catch ( e ) {
			toast.error(
				__( 'Could not duplicate the feed', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
		}
	};

	const exportFeed = async () => {
		try {
			const res = await api.exportFeed( feedId );
			download( res.filename, res.data );
		} catch ( e ) {
			toast.error(
				__( 'Could not download the settings', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
		}
	};

	const remove = async () => {
		const ok = await confirm( {
			title: sprintf(
				/* translators: %s: feed name. */ __(
					'Delete “%s”?',
					'bizpro-job-feeds'
				),
				saved.title
			),
			message: __(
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
			await api.remove( feedId );
			toast.success( __( 'Feed deleted', 'bizpro-job-feeds' ) );
			navigate( { feed: '', tab: '' }, { force: true } );
		} catch ( e ) {
			toast.error(
				__( 'Could not delete the feed', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
		}
	};

	const errors = useMemo(
		() =>
			preview
				? preview.issues.filter( ( i ) => i.level === 'error' ).length
				: 0,
		[ preview ]
	);
	const warnings = preview ? preview.issues.length - errors : 0;

	/* ----- Render ----- */
	if ( loadError ) {
		return (
			<div className="jr-card">
				<EmptyState
					icon="alert"
					title={ __(
						'This feed could not be loaded',
						'bizpro-job-feeds'
					) }
					actions={
						<Button
							onClick={ () => navigate( { feed: '', tab: '' } ) }
						>
							{ __( 'Back to feeds', 'bizpro-job-feeds' ) }
						</Button>
					}
				>
					{ loadError }
				</EmptyState>
			</div>
		);
	}
	if ( ! draft ) {
		return (
			<div className="jr-loading">
				<Spinner size={ 20 } />
			</div>
		);
	}

	const format = formatById( draft.format );
	const src = sources[ draft.post_type ] || null;
	const tabs = [
		! isNew && {
			id: 'overview',
			label: __( 'Overview', 'bizpro-job-feeds' ),
			icon: 'activity',
		},
		{
			id: 'jobs',
			label: __( 'Jobs', 'bizpro-job-feeds' ),
			icon: 'filter',
		},
		{
			id: 'mapping',
			label: __( 'Field mapping', 'bizpro-job-feeds' ),
			icon: 'columns',
			badge: errors > 0 ? <Badge tone="danger">{ errors }</Badge> : null,
		},
		{
			id: 'delivery',
			label: __( 'Delivery', 'bizpro-job-feeds' ),
			icon: 'send',
		},
		{
			id: 'preview',
			label: __( 'Preview', 'bizpro-job-feeds' ),
			icon: 'code',
			badge:
				! errors && warnings > 0 ? (
					<Badge tone="warning">{ warnings }</Badge>
				) : null,
		},
	].filter( Boolean );
	const activeTab = tabs.some( ( t ) => t.id === tab ) ? tab : tabs[ 0 ].id;

	const shared = {
		draft,
		set,
		setFields,
		setFilters,
		changeFormat,
		format,
		sources: src,
		preview,
		previewing,
		sampleIndex,
		setSampleIndex,
		isNew,
		saved,
		status,
		setStatus,
		autosave,
		busyKeys,
		feedId,
		goTo: changeTab,
	};

	let stateBadge;
	if ( isNew ) {
		stateBadge = (
			<Badge>{ __( 'Draft · not live yet', 'bizpro-job-feeds' ) }</Badge>
		);
	} else if ( dirty ) {
		stateBadge = (
			<Badge tone="warning" dot>
				{ __( 'Unsaved changes', 'bizpro-job-feeds' ) }
			</Badge>
		);
	} else {
		stateBadge = (
			<Badge tone="success" dot>
				{ __( 'Live', 'bizpro-job-feeds' ) }
			</Badge>
		);
	}

	return (
		<div className="jr-page jr-editor">
			<div className="jr-editor-head">
				<div className="jr-editor-head__row">
					<FormatMark
						format={ draft.format }
						size="lg"
						className="jr-editor-head__mark"
					/>
					<div className="jr-editor-head__titles">
						<h1 className="jr-page-title">
							{ draft.title ||
								__( 'Untitled feed', 'bizpro-job-feeds' ) }
						</h1>
						<div className="jr-editor-head__meta">
							{ stateBadge }
							<span>{ format.label }</span>
							<span className="jr-dot-sep" />
							<span>{ postTypeLabel( draft.post_type ) }</span>
							{ preview && (
								<>
									<span className="jr-dot-sep" />
									<span>
										{ sprintf(
											/* translators: %d: number of jobs. */
											_n(
												'%d job',
												'%d jobs',
												preview.count,
												'bizpro-job-feeds'
											),
											preview.count
										) }
									</span>
								</>
							) }
						</div>
					</div>
					<div className="jr-editor-head__actions">
						{ ! isNew && status && (
							<Button
								icon="external"
								href={ status.url }
								target="_blank"
								rel="noopener noreferrer"
							>
								{ __( 'Open feed', 'bizpro-job-feeds' ) }
							</Button>
						) }
						{ ! isNew && dirty && (
							<Button variant="ghost" onClick={ discard }>
								{ __( 'Discard', 'bizpro-job-feeds' ) }
							</Button>
						) }
						<Button
							variant="primary"
							icon={ isNew ? 'sparkles' : 'check' }
							onClick={ save }
							loading={ saving }
							disabled={ ! isNew && ! dirty }
							title={ __(
								'Save (Ctrl/⌘ + S)',
								'bizpro-job-feeds'
							) }
						>
							{ isNew
								? __( 'Create feed', 'bizpro-job-feeds' )
								: __( 'Save changes', 'bizpro-job-feeds' ) }
						</Button>
						<Menu
							items={ [
								! isNew && {
									label: __(
										'Duplicate',
										'bizpro-job-feeds'
									),
									icon: 'duplicate',
									onClick: duplicate,
								},
								! isNew && {
									label: __(
										'Download settings',
										'bizpro-job-feeds'
									),
									icon: 'download',
									onClick: exportFeed,
								},
								! isNew && {
									label: __(
										'Import settings…',
										'bizpro-job-feeds'
									),
									icon: 'upload',
									onClick: () => setImporting( true ),
								},
								isNew && {
									label: __(
										'Import a settings file…',
										'bizpro-job-feeds'
									),
									icon: 'upload',
									onClick: () => setImporting( true ),
								},
								{
									label: __(
										'Reset field mapping',
										'bizpro-job-feeds'
									),
									icon: 'refresh',
									onClick: resetMapping,
								},
								! isNew && { separator: true },
								! isNew && {
									label: __(
										'Delete feed',
										'bizpro-job-feeds'
									),
									icon: 'trash',
									danger: true,
									onClick: remove,
								},
							] }
						/>
					</div>
				</div>
				<Tabs
					tabs={ tabs }
					value={ activeTab }
					onChange={ changeTab }
					label={ __( 'Feed sections', 'bizpro-job-feeds' ) }
				/>
			</div>

			<div
				className="jr-editor-body"
				role="tabpanel"
				id={ `jr-panel-${ activeTab }` }
				aria-labelledby={ `jr-tab-${ activeTab }` }
			>
				{ activeTab === 'overview' && <Overview { ...shared } /> }
				{ activeTab === 'jobs' && <JobsTab { ...shared } /> }
				{ activeTab === 'mapping' && <MappingTab { ...shared } /> }
				{ activeTab === 'delivery' && <DeliveryTab { ...shared } /> }
				{ activeTab === 'preview' && <PreviewTab { ...shared } /> }
			</div>

			<ImportDialog
				open={ importing }
				onClose={ () => setImporting( false ) }
				feedId={ isNew ? '' : feedId }
				feedTitle={ saved ? saved.title : '' }
				onImported={ ( res ) => {
					setImporting( false );
					toast.success(
						__( 'Settings imported', 'bizpro-job-feeds' ),
						__(
							'The feed was rebuilt and is live.',
							'bizpro-job-feeds'
						)
					);
					if ( isNew || res.feed.id !== feedId ) {
						dirtyRef.current = false;
						navigate(
							{ feed: res.feed.id, tab: 'overview' },
							{ replace: true, force: true }
						);
						return;
					}
					setSaved( res.feed );
					setStatus( res.status );
					setDraft( clone( res.feed ) );
				} }
			/>
		</div>
	);
}
