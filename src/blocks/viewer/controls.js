/**
 * Sidebar controls. Newer WordPress components are used when this WordPress has them
 * (some were still experimental in 6.0); otherwise a plain control does the same job.
 */
import { createElement, components, pick, __ } from './wp';
import { art } from './icons';

const { BaseControl, SelectControl, TextControl, PanelBody } = components;
const ToggleGroupControl = pick( components, 'ToggleGroupControl' );
const ToggleGroupControlOption = pick( components, 'ToggleGroupControlOption' );
const UnitControlBase = pick( components, 'UnitControl' );
const ToolsPanel = pick( components, 'ToolsPanel' );
const ToolsPanelItem = pick( components, 'ToolsPanelItem' );
const CustomSelectControl = components.CustomSelectControl || null;

let uid = 0;

/**
 * A row of picture cards, one per choice. Used for the way a PDF opens and where it shows.
 */
export function ChoiceCards( { label, help, value, options, onChange } ) {
	const id = 'flipset-choice-' + ++uid;
	return (
		<BaseControl id={ id } label={ label } help={ help } className="flipset-choice">
			<div className="flipset-choice__grid" role="group" aria-labelledby={ id }>
				{ options.map( ( option ) => (
					<button
						key={ option.value }
						type="button"
						className={ 'flipset-choice__card' + ( option.value === value ? ' is-selected' : '' ) }
						aria-pressed={ option.value === value }
						onClick={ () => onChange( option.value ) }
					>
						{ art( option.art || option.value ) }
						<span className="flipset-choice__label">{ option.label }</span>
					</button>
				) ) }
			</div>
		</BaseControl>
	);
}

/**
 * Round colour swatches with a name under each: reader colours and button bar styles.
 */
export function Swatches( { label, help, value, options, onChange } ) {
	const id = 'flipset-swatch-' + ++uid;
	return (
		<BaseControl id={ id } label={ label } help={ help } className="flipset-swatches">
			<div className="flipset-swatches__row" role="group" aria-labelledby={ id }>
				{ options.map( ( option ) => (
					<button
						key={ option.value || 'default' }
						type="button"
						className={ 'flipset-swatches__item' + ( option.value === value ? ' is-selected' : '' ) }
						aria-pressed={ option.value === value }
						onClick={ () => onChange( option.value ) }
					>
						<span className="flipset-swatches__dot" style={ { background: option.color } } aria-hidden="true" />
						<span className="flipset-swatches__label">{ option.label }</span>
					</button>
				) ) }
			</div>
		</BaseControl>
	);
}

/**
 * A few short choices side by side (segmented), or a select on older WordPress.
 */
export function Segmented( { label, help, value, options, onChange } ) {
	if ( ToggleGroupControl && ToggleGroupControlOption ) {
		return (
			<ToggleGroupControl label={ label } help={ help } value={ value } onChange={ onChange } isBlock __nextHasNoMarginBottom __next40pxDefaultSize>
				{ options.map( ( option ) => (
					<ToggleGroupControlOption key={ option.value } value={ option.value } label={ option.label } />
				) ) }
			</ToggleGroupControl>
		);
	}
	return <SelectControl label={ label } help={ help } value={ value } options={ options } onChange={ onChange } />;
}

/**
 * A list of choices in a menu that takes the Flipset look when it opens
 * (CustomSelectControl), or a plain select where that is missing.
 */
export function Dropdown( { label, help, value, options, onChange } ) {
	if ( ! CustomSelectControl ) {
		return <SelectControl label={ label } help={ help } value={ value } options={ options } onChange={ onChange } />;
	}
	// Its options need a non-empty key; '' (the default choice) is stored as a placeholder key.
	// describedBy is read out by screen readers, so the help shown under it is hidden from them.
	const keyOf = ( v ) => ( '' === v ? '__default' : v );
	const items = options.map( ( option ) => ( { key: keyOf( option.value ), name: option.label, value: option.value } ) );
	const current = items.find( ( item ) => item.key === keyOf( value ) ) || items[ 0 ];
	return (
		<div className="flipset-dropdown">
			<CustomSelectControl
				label={ label }
				options={ items }
				value={ current }
				onChange={ ( { selectedItem } ) => onChange( selectedItem ? selectedItem.value : '' ) }
				describedBy={ help || undefined }
				__next40pxDefaultSize
				__nextUnconstrainedWidth
			/>
			{ help ? (
				<p className="components-base-control__help flipset-dropdown__help" aria-hidden="true">
					{ help }
				</p>
			) : null }
		</div>
	);
}

/**
 * A CSS length with a unit menu, or a text field on older WordPress.
 */
export function Length( { label, help, value, units, onChange } ) {
	if ( UnitControlBase ) {
		return (
			<UnitControlBase
				label={ label }
				help={ help }
				value={ value }
				units={ units.map( ( unit ) => ( { value: unit, label: unit } ) ) }
				onChange={ ( next ) => onChange( next || '' ) }
				__next40pxDefaultSize
			/>
		);
	}
	return <TextControl label={ label } help={ help } value={ value } onChange={ onChange } />;
}

/**
 * A panel whose rarely used items can be added from its menu and reset in one go.
 * Items: { label, hasValue(), reset(), shownByDefault, control }.
 * Older WordPress shows a normal panel with every control.
 */
export function ResettablePanel( { title, items, initialOpen } ) {
	if ( ToolsPanel && ToolsPanelItem ) {
		return (
			<ToolsPanel
				label={ title }
				resetAll={ () => items.forEach( ( item ) => item.hasValue() && item.reset() ) }
			>
				{ items.map( ( item ) => (
					<ToolsPanelItem
						key={ item.label }
						label={ item.label }
						hasValue={ item.hasValue }
						onDeselect={ item.reset }
						isShownByDefault={ !! item.shownByDefault }
					>
						{ item.control }
					</ToolsPanelItem>
				) ) }
			</ToolsPanel>
		);
	}
	return (
		<PanelBody title={ title } initialOpen={ !! initialOpen }>
			{ items.map( ( item ) => <div key={ item.label }>{ item.control }</div> ) }
		</PanelBody>
	);
}

export const SITE_DEFAULT = __( 'Site default', 'flipset' );
