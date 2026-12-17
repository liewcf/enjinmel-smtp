<?php
/**
 * AJAX Handler unit tests for the EnjinMel SMTP plugin.
 *
 * @package EnjinMel_SMTP_Tests
 */

if ( ! defined( 'ENJINMEL_SMTP_KEY' ) ) {
	define( 'ENJINMEL_SMTP_KEY', 'unit-test-key' );
}

if ( ! defined( 'ENJINMEL_SMTP_IV' ) ) {
	define( 'ENJINMEL_SMTP_IV', 'unit-test-iv' );
}

/**
 * Test AJAX handler for sending test emails.
 */
class AJAX_Handler_Test extends WP_Ajax_UnitTestCase {

	/**
	 * Admin user ID created for capability checks.
	 *
	 * @var int
	 */
	public $admin_user;

	/**
	 * Set up test user with admin capabilities.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		$this->admin_user = $this->factory->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $this->admin_user );
	}

	/**
	 * Test that AJAX handler requires valid nonce.
	 *
	 * @return void
	 */
	public function test_send_test_email_requires_nonce() {
		$_POST['to'] = 'test@example.com';

		$this->expectException( 'WPAjaxDieStopException' );

		try {
			$this->_handleAjax( 'enjinmel_smtp_send_test_email' );
		} catch ( WPAjaxDieStopException $e ) {
			$this->assertEquals( '-1', $e->getMessage() );
			throw $e;
		}
	}

	/**
	 * Test that AJAX handler requires admin capability.
	 *
	 * @return void
	 */
	public function test_send_test_email_requires_admin() {
		$subscriber = $this->factory->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );

		$_POST['nonce'] = wp_create_nonce( 'enjinmel_smtp_send_test_email' );
		$_POST['to']    = 'test@example.com';

		$this->expectException( 'WPAjaxDieContinueException' );

		try {
			$this->_handleAjax( 'enjinmel_smtp_send_test_email' );
		} catch ( WPAjaxDieContinueException $e ) {
			$response = json_decode( $this->_last_response, true );
			$this->assertArrayHasKey( 'data', $response );
			$this->assertArrayHasKey( 'message', $response['data'] );
			$this->assertStringContainsString( 'Unauthorized', $response['data']['message'] );
			throw $e;
		}
	}

	/**
	 * Test that AJAX handler validates email address.
	 *
	 * @return void
	 */
	public function test_send_test_email_validates_email() {
		$_POST['nonce'] = wp_create_nonce( 'enjinmel_smtp_send_test_email' );
		$_POST['to']    = 'not-a-valid-email';

		$this->expectException( 'WPAjaxDieContinueException' );

		try {
			$this->_handleAjax( 'enjinmel_smtp_send_test_email' );
		} catch ( WPAjaxDieContinueException $e ) {
			$response = json_decode( $this->_last_response, true );
			$this->assertFalse( $response['success'] );
			$this->assertArrayHasKey( 'data', $response );
			$this->assertArrayHasKey( 'message', $response['data'] );
			$this->assertStringContainsString( 'valid email', $response['data']['message'] );
			throw $e;
		}
	}

	/**
	 * Test that AJAX handler requires email parameter.
	 *
	 * @return void
	 */
	public function test_send_test_email_requires_email_param() {
		$_POST['nonce'] = wp_create_nonce( 'enjinmel_smtp_send_test_email' );

		$this->expectException( 'WPAjaxDieContinueException' );

		try {
			$this->_handleAjax( 'enjinmel_smtp_send_test_email' );
		} catch ( WPAjaxDieContinueException $e ) {
			$response = json_decode( $this->_last_response, true );
			$this->assertFalse( $response['success'] );
			$this->assertArrayHasKey( 'data', $response );
			$this->assertArrayHasKey( 'message', $response['data'] );
			throw $e;
		}
	}

	/**
	 * Test successful email send response.
	 *
	 * @return void
	 */
	public function test_send_test_email_success_response() {
		$_POST['nonce'] = wp_create_nonce( 'enjinmel_smtp_send_test_email' );
		$_POST['to']    = 'success@example.com';

		add_filter( 'pre_wp_mail', function() {
			return true;
		}, 1 );

		$this->expectException( 'WPAjaxDieContinueException' );

		try {
			$this->_handleAjax( 'enjinmel_smtp_send_test_email' );
		} catch ( WPAjaxDieContinueException $e ) {
			$response = json_decode( $this->_last_response, true );
			$this->assertTrue( $response['success'] );
			$this->assertArrayHasKey( 'data', $response );
			$this->assertArrayHasKey( 'message', $response['data'] );
			$this->assertStringContainsString( 'successfully', $response['data']['message'] );
			throw $e;
		}
	}

	/**
	 * Test failed email send response.
	 *
	 * @return void
	 */
	public function test_send_test_email_failure_response() {
		$_POST['nonce'] = wp_create_nonce( 'enjinmel_smtp_send_test_email' );
		$_POST['to']    = 'fail@example.com';

		add_filter( 'pre_wp_mail', function() {
			return new WP_Error( 'test_error', 'Test error message' );
		}, 1 );

		$this->expectException( 'WPAjaxDieContinueException' );

		try {
			$this->_handleAjax( 'enjinmel_smtp_send_test_email' );
		} catch ( WPAjaxDieContinueException $e ) {
			$response = json_decode( $this->_last_response, true );
			$this->assertFalse( $response['success'] );
			$this->assertArrayHasKey( 'data', $response );
			$this->assertArrayHasKey( 'message', $response['data'] );
			$this->assertStringContainsString( 'Test error message', $response['data']['message'] );
			throw $e;
		}
	}

	public function test_test_email_reports_redacted_failure_and_removes_listener() {
		update_option( 'enjinmel_smtp_settings', array(
			'api_key'    => EnjinMel_SMTP_Encryption::encrypt( 'mock-secret' ),
			'from_email' => 'sender@example.org',
		) );
		add_filter( 'pre_http_request', static function () {
			return array( 'response' => array( 'code' => 200 ), 'body' => '{"StatusCode":400,"Message":"Rejected mock-secret"}' );
		} );
		$this->assert_test_email_error( 'Rejected [redacted]' );
	}

	public function test_test_email_ignores_unrelated_failure() {
		add_filter( 'pre_wp_mail', static function ( $pre, $args ) {
			$args['to'] = 'other@example.org';
			do_action( 'wp_mail_failed', new WP_Error( 'wp_mail_failed', 'Unrelated', $args ) );
			return false;
		}, 1, 2 );
		$this->assert_test_email_error( 'EnjinMel API did not confirm the send.' );
	}

	private function assert_test_email_error( $expected ) {
		global $wp_filter;
		$before         = $wp_filter['wp_mail_failed']->callbacks;
		$_POST['nonce'] = wp_create_nonce( 'enjinmel_smtp_send_test_email' );
		$_POST['to']    = 'fail@example.org';
		try {
			$this->_handleAjax( 'enjinmel_smtp_send_test_email' );
			$this->fail( 'Expected AJAX response.' );
		} catch ( WPAjaxDieContinueException $e ) {
			$response = json_decode( $this->_last_response, true );
			$this->assertFalse( $response['success'] );
			$this->assertSame( $expected, $response['data']['message'] );
			$this->assertSame( $before, $wp_filter['wp_mail_failed']->callbacks );
		}
	}

	/**
	 * Test that email sanitization strips malicious content.
	 *
	 * @return void
	 */
	public function test_send_test_email_sanitizes_input() {
		$_POST['nonce'] = wp_create_nonce( 'enjinmel_smtp_send_test_email' );
		$_POST['to']    = '<script>alert("xss")</script>valid@example.com';

		$this->expectException( 'WPAjaxDieContinueException' );

		try {
			$this->_handleAjax( 'enjinmel_smtp_send_test_email' );
		} catch ( WPAjaxDieContinueException $e ) {
			$response = json_decode( $this->_last_response, true );
			$this->assertFalse( $response['success'] );
			$this->assertStringContainsString( 'valid email', $response['data']['message'] );
			throw $e;
		}
	}

	/**
	 * Test that test email contains expected subject and content.
	 *
	 * @return void
	 */
	public function test_send_test_email_content() {
		$_POST['nonce'] = wp_create_nonce( 'enjinmel_smtp_send_test_email' );
		$_POST['to']    = 'content-test@example.com';

		$captured_args = null;
		add_filter( 'pre_wp_mail', function( $null, $args ) use ( &$captured_args ) {
			$captured_args = $args;
			return true;
		}, 10, 2 );

		$this->expectException( 'WPAjaxDieContinueException' );

		try {
			$this->_handleAjax( 'enjinmel_smtp_send_test_email' );
		} catch ( WPAjaxDieContinueException $e ) {
			$this->assertNotNull( $captured_args );
			$this->assertEquals( 'content-test@example.com', $captured_args['to'] );
			$this->assertStringContainsString( 'Test Email', $captured_args['subject'] );
			$this->assertStringContainsString( 'test email', $captured_args['message'] );
			throw $e;
		}
	}
}
