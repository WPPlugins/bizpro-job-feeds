import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import {
	Badge,
	Button,
	Card,
	Field,
	Input,
	Notice,
	Spinner,
	Switch,
	useToast,
} from '../ui';
import { api, errorMessage } from '../api';
import { clone, isEqual } from './utils';

/**
 * Global plugin settings: Built-in Jobs, company defaults and uninstall.
 *
 * @param {Object} props
 * @param {Object} props.dirtyRef Set while there are unsaved changes.
 */
export default function Settings( { dirtyRef } ) {
	const [ saved, setSaved ] = useState( null );
	const [ draft, setDraft ] = useState( null );
	const [ fallbacks, setFallbacks ] = useState( {} );
	const [ available, setAvailable ] = useState( {} );
	const [ links, setLinks ] = useState( {} );
	const [ home, setHome ] = useState( '' );
	const [ error, setError ] = useState( '' );
	const [ saving, setSaving ] = useState( false );
	const toast = useToast();

	const apply = ( res ) => {
		setSaved( res.settings );
		setDraft( clone( res.settings ) );
		setFallbacks( res.fallbacks || {} );
		setAvailable( res.available || {} );
		setLinks( res.jobs || {} );
		setHome( res.home || '' );
	};

	useEffect( () => {
		api.settings()
			.then( apply )
			.catch( ( e ) => setError( errorMessage( e ) ) );
	}, [] );

	const dirty = !! draft && ! isEqual( saved, draft );
	useEffect( () => {
		dirtyRef.current = dirty;
	}, [ dirty, dirtyRef ] );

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

	const set = ( key, value ) =>
		setDraft( ( current ) => ( { ...current, [ key ]: value } ) );

	const save = useCallback( async () => {
		if ( ! dirty || saving ) {
			return;
		}
		setSaving( true );
		try {
			const res = await api.saveSettings( draft );
			const menuChanged =
				res.settings.jobs_enabled !== saved.jobs_enabled;
			apply( res );
			if ( menuChanged ) {
				// The dashboard menu is drawn by WordPress, so reload to show or hide Jobs.
				dirtyRef.current = false;
				toast.success(
					__( 'Settings saved', 'bizpro-job-feeds' ),
					__(
						'Reloading to update the dashboard menu…',
						'bizpro-job-feeds'
					)
				);
				window.setTimeout( () => window.location.reload(), 900 );
				return;
			}
			toast.success( __( 'Settings saved', 'bizpro-job-feeds' ) );
		} catch ( e ) {
			toast.error(
				__( 'Could not save the settings', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
		} finally {
			setSaving( false );
		}
	}, [ dirty, saving, draft, saved, toast, dirtyRef ] );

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

	const header = (
		<div className="jr-page-head">
			<div>
				<h1 className="jr-page-title">
					{ __( 'Settings', 'bizpro-job-feeds' ) }
				</h1>
				<p className="jr-page-sub">
					{ __(
						'Options that apply to every feed.',
						'bizpro-job-feeds'
					) }
				</p>
			</div>
			<div className="jr-page-actions">
				{ dirty && (
					<Button
						variant="ghost"
						onClick={ () => setDraft( clone( saved ) ) }
						disabled={ saving }
					>
						{ __( 'Discard', 'bizpro-job-feeds' ) }
					</Button>
				) }
				<Button
					variant="primary"
					icon="check"
					loading={ saving }
					disabled={ ! dirty }
					onClick={ save }
					title={ __( 'Save (Ctrl/⌘ + S)', 'bizpro-job-feeds' ) }
				>
					{ __( 'Save settings', 'bizpro-job-feeds' ) }
				</Button>
			</div>
		</div>
	);

	if ( error ) {
		return (
			<div className="jr-page">
				{ header }
				<Notice
					tone="danger"
					title={ __(
						'Could not load the settings',
						'bizpro-job-feeds'
					) }
				>
					{ error }
				</Notice>
			</div>
		);
	}

	if ( ! draft ) {
		return (
			<div className="jr-page">
				{ header }
				<div className="jr-loading">
					<Spinner size={ 20 } />
				</div>
			</div>
		);
	}

	return (
		<div className="jr-page jr-settings">
			{ header }
			<div className="jr-stack-lg">
				<Card
					icon="sparkles"
					title={ __( 'Built-in Jobs', 'bizpro-job-feeds' ) }
					description={ __(
						'A ready-made Jobs custom post type with standard job fields, for sites that do not already have one from ACF, JetEngine or WP Job Manager.',
						'bizpro-job-feeds'
					) }
					actions={
						( ! available.jobs && (
							<Badge tone="accent">
								{ __( 'Coming soon', 'bizpro-job-feeds' ) }
							</Badge>
						) ) ||
						( saved.jobs_enabled && links.manage && (
							<>
								{ links.archive && (
									<Button
										size="sm"
										variant="ghost"
										icon="external"
										href={ links.archive }
										target="_blank"
										rel="noopener noreferrer"
									>
										{ __(
											'View jobs',
											'bizpro-job-feeds'
										) }
									</Button>
								) }
								<Button size="sm" href={ links.manage }>
									{ __( 'Manage jobs', 'bizpro-job-feeds' ) }
								</Button>
							</>
						) )
					}
				>
					<Switch
						checked={ !! draft.jobs_enabled }
						onChange={ ( value ) => set( 'jobs_enabled', value ) }
						disabled={ ! available.jobs }
						label={ __(
							'Turn on Built-in Jobs',
							'bizpro-job-feeds'
						) }
						description={ __(
							'Adds a Jobs menu to the dashboard and creates a Jobs custom post type with standard job fields: company, location, how to apply, salary, employment type, experience level and expiry date. New LinkedIn feeds on Jobs are mapped for you. If you turn it off later, the Jobs menu disappears, but every job you added is kept and comes back when you turn it on again.',
							'bizpro-job-feeds'
						) }
					/>
					{ draft.jobs_enabled && (
						<div className="jr-settings__sub">
							<Switch
								checked={ !! draft.jobs_public }
								onChange={ ( value ) =>
									set( 'jobs_public', value )
								}
								label={ __(
									'Public job pages',
									'bizpro-job-feeds'
								) }
								description={ __(
									'Gives each job its own page on your site, plus a page listing every job. Job boards send applicants to these pages, and Google for Jobs reads them. Turn this off to keep jobs in your feeds only.',
									'bizpro-job-feeds'
								) }
							/>
							{ draft.jobs_public && (
								<Field
									label={ __(
										'Job page address',
										'bizpro-job-feeds'
									) }
									hint={ sprintf(
										/* translators: %s: example job page URL. */
										__(
											'For example: %s. Pick a word no page on your site already uses.',
											'bizpro-job-feeds'
										),
										home +
											( draft.jobs_slug || 'jobs' ) +
											'/' +
											__(
												'marketing-manager',
												'bizpro-job-feeds'
											) +
											'/'
									) }
								>
									{ ( id ) => (
										<Input
											id={ id }
											prefix="/"
											suffix="/"
											value={ draft.jobs_slug }
											placeholder="jobs"
											onChange={ ( e ) =>
												set(
													'jobs_slug',
													e.target.value
												)
											}
										/>
									) }
								</Field>
							) }
						</div>
					) }
				</Card>

				<Card
					icon="info"
					title={ __( 'Company', 'bizpro-job-feeds' ) }
					description={ __(
						'Used in feed headers, and for any job that does not have its own company details. Leave empty to use your site details.',
						'bizpro-job-feeds'
					) }
				>
					<div className="jr-grid-2">
						<Field
							label={ __( 'Company name', 'bizpro-job-feeds' ) }
						>
							{ ( id ) => (
								<Input
									id={ id }
									value={ draft.company_name }
									placeholder={ fallbacks.company_name }
									onChange={ ( e ) =>
										set( 'company_name', e.target.value )
									}
								/>
							) }
						</Field>
						<Field
							label={ __(
								'Company website',
								'bizpro-job-feeds'
							) }
						>
							{ ( id ) => (
								<Input
									id={ id }
									type="url"
									inputMode="url"
									value={ draft.company_url }
									placeholder={ fallbacks.company_url }
									onChange={ ( e ) =>
										set( 'company_url', e.target.value )
									}
								/>
							) }
						</Field>
					</div>
				</Card>

				<Card icon="trash" title={ __( 'Data', 'bizpro-job-feeds' ) }>
					<Switch
						checked={ !! draft.delete_data }
						onChange={ ( value ) => set( 'delete_data', value ) }
						label={ __(
							'Delete BizPro Job Feeds data when the plugin is deleted',
							'bizpro-job-feeds'
						) }
						description={ __(
							'Removes feeds, settings and cached feeds when you delete BizPro Job Feeds from the Plugins screen. Jobs and static feed files are always kept. Turn this off to keep everything for a reinstall.',
							'bizpro-job-feeds'
						) }
					/>
				</Card>
			</div>
		</div>
	);
}
