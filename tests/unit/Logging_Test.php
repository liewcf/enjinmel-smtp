<?php
/**
 * Logging unit tests for the EnjinMel SMTP plugin.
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
 * Tests the logging helpers for the EnjinMel SMTP plugin.
 */
class Logging_Test extends WP_UnitTestCase {

	/**
	 * Holds the plugin log table name for assertions.
	 *
	 * @var string
	 */
	private $table;

	/**
	 * Create the logging table and truncate between tests.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		global $wpdb;
		$this->table = $wpdb->prefix . 'enjinmel_smtp_logs';

		enjinmel_smtp_activate();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name assembled from the core-maintained prefix.
		$wpdb->query( "TRUNCATE TABLE {$this->table}" );
	}

	/**
	 * Clean up database state and scheduled events.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name assembled from the core-maintained prefix.
		$wpdb->query( "TRUNCATE TABLE {$this->table}" );

		remove_all_filters( 'enjinmel_smtp_log_entry' );
		remove_all_filters( 'enjinmel_smtp_retention_days' );
		remove_all_filters( 'enjinmel_smtp_retention_max_rows' );
		remove_all_filters( 'enginemail_smtp_log_entry' );
		remove_all_filters( 'enginemail_smtp_retention_days' );
		remove_all_filters( 'enginemail_smtp_retention_max_rows' );

		EnjinMel_SMTP_Logging::unschedule_events();

		parent::tearDown();
	}

	/**
	 * Validate that the log entry filter can mutate the stored row.
	 *
	 * @return void
	 */
	public function test_log_entry_filter_can_mutate_data() {
		add_filter(
			'enjinmel_smtp_log_entry',
			function ( $entry ) {
				$entry['subject'] = 'Filtered Subject';
				$entry['status']  = 'failed';
				return $entry;
			}
		);

		EnjinMel_SMTP_Logging::on_mail_succeeded(
			array(
				'to'      => 'recipient@example.com',
				'subject' => 'Original Subject',
			)
		);

			global $wpdb;
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name assembled from the core-maintained prefix.
			$sql     = "SELECT subject, status FROM {$this->table} ORDER BY id DESC LIMIT %d";
				$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query executed against isolated test tables.
					// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL placeholder coverage validated in test scope.
					$wpdb->prepare( $sql, 1 ),
					ARRAY_A
				);

		$this->assertNotNull( $row, 'Log row should be inserted.' );
		$this->assertSame( 'Filtered Subject', $row['subject'] );
		$this->assertSame( 'failed', $row['status'] );
	}

	/**
	 * Ensure retention days filter controls which rows are purged.
	 *
	 * @return void
	 */
	public function test_purge_logs_respects_retention_days() {
		$this->insert_log_row( $this->offset_time( '-3 days' ), 'Old Log' );
		$this->insert_log_row( $this->offset_time( '-6 hours' ), 'Fresh Log' );

		add_filter(
			'enjinmel_smtp_retention_days',
			function () {
				return 1;
			}
		);

		EnjinMel_SMTP_Logging::purge_logs();

			global $wpdb;
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name assembled from the core-maintained prefix.
			$sql      = "SELECT subject FROM {$this->table} ORDER BY id ASC";
			$subjects = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name assembled from the core-maintained prefix.

		$this->assertSame( array( 'Fresh Log' ), $subjects );
	}

	/**
	 * Ensure maximum row retention keeps the most recent entries.
	 *
	 * @return void
	 */
	public function test_purge_logs_respects_max_rows() {
		add_filter(
			'enjinmel_smtp_retention_days',
			function () {
				return 0;
			}
		);

		$this->insert_log_row( $this->offset_time( '-4 hours' ), 'Log 1' );
		$this->insert_log_row( $this->offset_time( '-3 hours' ), 'Log 2' );
		$this->insert_log_row( $this->offset_time( '-2 hours' ), 'Log 3' );
		$this->insert_log_row( $this->offset_time( '-1 hour' ), 'Log 4' );

		add_filter(
			'enjinmel_smtp_retention_max_rows',
			function () {
				return 2;
			}
		);

		EnjinMel_SMTP_Logging::purge_logs();

			global $wpdb;
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name assembled from the core-maintained prefix.
			$sql      = "SELECT subject FROM {$this->table} ORDER BY id ASC";
			$subjects = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name assembled from the core-maintained prefix.

		$this->assertSame( array( 'Log 3', 'Log 4' ), $subjects );
	}

	/**
	 * Ensure values exported to CSV cannot start spreadsheet formulas.
	 *
	 * @dataProvider csv_formula_values
	 *
	 * @param string $value    Raw exported value.
	 * @param string $expected Expected CSV-safe value.
	 * @return void
	 */
	public function test_csv_formula_values_are_neutralized( $value, $expected ) {
		$method = new ReflectionMethod( EnjinMel_SMTP_Log_Viewer::class, 'neutralize_csv_formula_value' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}

		$this->assertSame( $expected, $method->invoke( null, $value ) );
	}

	/**
	 * Ensure the rendered export link sends the active filters to the AJAX handler.
	 *
	 * @return void
	 */
	public function test_csv_export_link_preserves_active_filters() {
		$original_user = get_current_user_id();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$nonce        = wp_create_nonce( 'enjinmel_smtp_log_viewer' );
		$original_get = $_GET;
		$_GET         = array(
			'page'      => 'enjinmel-smtp-logs',
			's'         => 'sales+team@example.com & partners',
			'status'    => 'failed',
			'date_from' => '2026-01-01',
			'date_to'   => '2026-01-31',
			'paged'     => '2',
			'per_page'  => '10',
		);

		ob_start();
		try {
			EnjinMel_SMTP_Log_Viewer::render_page();
			$html = ob_get_contents();
		} finally {
			ob_end_clean();
			$_GET = $original_get;
			wp_set_current_user( $original_user );
		}

		$processor = new WP_HTML_Tag_Processor( $html );
		while ( $processor->next_tag( 'A' ) ) {
			if ( 'export-csv' === $processor->get_attribute( 'id' ) ) {
				break;
			}
		}
		$this->assertSame( 'export-csv', $processor->get_attribute( 'id' ) );
		$url = $processor->get_attribute( 'href' );
		$this->assertSame( wp_parse_url( admin_url( 'admin-ajax.php' ), PHP_URL_PATH ), wp_parse_url( $url, PHP_URL_PATH ) );
		parse_str( wp_parse_url( $url, PHP_URL_QUERY ), $query );
		$this->assertSame(
			array(
				'action'    => 'enjinmel_smtp_export_logs',
				'nonce'     => $nonce,
				's'         => 'sales+team@example.com & partners',
				'status'    => 'failed',
				'date_from' => '2026-01-01',
				'date_to'   => '2026-01-31',
			),
			$query
		);
	}

	/**
	 * Searching for a single zero must not include unrelated logs or drop the export filter.
	 */
	public function test_log_search_for_zero_is_preserved() {
		$this->insert_log_row( '2026-01-01 00:00:00', 'Order 0' );
		$this->insert_log_row( '2026-01-01 00:00:00', 'Other' );
		$original_get = $_GET;
		$_GET         = array( 's' => '0' );
		try {
			$method = new ReflectionMethod( EnjinMel_SMTP_Log_Viewer::class, 'get_logs' );
			if ( PHP_VERSION_ID < 80100 ) {
				$method->setAccessible( true );
			}
			$page = $method->invoke( null );
			$this->assertSame( 1, $page['total'] );
			$this->assertSame( '0', $page['filters']['s'] );
		} finally {
			$_GET = $original_get;
		}
	}

	/**
	 * Log only the mailbox from a named recipient. Never store the message body.
	 */
	public function test_logging_tracks_named_mailbox_and_respects_opt_out() {
		global $wpdb;
		$mail = array(
			'to'      => '"Display, Name" <recipient@example.org>, ross@exam_ple.org',
			'subject' => 'Example',
			'message' => 'Private message body',
		);
		update_option( enjinmel_smtp_option_key(), array( 'enable_logging' => 1 ) );
		EnjinMel_SMTP_Logging::on_mail_succeeded( $mail );
		update_option( enjinmel_smtp_option_key(), array( 'enable_logging' => 0 ) );
		EnjinMel_SMTP_Logging::on_mail_succeeded( $mail );
		EnjinMel_SMTP_Logging::on_mail_failed( new WP_Error( 'wp_mail_failed', 'Example', $mail ) );
		$rows = $wpdb->get_results( "SELECT * FROM {$this->table}", ARRAY_A );
		$this->assertCount( 1, $rows );
		$this->assertSame( 'recipient@example.org', $rows[0]['to_email'] );
		$this->assertStringNotContainsString( $mail['message'], wp_json_encode( $rows ) );
	}

	public function test_failed_mail_logs_once_only_when_enabled() {
		global $wpdb;

		foreach ( array( 1, 0 ) as $enabled ) {
			update_option( enjinmel_smtp_option_key(), array( 'enable_logging' => $enabled ) );
			$this->assertFalse( wp_mail( 'recipient@example.org', 'Failure ' . $enabled, 'Private body' ) );
		}

		$rows = $wpdb->get_results( "SELECT * FROM {$this->table}", ARRAY_A );
		$this->assertCount( 1, $rows );
		$this->assertSame( 'Failure 1', $rows[0]['subject'] );
		$this->assertSame( 'failed', $rows[0]['status'] );
		$this->assertSame( 'EnjinMel API key is not configured.', $rows[0]['error_message'] );
		$this->assertStringNotContainsString( 'Private body', wp_json_encode( $rows ) );
	}

	/**
	 * An export spanning multiple batches includes each matching ID once, even at a tied timestamp.
	 */
	public function test_csv_export_batches_preserve_filters_and_tied_timestamps() {
		global $wpdb;
		$timestamp = '2026-01-01 12:00:00';
		$this->insert_log_row( $timestamp, 'Other', 'failed' );
		$this->insert_log_row( $timestamp, 'Export + &', 'sent' );
		$this->insert_log_row( '2025-12-31 23:59:59', 'Export + &', 'failed' );
		$ids = array();
		for ( $i = 0; $i < 501; ++$i ) {
			$this->insert_log_row( $timestamp, 'Export + & ' . $i, 'failed' );
			$ids[] = (int) $wpdb->insert_id;
		}

		$original_get = $_GET;
		$_GET         = array(
			's'         => 'Export + &',
			'status'    => 'failed',
			'date_from' => '2026-01-01',
			'date_to'   => '2026-01-01',
			'per_page'  => '10',
			'paged'     => '2',
		);
		try {
			$method = new ReflectionMethod( EnjinMel_SMTP_Log_Viewer::class, 'get_export_rows' );
			if ( PHP_VERSION_ID < 80100 ) {
				$method->setAccessible( true );
			}
			$rows = iterator_to_array( $method->invoke( null ) );
			$this->assertSame( array_reverse( $ids ), array_map( 'intval', array_column( $rows, 'id' ) ) );
		} finally {
			$_GET = $original_get;
		}
	}

	/**
	 * Ensure a CSV reader preserves quotes, literal backslashes, and formula protection.
	 *
	 * @return void
	 */
	public function test_csv_rows_round_trip_with_standard_escaping() {
		$method = new ReflectionMethod( EnjinMel_SMTP_Log_Viewer::class, 'write_csv' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}

		$subject = 'Path ends with \\"';
		$error   = '=SUM(1,2)';
		$csv     = fopen( 'php://temp', 'w+' );

		try {
			$method->invoke(
				null,
				$csv,
				array( array( 'subject' => $subject, 'error_message' => $error ) )
			);
			rewind( $csv );

			$this->assertSame( array( 'subject', 'error_message' ), fgetcsv( $csv, 0, ',', '"', '' ) );
			$this->assertSame( array( $subject, "'" . $error ), fgetcsv( $csv, 0, ',', '"', '' ) );
			$this->assertFalse( fgetcsv( $csv, 0, ',', '"', '' ) );
		} finally {
			fclose( $csv );
		}
	}

	/**
	 * Provide formula-like CSV values.
	 *
	 * @return array
	 */
	public static function csv_formula_values() {
		return array(
			'equals formula'   => array( '=HYPERLINK("https://attacker.example","click")', '\'=HYPERLINK("https://attacker.example","click")' ),
			'plus formula'     => array( '+SUM(1,1)', '\'+SUM(1,1)' ),
			'minus formula'    => array( '-10+20', '\'-10+20' ),
			'at formula'       => array( '@SUM(1,1)', '\'@SUM(1,1)' ),
			'tab prefix'       => array( "\t=SUM(1,1)", "'\t=SUM(1,1)" ),
			'carriage return'  => array( "\r=SUM(1,1)", "'\r=SUM(1,1)" ),
			'plain text value' => array( 'Weekly report', 'Weekly report' ),
		);
	}

	/**
	 * Insert a row into the plugin log table for test setup.
	 *
	 * @param string $timestamp Datetime string representing when the email was logged.
	 * @param string $subject   Email subject line.
	 * @param string $status    Final status of the log entry.
	 * @return void
	 */
	private function insert_log_row( $timestamp, $subject, $status = 'sent' ) {
		global $wpdb;

			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct insert scoped to the dedicated test table.
				$this->table,
				array(
					'timestamp'     => $timestamp,
					'to_email'      => 'recipient@example.com',
					'subject'       => $subject,
					'status'        => $status,
					'error_message' => '',
				),
				array( '%s', '%s', '%s', '%s', '%s' )
			);
	}

	/**
	 * Produce a WordPress-local datetime string offset from now.
	 *
	 * @param string $modifier Relative strtotime modifier (for example, '-1 hour').
	 * @return string MySQL formatted datetime.
	 */
	private function offset_time( $modifier ) {
		$base     = time();
		$adjusted = strtotime( $modifier, $base );
		if ( false === $adjusted ) {
			return gmdate( 'Y-m-d H:i:s', $base );
		}

		if ( function_exists( 'wp_date' ) ) {
			return wp_date( 'Y-m-d H:i:s', $adjusted, new \DateTimeZone( 'UTC' ) );
		}

		return gmdate( 'Y-m-d H:i:s', $adjusted );
	}
}
