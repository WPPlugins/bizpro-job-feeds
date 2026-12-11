/**
 * Core UI components. Self-contained: React (via @wordpress/element) and
 * the stylesheet in ui.css only, so the kit can move to other plugins.
 */
import {
	createContext,
	useCallback,
	useContext,
	useEffect,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Icon } from './icons';

let uid = 0;
/**
 * Stable unique id for label/aria wiring.
 * @param prefix
 */
export function useUid( prefix = 'jr' ) {
	const ref = useRef( null );
	if ( null === ref.current ) {
		uid += 1;
		ref.current = `${ prefix }-${ uid }`;
	}
	return ref.current;
}

export function cx( ...parts ) {
	return parts.filter( Boolean ).join( ' ' );
}

/* ---------------------------------------------------------------------- */
/* Buttons                                                                 */
/* ---------------------------------------------------------------------- */

export function Button( {
	variant = 'secondary',
	size = 'md',
	icon,
	iconRight,
	loading = false,
	className,
	children,
	href,
	...rest
} ) {
	const classes = cx(
		'jr-btn',
		`jr-btn--${ variant }`,
		`jr-btn--${ size }`,
		loading && 'is-loading',
		! children && 'jr-btn--icon',
		className
	);
	const content = (
		<>
			{ loading ? (
				<Spinner size={ 14 } />
			) : (
				icon && <Icon name={ icon } size={ size === 'sm' ? 14 : 16 } />
			) }
			{ children && <span>{ children }</span> }
			{ iconRight && <Icon name={ iconRight } size={ 14 } /> }
		</>
	);
	if ( href ) {
		return (
			<a className={ classes } href={ href } { ...rest }>
				{ content }
			</a>
		);
	}
	return (
		<button
			type="button"
			className={ classes }
			disabled={ loading || rest.disabled }
			{ ...rest }
		>
			{ content }
		</button>
	);
}

export function IconButton( {
	icon,
	label,
	size = 'md',
	variant = 'ghost',
	...rest
} ) {
	return (
		<Button
			variant={ variant }
			size={ size }
			icon={ icon }
			aria-label={ label }
			title={ label }
			{ ...rest }
		/>
	);
}

export function Spinner( { size = 16 } ) {
	return (
		<span
			className="jr-spinner"
			style={ { width: size, height: size } }
			role="presentation"
		/>
	);
}

/* ---------------------------------------------------------------------- */
/* Form controls                                                           */
/* ---------------------------------------------------------------------- */

/**
 * Label + control + hint/error. Children receive the id via render prop or cloneless id prop.
 * @param root0
 * @param root0.label
 * @param root0.hint
 * @param root0.error
 * @param root0.children
 * @param root0.id
 * @param root0.inline
 * @param root0.className
 * @param root0.aside
 */
export function Field( {
	label,
	hint,
	error,
	children,
	id,
	inline = false,
	className,
	aside,
} ) {
	const auto = useUid( 'jr-field' );
	const fieldId = id || auto;
	return (
		<div
			className={ cx(
				'jr-field',
				inline && 'jr-field--inline',
				error && 'has-error',
				className
			) }
		>
			{ ( label || aside ) && (
				<div className="jr-field__head">
					{ label && (
						<label className="jr-field__label" htmlFor={ fieldId }>
							{ label }
						</label>
					) }
					{ aside }
				</div>
			) }
			{ typeof children === 'function' ? children( fieldId ) : children }
			{ error && <p className="jr-field__error">{ error }</p> }
			{ ! error && hint && <p className="jr-field__hint">{ hint }</p> }
		</div>
	);
}

export function Input( { className, prefix, suffix, invalid, ...rest } ) {
	if ( prefix || suffix ) {
		return (
			<div className={ cx( 'jr-input-group', invalid && 'is-invalid' ) }>
				{ prefix && (
					<span className="jr-input-group__addon">{ prefix }</span>
				) }
				<input
					className={ cx( 'jr-input', className ) }
					type="text"
					{ ...rest }
				/>
				{ suffix && (
					<span className="jr-input-group__addon">{ suffix }</span>
				) }
			</div>
		);
	}
	return (
		<input
			className={ cx( 'jr-input', invalid && 'is-invalid', className ) }
			type="text"
			{ ...rest }
		/>
	);
}

export function Textarea( { className, autoGrow = false, ...rest } ) {
	const ref = useRef( null );
	useEffect( () => {
		if ( autoGrow && ref.current ) {
			ref.current.style.height = 'auto';
			ref.current.style.height = ref.current.scrollHeight + 2 + 'px';
		}
	}, [ autoGrow, rest.value ] );
	return (
		<textarea
			ref={ ref }
			className={ cx( 'jr-input', 'jr-textarea', className ) }
			{ ...rest }
		/>
	);
}

/**
 * @param {Object}   props
 * @param {Array}    props.options   { value, label }.
 * @param            props.value
 * @param {Function} props.onChange  Receives the value.
 * @param            props.className
 */
export function Select( { options, value, onChange, className, ...rest } ) {
	return (
		<div className={ cx( 'jr-select', className ) }>
			<select
				value={ value }
				onChange={ ( e ) => onChange( e.target.value ) }
				{ ...rest }
			>
				{ options.map( ( o ) => (
					<option
						key={ o.value }
						value={ o.value }
						disabled={ o.disabled }
					>
						{ o.label }
					</option>
				) ) }
			</select>
			<Icon name="chevronDown" size={ 14 } className="jr-select__arrow" />
		</div>
	);
}

/**
 * Two to four mutually exclusive options.
 * @param root0
 * @param root0.options
 * @param root0.value
 * @param root0.onChange
 * @param root0.label
 */
export function Segmented( { options, value, onChange, label } ) {
	return (
		<div className="jr-segmented" role="radiogroup" aria-label={ label }>
			{ options.map( ( o ) => (
				<button
					key={ o.value }
					type="button"
					role="radio"
					aria-checked={ value === o.value }
					className={ cx(
						'jr-segmented__item',
						value === o.value && 'is-active'
					) }
					onClick={ () => onChange( o.value ) }
				>
					{ o.label }
				</button>
			) ) }
		</div>
	);
}

/**
 * On/off switch. `busy` shows a saving state (used for auto-saved settings).
 * @param root0
 * @param root0.checked
 * @param root0.onChange
 * @param root0.label
 * @param root0.description
 * @param root0.busy
 * @param root0.disabled
 */
export function Switch( {
	checked,
	onChange,
	label,
	description,
	busy = false,
	disabled = false,
} ) {
	const id = useUid( 'jr-switch' );
	return (
		<div className={ cx( 'jr-switch-row', disabled && 'is-disabled' ) }>
			<div className="jr-switch-row__text">
				<label htmlFor={ id } className="jr-switch-row__label">
					{ label }
				</label>
				{ description && (
					<p className="jr-switch-row__desc">{ description }</p>
				) }
			</div>
			<button
				id={ id }
				type="button"
				role="switch"
				aria-checked={ checked }
				aria-busy={ busy }
				disabled={ disabled || busy }
				className={ cx(
					'jr-switch',
					checked && 'is-on',
					busy && 'is-busy'
				) }
				onClick={ () => onChange( ! checked ) }
			>
				<span className="jr-switch__thumb">
					{ busy && <Spinner size={ 10 } /> }
				</span>
			</button>
		</div>
	);
}

/**
 * Text input with a filterable suggestion list. Free text is allowed.
 *
 * @param {Object}   props
 * @param {Array}    props.options     { value, label?, hint? }.
 * @param {string}   props.value
 * @param {Function} props.onChange    Receives the value.
 * @param            props.placeholder
 * @param            props.invalid
 * @param            props.mono
 * @param            props.emptyText
 */
export function Combobox( {
	options,
	value,
	onChange,
	placeholder,
	invalid,
	mono = false,
	emptyText,
	...rest
} ) {
	const [ open, setOpen ] = useState( false );
	const [ active, setActive ] = useState( 0 );
	const [ query, setQuery ] = useState( null );
	const wrap = useRef( null );
	const list = useRef( null );
	const listId = useUid( 'jr-cb' );

	const q = ( query ?? '' ).toLowerCase();
	const filtered = useMemo( () => {
		if ( ! q ) {
			return options;
		}
		return options.filter( ( o ) =>
			[ o.value, o.label, o.hint ].some(
				( s ) => s && String( s ).toLowerCase().includes( q )
			)
		);
	}, [ options, q ] );

	useEffect( () => {
		if ( ! open ) {
			return undefined;
		}
		const close = ( e ) => {
			if ( wrap.current && ! wrap.current.contains( e.target ) ) {
				setOpen( false );
				setQuery( null );
			}
		};
		document.addEventListener( 'mousedown', close );
		return () => document.removeEventListener( 'mousedown', close );
	}, [ open ] );

	useEffect( () => {
		const el = list.current && list.current.children[ active ];
		if ( el && el.scrollIntoView ) {
			el.scrollIntoView( { block: 'nearest' } );
		}
	}, [ active ] );

	const pick = ( o ) => {
		onChange( o.value );
		setOpen( false );
		setQuery( null );
	};

	const onKeyDown = ( e ) => {
		if ( e.key === 'ArrowDown' ) {
			e.preventDefault();
			setOpen( true );
			setActive( ( a ) => Math.min( a + 1, filtered.length - 1 ) );
		} else if ( e.key === 'ArrowUp' ) {
			e.preventDefault();
			setActive( ( a ) => Math.max( a - 1, 0 ) );
		} else if ( e.key === 'Enter' && open && filtered[ active ] ) {
			e.preventDefault();
			pick( filtered[ active ] );
		} else if ( e.key === 'Escape' && open ) {
			e.stopPropagation();
			setOpen( false );
			setQuery( null );
		}
	};

	return (
		<div className={ cx( 'jr-combobox', open && 'is-open' ) } ref={ wrap }>
			<input
				className={ cx(
					'jr-input',
					invalid && 'is-invalid',
					mono && 'is-mono'
				) }
				type="text"
				role="combobox"
				aria-expanded={ open }
				aria-controls={ listId }
				aria-autocomplete="list"
				autoComplete="off"
				spellCheck={ false }
				value={ value }
				placeholder={ placeholder }
				onFocus={ () => {
					setOpen( true );
					setActive( 0 );
				} }
				onChange={ ( e ) => {
					onChange( e.target.value );
					setQuery( e.target.value );
					setOpen( true );
					setActive( 0 );
				} }
				onKeyDown={ onKeyDown }
				{ ...rest }
			/>
			<button
				type="button"
				tabIndex={ -1 }
				className="jr-combobox__toggle"
				aria-label={ __( 'Show options', 'bizpro-job-feeds' ) }
				onMouseDown={ ( e ) => {
					e.preventDefault();
					setOpen( ( o ) => ! o );
					setQuery( null );
				} }
			>
				<Icon name="chevronDown" size={ 14 } />
			</button>
			{ open && (
				<ul
					className="jr-combobox__list"
					role="listbox"
					id={ listId }
					ref={ list }
				>
					{ filtered.length === 0 && (
						<li className="jr-combobox__empty">
							{ emptyText ||
								__(
									'No matches. You can type any value.',
									'bizpro-job-feeds'
								) }
						</li>
					) }
					{ filtered.map( ( o, i ) => (
						<li
							key={ o.value }
							role="option"
							aria-selected={ o.value === value }
							className={ cx(
								'jr-combobox__option',
								i === active && 'is-active',
								o.value === value && 'is-selected'
							) }
							onMouseEnter={ () => setActive( i ) }
							onMouseDown={ ( e ) => {
								e.preventDefault();
								pick( o );
							} }
						>
							<span className="jr-combobox__value">
								{ o.label || o.value }
							</span>
							{ o.label && o.label !== o.value && (
								<code className="jr-combobox__key">
									{ o.value }
								</code>
							) }
							{ o.hint !== undefined && (
								<span
									className={ cx(
										'jr-combobox__hint',
										! o.hint && 'is-empty'
									) }
								>
									{ o.hint ||
										__( 'empty', 'bizpro-job-feeds' ) }
								</span>
							) }
						</li>
					) ) }
				</ul>
			) }
		</div>
	);
}

/* ---------------------------------------------------------------------- */
/* Display                                                                 */
/* ---------------------------------------------------------------------- */

export function Card( {
	title,
	description,
	actions,
	children,
	className,
	padded = true,
	icon,
} ) {
	return (
		<section className={ cx( 'jr-card', className ) }>
			{ ( title || actions ) && (
				<header className="jr-card__head">
					<div className="jr-card__titles">
						{ title && (
							<h2 className="jr-card__title">
								{ icon && <Icon name={ icon } size={ 16 } /> }
								{ title }
							</h2>
						) }
						{ description && (
							<p className="jr-card__desc">{ description }</p>
						) }
					</div>
					{ actions && (
						<div className="jr-card__actions">{ actions }</div>
					) }
				</header>
			) }
			<div className={ cx( 'jr-card__body', ! padded && 'is-flush' ) }>
				{ children }
			</div>
		</section>
	);
}

/**
 * tone: neutral | accent | success | warning | danger
 * @param root0
 * @param root0.tone
 * @param root0.dot
 * @param root0.children
 * @param root0.className
 */
export function Badge( {
	tone = 'neutral',
	dot = false,
	children,
	className,
} ) {
	return (
		<span className={ cx( 'jr-badge', `jr-badge--${ tone }`, className ) }>
			{ dot && <span className="jr-badge__dot" /> }
			{ children }
		</span>
	);
}

/**
 * Inline message. tone: info | success | warning | danger
 * @param root0
 * @param root0.tone
 * @param root0.title
 * @param root0.children
 * @param root0.actions
 */
export function Notice( { tone = 'info', title, children, actions } ) {
	const icon = {
		info: 'info',
		success: 'checkCircle',
		warning: 'alert',
		danger: 'alert',
	}[ tone ];
	return (
		<div
			className={ cx( 'jr-notice', `jr-notice--${ tone }` ) }
			role={ tone === 'danger' ? 'alert' : 'status' }
		>
			<Icon name={ icon } size={ 18 } className="jr-notice__icon" />
			<div className="jr-notice__body">
				{ title && <p className="jr-notice__title">{ title }</p> }
				{ children && (
					<div className="jr-notice__text">{ children }</div>
				) }
			</div>
			{ actions && <div className="jr-notice__actions">{ actions }</div> }
		</div>
	);
}

export function EmptyState( { icon = 'feed', title, children, actions } ) {
	return (
		<div className="jr-empty">
			<div className="jr-empty__icon">
				<Icon name={ icon } size={ 24 } />
			</div>
			<h3 className="jr-empty__title">{ title }</h3>
			{ children && <p className="jr-empty__text">{ children }</p> }
			{ actions && <div className="jr-empty__actions">{ actions }</div> }
		</div>
	);
}

export function Stat( { label, value, sub, tone } ) {
	return (
		<div className={ cx( 'jr-stat', tone && `jr-stat--${ tone }` ) }>
			<div className="jr-stat__label">{ label }</div>
			<div className="jr-stat__value">{ value }</div>
			{ sub && <div className="jr-stat__sub">{ sub }</div> }
		</div>
	);
}

/**
 * Copies text and briefly confirms.
 * @param root0
 * @param root0.text
 * @param root0.label
 * @param root0.size
 * @param root0.variant
 * @param root0.showLabel
 */
export function CopyButton( {
	text,
	label = __( 'Copy', 'bizpro-job-feeds' ),
	size = 'sm',
	variant = 'ghost',
	showLabel = false,
} ) {
	const [ copied, setCopied ] = useState( false );
	const toast = useToast();
	const copy = async () => {
		try {
			await window.navigator.clipboard.writeText( text );
		} catch ( e ) {
			const ta = document.createElement( 'textarea' );
			ta.value = text;
			document.body.appendChild( ta );
			ta.select();
			document.execCommand( 'copy' );
			ta.remove();
		}
		setCopied( true );
		toast.success( __( 'Copied to clipboard', 'bizpro-job-feeds' ) );
		window.setTimeout( () => setCopied( false ), 1600 );
	};
	return (
		<Button
			variant={ variant }
			size={ size }
			icon={ copied ? 'check' : 'copy' }
			onClick={ copy }
			aria-label={ showLabel ? undefined : label }
			title={ label }
			className={ copied ? 'is-copied' : undefined }
		>
			{ showLabel ? label : null }
		</Button>
	);
}

/**
 * Read-only URL with copy and open.
 * @param root0
 * @param root0.url
 * @param root0.open
 */
export function UrlField( { url, open = true } ) {
	return (
		<div className="jr-url">
			<code className="jr-url__text" title={ url }>
				{ url }
			</code>
			<div className="jr-url__actions">
				<CopyButton text={ url } />
				{ open && (
					<IconButton
						icon="external"
						size="sm"
						label={ __( 'Open in a new tab', 'bizpro-job-feeds' ) }
						href={ url }
						target="_blank"
						rel="noopener noreferrer"
					/>
				) }
			</div>
		</div>
	);
}

/* ---------------------------------------------------------------------- */
/* Tabs                                                                    */
/* ---------------------------------------------------------------------- */

export function Tabs( { tabs, value, onChange, label } ) {
	const refs = useRef( {} );
	const onKeyDown = ( e, index ) => {
		const dir = { ArrowRight: 1, ArrowLeft: -1 }[ e.key ];
		if ( ! dir ) {
			return;
		}
		e.preventDefault();
		const next = tabs[ ( index + dir + tabs.length ) % tabs.length ];
		onChange( next.id );
		refs.current[ next.id ]?.focus();
	};
	return (
		<div className="jr-tabs" role="tablist" aria-label={ label }>
			{ tabs.map( ( t, i ) => (
				<button
					key={ t.id }
					ref={ ( el ) => ( refs.current[ t.id ] = el ) }
					type="button"
					role="tab"
					id={ `jr-tab-${ t.id }` }
					aria-selected={ value === t.id }
					aria-controls={ `jr-panel-${ t.id }` }
					tabIndex={ value === t.id ? 0 : -1 }
					className={ cx( 'jr-tab', value === t.id && 'is-active' ) }
					onClick={ () => onChange( t.id ) }
					onKeyDown={ ( e ) => onKeyDown( e, i ) }
				>
					{ t.icon && <Icon name={ t.icon } size={ 15 } /> }
					{ t.label }
					{ t.badge }
				</button>
			) ) }
		</div>
	);
}

/* ---------------------------------------------------------------------- */
/* Menu                                                                    */
/* ---------------------------------------------------------------------- */

/**
 * Dropdown menu.
 *
 * @param {Object} props
 * @param {Array}  props.items   { label, icon, onClick, danger, href, separator }.
 * @param          props.label
 * @param          props.trigger
 * @param          props.align
 */
export function Menu( {
	items,
	label = __( 'More actions', 'bizpro-job-feeds' ),
	trigger,
	align = 'right',
} ) {
	const [ open, setOpen ] = useState( false );
	const wrap = useRef( null );
	const menuRef = useRef( null );

	useEffect( () => {
		if ( ! open ) {
			return undefined;
		}
		const onDown = ( e ) =>
			wrap.current &&
			! wrap.current.contains( e.target ) &&
			setOpen( false );
		const onKey = ( e ) => e.key === 'Escape' && setOpen( false );
		document.addEventListener( 'mousedown', onDown );
		document.addEventListener( 'keydown', onKey );
		menuRef.current?.querySelector( '[role="menuitem"]' )?.focus();
		return () => {
			document.removeEventListener( 'mousedown', onDown );
			document.removeEventListener( 'keydown', onKey );
		};
	}, [ open ] );

	const onMenuKey = ( e ) => {
		const nodes = Array.from(
			menuRef.current.querySelectorAll( '[role="menuitem"]' )
		);
		const i = nodes.indexOf( menuRef.current.ownerDocument.activeElement );
		if ( e.key === 'ArrowDown' ) {
			e.preventDefault();
			nodes[ ( i + 1 ) % nodes.length ]?.focus();
		} else if ( e.key === 'ArrowUp' ) {
			e.preventDefault();
			nodes[ ( i - 1 + nodes.length ) % nodes.length ]?.focus();
		}
	};

	return (
		<div className="jr-menu" ref={ wrap }>
			{ trigger ? (
				trigger( { open, toggle: () => setOpen( ( o ) => ! o ) } )
			) : (
				<IconButton
					icon="more"
					label={ label }
					aria-haspopup="menu"
					aria-expanded={ open }
					onClick={ ( e ) => {
						e.stopPropagation();
						setOpen( ( o ) => ! o );
					} }
				/>
			) }
			{ open && (
				<div
					className={ cx( 'jr-menu__list', `is-${ align }` ) }
					role="menu"
					tabIndex={ -1 }
					ref={ menuRef }
					onKeyDown={ onMenuKey }
				>
					{ items.filter( Boolean ).map( ( item, i ) =>
						item.separator ? (
							<div
								key={ i }
								className="jr-menu__sep"
								role="separator"
							/>
						) : (
							<a
								key={ i }
								role="menuitem"
								tabIndex={ -1 }
								href={ item.href || '#' }
								target={ item.target }
								rel={
									item.target
										? 'noopener noreferrer'
										: undefined
								}
								className={ cx(
									'jr-menu__item',
									item.danger && 'is-danger'
								) }
								onClick={ ( e ) => {
									e.stopPropagation();
									if ( ! item.href ) {
										e.preventDefault();
									}
									setOpen( false );
									item.onClick?.();
								} }
							>
								{ item.icon && (
									<Icon name={ item.icon } size={ 15 } />
								) }
								{ item.label }
							</a>
						)
					) }
				</div>
			) }
		</div>
	);
}

/* ---------------------------------------------------------------------- */
/* Dialog and confirm                                                      */
/* ---------------------------------------------------------------------- */

/**
 * Modal dialog on the native <dialog> element (focus trap and Escape built in).
 * @param root0
 * @param root0.open
 * @param root0.onClose
 * @param root0.title
 * @param root0.description
 * @param root0.children
 * @param root0.footer
 * @param root0.size
 */
export function Dialog( {
	open,
	onClose,
	title,
	description,
	children,
	footer,
	size = 'md',
} ) {
	const ref = useRef( null );
	const titleId = useUid( 'jr-dialog' );
	useEffect( () => {
		const el = ref.current;
		if ( ! el ) {
			return;
		}
		if ( open && ! el.open ) {
			el.showModal();
		} else if ( ! open && el.open ) {
			el.close();
		}
	}, [ open ] );
	return (
		<dialog
			ref={ ref }
			className={ cx( 'jr-dialog', `jr-dialog--${ size }` ) }
			aria-labelledby={ titleId }
			onCancel={ ( e ) => {
				e.preventDefault();
				onClose();
			} }
			onClick={ ( e ) => e.target === ref.current && onClose() }
		>
			{ open && (
				<div className="jr-dialog__panel">
					<header className="jr-dialog__head">
						<h2 id={ titleId } className="jr-dialog__title">
							{ title }
						</h2>
						<IconButton
							icon="x"
							label={ __( 'Close', 'bizpro-job-feeds' ) }
							onClick={ onClose }
							size="sm"
						/>
					</header>
					{ description && (
						<p className="jr-dialog__desc">{ description }</p>
					) }
					<div className="jr-dialog__body">{ children }</div>
					{ footer && (
						<footer className="jr-dialog__foot">{ footer }</footer>
					) }
				</div>
			) }
		</dialog>
	);
}

const ConfirmContext = createContext( () => Promise.resolve( false ) );

/** const confirm = useConfirm(); if ( await confirm( { title, message, confirmLabel, danger } ) ) ... */
export function useConfirm() {
	return useContext( ConfirmContext );
}

function ConfirmProvider( { children } ) {
	const [ state, setState ] = useState( null );
	const confirm = useCallback(
		( options ) =>
			new Promise( ( resolve ) => {
				setState( { ...options, resolve } );
			} ),
		[]
	);
	const close = ( result ) => {
		state?.resolve( result );
		setState( null );
	};
	return (
		<ConfirmContext.Provider value={ confirm }>
			{ children }
			<Dialog
				open={ !! state }
				onClose={ () => close( false ) }
				title={ state?.title }
				size="sm"
				footer={
					<>
						<Button onClick={ () => close( false ) }>
							{ state?.cancelLabel ||
								__( 'Cancel', 'bizpro-job-feeds' ) }
						</Button>
						<Button
							variant={ state?.danger ? 'danger' : 'primary' }
							onClick={ () => close( true ) }
						>
							{ state?.confirmLabel ||
								__( 'Continue', 'bizpro-job-feeds' ) }
						</Button>
					</>
				}
			>
				<p className="jr-dialog__message">{ state?.message }</p>
			</Dialog>
		</ConfirmContext.Provider>
	);
}

/* ---------------------------------------------------------------------- */
/* Toasts                                                                  */
/* ---------------------------------------------------------------------- */

const ToastContext = createContext( null );
const TOAST_MS = 4500;

/** const toast = useToast(); toast.success( 'Saved' ); toast.error( 'Failed' ); */
export function useToast() {
	return useContext( ToastContext );
}

function ToastItem( { toast, onDismiss } ) {
	const timer = useRef( null );
	const start = useCallback( () => {
		timer.current = window.setTimeout(
			() => onDismiss( toast.id ),
			toast.tone === 'error' ? TOAST_MS * 2 : TOAST_MS
		);
	}, [ toast, onDismiss ] );
	const stop = () => window.clearTimeout( timer.current );
	useEffect( () => {
		start();
		return stop;
	}, [ start ] );
	const icon = { success: 'checkCircle', error: 'alert', info: 'info' }[
		toast.tone
	];
	return (
		<div
			className={ cx(
				'jr-toast',
				`jr-toast--${ toast.tone }`,
				toast.leaving && 'is-leaving'
			) }
			role={ toast.tone === 'error' ? 'alert' : 'status' }
			onMouseEnter={ stop }
			onMouseLeave={ start }
			onFocus={ stop }
			onBlur={ start }
		>
			<Icon name={ icon } size={ 18 } className="jr-toast__icon" />
			<div className="jr-toast__body">
				<p className="jr-toast__title">{ toast.message }</p>
				{ toast.detail && (
					<p className="jr-toast__detail">{ toast.detail }</p>
				) }
			</div>
			<button
				type="button"
				className="jr-toast__close"
				aria-label={ __( 'Dismiss', 'bizpro-job-feeds' ) }
				onClick={ () => onDismiss( toast.id ) }
			>
				<Icon name="x" size={ 14 } />
			</button>
		</div>
	);
}

function ToastProvider( { children } ) {
	const [ toasts, setToasts ] = useState( [] );
	const dismiss = useCallback( ( id ) => {
		setToasts( ( list ) =>
			list.map( ( t ) => ( t.id === id ? { ...t, leaving: true } : t ) )
		);
		window.setTimeout(
			() => setToasts( ( list ) => list.filter( ( t ) => t.id !== id ) ),
			180
		);
	}, [] );
	const api = useMemo( () => {
		const push = ( tone ) => ( message, detail ) => {
			uid += 1;
			const id = uid;
			setToasts( ( list ) => [
				...list.slice( -3 ),
				{ id, tone, message, detail },
			] );
			return id;
		};
		return {
			success: push( 'success' ),
			error: push( 'error' ),
			info: push( 'info' ),
			dismiss,
		};
	}, [ dismiss ] );

	return (
		<ToastContext.Provider value={ api }>
			{ children }
			<div className="jr-toasts" aria-live="polite">
				{ toasts.map( ( t ) => (
					<ToastItem key={ t.id } toast={ t } onDismiss={ dismiss } />
				) ) }
			</div>
		</ToastContext.Provider>
	);
}

/**
 * Wrap the app once: toasts and confirm dialogs.
 * @param root0
 * @param root0.children
 */
export function UIProvider( { children } ) {
	return (
		<ToastProvider>
			<ConfirmProvider>{ children }</ConfirmProvider>
		</ToastProvider>
	);
}
