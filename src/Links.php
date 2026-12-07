<?php
/**
 * Links
 *
 * @package SugarCommerce\Plugin
 */

declare( strict_types=1 );

namespace SugarCommerce\Plugin;

use Closure;

/**
 * A plugin's links on the plugins screen.
 *
 * Action links go beside Deactivate (Settings, Docs); meta links go under
 * the description, beside the version (Support, GitHub). Each is either a
 * URL, with the key as its text, or an array:
 *
 *     'settings' => [
 *         'url'        => admin_url( 'options-general.php?page=my-plugin' ),
 *         'text'       => static fn() => __( 'Settings', 'my-plugin' ),
 *         'capability' => 'manage_options',
 *         'target'     => '_blank',
 *         'style'      => 'color:#2271b1',
 *     ],
 *
 * `text` may be a closure so that `__()` waits until the screen is drawn,
 * after init, rather than running when the plugin registers. Either list
 * may be a closure too, asked as the row is drawn: for links whose address
 * comes from functions not loaded yet, or that depend on where things stand
 * (a "Set up" link until setup is done).
 *
 * A plugin registered with Plugin gets these from its `plugin_links` and
 * `plugin_meta`; any other plugin calls Links::add() itself.
 *
 * @since 1.0.0
 */
final class Links {

	/**
	 * Links for a plugin.
	 *
	 * @param string                                             $basename `folder/file.php`.
	 * @param array<string, string|array<string, mixed>>|Closure $actions  Beside Deactivate.
	 * @param array<string, string|array<string, mixed>>|Closure $meta     Under the description.
	 * @param bool                                               $network  In the network admin too.
	 * @since 1.0.0
	 */
	public function __construct(
		private string $basename,
		private array|Closure $actions = [],
		private array|Closure $meta = [],
		private bool $network = false
	) {}

	/**
	 * Put a plugin's links on the plugins screen.
	 *
	 *     Links::add( __FILE__, static fn() => [
	 *         'settings' => [ 'url' => my_settings_url(), 'capability' => 'manage_options' ],
	 *     ], [
	 *         'docs' => 'https://example.com/docs',
	 *     ] );
	 *
	 * @param string                                             $file    The plugin's main file.
	 * @param array<string, string|array<string, mixed>>|Closure $actions Beside Deactivate.
	 * @param array<string, string|array<string, mixed>>|Closure $meta    Under the description.
	 * @param bool                                               $network In the network admin too.
	 *
	 * @return self
	 * @since 1.0.0
	 */
	public static function add( string $file, array|Closure $actions = [], array|Closure $meta = [], bool $network = false ): self {
		$links = new self( plugin_basename( $file ), $actions, $meta, $network );
		$links->hook();

		return $links;
	}

	/**
	 * Hook onto the plugins screen, and the network one for a network plugin.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function hook(): void {
		if ( [] !== $this->actions ) {
			add_filter( "plugin_action_links_{$this->basename}", [ $this, 'action_links' ] );

			if ( $this->network ) {
				add_filter( "network_admin_plugin_action_links_{$this->basename}", [ $this, 'action_links' ] );
			}
		}

		if ( [] !== $this->meta ) {
			add_filter( 'plugin_row_meta', [ $this, 'row_meta' ], 10, 2 );
		}
	}

	/**
	 * The links beside Deactivate, placed first.
	 *
	 * @param array<string, string> $links The row's links so far.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	public function action_links( $links ): array {
		return array_merge( $this->build( self::resolve( $this->actions ), '' ), (array) $links );
	}

	/**
	 * The links under the description, placed after core's.
	 *
	 * @param string[] $links       The row's meta links so far.
	 * @param string   $plugin_file The row's plugin.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	public function row_meta( $links, $plugin_file ): array {
		$links = (array) $links;

		if ( $plugin_file !== $this->basename ) {
			return $links;
		}

		return array_merge( $links, array_values( $this->build( self::resolve( $this->meta ), '_blank' ) ) );
	}

	/**
	 * A list of links, asked for now when it is a closure.
	 *
	 * @param array<string, mixed>|Closure $links The links, or what gives them.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	private static function resolve( array|Closure $links ): array {
		return $links instanceof Closure ? (array) $links() : $links;
	}

	/**
	 * Turn configured links into anchors, leaving out any the user may not see.
	 *
	 * @param array<string, string|array<string, mixed>> $configured The links.
	 * @param string                                     $target     The default target.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private function build( array $configured, string $target ): array {
		$links = [];

		foreach ( $configured as $key => $link ) {
			$key = (string) $key;

			if ( is_string( $link ) ) {
				$link = [ 'url' => $link ];
			}

			if ( ! is_array( $link ) || empty( $link['url'] ) ) {
				continue;
			}

			if ( ! empty( $link['capability'] ) && ! current_user_can( (string) $link['capability'] ) ) {
				continue;
			}

			$links[ $key ] = self::anchor(
				self::text( $link['text'] ?? null, $key ),
				(string) $link['url'],
				(string) ( $link['target'] ?? $target ),
				(string) ( $link['style'] ?? '' )
			);
		}

		return $links;
	}

	/**
	 * A link's text: as given, from a closure, or the key capitalised.
	 *
	 * @param mixed  $text The configured text.
	 * @param string $key  The link's key.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function text( mixed $text, string $key ): string {
		if ( null === $text || '' === $text ) {
			return ucfirst( $key );
		}

		return ! is_string( $text ) && is_callable( $text ) ? (string) $text() : (string) $text;
	}

	/**
	 * An anchor.
	 *
	 * @param string $text   What it says.
	 * @param string $url    Where it goes.
	 * @param string $target Its target, if any.
	 * @param string $style  Inline styles, if any.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function anchor( string $text, string $url, string $target, string $style ): string {
		$attributes = '';

		if ( '' !== $target ) {
			$attributes .= sprintf( ' target="%s"', esc_attr( $target ) );

			if ( '_blank' === $target ) {
				$attributes .= ' rel="noopener noreferrer"';
			}
		}

		if ( '' !== $style ) {
			$attributes .= sprintf( ' style="%s"', esc_attr( $style ) );
		}

		return sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $attributes, esc_html( $text ) );
	}
}
