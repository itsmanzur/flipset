import { createElement } from './wp';

// Flipset's own block icons: violet with a coral accent, so they stand apart from core blocks.
const CORAL = '#f43f5e';

function brandIcon( paths ) {
	return {
		foreground: '#6d28d9',
		src: (
			<svg viewBox="0 0 24 24" width={ 24 } height={ 24 } xmlns="http://www.w3.org/2000/svg">
				{ paths.map( ( path, index ) => <path key={ index } d={ path[ 0 ] } fill={ path[ 1 ] } /> ) }
			</svg>
		),
	};
}

// A page with a folded corner, an open book, a pop-up window.
export const viewerIcon = brandIcon( [
	[ 'M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm7 1.8V9h5.2z' ],
	[ 'M7 14h10v4H7z', CORAL ],
] );
export const flipbookIcon = brandIcon( [
	[ 'M2 5c3.5-1.4 6.6-1.1 9 .8v14.4c-2.4-1.600-5.500-1.800-9-.600z' ],
	[ 'M22 5c-3.500-1.400-6.600-1.100-9 .800v14.400c2.400-1.600 5.500-1.800 9-.600z' ],
	[ 'M16 4.300h3v7.2l-1.500-1.300-1.500 1.300z', CORAL ],
] );
export const lightboxIcon = brandIcon( [
	[ 'M4 4h8v2.500H5.500v12h12V12H20v8a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z' ],
	[ 'M14 3h7v7h-2.500V7.300l-6 6-1.800-1.800 6-6H14z', CORAL ],
] );

// Small drawings for the choice cards in the sidebar (48 × 32, currentColor).
const ART = {
	page: [ 'M17 4h14v24H17z' ],
	scroll: [ 'M16 2h16v12H16z', 'M16 17h16v13H16z' ],
	spread: [ 'M9 5h14v22H9z', 'M25 5h14v22H25z' ],
	flip: [ 'M9 6h14v21H9z', 'M25 6c4-1 9-1 14 0v21c-5-1-10-1-14 0z' ],
	inline: [ 'M6 6h36v20H6z' ],
	button: [ 'M12 12h24v8H12z' ],
	cover: [ 'M17 4h14v24H17z', 'M20 20h8v4h-8z' ],
	link: [ 'M10 15h28v2H10z' ],
};

export function art( name ) {
	return (
		<svg className="flipset-choice__art" viewBox="0 0 48 32" width={ 48 } height={ 32 } aria-hidden="true" focusable="false">
			{ ( ART[ name ] || [] ).map( ( d, index ) => <path key={ index } d={ d } /> ) }
		</svg>
	);
}
