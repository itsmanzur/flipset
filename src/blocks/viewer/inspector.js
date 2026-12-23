/**
 * The block sidebar. Settings (what the PDF is and how it behaves) and Styles (size and
 * colours). On WordPress older than 6.2, which has no Styles tab, both show in one list.
 */
import { createElement, Fragment, __, sprintf, blockEditor, components, config } from './wp';
import { ChoiceCards, Swatches, Segmented, Length, ResettablePanel, SITE_DEFAULT } from './controls';
import { heightToPx } from './utils';

const { InspectorControls } = blockEditor;
const { PanelBody, TextControl, RangeControl, ToggleControl, SelectControl, BaseControl, ColorPalette } = components;

const SHAPES = [ 'auto', '16:9', '4:3', '1:1', '3:4', '210:297' ];

export const VIEW_OPTIONS = [
	{ value: 'page', label: __( 'One page', 'flipset' ) },
	{ value: 'scroll', label: __( 'Scroll', 'flipset' ) },
	{ value: 'spread', label: __( 'Two pages', 'flipset' ) },
	{ value: 'flip', label: __( '3D book', 'flipset' ) },
];

const PLACE_OPTIONS = [
	{ value: '', art: 'inline', label: __( 'In the page', 'flipset' ) },
	{ value: 'button', label: __( 'Pop-up button', 'flipset' ) },
	{ value: 'cover', label: __( 'Pop-up cover', 'flipset' ) },
	{ value: 'link', label: __( 'Pop-up link', 'flipset' ) },
];

const THEMES = [
	{ value: '', label: SITE_DEFAULT, color: 'conic-gradient(#fff 0 25%, #1d2327 0 50%, #f4ecd8 0 75%, #000 0)' },
	{ value: 'light', label: __( 'Light', 'flipset' ), color: '#ffffff' },
	{ value: 'dark', label: __( 'Dark', 'flipset' ), color: '#1d2327' },
	{ value: 'sepia', label: __( 'Sepia', 'flipset' ), color: '#f4ecd8' },
	{ value: 'contrast', label: __( 'Contrast', 'flipset' ), color: 'linear-gradient(135deg, #000 50%, #ffe500 50%)' },
	{ value: 'auto', label: __( 'Auto', 'flipset' ), color: 'linear-gradient(135deg, #fff 50%, #1d2327 50%)' },
];

const BARS = [
	{ value: '', label: SITE_DEFAULT, color: 'linear-gradient(135deg, #1d2327 50%, #f0f0f1 50%)' },
	{ value: 'dark', label: __( 'Dark', 'flipset' ), color: '#1d2327' },
	{ value: 'light', label: __( 'Light', 'flipset' ), color: '#f0f0f1' },
	{ value: 'glass', label: __( 'Glass', 'flipset' ), color: 'linear-gradient(135deg, rgba(255,255,255,.9), rgba(148,163,184,.6))' },
];

export default function Inspector( { attributes, setAttributes, total } ) {
	const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
	const embedId = parseInt( attributes.id, 10 ) || 0;
	const lightbox = attributes.lightbox || '';
	const poster = 'true' === attributes.poster || 'false' === attributes.poster ? attributes.poster : '';
	const ratio = attributes.ratio || '';
	const shapes = [
		{ label: __( 'Fixed height', 'flipset' ), value: '' },
		{ label: __( 'Fit to the book', 'flipset' ), value: 'auto' },
		{ label: __( 'Widescreen 16:9', 'flipset' ), value: '16:9' },
		{ label: __( 'Landscape 4:3', 'flipset' ), value: '4:3' },
		{ label: __( 'Square 1:1', 'flipset' ), value: '1:1' },
		{ label: __( 'Portrait 3:4', 'flipset' ), value: '3:4' },
		{ label: __( 'A4 page', 'flipset' ), value: '210:297' },
	].concat( ratio && SHAPES.indexOf( ratio ) < 0 ? [ { label: ratio, value: ratio } ] : [] );

	const settings = (
		<Fragment>
			<PanelBody title={ __( 'Document', 'flipset' ) } initialOpen>
				{ embedId > 0 ? (
					<p className="flipset-inspector-note">
						{ sprintf( /* translators: %d: saved embed ID number. */ __( 'Using saved embed #%d. Anything you change here replaces that saved setting.', 'flipset' ), embedId ) }
					</p>
				) : null }
				<TextControl label={ __( 'Title', 'flipset' ) } help={ __( 'Shown above the PDF. You can also type it in the page.', 'flipset' ) } value={ attributes.title || '' } onChange={ set( 'title' ) } />
				<RangeControl
					label={ __( 'Open on page', 'flipset' ) }
					value={ attributes.page || 1 }
					min={ 1 }
					max={ total || 999 }
					onChange={ ( value ) => setAttributes( { page: value || 1 } ) }
				/>
				<Segmented
					label={ __( 'Reading direction', 'flipset' ) }
					help={ __( 'LTR: left to right. RTL: right to left, for Arabic, Hebrew, Persian and Urdu books.', 'flipset' ) }
					value={ 'rtl' === attributes.direction || 'ltr' === attributes.direction ? attributes.direction : 'auto' }
					options={ [
						{ value: 'auto', label: __( 'Auto', 'flipset' ) },
						{ value: 'ltr', label: __( 'LTR', 'flipset' ) },
						{ value: 'rtl', label: __( 'RTL', 'flipset' ) },
					] }
					onChange={ set( 'direction' ) }
				/>
			</PanelBody>
			<PanelBody title={ __( 'Reading', 'flipset' ) } initialOpen>
				<ChoiceCards label={ __( 'How it opens', 'flipset' ) } value={ attributes.view || 'page' } options={ VIEW_OPTIONS } onChange={ set( 'view' ) } />
				<RangeControl
					label={ __( 'Turn pages by itself (seconds)', 'flipset' ) }
					help={ __( '0 keeps it off.', 'flipset' ) }
					value={ attributes.autoflip || 0 }
					min={ 0 }
					max={ 60 }
					onChange={ ( value ) => setAttributes( { autoflip: value || 0 } ) }
				/>
				{ attributes.autoflip > 0 ? (
					<ToggleControl label={ __( 'Start over after the last page', 'flipset' ) } checked={ !! attributes.autoflip_loop } onChange={ set( 'autoflip_loop' ) } />
				) : null }
				<ToggleControl label={ __( 'Remember where the visitor stopped', 'flipset' ) } checked={ false !== attributes.resume } onChange={ set( 'resume' ) } />
			</PanelBody>
			<PanelBody title={ __( 'Where it shows', 'flipset' ) } initialOpen={ !! lightbox }>
				<ChoiceCards label={ __( 'Show the PDF', 'flipset' ) } value={ lightbox } options={ PLACE_OPTIONS } onChange={ set( 'lightbox' ) } />
				{ lightbox ? (
					<TextControl
						label={ __( 'Button or link text', 'flipset' ) }
						help={ __( 'You can also type it in the page. Empty: "Open document".', 'flipset' ) }
						value={ attributes.label || '' }
						onChange={ set( 'label' ) }
					/>
				) : null }
				<Segmented
					label={ __( 'Show a cover first', 'flipset' ) }
					help={ __( 'The PDF loads only when a visitor clicks the cover.', 'flipset' ) }
					value={ poster || 'default' }
					options={ [
						{ value: 'default', label: SITE_DEFAULT },
						{ value: 'true', label: __( 'On', 'flipset' ) },
						{ value: 'false', label: __( 'Off', 'flipset' ) },
					] }
					onChange={ ( value ) => setAttributes( { poster: 'default' === value ? '' : value } ) }
				/>
				<ToggleControl label={ __( 'Download button', 'flipset' ) } checked={ false !== attributes.download } onChange={ set( 'download' ) } />
				<ToggleControl label={ __( 'Print button', 'flipset' ) } checked={ false !== attributes.print } onChange={ set( 'print' ) } />
			</PanelBody>
		</Fragment>
	);

	const styles = (
		<Fragment>
			<ResettablePanel
				title={ __( 'Size', 'flipset' ) }
				items={ [
					{
						label: __( 'Width', 'flipset' ),
						shownByDefault: true,
						hasValue: () => !! attributes.width && '100%' !== attributes.width,
						reset: () => setAttributes( { width: '100%' } ),
						control: <Length label={ __( 'Width', 'flipset' ) } value={ attributes.width || '100%' } units={ [ '%', 'px', 'vw' ] } onChange={ set( 'width' ) } />,
					},
					{
						label: __( 'Shape', 'flipset' ),
						shownByDefault: true,
						hasValue: () => !! ratio,
						reset: () => setAttributes( { ratio: '' } ),
						control: (
							<SelectControl
								label={ __( 'Shape', 'flipset' ) }
								help={ __( '"Fit to the book" makes the viewer as tall as the open pages.', 'flipset' ) }
								value={ ratio }
								options={ shapes }
								onChange={ set( 'ratio' ) }
							/>
						),
					},
					{
						label: __( 'Height', 'flipset' ),
						shownByDefault: true,
						hasValue: () => !! attributes.height && '600px' !== attributes.height,
						reset: () => setAttributes( { height: '600px' } ),
						control: ratio ? (
							<p className="flipset-inspector-note">{ __( 'The shape sets the height.', 'flipset' ) }</p>
						) : (
							<RangeControl
								label={ __( 'Height', 'flipset' ) }
								value={ heightToPx( attributes.height ) }
								min={ 280 }
								max={ 1200 }
								step={ 20 }
								onChange={ ( value ) => setAttributes( { height: String( value || 600 ) + 'px' } ) }
							/>
						),
					},
					{
						label: __( 'Maximum height', 'flipset' ),
						hasValue: () => !! attributes.max_height,
						reset: () => setAttributes( { max_height: '' } ),
						control: (
							<Length
								label={ __( 'Maximum height', 'flipset' ) }
								help={ __( 'For example 80vh: 80% of the screen height.', 'flipset' ) }
								value={ attributes.max_height || '' }
								units={ [ 'px', 'vh' ] }
								onChange={ set( 'max_height' ) }
							/>
						),
					},
					{
						label: __( 'Keep the buttons in view', 'flipset' ),
						hasValue: () => !! attributes.sticky,
						reset: () => setAttributes( { sticky: false } ),
						control: (
							<ToggleControl
								label={ __( 'Keep the buttons in view', 'flipset' ) }
								help={ __( 'The buttons stay on screen while visitors scroll past a tall PDF.', 'flipset' ) }
								checked={ !! attributes.sticky }
								onChange={ set( 'sticky' ) }
							/>
						),
					},
				] }
			/>
			<ResettablePanel
				title={ __( 'Reader look', 'flipset' ) }
				items={ [
					{
						label: __( 'Reader colors', 'flipset' ),
						shownByDefault: true,
						hasValue: () => !! attributes.theme,
						reset: () => setAttributes( { theme: '' } ),
						control: <Swatches label={ __( 'Reader colors', 'flipset' ) } help={ __( 'Auto follows the visitor\'s light or dark setting.', 'flipset' ) } value={ attributes.theme || '' } options={ THEMES } onChange={ set( 'theme' ) } />,
					},
					{
						label: __( 'Accent color', 'flipset' ),
						shownByDefault: true,
						hasValue: () => !! attributes.accent,
						reset: () => setAttributes( { accent: '' } ),
						control: (
							<BaseControl id="flipset-accent" label={ __( 'Accent color', 'flipset' ) } help={ __( 'For this PDF only. Clear it to use the site color.', 'flipset' ) }>
								<ColorPalette
									colors={ [
										{ name: __( 'Blue', 'flipset' ), color: '#2271b1' },
										{ name: __( 'Green', 'flipset' ), color: '#0a7d5c' },
										{ name: __( 'Red', 'flipset' ), color: '#b32d2e' },
										{ name: __( 'Purple', 'flipset' ), color: '#6d28d9' },
									] }
									value={ attributes.accent || undefined }
									onChange={ ( value ) => setAttributes( { accent: value || '' } ) }
								/>
							</BaseControl>
						),
					},
					{
						label: __( 'Button bar', 'flipset' ),
						shownByDefault: true,
						hasValue: () => !! attributes.toolbar,
						reset: () => setAttributes( { toolbar: '' } ),
						control: <Swatches label={ __( 'Button bar', 'flipset' ) } value={ attributes.toolbar || '' } options={ BARS } onChange={ set( 'toolbar' ) } />,
					},
				] }
			/>
		</Fragment>
	);

	return (
		<Fragment>
			<InspectorControls>{ settings }</InspectorControls>
			{ config.stylesTab ? <InspectorControls group="styles">{ styles }</InspectorControls> : <InspectorControls>{ styles }</InspectorControls> }
		</Fragment>
	);
}
