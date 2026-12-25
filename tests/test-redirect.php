<?php
/**
 * Redirect and OAuth state tests
 *
 * @package Gianism
 */

use Gianism\Helper\Session;
use Gianism\Service\Google;

/**
 * Ensure login flow can be neither redirected outside nor forged.
 */
class Gianism_Redirect_Test extends WP_UnitTestCase {

	public function tear_down() {
		unset( $_GET['redirect_to'], $_REQUEST['state'] );
		parent::tear_down();
	}

	private function call( $object, $class_name, $name, $args = [] ) {
		$method = new ReflectionMethod( $class_name, $name );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		// Suppress "headers already sent" of cookies.
		return @$method->invokeArgs( $object, $args ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	public function redirects() {
		return [
			'internal'        => [ 'http://example.org/page/?a=1&b=2', 'http://example.org/page/?a=1&b=2' ],
			'relative'        => [ '/page/', '/page/' ],
			'external'        => [ 'https://evil.example/phish', null ],
			'scheme relative' => [ '//evil.example/phish', null ],
			'backslash'       => [ '/\\evil.example', '/evil.example' ], // Becomes a path in the site.
			'user info'       => [ 'http://example.org@evil.example/', null ],
			'javascript'      => [ 'javascript:alert(1)', null ],
			'array'           => [ [ 'https://evil.example' ], null ],
			'empty'           => [ '', null ],
		];
	}

	/**
	 * External URLs are replaced with the profile page.
	 *
	 * @dataProvider redirects
	 */
	public function test_requested_redirect( $url, $expected ) {
		$_GET['redirect_to'] = wp_slash( $url );
		$this->assertSame(
			is_null( $expected ) ? admin_url( 'profile.php' ) : $expected,
			$this->call( Google::get_instance(), Google::class, 'requested_redirect' )
		);
	}

	/**
	 * Hosts can be added with the hook of WordPress.
	 */
	public function test_allowed_hosts() {
		$filter = function ( $hosts ) {
			$hosts[] = 'app.example.com';
			return $hosts;
		};
		add_filter( 'allowed_redirect_hosts', $filter );
		$this->test_requested_redirect( 'https://app.example.com/', 'https://app.example.com/' );
		remove_filter( 'allowed_redirect_hosts', $filter );
	}

	/**
	 * Active child sites are allowed.
	 *
	 * @group ms-required
	 */
	public function test_child_site() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}
		$blog_id = self::factory()->blog->create( [ 'domain' => 'child.example.net', 'path' => '/' ] );
		$this->test_requested_redirect( 'http://child.example.net/', 'http://child.example.net/' );
		update_blog_status( $blog_id, 'deleted', 1 );
		$this->test_requested_redirect( 'http://child.example.net/', null );
	}

	private function verify_state( $state ) {
		$_REQUEST['state'] = $state;
		try {
			$this->call( Google::get_instance(), Google::class, 'verify_state' );
			return true;
		} catch ( Exception $e ) {
			return false;
		}
	}

	/**
	 * Google callback requires the state issued to the same browser, only once.
	 */
	public function test_google_state() {
		$google = Google::get_instance();
		$issue  = function () use ( $google ) {
			parse_str( wp_parse_url( $this->call( $google, Google::class, 'get_api_url', [ 'login' ] ), PHP_URL_QUERY ), $query );
			return $query['state'];
		};
		$this->assertFalse( $this->verify_state( 'forged' ), 'No flow is started.' );
		$state = $issue();
		$this->assertSame( 40, strlen( $state ) );
		$this->assertTrue( $this->verify_state( $state ) );
		$this->assertFalse( $this->verify_state( $state ), 'State works only once.' );
		$issue();
		$this->assertFalse( $this->verify_state( 'forged' ) );
		$issue();
		$this->assertFalse( $this->verify_state( null ) );
	}
}
