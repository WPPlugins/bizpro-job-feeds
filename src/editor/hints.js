/**
 * Client-side hints for job fields. They only guide the editor: the server
 * sanitizes every value regardless (BizPro_Job_Feeds_Job_Fields::sanitize()).
 */
import { __ } from '@wordpress/i18n';
import { date } from '@wordpress/date';

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const NUMBER = /^\d+(\.\d+)?$/;

/**
 * @param {string} value A value typed into a URL field.
 * @return {boolean} Whether it is a full http(s) address.
 */
function isWebAddress( value ) {
	try {
		const url = new URL( value );
		return [ 'http:', 'https:' ].includes( url.protocol ) && !! url.host;
	} catch {
		return false;
	}
}

/**
 * @param {string} value Salary value.
 * @return {number|null} The amount, or null when empty or not a number.
 */
function amount( value ) {
	const clean = String( value || '' ).replace( /[,\s]/g, '' );
	return NUMBER.test( clean ) ? parseFloat( clean ) : null;
}

/**
 * Hint for a value that does not fit its field type.
 *
 * @param {Object} field Field definition.
 * @param {string} value Current value.
 * @return {string} The hint, or '' when the value is fine or empty.
 */
export function formatHint( field, value ) {
	const text = String( value || '' ).trim();
	if ( '' === text ) {
		return '';
	}
	switch ( field.type ) {
		case 'url':
			return isWebAddress( text )
				? ''
				: __(
						'Enter a full web address, starting with https://',
						'bizpro-job-feeds'
					);
		case 'email':
			return EMAIL.test( text )
				? ''
				: __( 'Enter a valid email address.', 'bizpro-job-feeds' );
		case 'country':
			return /^[A-Z]{2}$/i.test( text )
				? ''
				: __(
						'Use a two-letter country code, for example US.',
						'bizpro-job-feeds'
					);
		case 'currency':
			return /^[A-Z]{3}$/i.test( text )
				? ''
				: __(
						'Use a three-letter currency code, for example USD.',
						'bizpro-job-feeds'
					);
		case 'number':
			return null !== amount( text )
				? ''
				: __(
						'Use a number without a currency sign, for example 45000.',
						'bizpro-job-feeds'
					);
		default:
			return '';
	}
}

/**
 * Hints that depend on more than one field, or on today's date.
 *
 * @param {Object[]} fields Field definitions.
 * @param {Object}   meta   Current meta values, keyed by meta key.
 * @return {Object} Hints keyed by field name.
 */
export function crossFieldHints( fields, meta ) {
	const byName = {};
	fields.forEach( ( field ) => {
		byName[ field.name ] = meta[ field.metaKey ] ?? '';
	} );
	const hints = {};

	const min = amount( byName.salary_min );
	const max = amount( byName.salary_max );
	if ( null !== min && null !== max && min > max ) {
		hints.salary_max = __(
			'The minimum is higher than the maximum.',
			'bizpro-job-feeds'
		);
	}

	// Feeds keep a job through its expiry day, in the site's time zone.
	const expires = String( byName.expires || '' );
	if ( /^\d{4}-\d{2}-\d{2}$/.test( expires ) && expires < date( 'Y-m-d' ) ) {
		hints.expires = __(
			'This job has expired and is left out of feeds.',
			'bizpro-job-feeds'
		);
	}

	return hints;
}
