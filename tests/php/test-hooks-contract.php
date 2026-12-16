<?php
/**
 * The documented hooks and events match the code (docs/HOOKS.md, "Compatibility promise").
 *
 * @package Flipset
 */

class Test_Flipset_Hooks_Contract extends WP_UnitTestCase {

	/**
	 * Plugin root.
	 *
	 * @return string
	 */
	private static function root() {
		return dirname( __DIR__, 2 );
	}

	/**
	 * Hook names the PHP code fires or checks, by file.
	 *
	 * @return array Hook name => file it was found in.
	 */
	public static function hooks_in_code() {
		$root  = self::root();
		$files = array( $root . '/flipset.php', $root . '/uninstall.php' );
		$it    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/includes', FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $file ) {
			if ( 'php' === $file->getExtension() ) {
				$files[] = $file->getPathname();
			}
		}

		$hooks = array();
		foreach ( $files as $path ) {
			if ( ! is_readable( $path ) ) {
				continue;
			}
			$code = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
			// Only real calls: a hook named in a comment or a docblock does not count.
			if ( preg_match_all( "/\\b(?:apply_filters(?:_ref_array|_deprecated)?|do_action(?:_ref_array|_deprecated)?|did_action)\\(\\s*'(flipset\\/[a-z0-9_\\/]+)'/", self::strip_comments( $code ), $found ) ) {
				foreach ( $found[1] as $name ) {
					$hooks[ $name ] = str_replace( $root . DIRECTORY_SEPARATOR, '', $path );
				}
			}
		}
		ksort( $hooks );
		return $hooks;
	}

	/**
	 * PHP source without its comments.
	 *
	 * @param string $code Source.
	 * @return string
	 */
	private static function strip_comments( $code ) {
		$out = '';
		foreach ( token_get_all( $code ) as $token ) {
			if ( is_array( $token ) && in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ) {
				continue;
			}
			$out .= is_array( $token ) ? $token[1] : $token;
		}
		return $out;
	}

	/**
	 * The hook sections of docs/HOOKS.md.
	 *
	 * @return array Hook name => section text.
	 */
	public static function hooks_in_docs() {
		$doc      = (string) file_get_contents( self::root() . '/docs/HOOKS.md' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
		$sections = array();
		foreach ( preg_split( '/^(?=## )/m', $doc ) as $section ) {
			if ( preg_match( '/^## `(flipset\/[^`]+)`/', $section, $m ) ) {
				$sections[ $m[1] ] = $section;
			}
		}
		return $sections;
	}

	public function test_the_docs_are_there() {
		$this->assertFileExists( self::root() . '/docs/HOOKS.md' );
		$this->assertGreaterThan( 30, count( self::hooks_in_docs() ) );
		$this->assertGreaterThan( 30, count( self::hooks_in_code() ) );
	}

	public function test_every_hook_in_the_code_is_documented() {
		$missing = array_diff_key( self::hooks_in_code(), self::hooks_in_docs() );
		$this->assertSame( array(), $missing, 'Document these hooks in docs/HOOKS.md.' );
	}

	public function test_every_documented_hook_exists() {
		$gone = array();
		foreach ( array_diff_key( self::hooks_in_docs(), self::hooks_in_code() ) as $name => $section ) {
			// A removed hook may stay in the docs only when its entry says so.
			if ( false === strpos( $section, '**Removed in' ) ) {
				$gone[] = $name;
			}
		}
		$this->assertSame( array(), $gone, 'These hooks are documented but not in the code.' );
	}

	public function test_every_documented_hook_says_since_when() {
		$without = array();
		foreach ( self::hooks_in_docs() as $name => $section ) {
			if ( ! preg_match( '/^\*\*Since:\*\* \d+\.\d+\.\d+/m', $section ) ) {
				$without[] = $name;
			}
		}
		$this->assertSame( array(), $without, 'Add a **Since:** line to these entries.' );
	}

	public function test_deprecated_hooks_are_called_the_deprecated_way() {
		$root = self::root();
		$this->addToAssertionCount( 1 ); // Nothing to check while no hook is deprecated.
		foreach ( self::hooks_in_docs() as $name => $section ) {
			if ( false === strpos( $section, '**Deprecated since' ) ) {
				continue;
			}
			$code = '';
			foreach ( array_unique( array_values( array_intersect_key( self::hooks_in_code(), array( $name => 1 ) ) ) ) as $file ) {
				$code .= (string) file_get_contents( $root . '/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
			}
			$this->assertMatchesRegularExpression( '/(apply_filters|do_action)_deprecated\(\s*\'' . preg_quote( $name, '/' ) . '\'/', $code, $name );
		}
	}

	public function test_every_event_the_viewer_dispatches_is_documented() {
		$root   = self::root();
		$api    = (string) file_get_contents( $root . '/docs/JS-API.md' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
		$events = array();
		foreach ( array( 'flipset-viewer.js', 'flipset-poster.js', 'flipset-library.js' ) as $file ) {
			$js = (string) file_get_contents( $root . '/assets/js/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
			if ( preg_match_all( "/['\"](flipset:[a-z-]+)['\"]/", $js, $found ) ) {
				$events = array_merge( $events, $found[1] );
			}
		}
		$events = array_values( array_unique( $events ) );
		$this->assertContains( 'flipset:pagechange', $events );

		$missing = array();
		foreach ( $events as $event ) {
			if ( false === strpos( $api, '`' . $event . '`' ) ) {
				$missing[] = $event;
			}
		}
		$this->assertSame( array(), $missing, 'Document these events in docs/JS-API.md.' );
	}
}
