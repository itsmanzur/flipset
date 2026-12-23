<?php
/**
 * Block pattern: newsletter-archive.
 *
 * Built by bin/build-patterns.js from bin/patterns/free-patterns.js (serialized by
 * WordPress 7.2). Edit that file and build again, not this one.
 *
 * @package Flipset
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"style":{"spacing":{"padding":{"top":"4rem","bottom":"4rem","left":"0","right":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="padding-top:4rem;padding-right:0;padding-bottom:4rem;padding-left:0"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo esc_html__( 'Newsletter archive', 'flipset' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"color":{"text":"#64748b"}}} -->
<p class="has-text-color" style="color:#64748b"><?php echo esc_html__( 'Every issue, ready to read online.', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:spacer {"height":"0.5rem"} -->
<div style="height:0.5rem" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:group {"style":{"border":{"bottom":{"color":"#e2e8f0","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"0.9rem","bottom":"0.9rem"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group" style="border-bottom-color:#e2e8f0;border-bottom-style:solid;border-bottom-width:1px;padding-top:0.9rem;padding-bottom:0.9rem"><!-- wp:paragraph -->
<p><strong><?php echo esc_html__( 'December 2026', 'flipset' ); ?></strong> · <?php echo esc_html__( 'The year in review', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:flipset/viewer {"lightbox":"link","label":"<?php echo Flipset_Block::json_text( __( 'Read online', 'flipset' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON in a block comment, escaped by json_text(). ?>"} /--></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"border":{"bottom":{"color":"#e2e8f0","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"0.9rem","bottom":"0.9rem"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group" style="border-bottom-color:#e2e8f0;border-bottom-style:solid;border-bottom-width:1px;padding-top:0.9rem;padding-bottom:0.9rem"><!-- wp:paragraph -->
<p><strong><?php echo esc_html__( 'November 2026', 'flipset' ); ?></strong> · <?php echo esc_html__( 'New products', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:flipset/viewer {"lightbox":"link","label":"<?php echo Flipset_Block::json_text( __( 'Read online', 'flipset' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON in a block comment, escaped by json_text(). ?>"} /--></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"border":{"bottom":{"color":"#e2e8f0","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"0.9rem","bottom":"0.9rem"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group" style="border-bottom-color:#e2e8f0;border-bottom-style:solid;border-bottom-width:1px;padding-top:0.9rem;padding-bottom:0.9rem"><!-- wp:paragraph -->
<p><strong><?php echo esc_html__( 'October 2026', 'flipset' ); ?></strong> · <?php echo esc_html__( 'Behind the scenes', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:flipset/viewer {"lightbox":"link","label":"<?php echo Flipset_Block::json_text( __( 'Read online', 'flipset' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON in a block comment, escaped by json_text(). ?>"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
