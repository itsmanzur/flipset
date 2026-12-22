/**
 * Starts one viewer by running each part of src/viewer/parts in order.
 */
import { setupCore } from './parts/core.js';
import { setupLoader } from './parts/loader.js';
import { setupElements } from './parts/elements.js';
import { setupTheme } from './parts/theme.js';
import { setupModals } from './parts/modals.js';
import { setupShare } from './parts/share.js';
import { setupView } from './parts/view.js';
import { setupPersist } from './parts/persist.js';
import { setupEvents } from './parts/events.js';
import { setupToolbar } from './parts/toolbar.js';
import { setupHighlight } from './parts/highlight.js';
import { setupSizing } from './parts/sizing.js';
import { setupLinks } from './parts/links.js';
import { setupTextview } from './parts/textview.js';
import { setupRender } from './parts/render.js';
import { setupFlip } from './parts/flip.js';
import { setupNavigate } from './parts/navigate.js';
import { setupActions } from './parts/actions.js';
import { setupPresent } from './parts/present.js';
import { setupAutoflip } from './parts/autoflip.js';
import { setupPrint } from './parts/print.js';
import { setupFind } from './parts/find.js';
import { setupPanels } from './parts/panels.js';
import { setupThumbs } from './parts/thumbs.js';
import { setupDocument } from './parts/document.js';
import { setupPassword } from './parts/password.js';
import { setupControls } from './parts/controls.js';
import { setupGestures } from './parts/gestures.js';
import { setupKeyboard } from './parts/keyboard.js';
import { setupLoad } from './parts/load.js';

/**
 * Start one viewer.
 *
 * Each part adds its elements, state and handlers in turn, in the order they always ran.
 * The shared object viewer carries what the parts need from each other: values a part sets
 * up for the ones after it, and the state that several parts change.
 *
 * @param {Element}      container The .flipset-viewer element.
 * @param {Element|null} toolbar   Its toolbar, when it has one.
 */
export function bindViewer( container, toolbar ) {
	var viewer = { container: container, toolbar: toolbar };
	if ( setupCore( viewer ) === false ) {
		return;
	}
	setupLoader( viewer );
	setupElements( viewer );
	setupTheme( viewer );
	setupModals( viewer );
	setupShare( viewer );
	setupView( viewer );
	setupPersist( viewer );
	setupEvents( viewer );
	setupToolbar( viewer );
	setupHighlight( viewer );
	setupSizing( viewer );
	setupLinks( viewer );
	setupTextview( viewer );
	setupRender( viewer );
	setupFlip( viewer );
	setupNavigate( viewer );
	setupActions( viewer );
	setupPresent( viewer );
	setupAutoflip( viewer );
	setupPrint( viewer );
	setupFind( viewer );
	setupPanels( viewer );
	setupThumbs( viewer );
	setupDocument( viewer );
	setupPassword( viewer );
	setupControls( viewer );
	setupGestures( viewer );
	setupKeyboard( viewer );
	setupLoad( viewer );
}
