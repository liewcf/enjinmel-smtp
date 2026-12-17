<?php
/**
 * Integration tests that exercise the wp_mail workflow.
 *
 * @package EnjinMel_SMTP_Tests
 */

if ( ! defined( 'ENJINMEL_SMTP_KEY' ) ) {
	define( 'ENJINMEL_SMTP_KEY', 'integration-test-key' );
}

if ( ! defined( 'ENJINMEL_SMTP_IV' ) ) {
	define( 'ENJINMEL_SMTP_IV', 'integration-test-iv' );
}

if ( ! function_exists( 'enjinmel_smtp_pre_wp_mail' ) ) {
	require_once __DIR__ . '/../../enjinmel-smtp.php';
}

/**
 * Exercises the full email-sending path through wp_mail().
 */
class Email_Sending_Test extends WP_UnitTestCase {

	/**
	 * Configure plugin options before each integration scenario.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		$encrypted_key = EnjinMel_SMTP_Encryption::encrypt( 'integration-api-key' );
		if ( is_wp_error( $encrypted_key ) ) {
			$this->fail( 'Failed to encrypt API key for integration test: ' . $encrypted_key->get_error_message() );
		}

		update_option(
			'enjinmel_smtp_settings',
			array(
				'api_key'        => $encrypted_key,
				'from_email'     => 'no-reply@example.com',
				'from_name'      => 'EnjinMel Integration',
				'campaign_name'  => 'WordPress Integration',
				'force_from'     => 0,
				'enable_logging' => 1,
			)
		);
	}

	/**
	 * Reset plugin settings and hooks after each integration scenario.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		delete_option( 'enjinmel_smtp_settings' );
		remove_all_filters( 'pre_http_request' );
		remove_all_actions( 'wp_mail_succeeded' );
		parent::tearDown();
	}

	/**
	 * Ensure the REST payload mirrors wp_mail inputs and fires success hook.
	 *
	 * @return void
	 */
	public function test_rest_payload_includes_headers_and_triggers_success_action() {
		$requests = array();
		add_filter(
			'pre_http_request',
			function ( $pre, $args, $url ) use ( &$requests ) {
				$requests[] = array(
					'args' => $args,
					'url'  => $url,
				);
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => wp_json_encode( array( 'Result' => array( 'StatusCode' => '200' ) ) ),
				);
			},
			10,
			3
		);

		$action_payload = null;
		add_action(
			'wp_mail_succeeded',
			function ( $data ) use ( &$action_payload ) {
				$action_payload = $data;
			},
			10,
			1
		);

		$headers = array(
			'From: Custom Sender <sender@example.com>',
			'Cc: Auth <auth@exämple.org>, copy@example.com',
			'Bcc: bad@exam_ple.org, hidden@example.com',
			'Reply-To: helpdesk@example.com',
			'Content-Type: text/html; charset=UTF-8',
		);

		$result = wp_mail(
			array( 'primary@example.com', '"Doe, Jane <Sales>" <secondary+tag@example.com>', 'primary@example.com', 'ross@exam_ple.org' ),
			'Integration Subject',
			'<p>HTML body</p>',
			$headers
		);

		$this->assertTrue( $result );
		$this->assertNotNull( $action_payload );
		$this->assertSame( 'primary@example.com', is_array( $action_payload['to'] ) ? $action_payload['to'][0] : $action_payload['to'] );
		$this->assertSame( 'enjinmel_rest', $action_payload['transport'] );
		$this->assertSame( 'enginemail_rest', $action_payload['legacy_transport'] );

		$this->assertCount( 1, $requests );
		$payload = json_decode( $requests[0]['args']['body'], true );

		$this->assertSame( 'primary@example.com,secondary+tag@example.com', $payload['ToEmail'] );
		$this->assertSame( 'Integration Subject', $payload['Subject'] );
		$this->assertSame( 'sender@example.com', $payload['SenderEmail'] );
		$this->assertSame( 'Custom Sender', $payload['SenderName'] );
		$this->assertSame( '<p>HTML body</p>', $payload['SubmittedContent'] );
		$this->assertArrayNotHasKey( 'SubmittedContentType', $payload );
		$this->assertArrayNotHasKey( 'IsHtmlContent', $payload );
		$this->assertSame( array( 'copy@example.com' ), $payload['CCEmails'] );
		$this->assertSame( array( 'hidden@example.com' ), $payload['BCCEmails'] );
		$this->assertSame( 'WordPress Integration', $payload['CampaignName'] );
		$this->assertArrayNotHasKey( 'ReplyToEmail', $payload );
	}
}
