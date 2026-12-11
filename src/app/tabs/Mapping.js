import { useMemo, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import {
	Badge,
	Button,
	Card,
	Combobox,
	Field,
	Icon,
	IconButton,
	Input,
	Notice,
	Select,
	Spinner,
	Textarea,
	cx,
} from '../../ui';
import { config, excerpt } from '../utils';

const BLANK = {
	element: '',
	source: 'meta',
	key: '',
	transform: 'text',
	map: '',
};

function KeyInput( { row, onChange, sources, invalid } ) {
	const common = {
		value: row.key,
		onChange,
		'aria-label': __( 'Field or value', 'bizpro-job-feeds' ),
		invalid,
	};
	switch ( row.source ) {
		case 'post':
			return (
				<Combobox
					{ ...common }
					mono
					options={ config.postFields }
					placeholder={ __( 'Post field', 'bizpro-job-feeds' ) }
				/>
			);
		case 'meta':
			return (
				<Combobox
					{ ...common }
					mono
					options={ ( sources?.meta || [] ).map( ( m ) => ( {
						value: m.value,
						hint: m.sample,
					} ) ) }
					placeholder={ __(
						'Custom field name',
						'bizpro-job-feeds'
					) }
					emptyText={ __(
						'No custom field by that name on recent jobs. You can still type it.',
						'bizpro-job-feeds'
					) }
				/>
			);
		case 'tax':
			return (
				<Combobox
					{ ...common }
					mono
					options={ sources?.taxonomies || [] }
					placeholder={ __( 'Taxonomy', 'bizpro-job-feeds' ) }
				/>
			);
		case 'template':
			return (
				<Input
					{ ...common }
					className="is-mono"
					onChange={ ( e ) => onChange( e.target.value ) }
					placeholder="{meta:city}, {meta:state}"
				/>
			);
		default:
			return (
				<Input
					{ ...common }
					onChange={ ( e ) => onChange( e.target.value ) }
					placeholder={ __( 'Fixed text', 'bizpro-job-feeds' ) }
				/>
			);
	}
}

function SampleValue( { value, required, loading } ) {
	if ( value === undefined ) {
		return (
			<span className="jr-sample is-none">
				{ loading ? <Spinner size={ 12 } /> : '—' }
			</span>
		);
	}
	const text = excerpt( value, 80 );
	if ( ! text ) {
		return (
			<span
				className={ cx(
					'jr-sample',
					'is-empty',
					required && 'is-error'
				) }
			>
				{ required
					? __( 'Empty, but required', 'bizpro-job-feeds' )
					: __( 'Empty', 'bizpro-job-feeds' ) }
			</span>
		);
	}
	return (
		<span className="jr-sample" title={ excerpt( value, 600 ) }>
			<span className="jr-sample__text">{ text }</span>
		</span>
	);
}

function RowDetail( { row, update, element, sample, sources } ) {
	const allowed = element?.allowed || [];
	const addRule = ( to ) => {
		const from = sample && ! allowed.includes( sample ) ? sample : '';
		const line = `${ from } => ${ to }`;
		update( {
			map: row.map
				? `${ row.map.replace( /\s+$/, '' ) }\n${ line }`
				: line,
		} );
	};
	const tokenOptions = [
		{ value: '', label: __( 'Insert a field…', 'bizpro-job-feeds' ) },
		...config.postFields.map( ( f ) => ( {
			value: `{post:${ f.value }}`,
			label: `${ f.label }`,
		} ) ),
		...( sources?.meta || [] ).map( ( m ) => ( {
			value: `{meta:${ m.value }}`,
			label: m.value,
		} ) ),
		...( sources?.taxonomies || [] ).map( ( t ) => ( {
			value: `{tax:${ t.value }}`,
			label: t.label,
		} ) ),
		{
			value: '{site:company}',
			label: __( 'Company name (Settings)', 'bizpro-job-feeds' ),
		},
		{
			value: '{site:company_url}',
			label: __( 'Company website (Settings)', 'bizpro-job-feeds' ),
		},
	];

	return (
		<div className="jr-map-detail">
			<div className="jr-map-detail__main">
				{ row.source === 'template' && (
					<Field
						label={ __( 'Build the template', 'bizpro-job-feeds' ) }
						hint={ __(
							'Combine fields and text, e.g. {meta:city}, {meta:state}. Add fallbacks with |: {meta:apply_url|post:permalink} uses the job page when there is no apply URL.',
							'bizpro-job-feeds'
						) }
					>
						{ ( id ) => (
							<Select
								id={ id }
								options={ tokenOptions }
								value=""
								onChange={ ( token ) =>
									token &&
									update( {
										key: `${ row.key }${ row.key && ! /\s$/.test( row.key ) ? ' ' : '' }${ token }`,
									} )
								}
							/>
						) }
					</Field>
				) }
				<Field label={ __( 'Format as', 'bizpro-job-feeds' ) }>
					{ ( id ) => (
						<Select
							id={ id }
							options={ config.transforms }
							value={ row.transform }
							onChange={ ( transform ) =>
								update( { transform } )
							}
						/>
					) }
				</Field>
				<Field
					label={ __( 'Replace values', 'bizpro-job-feeds' ) }
					hint={ __(
						'One rule per line: “Full time => FULL_TIME”. “* => OTHER” is a fallback for anything not listed; “text =>” with nothing after the arrow removes a value.',
						'bizpro-job-feeds'
					) }
				>
					{ ( id ) => (
						<Textarea
							id={ id }
							className="is-mono"
							autoGrow
							rows={ 2 }
							value={ row.map }
							onChange={ ( e ) =>
								update( { map: e.target.value } )
							}
							placeholder={
								'Full time => FULL_TIME\nPart time => PART_TIME'
							}
						/>
					) }
				</Field>
			</div>
			<aside className="jr-map-detail__side">
				{ element ? (
					<>
						<p className="jr-map-detail__title">
							<code>{ element.name }</code>
							{ element.required && (
								<Badge tone="accent">
									{ __( 'Required', 'bizpro-job-feeds' ) }
								</Badge>
							) }
						</p>
						<p className="jr-muted">{ element.label }</p>
						{ element.help && (
							<p className="jr-muted jr-mt-4">{ element.help }</p>
						) }
						{ allowed.length > 0 && (
							<>
								<p className="jr-map-detail__sub">
									{ __(
										'Accepted values (click to add a replace rule)',
										'bizpro-job-feeds'
									) }
								</p>
								<div className="jr-chips">
									{ allowed.map( ( v ) => (
										<button
											type="button"
											key={ v }
											className={ cx(
												'jr-chip',
												sample === v && 'is-match'
											) }
											onClick={ () => addRule( v ) }
										>
											{ v }
										</button>
									) ) }
								</div>
							</>
						) }
					</>
				) : (
					<p className="jr-muted">
						{ __(
							'A custom element. Job boards ignore elements they do not know.',
							'bizpro-job-feeds'
						) }
					</p>
				) }
				{ sample !== undefined && sample !== '' && (
					<>
						<p className="jr-map-detail__sub">
							{ __( 'Full example value', 'bizpro-job-feeds' ) }
						</p>
						<pre className="jr-map-detail__value">
							{ excerpt( sample, 1200 ) }
						</pre>
					</>
				) }
			</aside>
		</div>
	);
}

export default function MappingTab( {
	draft,
	setFields,
	format,
	sources,
	preview,
	previewing,
	sampleIndex,
	setSampleIndex,
} ) {
	const [ open, setOpen ] = useState( -1 );
	const elements = useMemo(
		() =>
			Object.fromEntries( format.elements.map( ( e ) => [ e.name, e ] ) ),
		[ format ]
	);
	const elementOptions = format.elements.map( ( e ) => ( {
		value: e.name,
		label: e.label,
	} ) );
	const metaKeys = useMemo(
		() => new Set( ( sources?.meta || [] ).map( ( m ) => m.value ) ),
		[ sources ]
	);

	const samples = preview?.samples || [];
	const sample = samples[ Math.min( sampleIndex, samples.length - 1 ) ];
	const fields = draft.fields;

	const counts = {};
	fields.forEach(
		( f ) => ( counts[ f.element ] = ( counts[ f.element ] || 0 ) + 1 )
	);
	const missing = format.elements.filter(
		( e ) => e.required && ! counts[ e.name ]
	);

	const update = ( i, patch ) =>
		setFields( ( list ) =>
			list.map( ( r, j ) => ( j === i ? { ...r, ...patch } : r ) )
		);
	const remove = ( i ) => {
		setFields( ( list ) => list.filter( ( r, j ) => j !== i ) );
		setOpen( ( o ) => ( o === i ? -1 : o > i ? o - 1 : o ) );
	};
	const move = ( i, dir ) => {
		const j = i + dir;
		if ( j < 0 || j >= fields.length ) {
			return;
		}
		setFields( ( list ) => {
			const next = [ ...list ];
			[ next[ i ], next[ j ] ] = [ next[ j ], next[ i ] ];
			return next;
		} );
		setOpen( ( o ) => ( o === i ? j : o === j ? i : o ) );
	};
	const add = ( row = BLANK ) => {
		setFields( ( list ) => [ ...list, { ...row } ] );
		setOpen( fields.length );
	};

	return (
		<div className="jr-stack-lg">
			{ missing.length > 0 && (
				<Notice
					tone="warning"
					title={ __(
						'Required elements are missing',
						'bizpro-job-feeds'
					) }
					actions={ missing.map( ( e ) => (
						<Button
							key={ e.name }
							size="sm"
							icon="plus"
							onClick={ () =>
								add( { ...BLANK, element: e.name } )
							}
						>
							{ e.name }
						</Button>
					) ) }
				>
					{ sprintf(
						/* translators: %s: job board name. */
						__(
							'%s rejects jobs without these elements.',
							'bizpro-job-feeds'
						),
						format.label
					) }
				</Notice>
			) }

			<Card
				title={ __( 'Field mapping', 'bizpro-job-feeds' ) }
				description={ __(
					'Each row becomes one XML element for every job, in this order. Values update live from a real job as you edit.',
					'bizpro-job-feeds'
				) }
				padded={ false }
				actions={
					samples.length > 0 && (
						<div className="jr-sample-picker">
							<span className="jr-muted">
								{ __( 'Example job', 'bizpro-job-feeds' ) }
							</span>
							<Select
								aria-label={ __(
									'Example job',
									'bizpro-job-feeds'
								) }
								options={ samples.map( ( s, i ) => ( {
									value: String( i ),
									label: s.title || `#${ s.postId }`,
								} ) ) }
								value={ String(
									Math.min( sampleIndex, samples.length - 1 )
								) }
								onChange={ ( v ) =>
									setSampleIndex( parseInt( v, 10 ) )
								}
							/>
						</div>
					)
				}
			>
				<div className="jr-map">
					<div
						className="jr-map-row__main jr-map-head"
						aria-hidden="true"
					>
						<span>#</span>
						<span>{ __( 'XML element', 'bizpro-job-feeds' ) }</span>
						<span>{ __( 'Comes from', 'bizpro-job-feeds' ) }</span>
						<span>
							{ __( 'Field / value', 'bizpro-job-feeds' ) }
						</span>
						<span>
							{ __( 'Example value', 'bizpro-job-feeds' ) }{ ' ' }
							{ previewing && <Spinner size={ 10 } /> }
						</span>
						<span />
					</div>

					{ fields.length === 0 && (
						<p className="jr-map-empty">
							{ __(
								'No elements yet. Add one, or reset the mapping from the actions menu.',
								'bizpro-job-feeds'
							) }
						</p>
					) }

					{ fields.map( ( row, i ) => {
						const element = elements[ row.element ];
						const value = sample
							? sample.values[ row.element ]
							: undefined;
						const unknownMeta =
							row.source === 'meta' &&
							row.key &&
							metaKeys.size > 0 &&
							! metaKeys.has( row.key );
						const duplicate =
							row.element && counts[ row.element ] > 1;
						const customized = row.transform !== 'none' || row.map;
						const isOpen = open === i;
						const badElement =
							row.element &&
							! /^[A-Za-z_][A-Za-z0-9._-]*$/.test( row.element );
						return (
							<div
								key={ i }
								className={ cx(
									'jr-map-row',
									isOpen && 'is-open'
								) }
							>
								<div className="jr-map-row__main">
									<span className="jr-map-row__num">
										{ i + 1 }
									</span>
									<div className="jr-map-row__cell">
										<Combobox
											aria-label={ __(
												'XML element',
												'bizpro-job-feeds'
											) }
											mono
											invalid={ badElement }
											options={ elementOptions }
											value={ row.element }
											onChange={ ( v ) =>
												update( i, {
													element: v.trim(),
												} )
											}
											placeholder="elementName"
										/>
										{ element?.required && (
											<span
												className="jr-req"
												title={ __(
													'Required by the job board',
													'bizpro-job-feeds'
												) }
											>
												{ __(
													'Required',
													'bizpro-job-feeds'
												) }
											</span>
										) }
										{ duplicate && (
											<span className="jr-cell-warn">
												{ __(
													'Used twice; the last row wins.',
													'bizpro-job-feeds'
												) }
											</span>
										) }
										{ badElement && (
											<span className="jr-cell-warn is-error">
												{ __(
													'Letters, numbers, - _ . only, not starting with a number.',
													'bizpro-job-feeds'
												) }
											</span>
										) }
									</div>
									<Select
										aria-label={ __(
											'Comes from',
											'bizpro-job-feeds'
										) }
										options={ config.sourceTypes }
										value={ row.source }
										onChange={ ( source ) =>
											update( i, { source, key: '' } )
										}
									/>
									<div className="jr-map-row__cell">
										<KeyInput
											row={ row }
											sources={ sources }
											onChange={ ( key ) =>
												update( i, { key } )
											}
										/>
										{ unknownMeta && (
											<span className="jr-cell-warn">
												{ __(
													'Not found on recent jobs.',
													'bizpro-job-feeds'
												) }
											</span>
										) }
									</div>
									<SampleValue
										value={ value }
										required={ element?.required }
										loading={ previewing }
									/>
									<div className="jr-map-row__actions">
										<IconButton
											icon="settings"
											size="sm"
											label={
												isOpen
													? __(
															'Hide options',
															'bizpro-job-feeds'
														)
													: __(
															'Formatting and replace rules',
															'bizpro-job-feeds'
														)
											}
											aria-expanded={ isOpen }
											className={ cx(
												customized && 'has-dot',
												isOpen && 'is-active'
											) }
											onClick={ () =>
												setOpen( isOpen ? -1 : i )
											}
										/>
										<IconButton
											icon="chevronUp"
											size="sm"
											label={ __(
												'Move up',
												'bizpro-job-feeds'
											) }
											onClick={ () => move( i, -1 ) }
											disabled={ i === 0 }
										/>
										<IconButton
											icon="chevronDown"
											size="sm"
											label={ __(
												'Move down',
												'bizpro-job-feeds'
											) }
											onClick={ () => move( i, 1 ) }
											disabled={ i === fields.length - 1 }
										/>
										<IconButton
											icon="trash"
											size="sm"
											label={ __(
												'Remove',
												'bizpro-job-feeds'
											) }
											onClick={ () => remove( i ) }
										/>
									</div>
								</div>
								{ isOpen && (
									<RowDetail
										row={ row }
										update={ ( patch ) =>
											update( i, patch )
										}
										element={ element }
										sample={ value }
										sources={ sources }
									/>
								) }
							</div>
						);
					} ) }
				</div>
				<div className="jr-map-foot">
					<Button icon="plus" onClick={ () => add() }>
						{ __( 'Add element', 'bizpro-job-feeds' ) }
					</Button>
					{ sample && (
						<a
							className="jr-map-foot__link"
							href={ sample.editUrl }
							target="_blank"
							rel="noopener noreferrer"
						>
							{ sprintf(
								/* translators: %s: job title. */ __(
									'Edit “%s”',
									'bizpro-job-feeds'
								),
								sample.title
							) }
							<Icon name="external" size={ 13 } />
						</a>
					) }
				</div>
			</Card>
		</div>
	);
}
