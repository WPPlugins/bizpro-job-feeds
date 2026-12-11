import { __ } from '@wordpress/i18n';
import {
	Button,
	Card,
	Field,
	Input,
	Switch,
	Textarea,
	UrlField,
} from '../../ui';
import { config, randomKey } from '../utils';

function slugify( value ) {
	return value
		.toLowerCase()
		.normalize( 'NFKD' )
		.replace( /[̀-ͯ]/g, '' )
		.replace( /[^a-z0-9-]+/g, '-' )
		.replace( /-{2,}/g, '-' );
}

export default function DeliveryTab( {
	draft,
	set,
	isNew,
	saved,
	status,
	autosave,
	busyKeys,
} ) {
	const slugChanged = ! isNew && saved && draft.slug !== saved.slug;
	const keyChanged =
		! isNew && saved && draft.access_key !== saved.access_key;
	const preview =
		config.feedBase +
		( draft.slug || '…' ) +
		'.xml' +
		( draft.access_key ? `?key=${ draft.access_key }` : '' );

	return (
		<div className="jr-stack-lg">
			<Card
				title={ __( 'Feed address', 'bizpro-job-feeds' ) }
				icon="link"
				description={ __(
					'The URL you give to the job board.',
					'bizpro-job-feeds'
				) }
			>
				<div className="jr-stack">
					<Field
						label={ __( 'Address', 'bizpro-job-feeds' ) }
						error={
							slugChanged
								? __(
										'Changing the address breaks the old one. Update the job board after you save.',
										'bizpro-job-feeds'
									)
								: undefined
						}
					>
						{ ( id ) => (
							<Input
								id={ id }
								className="is-mono"
								prefix={ config.feedBase.replace(
									/^https?:\/\//,
									''
								) }
								suffix=".xml"
								value={ draft.slug }
								onChange={ ( e ) =>
									set( 'slug', slugify( e.target.value ) )
								}
								onBlur={ () =>
									set(
										'slug',
										draft.slug.replace( /^-+|-+$/g, '' )
									)
								}
								spellCheck={ false }
							/>
						) }
					</Field>
					{ ! isNew && status && ! slugChanged && ! keyChanged ? (
						<UrlField url={ status.url } />
					) : (
						<UrlField url={ preview } open={ false } />
					) }
				</div>
			</Card>

			<Card
				title={ __( 'Output', 'bizpro-job-feeds' ) }
				icon="code"
				description={
					isNew
						? undefined
						: __( 'Switches save right away.', 'bizpro-job-feeds' )
				}
			>
				<Switch
					label={ __( 'Feed header', 'bizpro-job-feeds' ) }
					description={ __(
						'Add publisher, publisher URL and last build date before the jobs.',
						'bizpro-job-feeds'
					) }
					checked={ !! draft.include_header }
					busy={ !! busyKeys.include_header }
					onChange={ ( v ) =>
						autosave(
							'include_header',
							v,
							v
								? __(
										'Feed header turned on',
										'bizpro-job-feeds'
									)
								: __(
										'Feed header turned off',
										'bizpro-job-feeds'
									)
						)
					}
				/>
				<Switch
					label={ __(
						'Leave out empty elements',
						'bizpro-job-feeds'
					) }
					description={ __(
						'Skip an element for a job when its value is empty, instead of writing an empty tag.',
						'bizpro-job-feeds'
					) }
					checked={ !! draft.omit_empty }
					busy={ !! busyKeys.omit_empty }
					onChange={ ( v ) =>
						autosave(
							'omit_empty',
							v,
							v
								? __(
										'Empty elements are left out',
										'bizpro-job-feeds'
									)
								: __(
										'Empty elements are included',
										'bizpro-job-feeds'
									)
						)
					}
				/>
				<div className="jr-grid-2 jr-mt-12">
					<Field
						label={ __( 'Cache', 'bizpro-job-feeds' ) }
						hint={ __(
							'Cleared automatically whenever a job changes, so this is only a safety net. 0 builds on every request.',
							'bizpro-job-feeds'
						) }
					>
						{ ( id ) => (
							<Input
								id={ id }
								type="number"
								min="0"
								max="1440"
								suffix={ __( 'minutes', 'bizpro-job-feeds' ) }
								value={ draft.cache_minutes }
								onChange={ ( e ) =>
									set(
										'cache_minutes',
										Math.min(
											1440,
											Math.max(
												0,
												parseInt(
													e.target.value || '0',
													10
												) || 0
											)
										)
									)
								}
							/>
						) }
					</Field>
					<Field
						label={ __( 'Access key', 'bizpro-job-feeds' ) }
						hint={ __(
							'Optional. When set, the feed only opens with ?key=… in the URL. Usually not needed: the jobs are public on your site anyway.',
							'bizpro-job-feeds'
						) }
						aside={
							<Button
								variant="link"
								size="sm"
								onClick={ () =>
									set(
										'access_key',
										draft.access_key ? '' : randomKey()
									)
								}
							>
								{ draft.access_key
									? __( 'Remove', 'bizpro-job-feeds' )
									: __( 'Generate', 'bizpro-job-feeds' ) }
							</Button>
						}
					>
						{ ( id ) => (
							<Input
								id={ id }
								className="is-mono"
								autoComplete="off"
								spellCheck={ false }
								value={ draft.access_key }
								placeholder={ __(
									'No key',
									'bizpro-job-feeds'
								) }
								onChange={ ( e ) =>
									set(
										'access_key',
										e.target.value.replace(
											/[^A-Za-z0-9_-]/g,
											''
										)
									)
								}
							/>
						) }
					</Field>
				</div>
			</Card>

			<Card
				title={ __(
					'Switching from another feed',
					'bizpro-job-feeds'
				) }
				icon="refresh"
				description={ __(
					'Moving from WP All Export or another plugin? Keep the job board’s settings exactly as they are.',
					'bizpro-job-feeds'
				) }
			>
				<div className="jr-stack">
					<Field
						label={ __(
							'Also answer at these old URLs',
							'bizpro-job-feeds'
						) }
						hint={
							draft.access_key
								? __(
										'Not answered while the feed has an access key: a job board reading an old address cannot send the key. Remove the key to use old addresses.',
										'bizpro-job-feeds'
									)
								: __(
										'Paste the feed URL the job board already uses (for example a WP All Export “File URL”), one per line. Takes effect once the old plugin is deactivated.',
										'bizpro-job-feeds'
									)
						}
					>
						{ ( id ) => (
							<Textarea
								id={ id }
								className="is-mono"
								rows={ 3 }
								autoGrow
								spellCheck={ false }
								disabled={ !! draft.access_key }
								value={ draft.legacy_urls }
								onChange={ ( e ) =>
									set( 'legacy_urls', e.target.value )
								}
								placeholder={ `${ config.home }wp-load.php?security_token=…&export_id=1&action=get_data` }
							/>
						) }
					</Field>
					<Field
						label={ __( 'Static file copy', 'bizpro-job-feeds' ) }
						hint={
							draft.access_key
								? __(
										'Not written while the feed has an access key: a plain file cannot check the key, so anyone could read it. Remove the key to use a static copy.',
										'bizpro-job-feeds'
									)
								: __(
										'Optional. A file in this plugin’s folder in your uploads, rewritten whenever a job changes. Use it if the job board reads a direct .xml file.',
										'bizpro-job-feeds'
									)
						}
					>
						{ ( id ) => (
							<Input
								id={ id }
								className="is-mono"
								prefix={ config.staticUrl.replace(
									/^https?:\/\//,
									''
								) }
								spellCheck={ false }
								disabled={ !! draft.access_key }
								value={ draft.static_file }
								onChange={ ( e ) =>
									set(
										'static_file',
										e.target.value
											.replace( config.staticUrl, '' )
											.replace( /^.*[\\/]/, '' )
									)
								}
								placeholder="linkedin-jobs.xml"
							/>
						) }
					</Field>
				</div>
			</Card>
		</div>
	);
}
