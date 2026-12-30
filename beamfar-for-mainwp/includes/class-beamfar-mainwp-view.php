<?php
/**
 * The words and the marks of a state.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every state is said in words; the icon and its colour only repeat them. The icons are those of MainWP's own pages.
 *
 * MainWP prints a cell of its table exactly as it gets it, so everything is escaped here.
 */
final class Beamfar_MainWP_View {

	/**
	 * A state in words.
	 *
	 * @param array{code:string,since:int} $state From Beamfar_MainWP_Status::of(), or `nameless` as its code.
	 * @param int|null                     $now   Unix time (now, when left out).
	 * @return array{label:string,text:string,icon:string} A short label, a sentence that explains it, and an icon of MainWP.
	 */
	public static function words( array $state, $now = null ) {
		switch ( $state['code'] ) {
			case 'steady':
				return self::entry( __( 'Up', 'beamfar-for-mainwp' ), __( 'The last checks from outside got a valid answer.', 'beamfar-for-mainwp' ), 'green check circle' );
			case 'down':
				return self::down( (int) $state['since'], $now );
			case 'degraded':
				return self::entry( __( 'Degraded: slow', 'beamfar-for-mainwp' ), __( 'The site answers, but slowly.', 'beamfar-for-mainwp' ), 'yellow exclamation triangle' );
			case 'regional_issue':
				return self::entry( __( 'Degraded: one region', 'beamfar-for-mainwp' ), __( 'One region gets no valid answer while another one does.', 'beamfar-for-mainwp' ), 'yellow exclamation triangle' );
			case 'verifying':
				return self::entry( __( 'Checking again', 'beamfar-for-mainwp' ), __( 'A check failed a moment ago. Beamfar looks again before it says that the site is down.', 'beamfar-for-mainwp' ), 'grey sync alternate' );
			case 'pending':
				return self::entry( __( 'Waiting for the first check', 'beamfar-for-mainwp' ), __( 'The site is in Beamfar, but it has no result yet.', 'beamfar-for-mainwp' ), 'grey hourglass half' );
			case 'data_unavailable':
				return self::entry( __( 'Not known', 'beamfar-for-mainwp' ), __( 'Beamfar has no recent result for this site.', 'beamfar-for-mainwp' ), 'grey question circle' );
			case 'paused':
				return self::entry( __( 'Paused', 'beamfar-for-mainwp' ), __( 'The checks of this site are paused in Beamfar.', 'beamfar-for-mainwp' ), 'grey pause circle' );
			case 'not_monitored':
				return self::entry( __( 'No check runs', 'beamfar-for-mainwp' ), __( 'The site is in Beamfar, but no check of it runs.', 'beamfar-for-mainwp' ), 'grey pause circle' );
			case 'unwatched':
				return self::entry( __( 'Not watched yet', 'beamfar-for-mainwp' ), __( 'Beamfar does not have this site. The Beamfar page of this MainWP adds it.', 'beamfar-for-mainwp' ), 'grey minus circle' );
			case 'nameless':
				return self::entry( __( 'No public name', 'beamfar-for-mainwp' ), __( 'This add-on knows a site by its public name, such as example.com. This address has none that it can read: it may be a local one or an IP address.', 'beamfar-for-mainwp' ), 'grey home' );
			default:
				return self::entry( __( 'Not known', 'beamfar-for-mainwp' ), __( 'The state of this site is not known right now.', 'beamfar-for-mainwp' ), 'grey question circle' );
		}
	}

	/**
	 * The words of a site that is down.
	 *
	 * @param int      $since Time of the first failed check (0: not known).
	 * @param int|null $now   Unix time.
	 * @return array{label:string,text:string,icon:string}
	 */
	private static function down( $since, $now ) {
		if ( ! $since ) {
			return self::entry( __( 'Down', 'beamfar-for-mainwp' ), __( 'Beamfar confirmed an outage. Its start could not be read just now.', 'beamfar-for-mainwp' ), 'red times circle' );
		}
		return self::entry(
			/* translators: %s: a time such as 11:20, or a date and a time when it was not today */
			sprintf( __( 'Down since %s', 'beamfar-for-mainwp' ), self::when( $since, $now ) ),
			/* translators: %s: date and time */
			sprintf( __( 'Beamfar confirmed an outage. The first failed check was on %s.', 'beamfar-for-mainwp' ), self::date_time( $since ) ),
			'red times circle'
		);
	}

	/**
	 * One entry of words().
	 *
	 * @param string $label A short label.
	 * @param string $text  A sentence.
	 * @param string $icon  Class names of an icon.
	 * @return array{label:string,text:string,icon:string}
	 */
	private static function entry( $label, $text, $icon ) {
		return array(
			'label' => $label,
			'text'  => $text,
			'icon'  => $icon,
		);
	}

	/**
	 * A time as this WordPress writes times: the time alone when it was today, else with its date.
	 *
	 * @param int      $time Unix time.
	 * @param int|null $now  Unix time (now, when left out).
	 * @return string
	 */
	public static function when( $time, $now = null ) {
		$now = ( null === $now ) ? time() : $now;
		return ( wp_date( 'Y-m-d', $time ) === wp_date( 'Y-m-d', $now ) ) ? wp_date( get_option( 'time_format' ), $time ) : self::date_time( $time );
	}

	/**
	 * A date and a time as this WordPress writes them.
	 *
	 * @param int $time Unix time.
	 * @return string
	 */
	public static function date_time( $time ) {
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time );
	}

	/**
	 * The mark and the label of a state, as HTML.
	 *
	 * @param array{code:string,since:int} $state From Beamfar_MainWP_Status::of().
	 * @return string Escaped HTML.
	 */
	public static function badge( array $state ) {
		return self::mark( $state ) . self::label( $state );
	}

	/**
	 * The mark of a state alone: in a list MainWP gives it a cell of its own beside the words.
	 *
	 * @param array{code:string,since:int} $state From Beamfar_MainWP_Status::of().
	 * @return string Escaped HTML.
	 */
	public static function mark( array $state ) {
		return '<i class="' . esc_attr( self::words( $state )['icon'] ) . ' icon" aria-hidden="true"></i>';
	}

	/**
	 * The label of a state alone, with its time for machines when it has one.
	 *
	 * @param array{code:string,since:int} $state From Beamfar_MainWP_Status::of().
	 * @return string Escaped HTML.
	 */
	public static function label( array $state ) {
		$label = esc_html( self::words( $state )['label'] );
		if ( empty( $state['since'] ) ) {
			return $label;
		}
		return '<time datetime="' . esc_attr( gmdate( 'c', $state['since'] ) ) . '">' . $label . '</time>';
	}

	/**
	 * A link to the Beamfar app, in a new tab. It says so to a screen reader too.
	 *
	 * @param string $url     Address in the app.
	 * @param string $content Escaped HTML.
	 * @param string $title   A sentence shown when the pointer rests on it (may be empty).
	 * @return string Escaped HTML.
	 */
	public static function app_link( $url, $content, $title = '' ) {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer"' . ( '' !== $title ? ' title="' . esc_attr( $title ) . '"' : '' ) . '>'
			. $content . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'beamfar-for-mainwp' ) . '</span></a>';
	}

	/**
	 * The cell of one child site in MainWP's table. MainWP never breaks the lines of an added column: this frame lets a long state take a
	 * second line (assets/page.css).
	 *
	 * @param mixed $url Address of the child site.
	 * @return string Escaped HTML.
	 */
	public static function cell( $url ) {
		return '<span class="beamfar-mainwp-state">' . self::state( $url ) . '</span>';
	}

	/**
	 * What Beamfar sees of one child site, with the way to its details.
	 *
	 * @param mixed $url Address of the child site.
	 * @return string Escaped HTML.
	 */
	private static function state( $url ) {
		$host = Beamfar_MainWP_Util::host( $url );
		if ( '' === $host ) {
			$nameless = array(
				'code'  => 'nameless',
				'since' => 0,
			);
			return '<span title="' . esc_attr( self::words( $nameless )['text'] ) . '">' . self::badge( $nameless ) . '</span>';
		}
		$state = Beamfar_MainWP_Status::of( $host );
		$text  = self::words( $state )['text'];
		if ( '' !== $state['id'] ) {
			return self::app_link( Beamfar_MainWP_Util::site_link( Beamfar_MainWP_Connection::get()['org_id'], $state['id'] ), self::badge( $state ), $text );
		}
		$messages = Beamfar_MainWP_Api::messages();
		$code     = Beamfar_MainWP_Status::read()['code'];
		if ( 'unknown' === $state['code'] && isset( $messages[ $code ] ) ) {
			$text = $messages[ $code ];
		}
		return '<a href="' . esc_url( Beamfar_MainWP_Page::url() ) . '" title="' . esc_attr( $text ) . '">' . self::badge( $state ) . '</a>';
	}
}
