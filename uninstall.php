<?php
/**
 * Cleans up plugin options on uninstall.
 *
 * Order meta (confirmation history) is intentionally kept: it is part of the
 * order record the merchant may still need.
 *
 * @package COD_WhatsApp_Confirm
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'codwc_country_code' );
delete_option( 'codwc_message_template' );
delete_option( 'codwc_show_column' );
delete_option( 'codwc_auto_note' );
