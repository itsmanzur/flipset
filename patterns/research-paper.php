<?php
/**
 * Block pattern: research-paper.
 *
 * Built by bin/build-patterns.js from bin/patterns/free-patterns.js (serialized by
 * WordPress 7.2). Edit that file and build again, not this one.
 *
 * @package Flipset
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"style":{"spacing":{"padding":{"top":"4rem","bottom":"4rem","left":"0","right":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="padding-top:4rem;padding-right:0;padding-bottom:4rem;padding-left:0"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8rem","fontWeight":"600","letterSpacing":"0.12em","textTransform":"uppercase"},"color":{"text":"#6366f1"}}} -->
<p class="has-text-color" style="color:#6366f1;font-size:0.8rem;font-weight:600;letter-spacing:0.12em;text-transform:uppercase"><?php echo esc_html__( 'Research paper · 2026', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"style":{"typography":{"fontSize":"clamp(1.9rem, 4vw, 2.8rem)","lineHeight":"1.15"}}} -->
<h1 class="wp-block-heading" style="font-size:clamp(1.9rem, 4vw, 2.8rem);line-height:1.15"><?php echo esc_html__( 'The title of your paper', 'flipset' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"color":{"text":"#64748b"}}} -->
<p class="has-text-color" style="color:#64748b"><?php echo esc_html__( 'Author One, Author Two · Your institution', 'flipset' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:group {"style":{"color":{"background":"#f8fafc"},"border":{"left":{"color":"#6366f1","width":"4px","style":"solid"}},"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem","left":"1.5rem","right":"1.5rem"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group has-background" style="border-left-color:#6366f1;border-left-style:solid;border-left-width:4px;background-color:#f8fafc;padding-top:1.25rem;padding-right:1.5rem;padding-bottom:1.25rem;padding-left:1.5rem"><!-- wp:paragraph -->
<p><strong><?php echo esc_html__( 'Abstract.', 'flipset' ); ?></strong> <?php echo esc_html__( 'A short summary of the question, the method and the main finding, in three or four sentences.', 'flipset' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:spacer {"height":"1rem"} -->
<div style="height:1rem" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:flipset/viewer {"height":"760px","view":"scroll","theme":"light","accent":"#6366f1","toolbar":"light"} /-->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.85rem"},"color":{"text":"#64748b"}}} -->
<p class="has-text-color" style="color:#64748b;font-size:0.85rem"><?php echo esc_html__( 'Cite as: Author, A. (2026). The title of your paper. Journal name, 12(3), 45–67.', 'flipset' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
