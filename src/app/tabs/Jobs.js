import { __, sprintf } from '@wordpress/i18n';
import {
	Badge,
	Button,
	Card,
	Combobox,
	Field,
	IconButton,
	Input,
	Select,
	Segmented,
	Spinner,
} from '../../ui';
import { config, jobsLabel } from '../utils';

const NO_VALUE = [ 'not_empty', 'empty', 'exists', 'not_exists' ];

function FilterRow( { rule, onChange, onRemove, sources } ) {
	const compares = config.compares[ rule.type ] || [];
	const keyOptions =
		rule.type === 'tax'
			? ( sources?.taxonomies || [] ).map( ( t ) => ( {
					value: t.value,
					label: t.label,
				} ) )
			: ( sources?.meta || [] ).map( ( m ) => ( {
					value: m.value,
					hint: m.sample,
				} ) );

	const update = ( patch ) => onChange( { ...rule, ...patch } );

	return (
		<div className="jr-filter-row">
			<Select
				aria-label={ __( 'Check', 'bizpro-job-feeds' ) }
				options={ config.filterTypes }
				value={ rule.type }
				onChange={ ( type ) =>
					update( {
						type,
						key: '',
						compare: config.compares[ type ][ 0 ].value,
					} )
				}
			/>
			{ rule.type === 'ids' ? (
				<span className="jr-filter-row__fill" />
			) : (
				<Combobox
					aria-label={
						rule.type === 'tax'
							? __( 'Taxonomy', 'bizpro-job-feeds' )
							: __( 'Custom field', 'bizpro-job-feeds' )
					}
					placeholder={
						rule.type === 'tax'
							? __( 'Taxonomy', 'bizpro-job-feeds' )
							: __( 'Field name', 'bizpro-job-feeds' )
					}
					mono
					options={ keyOptions }
					value={ rule.key }
					onChange={ ( key ) => update( { key } ) }
				/>
			) }
			<Select
				aria-label={ __( 'Rule', 'bizpro-job-feeds' ) }
				options={ compares }
				value={ rule.compare }
				onChange={ ( compare ) => update( { compare } ) }
			/>
			{ NO_VALUE.includes( rule.compare ) ? (
				<span className="jr-filter-row__fill" />
			) : (
				<Input
					aria-label={ __( 'Value', 'bizpro-job-feeds' ) }
					placeholder={
						rule.type === 'ids'
							? '12, 34, 56'
							: __( 'Value', 'bizpro-job-feeds' )
					}
					value={ rule.value }
					onChange={ ( e ) => update( { value: e.target.value } ) }
				/>
			) }
			<IconButton
				icon="trash"
				label={ __( 'Remove rule', 'bizpro-job-feeds' ) }
				onClick={ onRemove }
			/>
		</div>
	);
}

export default function JobsTab( {
	draft,
	set,
	setFilters,
	changeFormat,
	sources,
	preview,
	previewing,
} ) {
	// A feed saved on a type that is no longer offered (not public) builds empty.
	const typeAllowed = config.postTypes.some(
		( t ) => t.name === draft.post_type
	);
	const addRule = () =>
		setFilters( ( list ) => [
			...list,
			{ type: 'meta', key: '', compare: 'equals', value: '' },
		] );

	const count = preview ? preview.count : null;

	return (
		<div className="jr-stack-lg">
			<Card
				title={ __( 'Feed', 'bizpro-job-feeds' ) }
				description={ __(
					'A name for you, and the job board this feed is written for.',
					'bizpro-job-feeds'
				) }
			>
				<div className="jr-grid-2">
					<Field label={ __( 'Feed name', 'bizpro-job-feeds' ) }>
						{ ( id ) => (
							<Input
								id={ id }
								value={ draft.title }
								onChange={ ( e ) =>
									set( 'title', e.target.value )
								}
								placeholder={ __(
									'e.g. LinkedIn Jobs',
									'bizpro-job-feeds'
								) }
							/>
						) }
					</Field>
					<Field
						label={ __( 'Job board format', 'bizpro-job-feeds' ) }
						hint={
							config.formats.length < 2
								? __(
										'More formats can be added by extensions.',
										'bizpro-job-feeds'
									)
								: undefined
						}
					>
						{ ( id ) => (
							<Select
								id={ id }
								options={ config.formats.map( ( f ) => ( {
									value: f.id,
									label: f.label,
								} ) ) }
								value={ draft.format }
								onChange={ changeFormat }
							/>
						) }
					</Field>
				</div>
			</Card>

			<Card
				title={ __( 'Which jobs', 'bizpro-job-feeds' ) }
				description={ __(
					'Only published jobs are included. Drafts, private and password-protected posts are always left out.',
					'bizpro-job-feeds'
				) }
			>
				<div className="jr-grid-2">
					<Field
						label={ __( 'Jobs post type', 'bizpro-job-feeds' ) }
						error={
							typeAllowed
								? undefined
								: sprintf(
										/* translators: %s: post type name. */ __(
											'“%s” is not a public post type, so this feed is empty. Feeds are public, so they can only use public post types.',
											'bizpro-job-feeds'
										),
										draft.post_type
									)
						}
						hint={
							sources
								? sprintf(
										/* translators: %d: number of posts. */ __(
											'%d published',
											'bizpro-job-feeds'
										),
										sources.published
									)
								: undefined
						}
					>
						{ ( id ) => (
							<Select
								id={ id }
								options={ config.postTypes
									.map( ( t ) => ( {
										value: t.name,
										label: `${ t.label } (${ t.name })`,
									} ) )
									.concat(
										typeAllowed
											? []
											: [
													{
														value: draft.post_type,
														label: draft.post_type,
													},
												]
									) }
								value={ draft.post_type }
								onChange={ ( v ) => set( 'post_type', v ) }
							/>
						) }
					</Field>
					<Field
						label={ __( 'Maximum jobs', 'bizpro-job-feeds' ) }
						hint={ __(
							'0 includes every matching job.',
							'bizpro-job-feeds'
						) }
					>
						{ ( id ) => (
							<Input
								id={ id }
								type="number"
								min="0"
								value={ draft.limit }
								onChange={ ( e ) =>
									set(
										'limit',
										Math.max(
											0,
											parseInt(
												e.target.value || '0',
												10
											) || 0
										)
									)
								}
							/>
						) }
					</Field>
					<Field label={ __( 'Order by', 'bizpro-job-feeds' ) }>
						{ ( id ) => (
							<Select
								id={ id }
								options={ config.orderby }
								value={ draft.orderby }
								onChange={ ( v ) => set( 'orderby', v ) }
							/>
						) }
					</Field>
					<Field label={ __( 'Direction', 'bizpro-job-feeds' ) }>
						{ () => (
							<Segmented
								label={ __( 'Direction', 'bizpro-job-feeds' ) }
								value={ draft.order }
								onChange={ ( v ) => set( 'order', v ) }
								options={ [
									{
										value: 'DESC',
										label: __(
											'Newest / Z–A first',
											'bizpro-job-feeds'
										),
									},
									{
										value: 'ASC',
										label: __(
											'Oldest / A–Z first',
											'bizpro-job-feeds'
										),
									},
								] }
							/>
						) }
					</Field>
				</div>
			</Card>

			<Card
				title={ __( 'Filters', 'bizpro-job-feeds' ) }
				description={ __(
					'Optional. With rules, a job must match all of them. Leave empty to include every published job.',
					'bizpro-job-feeds'
				) }
				actions={
					previewing && count === null ? (
						<Spinner />
					) : (
						count !== null && (
							<Badge tone={ count ? 'accent' : 'warning' }>
								{ previewing ? <Spinner size={ 10 } /> : null }
								{ sprintf(
									/* translators: %s: "12 jobs". */ __(
										'%s match',
										'bizpro-job-feeds'
									),
									jobsLabel( count )
								) }
							</Badge>
						)
					)
				}
			>
				{ draft.filters.length > 0 && (
					<div className="jr-filters">
						<div
							className="jr-filter-row jr-filter-row--head"
							aria-hidden="true"
						>
							<span>{ __( 'Check', 'bizpro-job-feeds' ) }</span>
							<span>
								{ __( 'Field / taxonomy', 'bizpro-job-feeds' ) }
							</span>
							<span>{ __( 'Rule', 'bizpro-job-feeds' ) }</span>
							<span>{ __( 'Value', 'bizpro-job-feeds' ) }</span>
							<span />
						</div>
						{ draft.filters.map( ( rule, i ) => (
							<FilterRow
								key={ i }
								rule={ rule }
								sources={ sources }
								onChange={ ( next ) =>
									setFilters( ( list ) =>
										list.map( ( r, j ) =>
											j === i ? next : r
										)
									)
								}
								onRemove={ () =>
									setFilters( ( list ) =>
										list.filter( ( r, j ) => j !== i )
									)
								}
							/>
						) ) }
					</div>
				) }
				<Button
					icon="plus"
					onClick={ addRule }
					className={ draft.filters.length ? 'jr-mt-12' : '' }
				>
					{ draft.filters.length
						? __( 'Add another rule', 'bizpro-job-feeds' )
						: __( 'Add a filter rule', 'bizpro-job-feeds' ) }
				</Button>
				{ draft.filters.some(
					( r ) => r.type !== 'ids' && ! r.key
				) && (
					<p className="jr-hint-warn">
						{ __(
							'Rules without a field or taxonomy are ignored when you save.',
							'bizpro-job-feeds'
						) }
					</p>
				) }
			</Card>
		</div>
	);
}
