<?php
/**
 * The add-on's page in MainWP, the handler of its forms, and the box on MainWP's first page.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'ABSPATH' ) || exit;

/**
 * One page: what Beamfar sees of the child sites, the sites it does not have yet with the button that sends them there, and the key.
 *
 * MainWP registers an add-on's page with the capability `read` and leaves it to its own menu who gets there (administrators, and the
 * staff of its Team Control add-on), so the page and the handler check the person themselves. Every form goes to admin-post.php with one
 * nonce, and ends in a redirect, so a reload sends nothing twice.
 */
final class Beamfar_MainWP_Page {

	/**
	 * The name MainWP gives the page, made from the folder of the add-on.
	 */
	const SLUG = 'Extensions-Beamfar-For-Mainwp';

	/**
	 * Name of the admin-post action and of its nonce.
	 */
	const ACTION = 'beamfar_mainwp';

	/**
	 * User meta that holds the code of the notice for the next view.
	 */
	const NOTICE = 'beamfar_mainwp_notice';

	/**
	 * Address of the page.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * Whether the person may see the page and change the connection.
	 *
	 * @return bool
	 */
	private static function allowed() {
		return current_user_can( 'manage_options' ) && Beamfar_MainWP_Plugin::may_use();
	}

	/**
	 * Print the page (MainWP calls it).
	 *
	 * @return void
	 */
	public static function render() {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the frame of MainWP's pages.
		do_action( 'mainwp_pageheader_extensions', BEAMFAR_MAINWP_FILE );
		echo '<div class="ui padded segment beamfar-mainwp">';
		if ( self::allowed() ) {
			self::body();
		} else {
			echo '<p>' . esc_html__( 'This page is for the administrators of this MainWP who may use the add-on.', 'beamfar-for-mainwp' ) . '</p>';
		}
		echo '</div>';
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the frame of MainWP's pages.
		do_action( 'mainwp_pagefooter_extensions', BEAMFAR_MAINWP_FILE );
	}

	/**
	 * Everything between MainWP's header and footer.
	 *
	 * @return void
	 */
	private static function body() {
		self::print_notice();
		$connection = Beamfar_MainWP_Connection::get();
		$sites      = Beamfar_MainWP_Sites::all();
		if ( null === $sites ) {
			self::message( 'yellow', self::no_list() );
		} else {
			$split = Beamfar_MainWP_Sites::split( $sites );
			if ( 'ready' === $connection['state'] ) {
				self::overview( $split );
			} else {
				echo '<p>' . esc_html__( 'Beamfar checks your client sites from outside, from more than one region. It says that a site is down when more than one region gets no valid answer, or one region alone when no other one can check, and it looks for what changed just before.', 'beamfar-for-mainwp' ) . '</p>';
			}
			self::choice( $split );
		}
		self::connection( $connection );
		self::what_it_sends();
	}

	/**
	 * What to say when MainWP gives no list of sites: not that there are none.
	 *
	 * @return string
	 */
	private static function no_list() {
		return __( 'MainWP did not give this add-on its list of sites. Reload the page; if that does not help, update MainWP Dashboard.', 'beamfar-for-mainwp' );
	}

	// -- what Beamfar sees -----------------------------------------------------------------------------------------------------------

	/**
	 * How many sites Beamfar watches, and what is open.
	 *
	 * @param array<string,mixed> $split From Beamfar_MainWP_Sites::split().
	 * @return void
	 */
	private static function overview( array $split ) {
		$now = Beamfar_MainWP_Status::read();
		if ( ! $now['ok'] ) {
			self::message( 'red', self::why( $now['code'] ) );
			self::form( 'refresh', __( 'Try again', 'beamfar-for-mainwp' ), 'ui button' );
			return;
		}
		if ( ! $split['total'] ) {
			return;
		}
		echo '<h2 class="ui header">' . esc_html( self::counted( $split ) ) . '</h2>';
		if ( '' !== $now['blocked'] ) {
			self::message( 'yellow', $now['blocked'] );
		}
		if ( $split['resting'] ) {
			/* translators: %s: number of sites */
			echo '<p>' . esc_html( sprintf( _n( '%s site is in Beamfar, but no check of it runs.', '%s sites are in Beamfar, but no check of them runs.', $split['resting'], 'beamfar-for-mainwp' ), number_format_i18n( $split['resting'] ) ) ) . '</p>';
		}
		if ( ! $split['watched'] && ! $split['resting'] ) {
			return;
		}
		echo '<h3 class="ui header">' . esc_html__( 'Open incidents', 'beamfar-for-mainwp' ) . '</h3>';
		if ( ! $split['incidents'] ) {
			echo '<p>' . esc_html( self::nothing_open( $now ) ) . '</p>';
			return;
		}
		$org    = Beamfar_MainWP_Connection::get()['org_id'];
		$causes = Beamfar_MainWP_Status::causes( $split['incidents'] );
		echo '<table class="ui table beamfar-mainwp-incidents"><thead><tr><th>' . esc_html__( 'Site', 'beamfar-for-mainwp' ) . '</th><th>' . esc_html__( 'State', 'beamfar-for-mainwp' ) . '</th><th>' . esc_html__( 'Likely cause', 'beamfar-for-mainwp' ) . '</th></tr></thead><tbody>';
		foreach ( $split['incidents'] as $incident ) {
			echo '<tr><td>' . Beamfar_MainWP_View::app_link( Beamfar_MainWP_Util::site_link( $org, $incident['site'] ), esc_html( $incident['name'] ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
				. '</td><td>' . Beamfar_MainWP_View::badge( self::down( $incident ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
				. '</td><td>' . self::cause( $causes[ $incident['id'] ] ?? null ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		}
		echo '</tbody></table>';
	}

	/**
	 * "Beamfar watches 12 of your 40 MainWP sites".
	 *
	 * @param array<string,mixed> $split From Beamfar_MainWP_Sites::split().
	 * @return string
	 */
	private static function counted( array $split ) {
		return sprintf(
			/* translators: 1: number of sites that Beamfar watches, 2: number of all child sites of this MainWP */
			_n( 'Beamfar watches %1$s of your %2$s MainWP site', 'Beamfar watches %1$s of your %2$s MainWP sites', $split['total'], 'beamfar-for-mainwp' ),
			number_format_i18n( $split['watched'] ),
			number_format_i18n( $split['total'] )
		);
	}

	/**
	 * What to say when the list of open incidents is empty: that nothing is open, or that nobody could look.
	 *
	 * @param array<string,mixed> $now From Beamfar_MainWP_Status::read().
	 * @return string
	 */
	private static function nothing_open( array $now ) {
		return $now['listed']
			? __( 'No open incident on your MainWP sites.', 'beamfar-for-mainwp' )
			: __( 'The open incidents could not be read just now. They are read again in a minute.', 'beamfar-for-mainwp' );
	}

	/**
	 * An open incident as a state that Beamfar_MainWP_View can write.
	 *
	 * @param array{since:int} $incident An item of split()['incidents'].
	 * @return array{code:string,since:int}
	 */
	private static function down( array $incident ) {
		return array(
			'code'  => 'down',
			'since' => $incident['since'],
		);
	}

	/**
	 * A likely cause in words.
	 *
	 * @param array{known:bool,label:string,confidence:string,summary:string}|null $cause From Beamfar_MainWP_Status::causes(); null when it was not read.
	 * @return string Escaped HTML.
	 */
	private static function cause( $cause ) {
		if ( null === $cause ) {
			return esc_html__( 'Open the site in Beamfar to see the likely cause.', 'beamfar-for-mainwp' );
		}
		if ( ! $cause['known'] ) {
			return esc_html__( 'Beamfar does not name a cause: what it saw does not point to one.', 'beamfar-for-mainwp' );
		}
		$confidence = array(
			'high'   => __( 'high confidence', 'beamfar-for-mainwp' ),
			'medium' => __( 'medium confidence', 'beamfar-for-mainwp' ),
			'low'    => __( 'low confidence', 'beamfar-for-mainwp' ),
		);
		return '<strong>' . esc_html( $cause['label'] ) . '</strong>'
			. ( isset( $confidence[ $cause['confidence'] ] ) ? ' (' . esc_html( $confidence[ $cause['confidence'] ] ) . ')' : '' )
			. ( '' !== $cause['summary'] ? '<br>' . esc_html( $cause['summary'] ) : '' );
	}

	/**
	 * Why the states are not known.
	 *
	 * @param string $code From Beamfar_MainWP_Status::read().
	 * @return string
	 */
	private static function why( $code ) {
		$messages = Beamfar_MainWP_Api::messages();
		return __( 'The states of your sites are not known right now.', 'beamfar-for-mainwp' ) . ' '
			. ( $messages[ $code ] ?? __( 'The key of this add-on cannot be used; its page says why.', 'beamfar-for-mainwp' ) );
	}

	// -- the sites to add -----------------------------------------------------------------------------------------------------------

	/**
	 * The sites Beamfar does not have yet, all ticked, and the button that opens its import screen with them.
	 *
	 * @param array<string,mixed> $split From Beamfar_MainWP_Sites::split().
	 * @return void
	 */
	private static function choice( array $split ) {
		if ( ! $split['total'] ) {
			echo '<p>' . esc_html__( 'There are no sites in this MainWP yet. Add them in MainWP under Sites, then come back to this page.', 'beamfar-for-mainwp' ) . '</p>';
			return;
		}
		$now   = Beamfar_MainWP_Status::read();
		$known = $now['ok'] && $now['complete'];
		$sites = array_slice( $split['missing'], 0, Beamfar_MainWP_Util::MAX_HOSTS );
		$rest  = count( $split['missing'] ) - count( $sites );
		if ( $sites ) {
			echo '<h3 class="ui header">' . ( $known ? esc_html__( 'Not watched yet', 'beamfar-for-mainwp' ) : esc_html__( 'Your MainWP sites', 'beamfar-for-mainwp' ) ) . '</h3>';
			if ( ! $known ) {
				echo '<p>' . esc_html__( 'All your sites are listed, because this add-on does not know which ones Beamfar already has. Beamfar leaves those out when you add the list.', 'beamfar-for-mainwp' ) . '</p>';
			}
			self::table( $sites );
			self::button( array_column( $sites, 'host' ) );
			if ( $rest ) {
				/* translators: 1: number of sites in the list, 2: number of further sites */
				echo '<p>' . esc_html( sprintf( _n( 'The list holds %1$s sites, the most Beamfar takes in one go. %2$s more follows when these are in Beamfar.', 'The list holds %1$s sites, the most Beamfar takes in one go. %2$s more follow when these are in Beamfar.', $rest, 'beamfar-for-mainwp' ), number_format_i18n( count( $sites ) ), number_format_i18n( $rest ) ) ) . '</p>';
			}
		}
		if ( $split['nameless'] ) {
			/* translators: %s: number of sites */
			echo '<p>' . esc_html( sprintf( _n( '%s site is left out: its address has no public name that this add-on can read, such as example.com.', '%s sites are left out: their addresses have no public name that this add-on can read, such as example.com.', $split['nameless'], 'beamfar-for-mainwp' ), number_format_i18n( $split['nameless'] ) ) ) . '</p>';
		}
	}

	/**
	 * The table of sites with a tick each. The ticks are off limits until assets/sites.js makes them work: without it the button
	 * carries the whole list, and a tick that changed nothing would be a lie.
	 *
	 * @param array<int,array{name:string,host:string}> $sites Sites to offer.
	 * @return void
	 */
	private static function table( array $sites ) {
		?>
		<table class="ui compact unstackable table beamfar-mainwp-sites" id="beamfar-mainwp-sites">
			<thead><tr>
				<th class="collapsing"><input type="checkbox" id="beamfar-mainwp-all" checked disabled aria-label="<?php esc_attr_e( 'All sites', 'beamfar-for-mainwp' ); ?>"></th>
				<th><?php esc_html_e( 'Site', 'beamfar-for-mainwp' ); ?></th>
				<th><?php esc_html_e( 'Name on the internet', 'beamfar-for-mainwp' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $sites as $number => $site ) : ?>
				<tr>
					<td class="collapsing"><input type="checkbox" checked disabled id="beamfar-mainwp-site-<?php echo esc_attr( (string) $number ); ?>" value="<?php echo esc_attr( $site['host'] ); ?>"></td>
					<td><label for="beamfar-mainwp-site-<?php echo esc_attr( (string) $number ); ?>"><?php echo esc_html( $site['name'] ); ?></label></td>
					<td><?php echo esc_html( $site['host'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * The button. It is a plain link with the names after the `#`, which a browser sends to no server.
	 *
	 * @param string[] $hosts Host names.
	 * @return void
	 */
	private static function button( array $hosts ) {
		?>
		<p>
			<a class="ui green button" id="beamfar-mainwp-open" href="<?php echo esc_url( Beamfar_MainWP_Util::import_link( $hosts ) ); ?>" target="_blank" rel="noopener noreferrer" aria-describedby="beamfar-mainwp-note"><?php esc_html_e( 'Watch these sites in Beamfar', 'beamfar-for-mainwp' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'beamfar-for-mainwp' ); ?></span></a>
			<?php /* translators: 1: number of ticked sites, 2: number of all sites in the list */ ?>
			<span id="beamfar-mainwp-count" role="status" data-text="<?php esc_attr_e( 'Ticked: %1$s of %2$s', 'beamfar-for-mainwp' ); ?>"></span>
		</p>
		<p id="beamfar-mainwp-note"><?php esc_html_e( 'The names of these sites leave this WordPress only when you press the button. It opens Beamfar in a new tab with the ticked names, and nothing is added before you confirm the list there.', 'beamfar-for-mainwp' ); ?></p>
		<p><?php esc_html_e( 'New to Beamfar? Create your account in that tab. If the list is gone afterwards, come back here and press the button again.', 'beamfar-for-mainwp' ); ?></p>
		<?php
	}

	// -- the key --------------------------------------------------------------------------------------------------------------------

	/**
	 * The connection: what is connected, or how to connect.
	 *
	 * @param array<string,string> $connection From Beamfar_MainWP_Connection::get().
	 * @return void
	 */
	private static function connection( array $connection ) {
		$outside = in_array( $connection['source'], array( 'environment', 'constant' ), true );
		echo '<h3 class="ui header">' . ( 'none' === $connection['state'] ? esc_html__( 'See the states of your sites here', 'beamfar-for-mainwp' ) : esc_html__( 'Connection to Beamfar', 'beamfar-for-mainwp' ) ) . '</h3>';
		if ( 'ready' === $connection['state'] ) {
			/* translators: 1: name of the Beamfar organisation, 2: name of the API key */
			echo '<p>' . esc_html( sprintf( __( 'Connected to "%1$s" with the key "%2$s", which can only read.', 'beamfar-for-mainwp' ), $connection['org_name'], $connection['key_name'] ) ) . '</p>';
		}
		if ( 'unreadable' === $connection['state'] ) {
			self::message( 'yellow', __( 'The saved key cannot be opened any more, because the secret keys in wp-config.php changed. Paste it again, or create a new one in Beamfar.', 'beamfar-for-mainwp' ) );
		}
		if ( $outside ) {
			self::outside_key( $connection['state'] );
			return;
		}
		if ( 'none' === $connection['state'] ) {
			echo '<p>' . esc_html__( 'With a key, this page shows open incidents and their likely cause, MainWP\'s list of sites gets a column "Beamfar", and its first page gets a small box.', 'beamfar-for-mainwp' ) . '</p>';
		}
		self::key_form( 'ready' === $connection['state'] );
		if ( 'none' !== $connection['state'] ) {
			if ( ! Beamfar_MainWP_Secrets::protected_by_config() ) {
				echo '<p>' . esc_html__( 'wp-config.php of this WordPress sets no secret keys of its own (SECURE_AUTH_KEY and SECURE_AUTH_SALT), so a copy of the database would give the saved key away. Set them there, then save the key again.', 'beamfar-for-mainwp' ) . '</p>';
			}
			self::form( 'remove', __( 'Remove the key', 'beamfar-for-mainwp' ), 'ui basic button', __( 'Remove the key? The states of your sites are not shown here any more.', 'beamfar-for-mainwp' ) );
		}
	}

	/**
	 * The field for a key. What is saved is never printed: the field is always empty.
	 *
	 * @param bool $replace Whether a key that works is already there.
	 * @return void
	 */
	private static function key_form( $replace ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ui form beamfar-mainwp-key">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
			<?php wp_nonce_field( self::ACTION ); ?>
			<p id="beamfar-mainwp-key-help">
				<?php
				printf(
					/* translators: %s: link with the text "the API keys of Beamfar" */
					esc_html__( 'Open %s, create a key with the read scope and paste it here.', 'beamfar-for-mainwp' ),
					Beamfar_MainWP_View::app_link( Beamfar_MainWP_Api::HOST . '/app#/integrations?panel=api', esc_html__( 'the API keys of Beamfar', 'beamfar-for-mainwp' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
				);
				?>
				<?php esc_html_e( 'It is stored sealed in the database of this WordPress and never shown again. It can read every site of your Beamfar organisation, and every administrator of this WordPress could get to it.', 'beamfar-for-mainwp' ); ?>
			</p>
			<div class="field">
				<label for="beamfar-mainwp-key"><?php echo $replace ? esc_html__( 'New API key', 'beamfar-for-mainwp' ) : esc_html__( 'API key', 'beamfar-for-mainwp' ); ?></label>
				<input type="password" id="beamfar-mainwp-key" name="beamfar_key" value="" required autocomplete="new-password" spellcheck="false" placeholder="bfk_…" aria-describedby="beamfar-mainwp-key-help">
			</div>
			<button type="submit" name="beamfar_do" value="save" class="ui button"><?php echo $replace ? esc_html__( 'Test and replace the key', 'beamfar-for-mainwp' ) : esc_html__( 'Test and save the key', 'beamfar-for-mainwp' ); ?></button>
		</form>
		<?php
	}

	/**
	 * What to say about a key that is set in the environment or in wp-config.php.
	 *
	 * @param string $state From Beamfar_MainWP_Connection::get().
	 * @return void
	 */
	private static function outside_key( $state ) {
		$texts = array(
			/* translators: %s: BEAMFAR_MAINWP_API_KEY */
			'ready'     => __( 'The key comes from %s in the environment or in wp-config.php. To change or remove it, change it there.', 'beamfar-for-mainwp' ),
			/* translators: %s: BEAMFAR_MAINWP_API_KEY */
			'unchecked' => __( 'A key is set in %s, in the environment or in wp-config.php. It is used after one test, which looks that it can only read.', 'beamfar-for-mainwp' ),
			/* translators: %s: BEAMFAR_MAINWP_API_KEY */
			'malformed' => __( 'The text in %s, in the environment or in wp-config.php, is not a Beamfar API key. Correct it there.', 'beamfar-for-mainwp' ),
		);
		echo '<p>' . esc_html( sprintf( $texts[ $state ], Beamfar_MainWP_Secrets::API_KEY ) ) . '</p>';
		if ( 'malformed' !== $state ) {
			self::form( 'check', __( 'Test the key', 'beamfar-for-mainwp' ), 'ui button' );
		}
	}

	/**
	 * A form that is only a button.
	 *
	 * @param string $what     What handle() does.
	 * @param string $label    Text of the button.
	 * @param string $classes  Class names.
	 * @param string $question Asked before it is sent (needs assets/sites.js; empty: no question).
	 * @return void
	 */
	private static function form( $what, $label, $classes, $question = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		wp_nonce_field( self::ACTION );
		echo '<button type="submit" name="beamfar_do" value="' . esc_attr( $what ) . '" class="' . esc_attr( $classes ) . '"';
		if ( '' !== $question ) {
			echo ' data-beamfar-confirm="' . esc_attr( $question ) . '"';
		}
		echo '>' . esc_html( $label ) . '</button></form>';
	}

	/**
	 * What goes to Beamfar, and when.
	 *
	 * @return void
	 */
	private static function what_it_sends() {
		$items = array(
			__( 'With a key: when you open a page of MainWP that shows the states, this WordPress asks app.beamfar.com for the states of the sites in your Beamfar organisation, at most once a minute, and for the open incidents and their likely causes when there are any. It sends the key and the version of this add-on, and no name of a site. These requests count towards the API requests of your Beamfar plan.', 'beamfar-for-mainwp' ),
			__( 'When you press "Watch these sites in Beamfar": your browser opens the app with the ticked names in the part of the address that a browser does not send to a server. Beamfar stores them after you confirm the list there. The link also says that it comes from this add-on.', 'beamfar-for-mainwp' ),
			__( 'Nothing else: no data of your clients, no list of plugins, and nothing from the child sites.', 'beamfar-for-mainwp' ),
		);
		echo '<h3 class="ui header">' . esc_html__( 'What this add-on sends to Beamfar', 'beamfar-for-mainwp' ) . '</h3>';
		foreach ( $items as $item ) {
			echo '<p>' . esc_html( $item ) . '</p>';
		}
	}

	// -- the box on MainWP's first page ---------------------------------------------------------------------------------------------

	/**
	 * Print the box on MainWP's Operations page: how many sites are watched and what is down.
	 *
	 * @return void
	 */
	public static function widget() {
		$now   = Beamfar_MainWP_Status::read();
		$sites = Beamfar_MainWP_Sites::all();
		echo '<div class="mainwp-widget-header"><h2 class="ui header handle-drag">' . esc_html__( 'Beamfar', 'beamfar-for-mainwp' ) . '<div class="sub header">' . esc_html__( 'Your sites, checked from outside', 'beamfar-for-mainwp' ) . '</div></h2></div><div class="mainwp-scrolly-overflow">';
		if ( null === $sites ) {
			echo '<p>' . esc_html( self::no_list() ) . '</p>';
		} elseif ( ! $sites ) {
			echo '<p>' . esc_html__( 'There are no sites in this MainWP yet.', 'beamfar-for-mainwp' ) . '</p>';
		} elseif ( ! $now['ok'] ) {
			echo '<p>' . esc_html( self::why( $now['code'] ) ) . '</p>';
		} else {
			$split = Beamfar_MainWP_Sites::split( $sites );
			echo '<p>' . esc_html( self::counted( $split ) ) . '</p>';
			if ( $split['incidents'] ) {
				echo '<div class="ui relaxed divided list">';
				foreach ( array_slice( $split['incidents'], 0, 5 ) as $incident ) {
					$state = self::down( $incident );
					echo '<div class="item">' . Beamfar_MainWP_View::mark( $state ) . '<div class="content"><strong>' . esc_html( $incident['name'] ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
						. '</strong><div class="description">' . Beamfar_MainWP_View::label( $state ) . '</div></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
				}
				echo '</div>';
			} elseif ( $split['watched'] || $split['resting'] ) {
				echo '<p>' . esc_html( self::nothing_open( $now ) ) . '</p>';
			}
		}
		echo '</div><div class="ui stackable grid mainwp-widget-footer"><div class="column"><a class="ui mini basic button" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open the Beamfar page', 'beamfar-for-mainwp' ) . '</a></div></div>';
	}

	// -- forms and notices ----------------------------------------------------------------------------------------------------------

	/**
	 * Do what a button asks for (admin-post.php calls it).
	 *
	 * @return void
	 */
	public static function handle() {
		if ( ! self::allowed() ) {
			wp_die( esc_html__( 'You may not change the connection of this MainWP to Beamfar.', 'beamfar-for-mainwp' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );
		$what = isset( $_POST['beamfar_do'] ) ? sanitize_key( wp_unslash( $_POST['beamfar_do'] ) ) : '';
		$code = '';
		if ( 'save' === $what ) {
			$code = Beamfar_MainWP_Connection::accept( isset( $_POST['beamfar_key'] ) ? sanitize_text_field( wp_unslash( $_POST['beamfar_key'] ) ) : '' );
		} elseif ( 'check' === $what ) {
			$code = Beamfar_MainWP_Connection::check();
		} elseif ( 'remove' === $what ) {
			Beamfar_MainWP_Connection::remove();
			$code = 'removed';
		} elseif ( 'refresh' === $what ) {
			Beamfar_MainWP_Status::clear();
		}
		if ( '' !== $code ) {
			update_user_meta( get_current_user_id(), self::NOTICE, $code );
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * What to say after a button was pressed.
	 *
	 * @param string $code From Beamfar_MainWP_Connection::accept(), or `removed`.
	 * @return array{good:bool,text:string} The text is empty for a code that is none.
	 */
	public static function notice( $code ) {
		$texts = array(
			'connected' => __( 'Connected. The states of your sites are shown from now on.', 'beamfar-for-mainwp' ),
			'removed'   => __( 'The key was removed from this WordPress. If nothing else uses it, revoke it in Beamfar too.', 'beamfar-for-mainwp' ),
			'malformed' => __( 'That is not a Beamfar API key. It starts with bfk_ and is shown once, when it is created.', 'beamfar-for-mainwp' ),
			'outside'   => __( 'The key of this add-on is set in the environment or in wp-config.php. Change it there.', 'beamfar-for-mainwp' ),
			'scope'     => __( 'This key can do more than read your sites, or belongs to one site only, so it was not saved. Create a key with the read scope in Beamfar, and revoke this one if nothing else uses it.', 'beamfar-for-mainwp' ),
		) + Beamfar_MainWP_Api::messages();
		return array(
			'good' => in_array( $code, array( 'connected', 'removed' ), true ),
			'text' => ( is_string( $code ) && isset( $texts[ $code ] ) ) ? $texts[ $code ] : '',
		);
	}

	/**
	 * Print the notice of the last button, once.
	 *
	 * @return void
	 */
	private static function print_notice() {
		$notice = self::notice( get_user_meta( get_current_user_id(), self::NOTICE, true ) );
		delete_user_meta( get_current_user_id(), self::NOTICE );
		if ( '' !== $notice['text'] ) {
			self::message( $notice['good'] ? 'green' : 'red', $notice['text'] );
		}
	}

	/**
	 * A message in MainWP's look.
	 *
	 * @param string $colour `green`, `yellow` or `red`.
	 * @param string $text   Plain text.
	 * @return void
	 */
	private static function message( $colour, $text ) {
		echo '<div class="ui ' . esc_attr( $colour ) . ' message" role="' . ( 'red' === $colour ? 'alert' : 'status' ) . '">' . esc_html( $text ) . '</div>';
	}
}
