<?php
/**
 * Short code of X bot tests
 *
 * @package Gianism
 */

use Gianism\Plugins\Bot;

/**
 * Ensure gianism_limit never outputs what post authors wrote as HTML.
 */
class Gianism_Bot_Test extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		// Bot is disabled by default, so register manually.
		Bot::get_instance()->register_short_code();
	}

	public function tear_down() {
		remove_shortcode( 'gianism_limit' );
		parent::tear_down();
	}

	private function render( $limit, $placeholder ) {
		return do_shortcode( sprintf( '[gianism_limit limit="%s" placeholder="%s"]', $limit, $placeholder ) );
	}

	/**
	 * Limits for each unit. Half a unit is added so as not to depend on execution time.
	 */
	public function limits() {
		return [
			'months'  => [ '+1815 days', '60 months' ],
			'days'    => [ '+132 hours', '5 days' ],
			'hours'   => [ '+150 minutes', '2 hours' ],
			'minutes' => [ '+330 seconds', '5 minutes' ],
			'expired' => [ '-11730 seconds', '-196 minutes' ], // -196 is "<" in %c.
		];
	}

	/**
	 * Only %s is replaced.
	 *
	 * @dataProvider limits
	 */
	public function test_placeholder( $limit, $rest ) {
		$this->assertSame( $rest . ' left', do_shortcode( "[gianism_limit limit='{$limit}']" ) );
		$this->assertSame( "In {$rest}!", $this->render( $limit, 'In %s!' ) );
		$this->assertSame( "In {$rest}!", $this->render( $limit, 'In %1$s!' ) );
		$this->assertSame( "100% {$rest} {$rest}", $this->render( $limit, '100%% %s %s' ) );
	}

	/**
	 * Placeholder is not a format string.
	 *
	 * @dataProvider limits
	 */
	public function test_placeholder_is_not_format( $limit ) {
		$this->assertSame( '%cimg src=x onerror=alert(1) ', $this->render( $limit, '%cimg src=x onerror=alert(1) ' ) );
		$this->assertSame( '%1$cimg %2$s %d', $this->render( $limit, '%1$cimg %2$s %d' ) );
	}

	/**
	 * Output is escaped.
	 */
	public function test_output_is_escaped() {
		$output = Bot::get_instance()->limit_short_code( [
			'limit'       => '+1815 days',
			'placeholder' => '<img src=x onerror="alert(1)"> %s',
		] );
		$this->assertSame( '&lt;img src=x onerror=&quot;alert(1)&quot;&gt; 60 months', $output );
	}

	/**
	 * Tweet is plain text, but posts displayed after that are still escaped.
	 */
	public function test_tweet_is_plain_text() {
		$method = new ReflectionMethod( Bot::class, 'expand_short_codes' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		$short_code = "[gianism_limit limit='+1815 days' placeholder=\"Don't miss A & B: %s\"]";
		$this->assertSame( "&amp; Don't miss A & B: 60 months", $method->invoke( Bot::get_instance(), '&amp; ' . $short_code ) );
		$this->assertSame( 'Don&#039;t miss A &amp; B: 60 months', do_shortcode( $short_code ) );
	}
}
