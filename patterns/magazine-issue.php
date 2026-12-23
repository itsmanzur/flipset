<?php
/**
 * Block pattern: magazine-issue.
 *
 * Built by bin/build-patterns.js from bin/patterns/free-patterns.js (serialized by
 * WordPress 7.2). Edit that file and build again, not this one.
 *
 * @package Flipset
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"4rem","bottom":"4rem","left":"0","right":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignwide" style="padding-top:4rem;padding-right:0;padding-bottom:4rem;padding-left:0"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"3rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"38%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:38%"><!-- wp:flipset/viewer {"lightbox":"cover","label":"<?php echo Flipset_Block::json_text( __( 'Read the issue', 'flipset' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON in a block comment, escaped by json_text(). ?>","accent":"#e11d48"} /--></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"62%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:62%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8rem","fontWeight":"600","letterSpacing":"0.12em","textTransform":"uppercase"},"color":{"text":"#e11d48"}}} -->
<p class="has-text-color" style="color:#e11d48;font-size:0.8rem;font-weight:600;letter-spacing:0.12em;text-transform:uppercase"><?php echo esc_html__( 'Issue 12 · Spring 2026', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(1.8rem, 3.5vw, 2.6rem)","lineHeight":"1.15"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(1.8rem, 3.5vw, 2.6rem);line-height:1.15"><?php echo esc_html__( 'The spring issue is here', 'flipset' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"color":{"text":"#64748b"}}} -->
<p class="has-text-color" style="color:#64748b"><?php echo esc_html__( 'Stories, interviews and ideas from our community. Tap the cover to read it full screen.', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"1rem","fontWeight":"700"}}} -->
<h3 class="wp-block-heading" style="font-size:1rem;font-weight:700"><?php echo esc_html__( 'In this issue', 'flipset' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"spacing":{"margin":{"top":"0.4rem","bottom":"0.4rem"}}}} -->
<p style="margin-top:0.4rem;margin-bottom:0.4rem">— <?php echo esc_html__( 'A conversation with our founder', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"spacing":{"margin":{"top":"0.4rem","bottom":"0.4rem"}}}} -->
<p style="margin-top:0.4rem;margin-bottom:0.4rem">— <?php echo esc_html__( 'Ten places to visit this season', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"spacing":{"margin":{"top":"0.4rem","bottom":"0.4rem"}}}} -->
<p style="margin-top:0.4rem;margin-bottom:0.4rem">— <?php echo esc_html__( 'Recipes from our readers', 'flipset' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
