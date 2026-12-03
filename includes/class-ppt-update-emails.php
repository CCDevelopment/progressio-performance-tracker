<?php
/**
 * Quiet WordPress's "plugins/themes were automatically updated" emails.
 *
 * WordPress emails the site admin after every background plugin or theme
 * auto-update. Across a fleet of client sites that is a steady stream of mail
 * that needs no action. This suppresses the email when every update in the
 * batch succeeded, and leaves it alone whenever any update failed, so the
 * emails that do need action still arrive.
 *
 * WordPress builds one email per batch from the plugin and theme results
 * together. Each type has its own filter, and a failure of either type keeps
 * the whole email. Core update emails are not touched.
 *
 * On by default; switch off under Notifications on the settings page or with
 * `wp ppt set quiet_update_emails 0`.
 *
 * @package Progressio_Performance_Tracker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PPT_Update_Emails {

	public static function init(): void {
		if ( '1' !== (string) PPT_Settings::get_instance()->get( 'quiet_update_emails', '1' ) ) {
			return;
		}
		add_filter( 'auto_plugin_update_send_email', array( __CLASS__, 'filter' ), 10, 2 );
		add_filter( 'auto_theme_update_send_email', array( __CLASS__, 'filter' ), 10, 2 );
	}

	/**
	 * Return false only when the batch is non-empty and every update in it
	 * succeeded. Anything else (a failure, an unexpected shape, an empty list)
	 * keeps whatever WordPress or another plugin already decided.
	 *
	 * @param bool  $enabled        Whether to send the email.
	 * @param array $update_results Results for this type; each has a `result`
	 *                              that is true on success.
	 * @return bool
	 */
	public static function filter( $enabled, $update_results = array() ) {
		if ( ! $enabled ) {
			return $enabled;
		}
		return self::all_succeeded( $update_results ) ? false : $enabled;
	}

	public static function all_succeeded( $update_results ): bool {
		if ( ! is_array( $update_results ) || empty( $update_results ) ) {
			return false;
		}
		foreach ( $update_results as $item ) {
			if ( ! is_object( $item ) || ! property_exists( $item, 'result' ) || true !== $item->result ) {
				return false;
			}
		}
		return true;
	}
}
