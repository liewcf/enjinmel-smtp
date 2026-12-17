<?php
/**
 * API client unit tests for the EnjinMel SMTP plugin.
 *
 * @package EnjinMel_SMTP_Tests
 */

if ( ! defined( 'ENJINMEL_SMTP_KEY' ) ) {
	define( 'ENJINMEL_SMTP_KEY', 'unit-test-key' );
}

if ( ! defined( 'ENJINMEL_SMTP_IV' ) ) {
	define( 'ENJINMEL_SMTP_IV', 'unit-test-iv' );
}

if ( ! function_exists( 'enjinmel_smtp_pre_wp_mail' ) ) {
	require_once __DIR__ . '/../../enjinmel-smtp.php';
}

/**
 * Tests API client integration points with WordPress mail.
 */
class API_Client_Test extends WP_UnitTestCase {

	/**
	 * Prepare encrypted settings and filter state before each test.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$encrypted_key = EnjinMel_SMTP_Encryption::encrypt( 'test-api-key' );
		if ( is_wp_error( $encrypted_key ) ) {
			$this->fail( 'Encryption setup failed in test bootstrap: ' . $encrypted_key->get_error_message() );
		}

		update_option(
			'enjinmel_smtp_settings',
			array(
				'api_key'        => $encrypted_key,
				'from_email'     => 'no-reply@example.com',
				'from_name'      => 'EnjinMel QA',
				'force_from'     => 1,
				'enable_logging' => 0,
			)
		);
	}

	/**
	 * Reset plugin settings and hooks after each test.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		delete_option( 'enjinmel_smtp_settings' );
		remove_all_filters( 'pre_http_request' );
		if ( function_exists( 'remove_all_actions' ) ) {
			remove_all_actions( 'enjinmel_smtp_before_send' );
			remove_all_actions( 'enjinmel_smtp_after_send' );
		} else {
			remove_all_filters( 'enjinmel_smtp_before_send' );
			remove_all_filters( 'enjinmel_smtp_after_send' );
		}
		parent::tearDown();
	}

	/**
	 * Ensure wp_mail routes through REST and fires plugin hooks on success.
	 *
	 * @return void
	 */
	public function test_wp_mail_success_via_rest() {
		$requests    = array();
		$before_hook = array();
		$after_hook  = array();

		add_filter(
			'pre_http_request',
			function ( $preempt, $r, $url ) use ( &$requests ) {
				$requests[] = array(
					'args' => $r,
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

		add_action(
			'enjinmel_smtp_before_send',
			function ( $normalized, $payload ) use ( &$before_hook ) {
				$before_hook = array(
					'normalized' => $normalized,
					'payload'    => $payload,
				);
			},
			10,
			2
		);

		add_action(
			'enjinmel_smtp_after_send',
			function ( $normalized, $payload, $response ) use ( &$after_hook ) {
				$after_hook = array(
					'normalized' => $normalized,
					'payload'    => $payload,
					'response'   => $response,
				);
			},
			10,
			3
		);

		$successes = did_action( 'wp_mail_succeeded' );
		$failures  = did_action( 'wp_mail_failed' );
		$result    = wp_mail( 'recipient@example.com', 'REST Subject', 'Hello from REST transport.' );

		$this->assertTrue( $result, 'wp_mail() should return true on success.' );
		$this->assertCount( 1, $requests );
		$this->assertSame( $successes + 1, did_action( 'wp_mail_succeeded' ) );
		$this->assertSame( $failures, did_action( 'wp_mail_failed' ) );
		$this->assertSame( 0, $requests[0]['args']['redirection'], 'Keep the API key and mail payload on the configured endpoint.' );

		$payload = json_decode( $requests[0]['args']['body'], true );
		$this->assertSame( 'recipient@example.com', $payload['ToEmail'] );
		$this->assertSame( 'REST Subject', $payload['Subject'] );
		$this->assertSame( 'no-reply@example.com', $payload['SenderEmail'] );
		$this->assertSame( 'EnjinMel QA', $payload['SenderName'] );
		$this->assertSame( 'Hello from REST transport.', $payload['SubmittedContent'] );
		$this->assertArrayNotHasKey( 'SubmittedContentType', $payload );
		$this->assertArrayNotHasKey( 'IsHtmlContent', $payload );

		$this->assertNotEmpty( $before_hook, 'enjinmel_smtp_before_send should receive data.' );
		$this->assertNotEmpty( $after_hook, 'enjinmel_smtp_after_send should receive data.' );
		$this->assertSame( $payload['Subject'], $before_hook['payload']['Subject'], 'Before hook payload should match submission payload.' );
		$this->assertSame( $payload['Subject'], $after_hook['payload']['Subject'], 'After hook payload should match submission payload.' );
		$this->assertSame( 'recipient@example.com', $before_hook['normalized']['to'][0], 'Normalized recipient should be passed to before hook.' );
		$this->assertSame( 'recipient@example.com', $after_hook['normalized']['to'][0], 'Normalized recipient should be passed to after hook.' );
		$this->assertIsArray( $after_hook['response'], 'After hook should receive the final API response array.' );
	}

	/**
	 * Whitespace inside a mailbox must not turn a fragment into a recipient.
	 */
	public function test_whitespace_in_string_mailboxes() {
		$payload = null;
		add_filter(
			'pre_http_request',
			static function ( $pre, $args ) use ( &$payload ) {
				$payload = json_decode( $args['body'], true );
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => '{"Result":{"StatusCode":"200"}}',
				);
			},
			10,
			2
		);

		$this->assertFalse( wp_mail( 'alice smith@example.org', 'Subject', 'Body' ) );
		$this->assertNull( $payload );

		$headers = array( 'Cc: bob jones@example.org', 'Bcc: admin@example.org .uk' );
		$this->assertTrue( wp_mail( 'one@example.org, two@example.org', 'Subject', 'Body', $headers ) );
		$this->assertSame( 'one@example.org,two@example.org', $payload['ToEmail'] );
		$this->assertArrayNotHasKey( 'CCEmails', $payload );
		$this->assertArrayNotHasKey( 'BCCEmails', $payload );
	}

	/**
	 * A display name is not a second recipient, even when it looks like an address.
	 */
	public function test_named_recipients_and_attachment_filenames_follow_core() {
		$payload = null;
		add_filter(
			'pre_http_request',
			function ( $pre, $args ) use ( &$payload ) {
				$payload = json_decode( $args['body'], true );
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => '{"Result":{"StatusCode":"200"}}',
				);
			},
			10,
			2
		);

		$file = wp_tempnam();
		try {
			file_put_contents( $file, 'sample' );
			$result = wp_mail(
				'display@example.org <recipient@example.org>, other@example.org',
				'Subject',
				'Message',
				array( 'Cc: Support "East, display@example.org, Team" <copy@example.org>', 'Bcc: "Support \"Desk, display@example.org, Team" <private@example.org>' ),
				array( 'report.txt' => $file )
			);
			$this->assertTrue( $result );
			$this->assertSame( 'recipient@example.org,other@example.org', $payload['ToEmail'] );
			$this->assertSame( array( 'copy@example.org' ), $payload['CCEmails'] );
			$this->assertSame( array( 'private@example.org' ), $payload['BCCEmails'] );
			$this->assertSame( 'report.txt', $payload['Attachments'][0]['Filename'] );
			$this->assertSame( base64_encode( 'sample' ), $payload['Attachments'][0]['Content'] );
		} finally {
			unlink( $file );
		}
	}

	/**
	 * Count every occurrence and both sources against one raw byte limit.
	 *
	 * @dataProvider attachment_totals
	 */
	public function test_attachment_total_limit( $sources, $extra_byte ) {
		$file     = wp_tempnam();
		$requests = 0;
		add_filter(
			'pre_http_request',
			static function () use ( &$requests ) {
				++$requests;
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => '{"Result":{"StatusCode":"200"}}',
				);
			}
		);

		try {
			$half = 5 * MB_IN_BYTES / 2;
			$data = str_repeat( 'x', $half );
			$this->assertSame( $half, file_put_contents( $file, $data ) );
			$files = $extra_byte ? array( array( 'name' => 'extra.txt', 'data' => 'x' ) ) : array();
			foreach ( $sources as $source ) {
				$files[] = 'disk' === $source ? $file : array( 'name' => 'sample.txt', 'data' => $data );
			}

			$failures = did_action( 'wp_mail_failed' );
			$before   = did_action( 'enjinmel_smtp_before_send' );
			$result   = wp_mail( 'recipient@example.org', 'Subject', 'Body', array(), $files );
			$this->assertSame( ! $extra_byte, $result );
			$this->assertSame( $extra_byte ? 0 : 1, $requests );
			$this->assertSame( $before + $requests, did_action( 'enjinmel_smtp_before_send' ) );
			$this->assertSame( $failures + (int) $extra_byte, did_action( 'wp_mail_failed' ) );
		} finally {
			unlink( $file );
		}
	}

	public static function attachment_totals() {
		return array(
			'exact limit'     => array( array( 'disk', 'memory' ), false ),
			'repeated path'   => array( array( 'disk', 'disk' ), true ),
			'in memory'       => array( array( 'memory', 'memory' ), true ),
			'mixed sources'   => array( array( 'memory', 'disk' ), true ),
		);
	}

	/**
	 * A file that grows after preflight must not be sent truncated.
	 */
	public function test_attachment_growth_after_preflight() {
		$file = wp_tempnam();
		try {
			file_put_contents( $file, 'x' );
			add_filter(
				'sanitize_file_name',
				static function ( $name ) use ( $file ) {
					if ( 'first.txt' === $name ) {
						$handle = fopen( $file, 'r+' );
						ftruncate( $handle, 5 * MB_IN_BYTES );
						fclose( $handle );
					}
					return $name;
				}
			);
			add_filter( 'pre_http_request', '__return_true' );
			$result = EnjinMel_SMTP_API_Client::send(
				array(
					'to'          => 'recipient@example.org',
					'attachments' => array( array( 'name' => 'first.txt', 'data' => 'x' ), $file ),
				)
			);
			$this->assertWPError( $result );
			$this->assertSame( 'enjinmel_attachments_too_large', $result->get_error_code() );
		} finally {
			unlink( $file );
		}
	}

	/**
	 * @dataProvider mail_failures
	 */
	public function test_wp_mail_failure_contract( $case, $response, $message ) {
		$to    = 'recipient@example.org';
		$files = array();
		if ( 'configuration' === $case ) {
			delete_option( 'enjinmel_smtp_settings' );
		} elseif ( 'recipient' === $case ) {
			$to = '';
		} elseif ( is_array( $case ) ) {
			$to = $case;
		} elseif ( 'attachment' === $case ) {
			$files[] = __DIR__ . '/nonexistent.txt';
		}

		$requests = 0;
		$errors   = array();
		add_filter(
			'pre_http_request',
			static function () use ( &$requests, $response ) {
				++$requests;
				return $response ?? new WP_Error( 'unexpected_request' );
			}
		);
		add_action(
			'wp_mail_failed',
			static function ( $error ) use ( &$errors ) {
				$errors[] = $error;
			}
		);

		$successes = did_action( 'wp_mail_succeeded' );
		$fallbacks = did_action( 'phpmailer_init' );
		$result    = wp_mail( $to, 'Subject', 'Body', array(), $files );
		$this->assertFalse( $result );
		$this->assertSame( null === $response ? 0 : 1, $requests );
		$this->assertSame( $successes, did_action( 'wp_mail_succeeded' ) );
		$this->assertSame( $fallbacks, did_action( 'phpmailer_init' ) );
		$this->assertCount( 1, $errors );
		$error = $errors[0];
		$this->assertWPError( $error );
		$this->assertSame( array( 'wp_mail_failed', 'enjinmel_rest_failure', 'enginemail_rest_failure' ), $error->get_error_codes() );
		$this->assertSame( $message, $error->get_error_message() );
		$details = $error->get_error_data( 'enjinmel_rest_failure' );
		$this->assertSame( $details, $error->get_error_data( 'enginemail_rest_failure' ) );
		if ( 'transport' === $case ) {
			$this->assertSame( $response, $details['error'] );
		} elseif ( 'http' === $case ) {
			$this->assertSame( 500, $details['code'] );
		} elseif ( 'provider' === $case ) {
			$this->assertSame( $message, $details['response']['Result']['Message'] );
		}
		$this->assertSame( $to, $error->get_error_data()['to'] );
		$this->assertSame( 'Subject', $error->get_error_data()['subject'] );
		$this->assertSame( $files, $error->get_error_data()['attachments'] );
		$this->assertSame( 'enjinmel_rest', $error->get_error_data()['transport'] );
		$this->assertStringNotContainsString( 'test-api-key', wp_json_encode( $error ) );
	}

	public static function mail_failures() {
		return array(
			'no key'     => array( 'configuration', null, 'EnjinMel API key is not configured.' ),
			'no address' => array( 'recipient', null, 'Email recipient is required.' ),
			'malformed domain' => array( array( 'ross@exam_ple.org' ), null, 'Email recipient is required.' ),
			'Unicode domain' => array( array( 'Auth <auth@exämple.org>' ), null, 'Email recipient is required.' ),
			'combined addresses' => array( array( 'a@one.org,b@two.org' ), null, 'Email recipient is required.' ),
			'combined named addresses' => array( array( 'A <a@one.org>, B <b@two.org>' ), null, 'Email recipient is required.' ),
			'no file'    => array( 'attachment', null, 'Attachment file not found.' ),
			'timeout'    => array( 'transport', new WP_Error( 'http_request_failed', 'Timeout' ), 'Unable to reach the EnjinMel API.' ),
			'HTTP 500'   => array( 'http', array( 'response' => array( 'code' => 500 ), 'body' => 'test-api-key' ), 'EnjinMel API returned HTTP 500.' ),
			'bad JSON'   => array( 'json', array( 'response' => array( 'code' => 200 ), 'body' => 'test-api-key' ), 'Unexpected EnjinMel API response.' ),
			'rejected'   => array( 'provider', array( 'response' => array( 'code' => 200 ), 'body' => '{"Result":{"StatusCode":400,"Message":"Rejected test-api-key"}}' ), 'Rejected [redacted]' ),
		);
	}

	public function test_password_reset_detects_transport_failure() {
		$user = self::factory()->user->create_and_get();
		add_filter( 'pre_http_request', static function () {
			return new WP_Error( 'http_request_failed', 'Timeout' );
		} );
		$result = retrieve_password( $user->user_login );
		$this->assertWPError( $result );
		$this->assertSame( 'retrieve_password_email_failure', $result->get_error_code() );
	}

	public function test_mail_failure_in_truthy_and_typed_callers() {
		delete_option( 'enjinmel_smtp_settings' );
		$notify = static function (): bool {
			return wp_mail( 'recipient@example.org', 'Subject', 'Body' );
		};
		$this->assertFalse( (bool) wp_mail( 'recipient@example.org', 'Subject', 'Body' ) );
		$this->assertFalse( $notify() );
	}

	/**
	 * Ensure prior mail blockers are preserved.
	 *
	 * @return void
	 */
	public function test_pre_wp_mail_preserves_prior_wp_error() {
		$http_called = false;
		$prior_error = new WP_Error( 'blocked_by_policy', 'Security policy blocked this message.' );

		add_filter(
			'pre_http_request',
			function () use ( &$http_called ) {
				$http_called = true;
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => wp_json_encode( array( 'Result' => array( 'StatusCode' => '200' ) ) ),
				);
			}
		);

		$result = enjinmel_smtp_pre_wp_mail(
			$prior_error,
			array(
				'to'          => 'recipient@example.com',
				'subject'     => 'Blocked Subject',
				'message'     => 'Blocked message body.',
				'headers'     => array(),
				'attachments' => array(),
			)
		);

		$this->assertSame( $prior_error, $result, 'Existing WP_Error blockers should be preserved.' );
		$this->assertFalse( $http_called, 'No HTTP request should be dispatched after a prior WP_Error.' );
	}
}
