/**
 * The WordPress packages the block uses, read from the `wp` global that the
 * script's dependencies (see Flipset_Block::register_block()) load first.
 *
 * Components that were still experimental in WordPress 6.0 are read under both
 * names; `null` means this WordPress does not have them and the caller falls back.
 */
const wp = window.wp;

export const { createElement, Fragment, useEffect, useRef, useState, useCallback, useMemo } = wp.element;
export const { __, sprintf } = wp.i18n;
export const { registerBlockType, createBlock, parse, cloneBlock } = wp.blocks;
export const { useSelect } = wp.data;
export const blockEditor = wp.blockEditor;
export const components = wp.components;

export function pick( source, name ) {
	return source[ name ] || source[ '__experimental' + name ] || null;
}

export const config = window.FlipsetBlock || {};
