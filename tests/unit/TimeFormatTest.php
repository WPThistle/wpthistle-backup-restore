<?php
namespace WPThistle\BackupRestore\Tests;
use WPThistle\BackupRestore\Time_Format;

// Owner standard (2026-12-03): any time a user sees renders in the
// site's timezone with its abbreviation, never bare UTC. Storage stays
// GMT; Time_Format::local() is the one conversion every display
// surface (notifications, admin page) shares.

function test_local_converts_gmt_to_site_timezone_with_abbreviation() {
	$tz = new \DateTimeZone( 'America/Chicago' );
	wpguard_assert_equals( '2026-12-03 04:41:41 CST', Time_Format::local( '2026-12-03 10:41:41', $tz ), 'a winter GMT timestamp must render six hours earlier, labelled CST' );
}

function test_local_abbreviation_follows_dst() {
	$tz = new \DateTimeZone( 'America/Chicago' );
	wpguard_assert_equals( '2026-07-15 07:00:00 CDT', Time_Format::local( '2026-07-15 12:00:00', $tz ), 'a summer GMT timestamp must render five hours earlier, labelled CDT' );
}

function test_local_utc_site_keeps_the_same_clock_time() {
	$tz = new \DateTimeZone( 'UTC' );
	wpguard_assert_equals( '2026-12-03 10:41:41 UTC', Time_Format::local( '2026-12-03 10:41:41', $tz ), 'on a UTC site the rendered time matches the stored time and is still labelled' );
}

function test_local_empty_and_unparseable_pass_through() {
	$tz = new \DateTimeZone( 'America/Chicago' );
	wpguard_assert_equals( '', Time_Format::local( '', $tz ), 'an empty stored value must stay empty, never an invented time' );
	wpguard_assert_equals( 'x', Time_Format::local( 'x', $tz ), 'an unparseable stored value must come back unchanged' );
}

return array(
	'test_local_converts_gmt_to_site_timezone_with_abbreviation',
	'test_local_abbreviation_follows_dst',
	'test_local_utc_site_keeps_the_same_clock_time',
	'test_local_empty_and_unparseable_pass_through',
);
