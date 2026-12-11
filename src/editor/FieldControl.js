import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { SelectControl, TextControl } from '@wordpress/components';
import { formatHint } from './hints';

/** HTML input type for each field type. */
const INPUT_TYPES = {
	url: 'url',
	email: 'email',
	number: 'number',
	date: 'date',
};

/** Field types typed in capitals, with their length. */
const LETTER_CODES = {
	country: 2,
	currency: 3,
};

/**
 * One job field: a select, or a text input of the right type, with its help
 * text and an optional hint when the value looks wrong.
 *
 * @param {Object}                  props
 * @param {Object}                  props.field    Field definition from PHP.
 * @param {string}                  props.value    Current value.
 * @param {string}                  props.hint     Hint from other fields (for example salary range).
 * @param {(value: string) => void} props.onChange Called with the new value.
 */
export default function FieldControl( { field, value, hint, onChange } ) {
	const [ focused, setFocused ] = useState( false );
	const id = `bizpro-job-feeds-field-${ field.name }`;

	if ( 'select' === field.type ) {
		return (
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				id={ id }
				label={ field.label }
				help={ field.help || undefined }
				value={ value }
				options={ [
					{
						value: '',
						/* translators: The empty choice of a select field. */
						label: __( '—', 'bizpro-job-feeds' ),
					},
					...field.options,
				] }
				onChange={ onChange }
			/>
		);
	}

	const codeLength = LETTER_CODES[ field.type ];
	// Format hints wait until the field loses focus, so typing is not nagged.
	const message = hint || ( focused ? '' : formatHint( field, value ) );
	const describedBy = [
		field.help ? `${ id }__help` : '',
		message ? `${ id }__hint` : '',
	]
		.filter( Boolean )
		.join( ' ' );

	return (
		<div className="bizpro-job-feeds-job-editor__field">
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				id={ id }
				type={ INPUT_TYPES[ field.type ] || 'text' }
				label={ field.label }
				help={ field.help || undefined }
				placeholder={ field.placeholder || undefined }
				value={ value }
				aria-describedby={ describedBy || undefined }
				aria-invalid={ message ? true : undefined }
				maxLength={ codeLength }
				min={ 'number' === field.type ? 0 : undefined }
				step={ 'number' === field.type ? 'any' : undefined }
				autoCapitalize={ codeLength ? 'characters' : undefined }
				spellCheck={ codeLength ? false : undefined }
				onFocus={ () => setFocused( true ) }
				onBlur={ () => setFocused( false ) }
				onChange={ ( next ) =>
					onChange( codeLength ? next.toUpperCase() : next )
				}
			/>
			<p
				id={ `${ id }__hint` }
				className="bizpro-job-feeds-job-editor__hint"
				aria-live="polite"
			>
				{ message }
			</p>
		</div>
	);
}
