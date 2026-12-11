import { cx } from '../ui';
import { config } from './utils';

/**
 * The job board's mark: its own icon when the format provides one, otherwise a
 * lettered tile. Decorative; the format name is always written next to it.
 *
 * @param {Object} props
 * @param {string} props.format      Format id, e.g. "linkedin".
 * @param {string} [props.size]      "md" (40px) or "lg" (44px).
 * @param {string} [props.className]
 */
export default function FormatMark( { format, size = 'md', className } ) {
	const def = ( config.formats || [] ).find( ( f ) => f.id === format );
	const classes = cx(
		'jr-format-mark',
		`jr-format-mark--${ size }`,
		def?.icon && 'has-icon',
		className
	);

	if ( def?.icon ) {
		return (
			<span className={ classes } aria-hidden="true">
				<img src={ def.icon } alt="" />
			</span>
		);
	}

	const name = def?.label || format || '';
	return (
		<span className={ classes } aria-hidden="true">
			{ name.slice( 0, 2 ) }
		</span>
	);
}
