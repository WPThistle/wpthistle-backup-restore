<?php
namespace WPThistle\BackupRestore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pure display conversion for the plugin's stored timestamps.
 *
 * Storage stays GMT everywhere it already is: Job_Store writes
 * created_at/updated_at with current_time( 'mysql', true ), and the
 * machine-readable records (manifests, log rows, backup IDs) keep
 * their explicit *_utc forms untouched. This class governs only what
 * a person reads. The owner's standing standard (2026-12-03): any
 * time a user sees or interacts with is shown in the local timezone
 * with the zone named, so nobody has to convert from UTC in their
 * head; UTC display needs a specific reason, not just habit.
 *
 * Same discipline as Daily_Trigger: no WordPress calls in here -- the
 * caller passes wp_timezone() in, so the conversion is testable
 * against any zone.
 */
class Time_Format {

	/**
	 * A stored GMT "Y-m-d H:i:s" timestamp rendered in $tz with its
	 * abbreviation at that date -- "2026-12-03 04:41:41 CST" for a
	 * 10:41:41 GMT value on an America/Chicago site, CDT in July.
	 * An empty value stays empty; an unparseable one is returned
	 * unchanged rather than inventing a time.
	 */
	public static function local( string $gmt_mysql, \DateTimeZone $tz ): string {
		if ( '' === $gmt_mysql ) {
			return '';
		}
		$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $gmt_mysql, new \DateTimeZone( 'UTC' ) );
		if ( false === $dt ) {
			return $gmt_mysql;
		}
		return $dt->setTimezone( $tz )->format( 'Y-m-d H:i:s T' );
	}
}
