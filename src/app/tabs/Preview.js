import { Fragment, useMemo, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import {
	Badge,
	Card,
	CopyButton,
	EmptyState,
	Icon,
	Segmented,
	Spinner,
} from '../../ui';

/**
 * Light XML highlighting: tags, attributes, CDATA and text as React nodes (never HTML strings).
 * @param xml
 */
function highlight( xml ) {
	const out = [];
	const re =
		/(<!\[CDATA\[[\s\S]*?\]\]>)|(<\?[\s\S]*?\?>)|(<\/?[A-Za-z_][^>]*>)/g;
	let last = 0;
	let m;
	let k = 0;
	while ( ( m = re.exec( xml ) ) ) {
		if ( m.index > last ) {
			out.push(
				<Fragment key={ k++ }>{ xml.slice( last, m.index ) }</Fragment>
			);
		}
		if ( m[ 1 ] ) {
			out.push(
				<span key={ k++ } className="x-cdata">
					<span className="x-punct">{ '<![CDATA[' }</span>
					<span className="x-text">{ m[ 1 ].slice( 9, -3 ) }</span>
					<span className="x-punct">{ ']]>' }</span>
				</span>
			);
		} else if ( m[ 2 ] ) {
			out.push(
				<span key={ k++ } className="x-decl">
					{ m[ 2 ] }
				</span>
			);
		} else {
			out.push(
				<span key={ k++ } className="x-tag">
					{ m[ 3 ] }
				</span>
			);
		}
		last = re.lastIndex;
	}
	if ( last < xml.length ) {
		out.push( <Fragment key={ k++ }>{ xml.slice( last ) }</Fragment> );
	}
	return out;
}

export default function PreviewTab( { preview, previewing, isNew } ) {
	const [ filter, setFilter ] = useState( 'all' );
	const xmlNodes = useMemo(
		() => ( preview ? highlight( preview.xml ) : null ),
		[ preview ]
	);

	if ( ! preview ) {
		return (
			<div className="jr-loading">
				<Spinner size={ 20 } />
			</div>
		);
	}

	const errors = preview.issues.filter( ( i ) => i.level === 'error' );
	const warnings = preview.issues.filter( ( i ) => i.level !== 'error' );
	const shown =
		filter === 'all'
			? preview.issues
			: filter === 'error'
				? errors
				: warnings;

	return (
		<div className="jr-stack-lg">
			<Card
				title={ __( 'Feed check', 'bizpro-job-feeds' ) }
				icon="checkCircle"
				description={
					isNew
						? __(
								'Checks every matching job against the job board’s rules, using the settings on screen.',
								'bizpro-job-feeds'
							)
						: __(
								'Checks every matching job against the job board’s rules, including unsaved changes.',
								'bizpro-job-feeds'
							)
				}
				padded={ preview.issues.length === 0 }
				actions={
					preview.issues.length > 0 && (
						<Segmented
							label={ __( 'Show', 'bizpro-job-feeds' ) }
							value={ filter }
							onChange={ setFilter }
							options={ [
								{
									value: 'all',
									label: sprintf(
										/* translators: %d: count. */ __(
											'All (%d)',
											'bizpro-job-feeds'
										),
										preview.issues.length
									),
								},
								{
									value: 'error',
									label: sprintf(
										/* translators: %d: count. */ __(
											'Errors (%d)',
											'bizpro-job-feeds'
										),
										errors.length
									),
								},
								{
									value: 'warning',
									label: sprintf(
										/* translators: %d: count. */ __(
											'Warnings (%d)',
											'bizpro-job-feeds'
										),
										warnings.length
									),
								},
							] }
						/>
					)
				}
			>
				{ preview.issues.length === 0 ? (
					<div className="jr-check-ok">
						<Icon name="checkCircle" size={ 20 } />
						<span>
							{ preview.count
								? sprintf(
										/* translators: %d: number of jobs. */ __(
											'All %d jobs pass. Every required element has a value.',
											'bizpro-job-feeds'
										),
										preview.count
									)
								: __(
										'No jobs match yet, so there is nothing to check.',
										'bizpro-job-feeds'
									) }
						</span>
					</div>
				) : (
					<ul className="jr-issues">
						{ shown.map( ( issue, i ) => (
							<li key={ i } className={ `is-${ issue.level }` }>
								<Badge
									tone={
										issue.level === 'error'
											? 'danger'
											: 'warning'
									}
								>
									{ issue.level === 'error'
										? __( 'Error', 'bizpro-job-feeds' )
										: __( 'Warning', 'bizpro-job-feeds' ) }
								</Badge>
								<span className="jr-issues__msg">
									{ issue.message }
								</span>
								{ issue.postId > 0 && (
									<a
										className="jr-issues__job"
										href={ issue.editUrl }
										target="_blank"
										rel="noopener noreferrer"
									>
										{ issue.title || `#${ issue.postId }` }
										<Icon name="external" size={ 12 } />
									</a>
								) }
							</li>
						) ) }
					</ul>
				) }
			</Card>

			<Card
				title={ __( 'XML preview', 'bizpro-job-feeds' ) }
				icon="code"
				description={ __(
					'The first two jobs, exactly as job boards will read them.',
					'bizpro-job-feeds'
				) }
				padded={ false }
				actions={
					<>
						{ previewing && <Spinner /> }
						<CopyButton
							text={ preview.xml }
							showLabel
							variant="secondary"
							label={ __( 'Copy XML', 'bizpro-job-feeds' ) }
						/>
					</>
				}
			>
				{ preview.count === 0 ? (
					<EmptyState
						icon="filter"
						title={ __( 'No jobs match', 'bizpro-job-feeds' ) }
					>
						{ __(
							'Check the post type and filters on the Jobs tab.',
							'bizpro-job-feeds'
						) }
					</EmptyState>
				) : (
					<pre
						className="jr-code"
						tabIndex={ 0 }
						aria-label={ __( 'XML preview', 'bizpro-job-feeds' ) }
					>
						<code>{ xmlNodes }</code>
					</pre>
				) }
			</Card>
		</div>
	);
}
