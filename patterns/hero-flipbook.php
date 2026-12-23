<?php
/**
 * Block pattern: hero-flipbook.
 *
 * Built by bin/build-patterns.js from bin/patterns/free-patterns.js (serialized by
 * WordPress 7.2). Edit that file and build again, not this one.
 *
 * @package Flipset
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","style":{"color":{"gradient":"linear-gradient(135deg,#1e1b4b 0%,#4c1d95 55%,#7c3aed 100%)","text":"#ffffff"},"spacing":{"padding":{"top":"5rem","bottom":"5rem","left":"1.5rem","right":"1.5rem"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-text-color has-background" style="color:#ffffff;background:linear-gradient(135deg,#1e1b4b 0%,#4c1d95 55%,#7c3aed 100%);padding-top:5rem;padding-right:1.5rem;padding-bottom:5rem;padding-left:1.5rem"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"3rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"42%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:42%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8rem","fontWeight":"600","letterSpacing":"0.12em","textTransform":"uppercase"},"color":{"text":"#c4b5fd"}}} -->
<p class="has-text-color" style="color:#c4b5fd;font-size:0.8rem;font-weight:600;letter-spacing:0.12em;text-transform:uppercase"><?php echo esc_html__( 'New edition', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4vw, 3.2rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4vw, 3.2rem);line-height:1.1"><?php echo esc_html__( 'Read our catalogue like a real book', 'flipset' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"color":{"text":"#e9d5ff"}}} -->
<p class="has-text-color" style="color:#e9d5ff"><?php echo esc_html__( 'Turn the pages, zoom in and search inside. It works on every phone, tablet and screen.', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"style":{"color":{"background":"#ffffff","text":"#4c1d95"},"border":{"radius":"999px"}}} -->
<div class="wp-block-button"><a class="wp-block-button__link has-text-color has-background wp-element-button" style="border-radius:999px;color:#4c1d95;background-color:#ffffff"><?php echo esc_html__( 'Start reading', 'flipset' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline","style":{"color":{"text":"#ffffff"},"border":{"radius":"999px"}}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link has-text-color wp-element-button" style="border-radius:999px;color:#ffffff"><?php echo esc_html__( 'Download PDF', 'flipset' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"58%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:58%"><!-- wp:flipset/viewer {"view":"flip","ratio":"auto","theme":"dark","accent":"#a78bfa","toolbar":"glass"} /--></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
