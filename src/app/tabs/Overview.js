import { useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	Badge,
	Button,
	Card,
	Icon,
	Notice,
	Spinner,
	Stat,
	UrlField,
	useToast,
} from '../../ui';
import { api, errorMessage } from '../../api';
import { agentName, config, dateTime, timeAgo } from '../utils';

function TestBadge( { test } ) {
	if ( ! test ) {
		return (
			<Badge>
				<Spinner size={ 10 } /> { __( 'Testing', 'bizpro-job-feeds' ) }
			</Badge>
		);
	}
	if ( test.ok === true ) {
		return (
			<Badge tone="success" dot>
				{ __( 'Working', 'bizpro-job-feeds' ) }
			</Badge>
		);
	}
	if ( test.ok === false ) {
		return (
			<Badge tone="danger" dot>
				{ __( 'Problem', 'bizpro-job-feeds' ) }
			</Badge>
		);
	}
	return <Badge>{ __( 'Not tested', 'bizpro-job-feeds' ) }</Badge>;
}

export default function Overview( {
	feedId,
	saved,
	status,
	setStatus,
	preview,
	goTo,
} ) {
	const toast = useToast();
	const [ tests, setTests ] = useState( null );
	const [ testing, setTesting ] = useState( false );
	const [ rebuilding, setRebuilding ] = useState( false );

	const runTests = async () => {
		setTesting( true );
		setTests( null );
		try {
			setTests( await api.runSelftest( feedId ) );
		} catch ( e ) {
			toast.error(
				__( 'Could not test the feed URLs', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
			setTests( [] );
		} finally {
			setTesting( false );
		}
	};

	useEffect( () => {
		api.selftest( feedId )
			.then( ( cached ) => ( cached ? setTests( cached ) : runTests() ) )
			.catch( () => setTests( [] ) );
	}, [ feedId, status?.url ] ); // eslint-disable-line react-hooks/exhaustive-deps

	const rebuild = async () => {
		setRebuilding( true );
		try {
			const res = await api.rebuild( feedId );
			setStatus( res.status );
			toast.success(
				__( 'Feed rebuilt', 'bizpro-job-feeds' ),
				sprintf(
					/* translators: %d: number of jobs. */ __(
						'%d jobs in the feed.',
						'bizpro-job-feeds'
					),
					res.status.build?.count ?? 0
				)
			);
		} catch ( e ) {
			toast.error(
				__( 'Could not rebuild the feed', 'bizpro-job-feeds' ),
				errorMessage( e )
			);
		} finally {
			setRebuilding( false );
		}
	};

	if ( ! status ) {
		return null;
	}

	const build = status.build;
	const last = status.log[ 0 ];
	const errors = preview
		? preview.issues.filter( ( i ) => i.level === 'error' ).length
		: 0;
	const warnings = preview ? preview.issues.length - errors : 0;
	const testFor = ( url ) =>
		tests
			? tests.find( ( t ) => t.url === url ) || { ok: null, message: '' }
			: null;
	// Old addresses are not answered while the feed has an access key.
	const legacy =
		saved.legacy_urls && ! saved.access_key
			? saved.legacy_urls.split( /\r?\n/ ).filter( Boolean )
			: [];
	const problems = tests ? tests.filter( ( t ) => t.ok === false ) : [];

	let checkStat;
	if ( ! preview ) {
		checkStat = (
			<Stat label={ __( 'Feed check', 'bizpro-job-feeds' ) } value="…" />
		);
	} else if ( errors ) {
		checkStat = (
			<Stat
				tone="danger"
				label={ __( 'Feed check', 'bizpro-job-feeds' ) }
				value={ sprintf(
					/* translators: %d: number of errors. */
					_n( '%d error', '%d errors', errors, 'bizpro-job-feeds' ),
					errors
				) }
				sub={
					<Button variant="link" onClick={ () => goTo( 'preview' ) }>
						{ __( 'Review issues', 'bizpro-job-feeds' ) }
					</Button>
				}
			/>
		);
	} else if ( warnings ) {
		checkStat = (
			<Stat
				tone="warning"
				label={ __( 'Feed check', 'bizpro-job-feeds' ) }
				value={ sprintf(
					/* translators: %d: number of warnings. */
					_n(
						'%d warning',
						'%d warnings',
						warnings,
						'bizpro-job-feeds'
					),
					warnings
				) }
				sub={
					<Button variant="link" onClick={ () => goTo( 'preview' ) }>
						{ __( 'Review', 'bizpro-job-feeds' ) }
					</Button>
				}
			/>
		);
	} else {
		checkStat = (
			<Stat
				tone="success"
				label={ __( 'Feed check', 'bizpro-job-feeds' ) }
				value={ __( 'All good', 'bizpro-job-feeds' ) }
				sub={ __(
					'Every required element has a value',
					'bizpro-job-feeds'
				) }
			/>
		);
	}

	return (
		<div className="jr-stack-lg">
			{ config.environment.wpAllExport && legacy.length > 0 && (
				<Notice
					tone="warning"
					title={ __(
						'WP All Export is still active',
						'bizpro-job-feeds'
					) }
				>
					{ __(
						'While it is active it keeps answering its own File URL and may overwrite its export file, so the old URLs below only fully switch to BizPro Job Feeds once it is deactivated. Check the feed first, then deactivate WP All Export.',
						'bizpro-job-feeds'
					) }
				</Notice>
			) }
			{ problems.length > 0 && (
				<Notice
					tone="danger"
					title={ __(
						'A feed address is not working',
						'bizpro-job-feeds'
					) }
				>
					{ problems[ 0 ].message }
				</Notice>
			) }

			<div className="jr-stats">
				<Stat
					label={ __( 'Jobs in the feed', 'bizpro-job-feeds' ) }
					value={ build ? build.count : '—' }
					sub={
						build
							? sprintf(
									/* translators: %s: relative time. */ __(
										'Built %s',
										'bizpro-job-feeds'
									),
									timeAgo( build.built )
								)
							: __( 'Not built yet', 'bizpro-job-feeds' )
					}
				/>
				<Stat
					label={ __( 'Last requested', 'bizpro-job-feeds' ) }
					value={
						last
							? timeAgo( last.time )
							: __( 'Never', 'bizpro-job-feeds' )
					}
					sub={
						last
							? sprintf(
									/* translators: %s: client name. */ __(
										'by %s',
										'bizpro-job-feeds'
									),
									agentName( last.agent )
								)
							: __(
									'Job boards usually check a few times a day',
									'bizpro-job-feeds'
								)
					}
				/>
				{ checkStat }
			</div>

			<Card
				title={ __( 'Feed addresses', 'bizpro-job-feeds' ) }
				icon="link"
				description={ __(
					'Give the job board the first address. Each address is tested from your server to confirm it reaches the feed.',
					'bizpro-job-feeds'
				) }
				actions={
					<>
						<Button
							size="sm"
							icon="refresh"
							onClick={ runTests }
							loading={ testing }
						>
							{ __( 'Test again', 'bizpro-job-feeds' ) }
						</Button>
						<Button
							size="sm"
							icon="activity"
							onClick={ rebuild }
							loading={ rebuilding }
						>
							{ __( 'Rebuild now', 'bizpro-job-feeds' ) }
						</Button>
					</>
				}
			>
				<ul className="jr-url-list">
					{ [
						{
							url: status.url,
							label: __( 'Feed URL', 'bizpro-job-feeds' ),
							primary: true,
						},
						{
							url: status.slashUrl,
							label: __( 'Without .xml', 'bizpro-job-feeds' ),
						},
					]
						.concat(
							legacy.map( ( url ) => ( {
								url,
								label: __( 'Old address', 'bizpro-job-feeds' ),
							} ) )
						)
						.map( ( item ) => {
							const test = testFor( item.url );
							return (
								<li
									key={ item.url }
									className={
										item.primary ? 'is-primary' : ''
									}
								>
									<div className="jr-url-list__head">
										<span className="jr-url-list__label">
											{ item.label }
										</span>
										<TestBadge test={ test } />
									</div>
									<UrlField url={ item.url } />
									{ test && test.message && (
										<p className="jr-url-list__msg">
											{ test.message }
										</p>
									) }
								</li>
							);
						} ) }
					{ status.static && (
						<li>
							<div className="jr-url-list__head">
								<span className="jr-url-list__label">
									{ __(
										'Static file copy',
										'bizpro-job-feeds'
									) }
								</span>
								{ status.static.written ? (
									<Badge tone="success" dot>
										{ __( 'Written', 'bizpro-job-feeds' ) }
									</Badge>
								) : (
									<Badge tone="warning">
										{ __(
											'Not written yet',
											'bizpro-job-feeds'
										) }
									</Badge>
								) }
							</div>
							<UrlField url={ status.static.url } />
							<p className="jr-url-list__msg">
								{ status.static.written
									? sprintf(
											/* translators: %s: date and time. */ __(
												'Rewritten whenever a job changes. Last written %s.',
												'bizpro-job-feeds'
											),
											dateTime( status.static.written )
										)
									: __(
											'Click “Rebuild now” to write it.',
											'bizpro-job-feeds'
										) }
							</p>
						</li>
					) }
				</ul>
				<details className="jr-disclosure jr-disclosure--quiet">
					<summary>
						{ __( 'Backup address', 'bizpro-job-feeds' ) }
					</summary>
					<p className="jr-muted jr-mb-8">
						{ __(
							'Works even if the web server blocks the addresses above.',
							'bizpro-job-feeds'
						) }
					</p>
					<UrlField url={ status.plainUrl } />
				</details>
			</Card>

			<Card
				title={ __( 'Recent requests', 'bizpro-job-feeds' ) }
				icon="clock"
				description={ __(
					'Who has read this feed lately. No IP addresses are stored.',
					'bizpro-job-feeds'
				) }
				padded={ ! status.log.length }
			>
				{ status.log.length === 0 ? (
					<p className="jr-muted">
						{ __(
							'No one has requested this feed yet. Once you give the URL to a job board, its visits show up here.',
							'bizpro-job-feeds'
						) }
					</p>
				) : (
					<table className="jr-table">
						<thead>
							<tr>
								<th>{ __( 'When', 'bizpro-job-feeds' ) }</th>
								<th>{ __( 'Client', 'bizpro-job-feeds' ) }</th>
								<th>
									{ __( 'Address used', 'bizpro-job-feeds' ) }
								</th>
							</tr>
						</thead>
						<tbody>
							{ status.log.map( ( entry, i ) => (
								<tr key={ i }>
									<td title={ dateTime( entry.time ) }>
										{ timeAgo( entry.time ) }
									</td>
									<td>
										<span className="jr-agent">
											<Icon name="activity" size={ 14 } />
											<span>
												<strong>
													{ agentName( entry.agent ) }
												</strong>
												<span
													className="jr-agent__ua"
													title={ entry.agent }
												>
													{ entry.agent || '—' }
												</span>
											</span>
										</span>
									</td>
									<td>
										{ entry.via === 'legacy' ? (
											<Badge>
												{ __(
													'Old address',
													'bizpro-job-feeds'
												) }
											</Badge>
										) : (
											<Badge tone="accent">
												{ __(
													'Feed URL',
													'bizpro-job-feeds'
												) }
											</Badge>
										) }
									</td>
								</tr>
							) ) }
						</tbody>
					</table>
				) }
			</Card>
		</div>
	);
}
