<?php
/**
 * Session cookie and privileged OAuth callback tests
 *
 * @package Gianism
 */

use Gianism\Helper\Session;
use Gianism\Plugins\Analytics;
use Gianism\Service\Facebook;

/**
 * Ensure privileged callbacks cannot be reached without permission.
 */
class Gianism_Session_Test extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		$this->reset_session();
		update_option( 'wpg_analytics_token', 'original' );
	}

	public function tear_down() {
		$this->reset_session();
		$_GET     = [];
		$_REQUEST = [];
		parent::tear_down();
	}

	/**
	 * Clear cookie and cached data in singleton.
	 */
	private function reset_session() {
		unset( $_COOKIE['gianism_session'] );
		$this->call( Session::get_instance(), 'data', null );
	}

	/**
	 * Call protected method, or set protected property if value is null.
	 */
	private function call( $object, $name, $args ) {
		if ( is_null( $args ) ) {
			$prop = new ReflectionProperty( $object, $name );
			if ( PHP_VERSION_ID < 80100 ) {
				$prop->setAccessible( true );
			}
			$prop->setValue( $object, null );
			return null;
		}
		$method = new ReflectionMethod( $object, $name );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		return $method->invokeArgs( $object, $args );
	}

	/**
	 * Set cookie as WordPress does, and return the parsed session.
	 */
	private function read_cookie( $cookie ) {
		$this->reset_session();
		$_COOKIE['gianism_session'] = wp_slash( $cookie );
		return $this->call( Session::get_instance(), 'get_data', [] );
	}

	private function login_as( $role ) {
		wp_set_current_user( self::factory()->user->create( [ 'role' => $role ] ) );
	}

	/**
	 * Only signed cookie is accepted.
	 */
	public function test_cookie_signature() {
		$json   = wp_json_encode( [ 'action' => 'login', 'redirect_to' => 'https://example.com/?a="b"|c\\d' ] );
		$signed = $this->call( Session::get_instance(), 'sign', [ $json ] ) . '|' . $json;
		$this->assertSame( json_decode( $json, true ), $this->read_cookie( $signed ) );
		// Unsigned, tampered, and malformed.
		$this->assertSame( [], $this->read_cookie( $json ) );
		$this->assertSame( [], $this->read_cookie( str_replace( 'login', 'admin', $signed ) ) );
		$this->assertSame( [], $this->read_cookie( '|' . $json ) );
		$this->assertSame( [], $this->read_cookie( [ 'action' => 'login' ] ) );
	}

	/**
	 * Run Analytics handler and return 'die' or redirected URL.
	 */
	private function run_analytics( $action, $args = [] ) {
		$redirect = function ( $url ) {
			throw new RuntimeException( $url );
		};
		add_filter( 'wp_redirect', $redirect );
		try {
			// Suppress "headers already sent" of cookies.
			@Analytics::get_instance()->handle_default( 'google', $action, $args ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		} catch ( WPDieException $e ) {
			return 'die';
		} catch ( RuntimeException $e ) {
			return $e->getMessage();
		} finally {
			remove_filter( 'wp_redirect', $redirect );
		}
		return '';
	}

	/**
	 * Token can be neither overwritten nor deleted without permission.
	 */
	public function test_analytics_requires_permission() {
		foreach ( [ '', 'subscriber', 'editor' ] as $role ) {
			$role ? $this->login_as( $role ) : wp_set_current_user( 0 );
			$_GET = [
				'delete'      => '1',
				'redirect_to' => home_url(),
				'state'       => $this->call( Analytics::get_instance(), 'create_state', [] ),
			];
			$_REQUEST = [ '_wpnonce' => wp_create_nonce( 'wp_gianism_google_analytics' ) ];
			$this->assertSame( 'die', $this->run_analytics( 'analytics' ) );
			$this->assertSame( 'die', $this->run_analytics( 'analytics-token', [ 'code' => 'x', 'redirect_to' => home_url() ] ) );
			$this->assertSame( 'original', get_option( 'wpg_analytics_token' ) );
		}
	}

	/**
	 * Even administrator needs nonce and one-time state.
	 */
	public function test_analytics_administrator() {
		$this->login_as( 'administrator' );
		$_GET = [ 'delete' => '1', 'redirect_to' => home_url( '/done' ) ];
		$this->assertSame( 'die', $this->run_analytics( 'analytics' ) );
		$this->assertSame( 'die', $this->run_analytics( 'analytics-token', [ 'code' => 'x', 'redirect_to' => home_url() ] ) );
		$this->assertSame( 'original', get_option( 'wpg_analytics_token' ) );
		// State works only once.
		$state = $this->call( Analytics::get_instance(), 'create_state', [] );
		$this->assertTrue( $this->call( Analytics::get_instance(), 'verify_state', [ $state ] ) );
		$this->assertFalse( $this->call( Analytics::get_instance(), 'verify_state', [ $state ] ) );
		// Parallel requests do not break each other, and state belongs to the user.
		$first  = $this->call( Analytics::get_instance(), 'create_state', [] );
		$second = $this->call( Analytics::get_instance(), 'create_state', [] );
		$admin  = get_current_user_id();
		$this->login_as( 'administrator' );
		$this->assertFalse( $this->call( Analytics::get_instance(), 'verify_state', [ $first ] ) );
		wp_set_current_user( $admin );
		$this->assertFalse( $this->call( Analytics::get_instance(), 'verify_state', [ 'wrong' ] ) );
		$this->assertTrue( $this->call( Analytics::get_instance(), 'verify_state', [ $first ] ) );
		$this->assertTrue( $this->call( Analytics::get_instance(), 'verify_state', [ $second ] ) );
		// With nonce, deletion works.
		$_REQUEST = [ '_wpnonce' => wp_create_nonce( 'wp_gianism_google_analytics' ) ];
		$this->assertSame( home_url( '/done' ), $this->run_analytics( 'analytics' ) );
		$this->assertFalse( get_option( 'wpg_analytics_token' ) );
	}

	/**
	 * Facebook admin token requires permission.
	 */
	public function test_facebook_admin_requires_permission() {
		$this->login_as( 'editor' );
		$this->expectException( WPDieException::class );
		$this->call( Facebook::get_instance(), 'handle_default', [ 'admin' ] );
	}
}
