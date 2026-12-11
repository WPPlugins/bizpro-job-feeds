import { useEffect } from '@wordpress/element';
import { useDispatch, useSelect } from '@wordpress/data';
import { store as preferencesStore } from '@wordpress/preferences';
import { useEntityProp } from '@wordpress/core-data';
import {
	store as editorStore,
	PluginDocumentSettingPanel,
} from '@wordpress/editor';
import FieldControl from './FieldControl';
import { crossFieldHints } from './hints';

/**
 * Fields that share a row, so related values sit side by side.
 */
const ROWS = [ [ 'salary_min', 'salary_max' ] ];

/**
 * Split a group's fields into rows: paired fields share a row, the rest
 * get one each. Order follows the field list.
 *
 * @param {Object[]} fields Fields of one group.
 * @return {Object[][]} Rows of fields.
 */
function toRows( fields ) {
	const names = fields.map( ( field ) => field.name );
	const rows = [];
	const placed = new Set();

	fields.forEach( ( field ) => {
		if ( placed.has( field.name ) ) {
			return;
		}
		const pair = ROWS.find(
			( row ) =>
				row.includes( field.name ) &&
				row.every( ( name ) => names.includes( name ) )
		);
		const row = pair
			? pair.map( ( name ) => fields.find( ( f ) => f.name === name ) )
			: [ field ];
		row.forEach( ( f ) => placed.add( f.name ) );
		rows.push( row );
	} );

	return rows;
}

/**
 * The panels themselves: one per group, reading and writing post meta.
 *
 * @param {Object} props
 * @param {Object} props.config   Field definitions from PHP.
 * @param {string} props.postType Current post type.
 * @param {number} props.postId   Current post ID.
 */
function JobDetailsPanels( { config, postType, postId } ) {
	const [ meta, setMeta ] = useEntityProp(
		'postType',
		postType,
		'meta',
		postId
	);
	const values = meta || {};

	const update = ( key, value ) => setMeta( { ...values, [ key ]: value } );
	const hints = crossFieldHints( config.fields, values );

	return config.groups.map( ( group ) => {
		const fields = config.fields.filter(
			( field ) => field.group === group.id
		);
		if ( ! fields.length ) {
			return null;
		}
		return (
			<PluginDocumentSettingPanel
				key={ group.id }
				name={ `bizpro-job-feeds-job-${ group.id }` }
				title={ group.label }
				className="bizpro-job-feeds-job-editor"
			>
				<div className="bizpro-job-feeds-job-editor__fields">
					{ toRows( fields ).map( ( row ) => (
						<div
							key={ row[ 0 ].name }
							className={
								row.length > 1
									? 'bizpro-job-feeds-job-editor__row is-split'
									: 'bizpro-job-feeds-job-editor__row'
							}
						>
							{ row.map( ( field ) => (
								<FieldControl
									key={ field.name }
									field={ field }
									value={ values[ field.metaKey ] ?? '' }
									hint={ hints[ field.name ] }
									onChange={ ( value ) =>
										update( field.metaKey, value )
									}
								/>
							) ) }
						</div>
					) ) }
				</div>
			</PluginDocumentSettingPanel>
		);
	} );
}

/** Plugin name passed to registerPlugin(); panel ids are "<plugin>/<panel>". */
const PLUGIN = 'bizpro-job-feeds-job-details';

/**
 * WordPress opens plugin panels collapsed. Open ours once, the first time
 * someone edits a job, so the fields are easy to find; after that the
 * editor remembers each person's own choice.
 *
 * @param {Object[]} groups Field groups.
 */
function useOpenPanelsOnce( groups ) {
	const done = useSelect(
		( select ) =>
			!! select( preferencesStore ).get(
				'bizpro-job-feeds',
				'jobPanelsOpened'
			),
		[]
	);
	const isOpen = useSelect(
		( select ) => select( editorStore ).isEditorPanelOpened,
		[]
	);
	const { toggleEditorPanelOpened } = useDispatch( editorStore );
	const { set } = useDispatch( preferencesStore );

	useEffect( () => {
		if ( done ) {
			return;
		}
		groups.forEach( ( group ) => {
			const panel = `${ PLUGIN }/bizpro-job-feeds-job-${ group.id }`;
			if ( ! isOpen( panel ) ) {
				toggleEditorPanelOpened( panel );
			}
		} );
		set( 'bizpro-job-feeds', 'jobPanelsOpened', true );
	}, [ done ] ); // eslint-disable-line react-hooks/exhaustive-deps
}

/**
 * Plugin root: renders the panels only while editing a built-in job.
 *
 * @param {Object} props
 * @param {Object} props.config Field definitions from PHP.
 */
export default function JobDetails( { config } ) {
	const { postType, postId } = useSelect( ( select ) => {
		const editor = select( editorStore );
		return {
			postType: editor.getCurrentPostType(),
			postId: editor.getCurrentPostId(),
		};
	}, [] );

	const isJob = !! postType && postType === config.postType;

	return isJob ? (
		<JobPanels config={ config } postType={ postType } postId={ postId } />
	) : null;
}

/**
 * Open the panels on first use, then render them.
 *
 * @param {Object} props
 * @param {Object} props.config   Field definitions from PHP.
 * @param {string} props.postType Current post type.
 * @param {number} props.postId   Current post ID.
 */
function JobPanels( { config, postType, postId } ) {
	useOpenPanelsOnce( config.groups );

	return (
		<JobDetailsPanels
			config={ config }
			postType={ postType }
			postId={ postId }
		/>
	);
}
