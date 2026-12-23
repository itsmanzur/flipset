<?php
/**
 * Block pattern: catalog-grid.
 *
 * Built by bin/build-patterns.js from bin/patterns/free-patterns.js (serialized by
 * WordPress 7.2). Edit that file and build again, not this one.
 *
 * @package Flipset
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"4rem","bottom":"4rem","left":"0","right":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignwide" style="padding-top:4rem;padding-right:0;padding-bottom:4rem;padding-left:0"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo esc_html__( 'Browse our catalogues', 'flipset' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"color":{"text":"#64748b"}}} -->
<p class="has-text-color" style="color:#64748b"><?php echo esc_html__( 'Click a cover to open it.', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:spacer {"height":"1rem"} -->
<div style="height:1rem" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"2rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:flipset/viewer {"lightbox":"cover"} /-->

<!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"1.05rem"}}} -->
<h3 class="wp-block-heading" style="font-size:1.05rem"><?php echo esc_html__( 'Spring collection', 'flipset' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"color":{"text":"#64748b"}}} -->
<p class="has-text-color" style="color:#64748b"><?php echo esc_html__( '36 pages', 'flipset' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:flipset/viewer {"lightbox":"cover"} /-->

<!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"1.05rem"}}} -->
<h3 class="wp-block-heading" style="font-size:1.05rem"><?php echo esc_html__( 'Home and living', 'flipset' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"color":{"text":"#64748b"}}} -->
<p class="has-text-color" style="color:#64748b"><?php echo esc_html__( '48 pages', 'flipset' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:flipset/viewer {"lightbox":"cover"} /-->

<!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"1.05rem"}}} -->
<h3 class="wp-block-heading" style="font-size:1.05rem"><?php echo esc_html__( 'Price list', 'flipset' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"color":{"text":"#64748b"}}} -->
<p class="has-text-color" style="color:#64748b"><?php echo esc_html__( '12 pages', 'flipset' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
