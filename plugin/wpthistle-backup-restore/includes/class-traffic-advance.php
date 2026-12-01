<?php
namespace WPThistle\BackupRestore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Traffic-driven job advance (fallback for hosts where WP-Cron spawn
 * and/or loopback requests never fire).
 *
 * The problem this solves, proven live on a real site: job CREATION is
 * already request-driven (boot() calls maybe_run_scheduled_backup() on
 * every request), but job ADVANCE historically only happened via the
 * wpthistle_backup_cron_advance WP-Cron event, the self-chain loopback
 * POST to admin-ajax, or a human sitting on the admin page polling it.
 * On a host whose WP-Cron spawn is broken (events sit overdue forever)
 * every one of those paths is dead, so each scheduled job strands at
 * its first step until the stale-lock reaper fails it -- daily backups
 * that never complete, with no external-cron workaround a plugin user
 * should ever have to set up.
 *
 * The fallback: any ordinary site request can carry the advance
 * in-process, after its own response has been served (see
 * maybe_traffic_advance() in the main plugin file). This class holds only
 * the pure decision logic for that -- which requests are eligible to
 * carry an advance, and which job statuses count as still active -- so
 * the gating is unit-testable without a WordPress bootstrap, same
 * discipline as Daily_Trigger/Monthly_Trigger. All side effects (the
 * job lookup, the per-job lock check, the advance loop itself) live in
 * maybe_traffic_advance()/advance_job_loop() in the main plugin file and in
 * Job_Store, reusing the exact machinery the WP-Cron path uses.
 */
class Traffic_Advance {

	/**
	 * AJAX actions that must never themselves carry a traffic-driven
	 * advance, because the request already IS an advance: the Phase 5
	 * self-chain loopback (which calls cron_advance() directly) and the
	 * admin page's own advance polling (which calls
	 * Job_Orchestrator::advance() synchronously). Carrying a second
	 * advance on their shutdown would at best waste the per-job lock
	 * check -- both are excluded explicitly rather than relying on the
	 * lock to sort it out.
	 *
	 * @var string[]
	 */
	const SKIP_ACTIONS = array(
		'wpthistle_backup_self_advance',
		'wpthistle_backup_advance_job',
	);

	/**
	 * Whether an ordinary request may carry a traffic-driven advance on
	 * its shutdown hook. Pure function of the request context the
	 * caller reads from the environment:
	 *
	 * @param bool   $doing_cron True inside a wp-cron.php request
	 *                           (DOING_CRON) -- WP-Cron's own runner is
	 *                           already the advance path there.
	 * @param bool   $is_cli     True under WP-CLI (WP_CLI) -- no HTTP
	 *                           response is being served, and WP-CLI
	 *                           has its own explicit commands; stay out
	 *                           of its way entirely.
	 * @param bool   $installing True while WordPress is installing or
	 *                           upgrading (wp_installing()) -- the jobs
	 *                           table may not exist yet.
	 * @param string $action     The request's AJAX action, or '' for a
	 *                           non-AJAX request. See SKIP_ACTIONS.
	 */
	public static function request_is_eligible( bool $doing_cron, bool $is_cli, bool $installing, string $action ): bool {
		if ( $doing_cron || $is_cli || $installing ) {
			return false;
		}
		return ! in_array( $action, self::SKIP_ACTIONS, true );
	}

	/**
	 * Whether a job status counts as still active (advanceable). This
	 * list must mirror the status set Job_Store::get_running() selects
	 * by -- it is the second, defensive check maybe_traffic_advance() applies
	 * to the row that lookup returns, and the two drifting apart would
	 * either strand jobs (a status get_running() returns but this
	 * rejects) or advance dead ones (the reverse).
	 */
	public static function is_active_status( string $status ): bool {
		return in_array( $status, array( 'queued', 'running', 'uploaded-unverified' ), true );
	}
}
