<?php
namespace WPThistle\BackupRestore\Tests;
use WPThistle\BackupRestore\Traffic_Advance;

function test_ordinary_request_is_eligible() {
	wpguard_assert( Traffic_Advance::request_is_eligible( false, false, false, '' ), 'a plain frontend/admin request with no action must be eligible to carry a traffic-driven advance' );
}

function test_unrelated_ajax_action_is_eligible() {
	wpguard_assert( Traffic_Advance::request_is_eligible( false, false, false, 'heartbeat' ), 'an unrelated AJAX action must stay eligible -- ordinary admin traffic is exactly the carrier this fallback rides on' );
	wpguard_assert( Traffic_Advance::request_is_eligible( false, false, false, 'wpthistle_backup_job_status' ), 'the admin page status poll must stay eligible -- its shutdown is a legitimate carrier (the poll itself does not advance anything)' );
}

function test_cron_request_is_not_eligible() {
	wpguard_assert( false === Traffic_Advance::request_is_eligible( true, false, false, '' ), 'a wp-cron.php request must not carry a traffic advance -- WP-Cron\'s own runner is already the advance path there' );
}

function test_wp_cli_is_not_eligible() {
	wpguard_assert( false === Traffic_Advance::request_is_eligible( false, true, false, '' ), 'WP-CLI must not carry a traffic advance -- no response is being served and WP-CLI has its own explicit commands' );
}

function test_installing_is_not_eligible() {
	wpguard_assert( false === Traffic_Advance::request_is_eligible( false, false, true, '' ), 'an installing/upgrading request must not carry a traffic advance -- the jobs table may not exist yet' );
}

function test_self_advance_action_is_not_eligible() {
	wpguard_assert( false === Traffic_Advance::request_is_eligible( false, false, false, 'wpthistle_backup_self_advance' ), 'the self-chain loopback request already calls cron_advance() directly -- it must not also carry a traffic advance on shutdown' );
}

function test_admin_advance_action_is_not_eligible() {
	wpguard_assert( false === Traffic_Advance::request_is_eligible( false, false, false, 'wpthistle_backup_advance_job' ), 'the admin advance poll already advances synchronously in-request -- it must not also carry a traffic advance on shutdown' );
}

function test_active_statuses_are_active() {
	foreach ( array( 'queued', 'running', 'uploaded-unverified' ) as $status ) {
		wpguard_assert( Traffic_Advance::is_active_status( $status ), "{$status} must count as active -- it is in Job_Store::get_running()'s status set" );
	}
}

function test_terminal_and_other_statuses_are_not_active() {
	foreach ( array( 'verified', 'failed', 'interrupted', 'not_found', '' ) as $status ) {
		wpguard_assert( false === Traffic_Advance::is_active_status( $status ), "'{$status}' must not count as active -- traffic advance only carries jobs get_running() would return" );
	}
}

return array(
	'test_ordinary_request_is_eligible',
	'test_unrelated_ajax_action_is_eligible',
	'test_cron_request_is_not_eligible',
	'test_wp_cli_is_not_eligible',
	'test_installing_is_not_eligible',
	'test_self_advance_action_is_not_eligible',
	'test_admin_advance_action_is_not_eligible',
	'test_active_statuses_are_active',
	'test_terminal_and_other_statuses_are_not_active',
);
