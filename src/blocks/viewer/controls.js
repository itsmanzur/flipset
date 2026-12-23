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
