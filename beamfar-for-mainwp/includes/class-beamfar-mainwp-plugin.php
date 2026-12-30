<?php
/**
 * Ties the add-on to MainWP Dashboard.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the add-on through MainWP's documented filters and actions (https://mainwp.dev/ and MainWP's two sample extensions), and adds
 * a column to its table of sites and a box to its first page while a key is there.
 *
 * Runs on the site of MainWP Dashboard only. It never talks to a child site. Without MainWP it does nothing: WordPress itself says that
 * the required plugin is missing (`Requires Plugins`).
 */
final class Beamfar_MainWP_Plugin {

	/**
	 * Name of the column in MainWP's table of sites, and of the box on its first page.
	 */
	const ID = 'beamfar';

	/**
	 * Register everything. MainWP may load before or after this plugin, so both orders are covered, as in MainWP's samples.
	 *
	 * @return void
	 */
	public static function init() {
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filters of MainWP.
		add_filter( 'mainwp_getextensions', array( __CLASS__, 'extension' ) );
		if ( false !== apply_filters( 'mainwp_activated_check', false ) ) {
			self::connect();
		} else {
			add_action( 'mainwp_activated', array( __CLASS__, 'connect' ) );
		}
		// phpcs:enable
		add_action( 'admin_post_' . Beamfar_MainWP_Page::ACTION, array( 'Beamfar_MainWP_Page', 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'files' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BEAMFAR_MAINWP_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * MainWP is there: add the parts that live on its pages.
	 *
	 * @return void
	 */
	public static function connect() {
		add_filter( 'mainwp_extensions_page_top_header', array( __CLASS__, 'title' ), 10, 2 );
		add_filter( 'mainwp_sitestable_getcolumns', array( __CLASS__, 'column' ) );
		add_filter( 'mainwp_sitestable_item', array( __CLASS__, 'cell' ), 10, 2 );
		add_action( 'added_user_meta', array( __CLASS__, 'first_list' ), 10, 4 );
		add_filter( 'mainwp_getmetaboxes', array( __CLASS__, 'box' ), 10, 2 );
		add_filter( 'mainwp_widgets_screen_options', array( __CLASS__, 'box_name' ) );
	}

	/**
	 * Tell MainWP about the add-on. MainWP keeps this list in an option, so the callback is written with the name of a class and never
	 * with an object: an object would break the panel when the add-on is gone.
	 *
	 * @param mixed $extensions The list so far.
	 * @return array
	 */
	public static function extension( $extensions ) {
		$extensions   = is_array( $extensions ) ? $extensions : array();
		$extensions[] = array(
			'plugin'   => BEAMFAR_MAINWP_FILE,
			'api'      => 'beamfar-for-mainwp',
			'mainwp'   => false,
			'name'     => 'Beamfar for MainWP',
			'callback' => array( 'Beamfar_MainWP_Page', 'render' ),
		);
		return $extensions;
	}

	/**
	 * The key MainWP gives an add-on for its own filters. It has nothing to do with Beamfar's API key.
	 *
	 * @return string Empty when MainWP is not active.
	 */
	public static function key() {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a filter of MainWP.
		$enabled = apply_filters( 'mainwp_extension_enabled_check', BEAMFAR_MAINWP_FILE );
		return ( is_array( $enabled ) && is_string( $enabled['key'] ?? null ) ) ? $enabled['key'] : '';
	}

	/**
	 * Whether MainWP's own permissions (its Team Control add-on) let the person use this add-on.
	 *
	 * @return bool
	 */
	public static function may_use() {
		return ! function_exists( 'mainwp_current_user_can' ) || (bool) mainwp_current_user_can( 'extension', 'beamfar-for-mainwp' );
	}

	/**
	 * Whether the column and the box are shown: there is a key, and the person may use the add-on. A key that does not work any more
	 * keeps them, so "not known" is seen instead of nothing.
	 *
	 * @return bool
	 */
	private static function shown() {
		return self::may_use() && 'none' !== Beamfar_MainWP_Connection::get()['state'];
	}

	/**
	 * The title over our page: MainWP would write "Extensions Beamfar For Mainwp".
	 *
	 * @param string $name The title so far.
	 * @param string $page Name of the page.
	 * @return string
	 */
	public static function title( $name, $page = '' ) {
		return ( Beamfar_MainWP_Page::SLUG === $page ) ? __( 'Beamfar', 'beamfar-for-mainwp' ) : $name;
	}

	/**
	 * Add the column to MainWP's table of sites, right after the address of the site: the table is wider than most windows, and its last
	 * columns are out of sight. MainWP lets everybody drag a column to another place and hide it.
	 *
	 * @param array<string,string> $columns Columns of the table.
	 * @return array<string,string>
	 */
	public static function column( $columns ) {
		if ( ! is_array( $columns ) || ! self::shown() ) {
			return $columns;
		}
		$url   = array_search( 'url', array_keys( $columns ), true );
		$place = ( false === $url ) ? count( $columns ) : $url + 1;
		return array_slice( $columns, 0, $place, true ) + array( self::ID => __( 'Beamfar', 'beamfar-for-mainwp' ) ) + array_slice( $columns, $place, null, true );
	}

	/**
	 * MainWP keeps, for every person, a list of the columns to show. It makes that list on the person's first visit to the table and enters
	 * every column that is not its own as hidden. Nobody chose that, so ours comes off the new list, and MainWP shows a column that is not
	 * on it. A choice that the person makes later is a change of the list, not a new one, and stays.
	 *
	 * @param int    $id      Id of the new entry.
	 * @param int    $user    Id of the person.
	 * @param string $key     Name of the entry.
	 * @param mixed  $columns The columns, 1 for shown and 0 for hidden.
	 * @return void
	 */
	public static function first_list( $id, $user, $key, $columns ) {
		if ( 'mainwp_settings_show_manage_sites_columns' === $key && is_array( $columns ) && isset( $columns[ self::ID ] ) && ! $columns[ self::ID ] ) {
			unset( $columns[ self::ID ] );
			update_user_meta( $user, $key, $columns );
		}
	}

	/**
	 * Fill the column. MainWP asks for every cell of every column it does not know; the other ones are left alone.
	 *
	 * @param array<string,mixed> $item   The child site.
	 * @param mixed               $column Name of the column.
	 * @return array<string,mixed>
	 */
	public static function cell( $item, $column = '' ) {
		if ( self::ID === $column && is_array( $item ) && self::shown() ) {
			$item[ self::ID ] = Beamfar_MainWP_View::cell( $item['url'] ?? '' );
		}
		return $item;
	}

	/**
	 * Add the box to MainWP's first page (Operations). The pages of single sites ask with the id of the site; they get none.
	 *
	 * @param mixed $boxes The boxes so far.
	 * @param mixed $site  Id of one child site, or nothing.
	 * @return mixed
	 */
	public static function box( $boxes, $site = null ) {
		if ( $site || ! self::shown() ) {
			return $boxes;
		}
		$boxes   = is_array( $boxes ) ? $boxes : array();
		$boxes[] = array(
			'id'            => self::ID,
			'plugin'        => BEAMFAR_MAINWP_FILE,
			'key'           => self::key(),
			'metabox_title' => __( 'Beamfar', 'beamfar-for-mainwp' ),
			'callback'      => array( 'Beamfar_MainWP_Page', 'widget' ),
		);
		return $boxes;
	}

	/**
	 * Name the box in MainWP's screen options, where a person can hide it.
	 *
	 * @param mixed $names Names by box.
	 * @return mixed
	 */
	public static function box_name( $names ) {
		if ( is_array( $names ) && self::shown() ) {
			$names[ 'advanced-' . self::ID ] = __( 'Beamfar', 'beamfar-for-mainwp' );
		}
		return $names;
	}

	/**
	 * Load our style sheet on MainWP's table of sites and on our page, and our script on our page only.
	 *
	 * @param string $screen Name of the screen; its first half changes when MainWP is renamed (white label).
	 * @return void
	 */
	public static function files( $screen ) {
		if ( ! preg_match( '/_page_(managesites|' . Beamfar_MainWP_Page::SLUG . ')$/', (string) $screen, $page ) ) {
			return;
		}
		$folder = plugin_dir_url( BEAMFAR_MAINWP_FILE ) . 'assets/';
		wp_enqueue_style( 'beamfar-mainwp', $folder . 'page.css', array(), BEAMFAR_MAINWP_VERSION );
		if ( Beamfar_MainWP_Page::SLUG === $page[1] ) {
			wp_enqueue_script( 'beamfar-mainwp', $folder . 'sites.js', array(), BEAMFAR_MAINWP_VERSION, true );
		}
	}

	/**
	 * A link to our page on the Plugins screen.
	 *
	 * @param array $links Links of this plugin.
	 * @return array
	 */
	public static function action_links( $links ) {
		return array_merge(
			array( self::ID => '<a href="' . esc_url( Beamfar_MainWP_Page::url() ) . '">' . esc_html__( 'Open', 'beamfar-for-mainwp' ) . '</a>' ),
			(array) $links
		);
	}
}
