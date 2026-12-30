<?php
/**
 * What Beamfar sees: the state of every site of the organisation, the open incidents and their likely causes.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Asks Beamfar once a minute at most, and only when a page that shows the states is opened: nothing runs in the background.
 *
 * One rule stands above all others here: a site is never shown better than it is. After a failed request every state is "not known",
 * also the ones that were known a minute ago; a list that was not read to its end calls no site "not watched"; a state this version does
 * not know is "not known".
 */
final class Beamfar_MainWP_Status {

	/**
	 * Option with the last answer.
	 */
	const OPTION = 'beamfar_mainwp_status';

	/**
	 * Option with the likely causes of the open incidents.
	 */
	const CAUSES = 'beamfar_mainwp_causes';

	/**
	 * Seconds an answer stands.
	 */
	const FRESH = 60;

	/**
	 * Seconds of rest after a failure that named no time itself.
	 */
	const REST = 120;

	/**
	 * Seconds after which no further request starts in one view.
	 */
	const BUDGET = 6;

	/**
	 * Most pages of 100 sites read in one go.
	 */
	const MAX_PAGES = 5;

	/**
	 * Most likely causes asked for in one view, and how long one stands (seconds).
	 */
	const MAX_CAUSES  = 5;
	const CAUSE_FRESH = 300;

	/**
	 * The states of the API (store/evidence.py, STATUS_LABEL) that this version knows.
	 */
	const KNOWN = array( 'steady', 'degraded', 'regional_issue', 'verifying', 'pending', 'down', 'data_unavailable', 'paused', 'not_monitored' );

	/**
	 * The answer in use during this request: a table asks for every one of its rows.
	 *
	 * @var array<string,mixed>|null
	 */
	private static $memo = null;

	/**
	 * The last answer, asked for again when it is older than a minute.
	 *
	 * `complete` is false when the list of sites was not read to its end, `listed` when there are open incidents that could not be read,
	 * and `blocked` says why Beamfar does not run the checks (empty: it runs them).
	 *
	 * @return array{ok:bool,code:string,complete:bool,listed:bool,blocked:string,at:int,sites:array,incidents:array}
	 */
	public static function read() {
		if ( null !== self::$memo ) {
			return self::$memo;
		}
		$connection = Beamfar_MainWP_Connection::get();
		if ( 'ready' !== $connection['state'] ) {
			return self::nothing( 'not_connected' );
		}
		$mark   = Beamfar_MainWP_Secrets::mark( $connection['key'] );
		$stored = get_option( self::OPTION );
		if ( ! self::stands( $stored, $mark ) ) {
			$stored = array( 'mark' => $mark ) + self::ask( new Beamfar_MainWP_Api( $connection['key'] ), microtime( true ) + self::BUDGET );
			update_option( self::OPTION, $stored, false );
		}
		self::$memo = $stored;
		return $stored;
	}

	/**
	 * What Beamfar says about one host name. The very same name goes first, else the one that differs only by `www.`.
	 *
	 * @param string $host From Beamfar_MainWP_Util::host().
	 * @return array{code:string,id:string,since:int} `code` is a state of the API, `unwatched` or `unknown`.
	 */
	public static function of( $host ) {
		$now  = self::read();
		$twin = ( 0 === strpos( $host, 'www.' ) ) ? substr( $host, 4 ) : 'www.' . $host;
		foreach ( array( $host, $twin ) as $name ) {
			if ( isset( $now['sites'][ $name ] ) ) {
				return $now['sites'][ $name ];
			}
		}
		return array(
			'code'  => ( $now['ok'] && $now['complete'] ) ? 'unwatched' : 'unknown',
			'id'    => '',
			'since' => 0,
		);
	}

	/**
	 * The likely causes of some open incidents, in Beamfar's words. A cause is asked for at most every five minutes, for five incidents a
	 * view at most; the first failure ends the questions, and an incident without an answer is missing from the result. A site that is
	 * down while its incident could not be read has no id to ask with.
	 *
	 * @param array<int,array{id:string}> $incidents Items of read()['incidents'], the most important first.
	 * @param float|null                  $deadline  Time (microtime) after which no further request starts.
	 * @return array<string,array{known:bool,label:string,confidence:string,summary:string}> By incident id.
	 */
	public static function causes( array $incidents, $deadline = null ) {
		$connection = Beamfar_MainWP_Connection::get();
		if ( 'ready' !== $connection['state'] ) {
			return array();
		}
		$deadline = ( null === $deadline ) ? microtime( true ) + self::BUDGET : $deadline;
		$mark     = Beamfar_MainWP_Secrets::mark( $connection['key'] );
		$stored   = get_option( self::CAUSES );
		$old      = ( is_array( $stored ) && ( $stored['mark'] ?? '' ) === $mark && is_array( $stored['causes'] ?? null ) ) ? $stored['causes'] : array();
		$api      = new Beamfar_MainWP_Api( $connection['key'] );
		$causes   = array();
		$asked    = 0;
		foreach ( array_slice( array_filter( array_column( $incidents, 'id' ) ), 0, self::MAX_CAUSES ) as $id ) {
			$age = time() - (int) ( $old[ $id ]['at'] ?? 0 );
			if ( $age >= 0 && $age <= self::CAUSE_FRESH ) {
				$causes[ $id ] = $old[ $id ];
				continue;
			}
			if ( $asked && microtime( true ) >= $deadline ) {
				break;
			}
			$answer = $api->get( '/incidents/' . $id . '/explanation' );
			++$asked;
			if ( ! $answer['ok'] ) {
				break;
			}
			$causes[ $id ] = self::cause( $answer['data'] ) + array( 'at' => time() );
		}
		if ( $asked ) {
			update_option(
				self::CAUSES,
				array(
					'mark'   => $mark,
					'causes' => $causes,
				),
				false
			);
		}
		return $causes;
	}

	/**
	 * Drop what this request keeps in memory.
	 *
	 * @return void
	 */
	public static function forget() {
		self::$memo = null;
	}

	/**
	 * Drop everything that was read, so the next view asks Beamfar again.
	 *
	 * @return void
	 */
	public static function clear() {
		self::forget();
		delete_option( self::OPTION );
		delete_option( self::CAUSES );
	}

	/**
	 * Whether a stored answer can still be used: read with this key, and not older than it may be.
	 *
	 * @param mixed  $stored The option.
	 * @param string $mark   Mark of the key in use.
	 * @return bool
	 */
	private static function stands( $stored, $mark ) {
		return is_array( $stored )
			&& ( $stored['mark'] ?? '' ) === $mark
			&& isset( $stored['ok'], $stored['code'], $stored['complete'], $stored['listed'], $stored['blocked'], $stored['sites'], $stored['incidents'], $stored['at'], $stored['until'] )
			&& is_array( $stored['sites'] ) && is_array( $stored['incidents'] )
			&& $stored['at'] <= time() && time() < $stored['until'];
	}

	/**
	 * Ask Beamfar: the states of all sites, and the open incidents when a site has one.
	 *
	 * @param Beamfar_MainWP_Api $api      Client.
	 * @param float              $deadline Time (microtime) after which no further request starts.
	 * @return array<string,mixed> The answer in the shape of nothing(), with `until`.
	 */
	private static function ask( Beamfar_MainWP_Api $api, $deadline ) {
		$answer = self::pages( $api, $deadline );
		if ( ! $answer['ok'] ) {
			$wait = $answer['wait'] ? $answer['wait'] : self::REST;
			return array( 'until' => time() + $wait ) + self::nothing( $answer['code'] );
		}
		$sites  = array();
		$open   = false;
		$listed = array();
		foreach ( $answer['rows'] as $row ) {
			$host = is_array( $row ) ? Beamfar_MainWP_Util::host( $row['hostname'] ?? '' ) : '';
			if ( '' === $host ) {
				continue;
			}
			$sites[ $host ] = array(
				'code'  => in_array( $row['status'] ?? '', self::KNOWN, true ) ? $row['status'] : 'unknown',
				'id'    => Beamfar_MainWP_Util::check_id( $row['site_id'] ?? '' ),
				'since' => 0,
			);
			$open           = $open || ! empty( $row['open_incidents'] );
		}
		if ( $open ) {
			$listed = ( microtime( true ) < $deadline ) ? self::open_incidents( $api ) : null;
			$since  = array();
			foreach ( (array) $listed as $incident ) {
				$since[ $incident['site'] ] = min( $incident['since'], $since[ $incident['site'] ] ?? PHP_INT_MAX );
			}
			foreach ( $sites as $host => $site ) {
				$sites[ $host ]['since'] = ( 'down' === $site['code'] ) ? ( $since[ $site['id'] ] ?? 0 ) : 0;
			}
		}
		return array(
			'ok'        => true,
			'code'      => '',
			'complete'  => $answer['complete'],
			'listed'    => null !== $listed,
			'blocked'   => $answer['blocked'],
			'at'        => time(),
			'until'     => time() + self::FRESH,
			'sites'     => $sites,
			'incidents' => (array) $listed,
		);
	}

	/**
	 * Read `/status` page by page.
	 *
	 * @param Beamfar_MainWP_Api $api      Client.
	 * @param float              $deadline Time (microtime) after which no further page is asked for.
	 * @return array{ok:bool,code?:string,wait?:int,rows?:array,complete?:bool,blocked?:string} All rows, or the first failure.
	 */
	private static function pages( Beamfar_MainWP_Api $api, $deadline ) {
		$rows    = array();
		$blocked = '';
		$cursor  = '';
		$more    = true;
		for ( $page = 0; $more && $page < self::MAX_PAGES; $page++ ) {
			if ( $page && microtime( true ) >= $deadline ) {
				break;
			}
			$answer = $api->get( '/status', array( 'limit' => 100 ) + ( '' === $cursor ? array() : array( 'cursor' => $cursor ) ) );
			if ( ! $answer['ok'] ) {
				return $answer;
			}
			$data = $answer['data'];
			if ( ! is_array( $data['data'] ?? null ) ) {
				return array(
					'ok'   => false,
					'code' => 'bad_answer',
					'wait' => 0,
				);
			}
			$rows    = array_merge( $rows, array_values( $data['data'] ) );
			$texts   = $data['monitoring']['blocker_text'] ?? array();
			$blocked = is_array( $texts ) ? Beamfar_MainWP_Util::clean_text( reset( $texts ), 240 ) : '';
			$more    = ! empty( $data['has_more'] );
			$cursor  = $data['next_cursor'] ?? '';
			if ( $more && ! ( is_string( $cursor ) && preg_match( '/^[A-Za-z0-9_=.-]{1,512}\z/', $cursor ) ) ) {
				break;
			}
		}
		return array(
			'ok'       => true,
			'rows'     => $rows,
			'complete' => ! $more,
			'blocked'  => $blocked,
		);
	}

	/**
	 * The open incidents, newest first.
	 *
	 * @param Beamfar_MainWP_Api $api Client.
	 * @return array<int,array{id:string,site:string,since:int}>|null Null without an answer: a site is then "down" without a time.
	 */
	private static function open_incidents( Beamfar_MainWP_Api $api ) {
		$answer = $api->get(
			'/incidents',
			array(
				'state' => 'open',
				'limit' => 100,
			)
		);
		$items  = $answer['ok'] ? ( $answer['data']['data'] ?? null ) : null;
		if ( ! is_array( $items ) ) {
			return null;
		}
		$out = array();
		foreach ( $items as $item ) {
			$incident = array(
				'id'    => Beamfar_MainWP_Util::check_id( $item['id'] ?? '' ),
				'site'  => Beamfar_MainWP_Util::check_id( $item['site_id'] ?? '' ),
				'since' => (int) Beamfar_MainWP_Util::parse_time( $item['started_at'] ?? '' ),
			);
			if ( '' !== $incident['id'] && '' !== $incident['site'] && $incident['since'] ) {
				$out[] = $incident;
			}
		}
		return $out;
	}

	/**
	 * The likely cause in an answer of `/incidents/{id}/explanation`.
	 *
	 * @param array<string,mixed> $data The answer.
	 * @return array{known:bool,label:string,confidence:string,summary:string} `known` is false when Beamfar does not name a cause.
	 */
	private static function cause( array $data ) {
		$explanation = is_array( $data['explanation'] ?? null ) ? $data['explanation'] : array();
		$cause       = is_array( $explanation['cause'] ?? null ) ? $explanation['cause'] : array();
		$label       = Beamfar_MainWP_Util::clean_text( $cause['label'] ?? '', 80 );
		$confidence  = $cause['confidence'] ?? '';
		return array(
			'known'      => true === ( $explanation['known'] ?? false ) && '' !== $label,
			'label'      => $label,
			'confidence' => in_array( $confidence, array( 'high', 'medium', 'low' ), true ) ? $confidence : '',
			'summary'    => Beamfar_MainWP_Util::clean_text( $cause['summary'] ?? '', 400 ),
		);
	}

	/**
	 * The answer when nothing is known.
	 *
	 * @param string $code Why: `not_connected` or a key of Beamfar_MainWP_Api::messages().
	 * @return array{ok:bool,code:string,complete:bool,listed:bool,blocked:string,at:int,sites:array,incidents:array}
	 */
	private static function nothing( $code ) {
		return array(
			'ok'        => false,
			'code'      => $code,
			'complete'  => false,
			'listed'    => false,
			'blocked'   => '',
			'at'        => time(),
			'sites'     => array(),
			'incidents' => array(),
		);
	}
}
