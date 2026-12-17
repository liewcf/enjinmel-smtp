<?php
/**
 * EnjinMel SMTP API client helpers.
 *
 * @package EnjinMel_SMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * EnjinMel API client for transactional email submissions.
 */
class EnjinMel_SMTP_API_Client {


	private const ENDPOINT             = 'https://api.enginemailer.com/RESTAPI/V2/Submission/SendEmail';
	private const MAX_ATTACHMENT_BYTES = 5242880; // Combined raw bytes per message.

	/**
	 * Submit an email payload to the EnjinMel REST endpoint.
	 *
	 * @param array $args WP mail arguments.
	 * @return array|WP_Error Response data array on success, WP_Error on failure.
	 */
	public static function send( array $args ) {
		$settings = enjinmel_smtp_get_settings( array() );

		$api_key = self::maybe_decrypt_api_key( $settings );
		if ( is_wp_error( $api_key ) ) {
			return $api_key;
		}

		$normalized = self::normalize_mail_args( $args );
		if ( is_wp_error( $normalized ) ) {
			return $normalized;
		}

		$payload = self::build_payload( $normalized, $settings );
		if ( is_wp_error( $payload ) ) {
			return $payload;
		}

		/**
		 * Allow last-minute mutation of the outbound payload before submission.
		 *
		 * @param array $payload   The API payload.
		 * @param array $normalized Normalized mail arguments.
		 * @param array $settings  Plugin settings.
		 */
		$payload = apply_filters( 'enjinmel_smtp_payload', $payload, $normalized, $settings );

		/**
		 * Fires immediately before the EnjinMel REST request is dispatched.
		 *
		 * @param array $normalized Normalized mail arguments.
		 * @param array $payload    Request payload that will be submitted.
		 */
		do_action( 'enjinmel_smtp_before_send', $normalized, $payload );

		$timeout = apply_filters( 'enjinmel_smtp_request_timeout', 15, $normalized, $payload, $settings );

		$request_args = array(
			'headers' => array(
				'Content-Type' => 'application/json',
				'APIKey'       => $api_key,
			),
			'body'    => wp_json_encode( $payload ),
			'timeout' => $timeout,
		);

		/**
		 * Filter the request arguments prior to dispatch.
		 *
		 * @param array $request_args HTTP API arguments.
		 * @param array $payload      EnjinMel payload.
		 */
		$request_args = apply_filters( 'enjinmel_smtp_request_args', $request_args, $payload, $normalized, $settings );

		// Never forward the API key or message contents to a redirect destination.
		$request_args['redirection'] = 0;
		$response                    = wp_remote_post( self::ENDPOINT, $request_args );
		if ( is_wp_error( $response ) ) {
			$result = new WP_Error(
				'enjinmel_http_error',
				__( 'Unable to reach the EnjinMel API.', 'enjinmel-smtp' ),
				array( 'error' => $response )
			);
			do_action( 'enjinmel_smtp_after_send', $normalized, $payload, $result );
			return $result;
		}

		$code     = wp_remote_retrieve_response_code( $response );
		$body_raw = wp_remote_retrieve_body( $response );
		$body     = json_decode( $body_raw, true );

		if ( 200 !== (int) $code ) {
			$result = new WP_Error(
				'enjinmel_http_status',
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'EnjinMel API returned HTTP %d.', 'enjinmel-smtp' ),
					(int) $code
				),
				array(
					'code' => $code,
					'body' => str_replace( $api_key, '[redacted]', $body_raw ),
				)
			);
			do_action( 'enjinmel_smtp_after_send', $normalized, $payload, $result );
			return $result;
		}

		if ( ! is_array( $body ) ) {
			$result = new WP_Error(
				'enjinmel_invalid_response',
				__( 'Unexpected EnjinMel API response.', 'enjinmel-smtp' ),
				array( 'body' => str_replace( $api_key, '[redacted]', $body_raw ) )
			);
			do_action( 'enjinmel_smtp_after_send', $normalized, $payload, $result );
			return $result;
		}

		$result = isset( $body['Result'] ) ? $body['Result'] : $body;
		$status = isset( $result['StatusCode'] ) && is_scalar( $result['StatusCode'] ) ? (string) $result['StatusCode'] : '';

		if ( '200' !== $status && 'OK' !== strtoupper( $status ) ) {
			// Provider messages reach wp_mail_failed listeners and the email log.
			array_walk_recursive(
				$body,
				static function ( &$value ) use ( $api_key ) {
					if ( is_string( $value ) ) {
						$value = str_replace( $api_key, '[redacted]', $value );
					}
				}
			);
			$result       = isset( $body['Result'] ) ? $body['Result'] : $body;
			$message      = isset( $result['Message'] ) && is_string( $result['Message'] ) ? $result['Message'] : __( 'Unknown error.', 'enjinmel-smtp' );
			$result_error = new WP_Error( 'enjinmel_api_error', $message, array( 'response' => $body ) );
			do_action( 'enjinmel_smtp_after_send', $normalized, $payload, $result_error );
			return $result_error;
		}

		do_action( 'enjinmel_smtp_after_send', $normalized, $payload, $body );
		return $body;
	}

	/**
	 * Retrieve and decrypt the stored API key.
	 *
	 * @param array $settings Plugin settings array.
	 * @return string|WP_Error
	 */
	private static function maybe_decrypt_api_key( array $settings ) {
		if ( empty( $settings['api_key'] ) ) {
			return new WP_Error( 'enjinmel_missing_api_key', __( 'EnjinMel API key is not configured.', 'enjinmel-smtp' ) );
		}

		$decrypted = EnjinMel_SMTP_Encryption::decrypt( $settings['api_key'] );
		if ( is_wp_error( $decrypted ) ) {
			return $decrypted;
		}

		if ( empty( $decrypted ) ) {
			return new WP_Error( 'enjinmel_invalid_api_key', __( 'EnjinMel API key could not be decrypted.', 'enjinmel-smtp' ) );
		}

		return (string) $decrypted;
	}

	/**
	 * Normalize the wp_mail arguments.
	 *
	 * @param array $args Raw wp_mail arguments.
	 * @return array|WP_Error Normalized args or error when validation fails.
	 */
	private static function normalize_mail_args( array $args ) {
		$defaults = array(
			'to'          => array(),
			'subject'     => '',
			'message'     => '',
			'headers'     => array(),
			'attachments' => array(),
		);

		$args = wp_parse_args( $args, $defaults );

		$recipients = self::parse_addresses( $args['to'] );
		if ( empty( $recipients ) ) {
			return new WP_Error( 'enjinmel_missing_recipient', __( 'Email recipient is required.', 'enjinmel-smtp' ) );
		}

		$headers = self::parse_headers( $args['headers'] );

		$content_type = isset( $headers['content_type'] ) && '' !== $headers['content_type'] ? $headers['content_type'] : apply_filters( 'wp_mail_content_type', 'text/plain' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Use core filter to stay consistent with wp_mail.
		$content_type = is_string( $content_type ) ? trim( strtolower( $content_type ) ) : 'text/plain';

		$attachments = self::normalize_attachments( $args['attachments'] );
		if ( is_wp_error( $attachments ) ) {
			return $attachments;
		}

		return array(
			'to'           => $recipients,
			'subject'      => (string) $args['subject'],
			'message'      => (string) $args['message'],
			'headers'      => $headers,
			'content_type' => $content_type,
			'attachments'  => $attachments,
		);
	}

	/**
	 * Build the API payload.
	 *
	 * @param array $normalized Normalized mail arguments.
	 * @param array $settings   Plugin settings.
	 * @return array|WP_Error
	 */
	private static function build_payload( array $normalized, array $settings ) {
		$force_from       = ! empty( $settings['force_from'] );
		$default_sender   = isset( $settings['from_email'] ) ? sanitize_email( $settings['from_email'] ) : '';
		$default_name     = isset( $settings['from_name'] ) ? sanitize_text_field( $settings['from_name'] ) : '';
		$default_campaign = isset( $settings['campaign_name'] ) ? sanitize_text_field( $settings['campaign_name'] ) : '';
		$template_id      = isset( $settings['template_id'] ) ? sanitize_text_field( $settings['template_id'] ) : '';

		$from = $normalized['headers']['from'];
		if ( $force_from || empty( $from['email'] ) ) {
			$from['email'] = $default_sender;
			$from['name']  = $default_name;
		}

		if ( empty( $from['email'] ) || ! is_email( $from['email'] ) ) {
			return new WP_Error( 'enjinmel_missing_sender', __( 'A valid sender email must be configured.', 'enjinmel-smtp' ) );
		}

		$to_emails = implode( ',', $normalized['to'] );

		// Ensure required fields have default values if empty.
		$subject = ! empty( $normalized['subject'] ) ? $normalized['subject'] : '(no subject)';
		$message = ! empty( $normalized['message'] ) ? $normalized['message'] : ' ';

		// Build payload according to V2 API specification.
		// Note: V2 API does not support SubmittedContentType or IsHtmlContent fields.
		// HTML content should be sent as-is in SubmittedContent field.
		$payload = array(
			'ToEmail'          => $to_emails,
			'Subject'          => $subject,
			'SenderEmail'      => $from['email'],
			'SubmittedContent' => $message,
		);

		// Only include SenderName if not empty to avoid API null reference errors.
		if ( ! empty( $from['name'] ) ) {
			$payload['SenderName'] = $from['name'];
		}

		if ( ! empty( $default_campaign ) ) {
			$payload['CampaignName'] = $default_campaign;
		}

		if ( ! empty( $template_id ) ) {
			$payload['TemplateId'] = $template_id;
		}

		if ( ! empty( $normalized['attachments'] ) ) {
			$payload['Attachments'] = $normalized['attachments'];
		}

		if ( ! empty( $normalized['headers']['cc'] ) ) {
			$payload['CCEmails'] = array_values( $normalized['headers']['cc'] );
		}

		if ( ! empty( $normalized['headers']['bcc'] ) ) {
			$payload['BCCEmails'] = array_values( $normalized['headers']['bcc'] );
		}

		// Note: V2 API does not document a ReplyTo field.
		// Reply-To headers may need to be handled via template or other means.

		return $payload;
	}

	/**
	 * Normalize attachments into the shape required by EnjinMel.
	 *
	 * @param string|array $attachments Attachment paths or in-memory files.
	 * @return array|WP_Error
	 */
	private static function normalize_attachments( $attachments ) {
		if ( empty( $attachments ) ) {
			return array();
		}

		if ( ! is_array( $attachments ) ) {
			$attachments = explode( "\n", str_replace( "\r\n", "\n", (string) $attachments ) );
		}

		// Check the complete set before reading files or allocating Base64 strings.
		$total = 0;
		foreach ( $attachments as $filename => $attachment ) {
			if ( '' === $attachment ) {
				unset( $attachments[ $filename ] );
				continue;
			}

			if ( is_array( $attachment ) && isset( $attachment['name'], $attachment['data'] ) ) {
				$file = $attachment['name'];
				$size = strlen( (string) $attachment['data'] );
			} else {
				$path = is_string( $attachment ) && false === strpos( $attachment, "\0" ) ? realpath( $attachment ) : false;
				if ( false === $path || ! is_file( $path ) ) {
					return new WP_Error( 'enjinmel_missing_attachment', __( 'Attachment file not found.', 'enjinmel-smtp' ), array( 'file' => $attachment ) );
				}

				$file = $attachment;
				$size = filesize( $path );
				if ( false === $size ) {
					return new WP_Error( 'enjinmel_unreadable_attachment', __( 'Unable to read attachment.', 'enjinmel-smtp' ), array( 'file' => $attachment ) );
				}
				$attachments[ $filename ] = $path;
			}

			if ( $size > self::MAX_ATTACHMENT_BYTES ) {
				return new WP_Error(
					'enjinmel_attachment_too_large',
					sprintf(
						/* translators: %s: file name */
						__( 'Attachment %s exceeds the 5MB EnjinMel API limit.', 'enjinmel-smtp' ),
						sanitize_file_name( wp_basename( $file ) )
					),
					array(
						'file' => $file,
						'size' => $size,
					)
				);
			}
			$total += $size;
			if ( $total > self::MAX_ATTACHMENT_BYTES ) {
				return self::attachment_total_error();
			}
		}

		$normalized = array();
		$remaining  = self::MAX_ATTACHMENT_BYTES;
		foreach ( $attachments as $filename => $attachment ) {
			if ( is_array( $attachment ) ) {
				$name     = $attachment['name'];
				$contents = (string) $attachment['data'];
			} else {
				$name = wp_basename( is_string( $filename ) && '' !== $filename ? $filename : $attachment );
				// Read one extra byte to detect growth since the size check without truncating a send.
				$contents = file_get_contents( $attachment, false, null, 0, $remaining + 1 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bounded read of a local attachment.
				if ( false === $contents ) {
					return new WP_Error( 'enjinmel_unreadable_attachment', __( 'Unable to read attachment.', 'enjinmel-smtp' ), array( 'file' => $attachment ) );
				}
			}

			$remaining -= strlen( $contents );
			if ( $remaining < 0 ) {
				return self::attachment_total_error();
			}
			$normalized[] = array(
				'Filename' => sanitize_file_name( $name ),
				'Content'  => base64_encode( $contents ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- API payload requires Base64 encoded attachments.
			);
			unset( $contents );
		}

		return $normalized;
	}

	/**
	 * Report a combined attachment size failure before dispatch.
	 *
	 * @return WP_Error
	 */
	private static function attachment_total_error() {
		return new WP_Error(
			'enjinmel_attachments_too_large',
			__( 'The combined attachment size exceeds the 5 MB EnjinMel API limit.', 'enjinmel-smtp' )
		);
	}

	/**
	 * Parse recipients into a clean array of email addresses.
	 *
	 * @param string|array $addresses Recipient or list of recipients.
	 * @return array
	 */
	public static function parse_addresses( $addresses ) {
		if ( empty( $addresses ) ) {
			return array();
		}

		if ( is_string( $addresses ) ) {
			$addresses = self::split_named_addresses( $addresses );
		}

		$emails = array();
		foreach ( (array) $addresses as $address ) {
			if ( ! is_string( $address ) ) {
				continue;
			}

			// Validate the original mailbox. sanitize_email() can change its destination.
			$email = trim( $address );
			// Match one mailbox. Only quoted display text may contain commas or angle brackets.
			if ( preg_match( '/^(?:[^",<>]++|"(?:[^"\\\\]++|\\\\.)*")*<([^<>]+)>$/D', $email, $matches ) ) {
				$email = trim( $matches[1] );
			}
			if ( is_email( $email ) ) {
				$emails[] = $email;
			}
		}

		return array_unique( $emails );
	}

	/**
	 * Split on commas outside quoted display names, respecting escaped quotes.
	 *
	 * @param string $address_list Comma-separated list of plain or named mailboxes.
	 * @return array
	 */
	private static function split_named_addresses( $address_list ) {
		$addresses = array();
		$quoted    = false;
		$start     = 0;
		$length    = strlen( $address_list );
		for ( $i = 0; $i < $length; ++$i ) {
			if ( $quoted && '\\' === $address_list[ $i ] ) {
				++$i;
			} elseif ( '"' === $address_list[ $i ] ) {
				$quoted = ! $quoted;
			} elseif ( ! $quoted && ',' === $address_list[ $i ] ) {
				$addresses[] = substr( $address_list, $start, $i - $start );
				$start       = $i + 1;
			}
		}
		if ( $quoted ) {
			return array();
		}
		$addresses[] = substr( $address_list, $start );
		return $addresses;
	}

	/**
	 * Parse and normalize wp_mail headers.
	 *
	 * @param string|array $headers Headers from wp_mail.
	 * @return array
	 */
	private static function parse_headers( $headers ) {
		$normalized = array(
			'from'         => array(
				'name'  => '',
				'email' => '',
			),
			'cc'           => array(),
			'bcc'          => array(),
			'reply_to'     => array(),
			'other'        => array(),
			'content_type' => '',
		);

		if ( empty( $headers ) ) {
			return $normalized;
		}

		if ( ! is_array( $headers ) ) {
			$headers = explode( "\n", str_replace( "\r\n", "\n", (string) $headers ) );
		}

		foreach ( $headers as $header ) {
			if ( empty( $header ) || false === strpos( $header, ':' ) ) {
				continue;
			}

			list($name, $content) = explode( ':', trim( $header ), 2 );
			$name                 = strtolower( trim( $name ) );
			$content              = trim( $content );

			switch ( $name ) {
				case 'from':
					$normalized['from'] = self::parse_address( $content );
					break;
				case 'cc':
					$normalized['cc'] = array_merge( $normalized['cc'], self::parse_addresses( $content ) );
					break;
				case 'bcc':
					$normalized['bcc'] = array_merge( $normalized['bcc'], self::parse_addresses( $content ) );
					break;
				case 'reply-to':
					$normalized['reply_to'] = array_merge( $normalized['reply_to'], self::parse_addresses( $content ) );
					break;
				case 'content-type':
					$normalized['content_type'] = strtolower( $content );
					break;
				default:
					$normalized['other'][ $name ] = $content;
					break;
			}
		}

		$normalized['cc']  = array_unique( $normalized['cc'] );
		$normalized['bcc'] = array_unique( $normalized['bcc'] );

		return $normalized;
	}

	/**
	 * Parse an address string into name/email components.
	 *
	 * @param string $address Raw address line.
	 * @return array
	 */
	private static function parse_address( $address ) {
		$address = trim( $address );
		if ( empty( $address ) ) {
			return array(
				'name'  => '',
				'email' => '',
			);
		}

		if ( preg_match( '/(.*)<(.+)>/', $address, $matches ) ) {
			$name  = sanitize_text_field( trim( $matches[1], " \"'" ) );
			$email = sanitize_email( trim( $matches[2] ) );
			return array(
				'name'  => $name,
				'email' => $email,
			);
		}

		return array(
			'name'  => '',
			'email' => sanitize_email( $address ),
		);
	}
}
