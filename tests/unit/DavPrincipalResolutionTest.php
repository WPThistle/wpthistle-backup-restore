<?php
namespace WPThistle\BackupRestore\Tests;
use WPThistle\BackupRestore\Nextcloud_Client;
use WPThistle\BackupRestore\Logger;

/**
 * DAV principal resolution in Nextcloud_Client (2026-12-13).
 *
 * The client used to build dav/files/ and dav/uploads/ URLs from the
 * configured login name, assuming it equals the account's DAV
 * principal (user ID). That assumption is false for accounts whose
 * login name is email-style: verified live against Nextcloud 35,
 * where the backups account authenticates as "Backups@tomcat.casa"
 * but its principal is "Backups" — PROPFIND on the login-name path
 * returned 404 ("Principal with name Backups@tomcat.casa not found")
 * and MKCOL under it 409 ("Parent node does not exist"), so every
 * connection test and backup failed even though auth succeeded.
 *
 * The client now resolves the principal with a
 * current-user-principal PROPFIND and uses it for URL path segments
 * only (the Authorization header keeps the login name), falling back
 * to the configured username on any discovery failure so accounts
 * whose login name IS their user ID behave exactly as before.
 */

function dav_principal_make_client( string $user ): Nextcloud_Client {
	return new Nextcloud_Client( 'https://nc.example.test', $user, 'pw', '', new Logger( array() ) );
}

function dav_principal_reset_http_mock(): void {
	$GLOBALS['__wpguard_test_http_responses'] = array();
	$GLOBALS['__wpguard_test_http_calls'] = array();
	$GLOBALS['__wpguard_test_transients'] = array();
}

function dav_principal_queue_response( int $code, string $body = '' ): void {
	$GLOBALS['__wpguard_test_http_responses'][] = array( 'response' => array( 'code' => $code ), 'body' => $body );
}

function dav_principal_discovery_body( string $href ): string {
	return '<?xml version="1.0"?><d:multistatus xmlns:d="DAV:"><d:response><d:propstat><d:prop><d:current-user-principal><d:href>' . $href . '</d:href></d:current-user-principal></d:prop><d:status>HTTP/1.1 200 OK</d:status></d:propstat></d:response></d:multistatus>';
}

function dav_principal_invoke_upload_session_url( Nextcloud_Client $client, string $upload_id ): string {
	$method = new \ReflectionMethod( Nextcloud_Client::class, 'upload_session_url' );
	$method->setAccessible( true );
	return $method->invoke( $client, $upload_id );
}

function test_principal_resolution_url_for_uses_principal_not_login() {
	dav_principal_reset_http_mock();
	dav_principal_queue_response( 207, dav_principal_discovery_body( '/remote.php/dav/principals/users/Backups/' ) );
	$client = dav_principal_make_client( 'Backups@tomcat.casa' );
	$url = $client->url_for( 'wpthistle-backups' );
	wpguard_assert_equals( 'https://nc.example.test/remote.php/dav/files/Backups/wpthistle-backups', $url, 'url_for() must build the files/ path from the resolved principal, not the login name' );
	// The one discovery request must be a PROPFIND on the dav/ root,
	// and it must still authenticate with the LOGIN name — only URL
	// path segments switch to the principal.
	wpguard_assert_equals( 1, count( $GLOBALS['__wpguard_test_http_calls'] ), 'building one URL must cost exactly one discovery request' );
	$call = $GLOBALS['__wpguard_test_http_calls'][0];
	wpguard_assert_equals( 'PROPFIND', $call['method'], 'principal discovery must be a PROPFIND' );
	wpguard_assert_equals( 'https://nc.example.test/remote.php/dav/', $call['url'], 'principal discovery must target the dav/ root' );
	wpguard_assert_equals( 'Basic ' . base64_encode( 'Backups@tomcat.casa:pw' ), $call['headers']['Authorization'] ?? null, 'the Authorization header must keep using the configured login name, not the principal' );
	// Cached on the instance: a second URL costs no further request.
	$client->url_for( 'other-folder' );
	wpguard_assert_equals( 1, count( $GLOBALS['__wpguard_test_http_calls'] ), 'the resolved principal must be cached, not re-discovered per URL' );
}

function test_principal_resolution_upload_session_url_uses_principal() {
	dav_principal_reset_http_mock();
	dav_principal_queue_response( 207, dav_principal_discovery_body( '/remote.php/dav/principals/users/Backups/' ) );
	$client = dav_principal_make_client( 'Backups@tomcat.casa' );
	$url = dav_principal_invoke_upload_session_url( $client, 'abc123' );
	wpguard_assert_equals( 'https://nc.example.test/remote.php/dav/uploads/Backups/abc123', $url, 'upload session URLs must also be built from the resolved principal' );
	wpguard_assert( false === strpos( $url, 'Backups%40tomcat.casa' ), 'the login name must not appear in the uploads/ path' );
}

function test_principal_resolution_decodes_an_encoded_principal_href() {
	// Sabre hrefs may carry the UID URL-encoded; the client decodes
	// it and url_for() re-encodes, so the wire path round-trips.
	dav_principal_reset_http_mock();
	dav_principal_queue_response( 207, dav_principal_discovery_body( '/remote.php/dav/principals/users/John%20Doe/' ) );
	$client = dav_principal_make_client( 'john@example.test' );
	$url = $client->url_for( 'folder' );
	wpguard_assert_equals( 'https://nc.example.test/remote.php/dav/files/John%20Doe/folder', $url, 'an encoded principal href must be decoded, then re-encoded by url_for()' );
}

function test_principal_resolution_falls_back_on_non_207() {
	dav_principal_reset_http_mock();
	dav_principal_queue_response( 404 );
	$client = dav_principal_make_client( 'Backups@tomcat.casa' );
	$url = $client->url_for( 'wpthistle-backups' );
	wpguard_assert_equals( 'https://nc.example.test/remote.php/dav/files/Backups%40tomcat.casa/wpthistle-backups', $url, 'a failed discovery must fall back to the configured username, exactly as the client behaved before resolution existed' );
	$client->url_for( 'other-folder' );
	wpguard_assert_equals( 1, count( $GLOBALS['__wpguard_test_http_calls'] ), 'the fallback must be cached too — a server that cannot answer discovery must not be re-asked per URL' );
}

function test_principal_resolution_falls_back_on_unexpected_href_shape() {
	dav_principal_reset_http_mock();
	dav_principal_queue_response( 207, dav_principal_discovery_body( '/remote.php/dav/principals/' ) );
	$client = dav_principal_make_client( 'Backups@tomcat.casa' );
	$url = $client->url_for( 'wpthistle-backups' );
	wpguard_assert_equals( 'https://nc.example.test/remote.php/dav/files/Backups%40tomcat.casa/wpthistle-backups', $url, 'a principal href without a users/<UID> segment must fall back to the configured username' );
}

function test_principal_resolution_falls_back_on_transport_error() {
	dav_principal_reset_http_mock();
	// request() retries a WP_Error up to its attempt cap; queue one
	// error per attempt.
	for ( $i = 0; $i < 4; $i++ ) {
		$GLOBALS['__wpguard_test_http_responses'][] = new \WP_Error( 'http_request_failed', 'boom' );
	}
	$client = dav_principal_make_client( 'Backups@tomcat.casa' );
	$url = $client->url_for( 'wpthistle-backups' );
	wpguard_assert_equals( 'https://nc.example.test/remote.php/dav/files/Backups%40tomcat.casa/wpthistle-backups', $url, 'a transport error during discovery must fall back to the configured username, not fail URL building' );
}

function test_principal_resolution_login_equal_to_uid_is_unchanged() {
	dav_principal_reset_http_mock();
	dav_principal_queue_response( 207, dav_principal_discovery_body( '/remote.php/dav/principals/users/alice/' ) );
	$client = dav_principal_make_client( 'alice' );
	$url = $client->url_for( 'wpthistle-backups' );
	wpguard_assert_equals( 'https://nc.example.test/remote.php/dav/files/alice/wpthistle-backups', $url, 'when login name and principal are the same, url_for() must be byte-identical to the pre-resolution behavior' );
}

return array(
	'test_principal_resolution_url_for_uses_principal_not_login',
	'test_principal_resolution_upload_session_url_uses_principal',
	'test_principal_resolution_decodes_an_encoded_principal_href',
	'test_principal_resolution_falls_back_on_non_207',
	'test_principal_resolution_falls_back_on_unexpected_href_shape',
	'test_principal_resolution_falls_back_on_transport_error',
	'test_principal_resolution_login_equal_to_uid_is_unchanged',
);
