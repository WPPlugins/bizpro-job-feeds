import { useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { Button, Dialog, Icon, Notice, Textarea, cx } from '../ui';
import { api, errorMessage } from '../api';

/**
 * Import a settings file (.json), as a new feed or into an existing one.
 *
 * @param {Object} props
 * @param          props.open
 * @param          props.onClose
 * @param          props.onImported
 * @param {string} [props.feedId]    Replace this feed's settings instead of creating one.
 * @param {string} [props.feedTitle] Name of that feed, for the warning.
 */
export default function ImportDialog( {
	open,
	onClose,
	onImported,
	feedId,
	feedTitle,
} ) {
	const [ text, setText ] = useState( '' );
	const [ fileName, setFileName ] = useState( '' );
	const [ error, setError ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ dragging, setDragging ] = useState( false );
	const fileInput = useRef( null );

	useEffect( () => {
		if ( open ) {
			setText( '' );
			setFileName( '' );
			setError( '' );
		}
	}, [ open ] );

	const readFile = ( file ) => {
		if ( ! file ) {
			return;
		}
		const reader = new window.FileReader();
		reader.onload = () => {
			setText( String( reader.result || '' ) );
			setFileName( file.name );
			setError( '' );
		};
		reader.readAsText( file );
	};

	const submit = async () => {
		let data;
		try {
			data = JSON.parse( text );
		} catch ( e ) {
			setError(
				__(
					'This is not valid JSON. Choose the .json file you downloaded from BizPro Job Feeds, or paste its contents.',
					'bizpro-job-feeds'
				)
			);
			return;
		}
		setBusy( true );
		try {
			const res = await api.importFeed( data, feedId );
			onImported( res );
		} catch ( e ) {
			setError( errorMessage( e ) );
		} finally {
			setBusy( false );
		}
	};

	return (
		<Dialog
			open={ open }
			onClose={ onClose }
			title={
				feedId
					? __( 'Import settings into this feed', 'bizpro-job-feeds' )
					: __( 'Import a feed', 'bizpro-job-feeds' )
			}
			description={ __(
				'Use a settings file downloaded from BizPro Job Feeds on this or another site.',
				'bizpro-job-feeds'
			) }
			footer={
				<>
					<Button onClick={ onClose }>
						{ __( 'Cancel', 'bizpro-job-feeds' ) }
					</Button>
					<Button
						variant={ feedId ? 'danger' : 'primary' }
						onClick={ submit }
						loading={ busy }
						disabled={ ! text.trim() }
					>
						{ feedId
							? __( 'Replace settings', 'bizpro-job-feeds' )
							: __( 'Import feed', 'bizpro-job-feeds' ) }
					</Button>
				</>
			}
		>
			<div className="jr-stack">
				{ feedId && (
					<Notice tone="warning">
						{ sprintf(
							/* translators: %s: feed name. */
							__(
								'Every setting of “%s” is replaced and the change goes live immediately.',
								'bizpro-job-feeds'
							),
							feedTitle
						) }
					</Notice>
				) }
				<button
					type="button"
					className={ cx(
						'jr-dropzone',
						dragging && 'is-dragging',
						fileName && 'has-file'
					) }
					onClick={ () => fileInput.current?.click() }
					onDragOver={ ( e ) => {
						e.preventDefault();
						setDragging( true );
					} }
					onDragLeave={ () => setDragging( false ) }
					onDrop={ ( e ) => {
						e.preventDefault();
						setDragging( false );
						readFile( e.dataTransfer.files[ 0 ] );
					} }
				>
					<Icon
						name={ fileName ? 'checkCircle' : 'upload' }
						size={ 22 }
					/>
					<span className="jr-dropzone__title">
						{ fileName ||
							__( 'Choose a settings file', 'bizpro-job-feeds' ) }
					</span>
					<span className="jr-dropzone__hint">
						{ __(
							'or drop a .json file here',
							'bizpro-job-feeds'
						) }
					</span>
				</button>
				<input
					ref={ fileInput }
					type="file"
					accept=".json,application/json"
					hidden
					onChange={ ( e ) => readFile( e.target.files[ 0 ] ) }
				/>
				<details className="jr-disclosure">
					<summary>
						{ __(
							'Paste the contents instead',
							'bizpro-job-feeds'
						) }
					</summary>
					<Textarea
						className="is-mono"
						rows={ 6 }
						value={ text }
						onChange={ ( e ) => {
							setText( e.target.value );
							setFileName( '' );
							setError( '' );
						} }
						placeholder='{ "plugin": "bizpro-job-feeds", "feed": { … } }'
						aria-label={ __(
							'Settings file contents',
							'bizpro-job-feeds'
						) }
					/>
				</details>
				{ error && <Notice tone="danger">{ error }</Notice> }
			</div>
		</Dialog>
	);
}
