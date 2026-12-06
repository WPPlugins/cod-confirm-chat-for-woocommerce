<?php
/**
 * Core plugin class.
 *
 * @package COD_WhatsApp_Confirm
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
final class CODWC_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var CODWC_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Meta key storing the confirmation timestamp.
	 */
	const META_CONFIRMED_AT = '_codwc_confirmed_at';

	/**
	 * Meta key storing the order status before confirmation.
	 */
	const META_PREV_STATUS = '_codwc_prev_status';

	/**
	 * Returns the single instance of this class.
	 *
	 * @return CODWC_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor. Hooks everything up.
	 */
	private function __construct() {
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
		add_action( 'init', array( $this, 'register_order_status' ) );
		add_filter( 'woocommerce_order_statuses', array( $this, 'add_order_status' ) );
		add_filter( 'wc_order_statuses', array( $this, 'add_order_status' ) );
		add_filter( 'woocommerce_reports_order_statuses', array( $this, 'reports_order_statuses' ) );

		// Admin UI.
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ), 30 );
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'order_list_column' ), 20 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'order_list_column_content' ), 20, 2 );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'order_list_column' ), 20 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'order_list_column_content_hpos' ), 20, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Actions.
		add_action( 'admin_post_codwc_mark_confirmed', array( $this, 'handle_mark_confirmed' ) );
		add_action( 'admin_post_codwc_unconfirm', array( $this, 'handle_unconfirm' ) );

		// Settings.
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'settings_tab' ), 60 );
		add_action( 'woocommerce_settings_tabs_codwc', array( $this, 'settings_page' ) );
		add_action( 'woocommerce_update_options_codwc', array( $this, 'settings_save' ) );

		// Plugin row links.
		add_filter( 'plugin_action_links_' . plugin_basename( CODWC_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Declares compatibility with WooCommerce High-Performance Order Storage.
	 */
	public function declare_hpos_compatibility() {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CODWC_FILE, true );
		}
	}

	/**
	 * Registers the custom order status.
	 */
	public function register_order_status() {
		register_post_status(
			'wc-wa-confirmed',
			array(
				'label'                     => __( 'Confirmed via WhatsApp', 'cod-confirm-chat-for-woocommerce' ),
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders. */
				'label_count'               => _n_noop( 'Confirmed via WhatsApp (%s)', 'Confirmed via WhatsApp (%s)', 'cod-confirm-chat-for-woocommerce' ),
			)
		);
	}

	/**
	 * Adds the custom status to the WooCommerce order statuses list.
	 *
	 * @param array $statuses Existing statuses.
	 * @return array
	 */
	public function add_order_status( $statuses ) {
		$new = array();
		foreach ( $statuses as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'wc-on-hold' === $key ) {
				$new['wc-wa-confirmed'] = __( 'Confirmed via WhatsApp', 'cod-confirm-chat-for-woocommerce' );
			}
		}
		if ( ! isset( $new['wc-wa-confirmed'] ) ) {
			$new['wc-wa-confirmed'] = __( 'Confirmed via WhatsApp', 'cod-confirm-chat-for-woocommerce' );
		}
		return $new;
	}

	/**
	 * Includes the custom status in WooCommerce reports.
	 *
	 * @param array $statuses Report statuses.
	 * @return array
	 */
	public function reports_order_statuses( $statuses ) {
		$statuses[] = 'wa-confirmed';
		return $statuses;
	}

	/**
	 * Returns plugin settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$defaults = array(
			'country_code'     => '20',
			'message_template' => self::default_message_template(),
			'show_column'      => 'yes',
			'auto_note'        => 'yes',
		);
		$saved = array(
			'country_code'     => preg_replace( '/\D/', '', (string) get_option( 'codwc_country_code', $defaults['country_code'] ) ),
			'message_template' => (string) get_option( 'codwc_message_template', $defaults['message_template'] ),
			'show_column'      => wc_string_to_bool( get_option( 'codwc_show_column', $defaults['show_column'] ) ) ? 'yes' : 'no',
			'auto_note'        => wc_string_to_bool( get_option( 'codwc_auto_note', $defaults['auto_note'] ) ) ? 'yes' : 'no',
		);
		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Default Arabic (Egyptian-friendly) confirmation message template.
	 *
	 * @return string
	 */
	public static function default_message_template() {
		return "أهلاً يا {customer_name} 👋\n"
			. "مع حضرتك {store_name}.\n"
			. "استلمنا طلبك رقم {order_number} ({items}) بإجمالي {total}.\n"
			. "هيتوصّل على: {address}.\n"
			. "لو الطلب صح، رد علينا بكلمة «أكد» عشان نجهّزه. ولو حابب تعدّل أو تلغي، رد علينا هنا.";
	}

	/**
	 * Normalizes a phone number to the digits-only international format wa.me expects.
	 *
	 * @param string $phone        Raw phone number.
	 * @param string $country_code Default country calling code (digits only).
	 * @return string Digits-only international number, or empty string.
	 */
	public static function normalize_phone( $phone, $country_code = '' ) {
		$phone        = preg_replace( '/[^\d+]/', '', (string) $phone );
		$country_code = preg_replace( '/\D/', '', (string) $country_code );

		// Convert 00 international prefix.
		if ( 0 === strpos( $phone, '00' ) ) {
			$phone = substr( $phone, 2 );
		}

		// Strip a leading plus.
		$phone = ltrim( $phone, '+' );

		// Local number with a default country code: 010xxxxxxxx -> 2010xxxxxxxx.
		if ( '' !== $country_code && 0 === strpos( $phone, '0' ) ) {
			$phone = $country_code . substr( $phone, 1 );
		} elseif ( '' !== $country_code && strlen( $phone ) <= 11 && 0 !== strpos( $phone, $country_code ) ) {
			$phone = $country_code . $phone;
		}

		return preg_replace( '/\D/', '', $phone );
	}

	/**
	 * Builds the confirmation message for an order.
	 *
	 * @param WC_Order $order Order object.
	 * @return string
	 */
	public static function build_message( $order ) {
		$settings = self::get_settings();

		$item_names = array();
		foreach ( $order->get_items() as $item ) {
			$item_names[] = $item->get_name() . ' ×' . $item->get_quantity();
		}

		$total = $order->get_formatted_order_total();
		$total = html_entity_decode( wp_strip_all_tags( $total ), ENT_QUOTES, 'UTF-8' );

		$address_parts = array_filter(
			array(
				$order->get_billing_address_1(),
				$order->get_billing_city(),
			)
		);

		$replacements = array(
			'{order_number}'  => $order->get_order_number(),
			'{customer_name}' => $order->get_billing_first_name(),
			'{items}'         => implode( ' + ', $item_names ),
			'{total}'         => $total,
			'{address}'       => implode( '، ', $address_parts ),
			'{store_name}'    => get_bloginfo( 'name' ),
		);

		$message = str_replace( array_keys( $replacements ), array_values( $replacements ), $settings['message_template'] );

		/**
		 * Filters the WhatsApp confirmation message for an order.
		 *
		 * @param string   $message Message text.
		 * @param WC_Order $order   Order object.
		 */
		return apply_filters( 'codwc_message', $message, $order );
	}

	/**
	 * Builds the wa.me click-to-chat URL for an order.
	 *
	 * @param WC_Order $order Order object.
	 * @return string URL, or empty string when the order has no usable phone number.
	 */
	public static function wa_link( $order ) {
		$settings = self::get_settings();
		$phone    = self::normalize_phone( $order->get_billing_phone(), $settings['country_code'] );

		if ( '' === $phone ) {
			return '';
		}

		return 'https://wa.me/' . $phone . '?text=' . rawurlencode( self::build_message( $order ) );
	}

	/**
	 * Whether the plugin should offer confirmation for an order.
	 *
	 * @param WC_Order $order Order object.
	 * @return bool
	 */
	public static function order_eligible( $order ) {
		$eligible = 'cod' === $order->get_payment_method();

		/**
		 * Filters whether an order is eligible for WhatsApp confirmation.
		 *
		 * @param bool     $eligible Eligibility.
		 * @param WC_Order $order    Order object.
		 */
		return (bool) apply_filters( 'codwc_order_eligible', $eligible, $order );
	}

	/**
	 * Whether an order is currently marked as confirmed.
	 *
	 * @param WC_Order $order Order object.
	 * @return bool
	 */
	public static function order_confirmed( $order ) {
		return '' !== $order->get_meta( self::META_CONFIRMED_AT );
	}

	/**
	 * Registers the order meta box on both legacy and HPOS screens.
	 */
	public function register_meta_box() {
		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';

		foreach ( array_unique( array( 'shop_order', $screen ) ) as $screen_id ) {
			add_meta_box(
				'codwc-confirm',
				__( 'WhatsApp Confirmation', 'cod-confirm-chat-for-woocommerce' ),
				array( $this, 'render_meta_box' ),
				$screen_id,
				'side',
				'default'
			);
		}
	}

	/**
	 * Renders the meta box.
	 *
	 * @param WP_Post|WC_Order $post_or_order Post object (legacy) or order object (HPOS).
	 */
	public function render_meta_box( $post_or_order ) {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );

		if ( ! $order ) {
			echo '<p>' . esc_html__( 'Order not found.', 'cod-confirm-chat-for-woocommerce' ) . '</p>';
			return;
		}

		if ( ! self::order_eligible( $order ) ) {
			echo '<p>' . esc_html__( 'This order does not use Cash on Delivery.', 'cod-confirm-chat-for-woocommerce' ) . '</p>';
			return;
		}

		$link = self::wa_link( $order );

		if ( '' === $link ) {
			echo '<p>' . esc_html__( 'No phone number on this order.', 'cod-confirm-chat-for-woocommerce' ) . '</p>';
			return;
		}

		$confirmed_at = $order->get_meta( self::META_CONFIRMED_AT );

		echo '<p><strong>' . esc_html__( 'Customer phone:', 'cod-confirm-chat-for-woocommerce' ) . '</strong><br />';
		echo esc_html( $order->get_billing_phone() ) . '</p>';

		echo '<p><a class="button button-primary codwc-send" href="' . esc_attr( $link ) . '" target="_blank" rel="noopener noreferrer">';
		echo esc_html__( 'Send WhatsApp confirmation', 'cod-confirm-chat-for-woocommerce' ) . '</a></p>';

		echo '<details class="codwc-preview"><summary>' . esc_html__( 'Message preview', 'cod-confirm-chat-for-woocommerce' ) . '</summary>';
		echo '<p class="codwc-message">' . esc_html( self::build_message( $order ) ) . '</p></details>';

		if ( $confirmed_at ) {
			$time = strtotime( $confirmed_at );
			/* translators: %s: date and time of confirmation. */
			echo '<p class="codwc-confirmed">✅ ' . esc_html( sprintf( __( 'Confirmed on %s', 'cod-confirm-chat-for-woocommerce' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ) ) ) . '</p>';

			$unconfirm_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=codwc_unconfirm&order_id=' . $order->get_id() ),
				'codwc_unconfirm_' . $order->get_id()
			);
			echo '<p><a class="button" href="' . esc_url( $unconfirm_url ) . '">' . esc_html__( 'Remove confirmation', 'cod-confirm-chat-for-woocommerce' ) . '</a></p>';
		} else {
			$confirm_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=codwc_mark_confirmed&order_id=' . $order->get_id() ),
				'codwc_mark_confirmed_' . $order->get_id()
			);
			echo '<p><a class="button" href="' . esc_url( $confirm_url ) . '">' . esc_html__( 'Mark as confirmed', 'cod-confirm-chat-for-woocommerce' ) . '</a></p>';
		}
	}

	/**
	 * Verifies the current request may act on the given order.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $action   Nonce action suffix.
	 */
	private function verify_request( $order_id, $action ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'cod-confirm-chat-for-woocommerce' ) );
		}
		if ( ! check_admin_referer( 'codwc_' . $action . '_' . $order_id, '_wpnonce', false ) ) {
			wp_die( esc_html__( 'Security check failed.', 'cod-confirm-chat-for-woocommerce' ) );
		}
	}

	/**
	 * Handles the "mark as confirmed" action.
	 */
	public function handle_mark_confirmed() {
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified in verify_request().
		$this->verify_request( $order_id, 'mark_confirmed' );

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wp_die( esc_html__( 'Order not found.', 'cod-confirm-chat-for-woocommerce' ) );
		}

		if ( ! self::order_confirmed( $order ) ) {
			$order->update_meta_data( self::META_PREV_STATUS, $order->get_status() );
			$order->update_meta_data( self::META_CONFIRMED_AT, gmdate( 'Y-m-d H:i:s' ) );
			$order->set_status( 'wa-confirmed' );
			$order->save();

			$settings = self::get_settings();
			if ( 'yes' === $settings['auto_note'] ) {
				/* translators: %s: display name of the user who confirmed the order. */
				$order->add_order_note( sprintf( __( 'Order confirmed via WhatsApp by %s.', 'cod-confirm-chat-for-woocommerce' ), wp_get_current_user()->display_name ) );
			}
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=shop_order' ) );
		exit;
	}

	/**
	 * Handles the "remove confirmation" action.
	 */
	public function handle_unconfirm() {
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified in verify_request().
		$this->verify_request( $order_id, 'unconfirm' );

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wp_die( esc_html__( 'Order not found.', 'cod-confirm-chat-for-woocommerce' ) );
		}

		$prev = $order->get_meta( self::META_PREV_STATUS );
		$order->delete_meta_data( self::META_CONFIRMED_AT );
		$order->delete_meta_data( self::META_PREV_STATUS );
		if ( $prev ) {
			$order->set_status( $prev );
		}
		$order->save();

		$settings = self::get_settings();
		if ( 'yes' === $settings['auto_note'] ) {
			$order->add_order_note( __( 'WhatsApp confirmation removed.', 'cod-confirm-chat-for-woocommerce' ) );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=shop_order' ) );
		exit;
	}

	/**
	 * Adds the WhatsApp column to the orders list.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function order_list_column( $columns ) {
		$settings = self::get_settings();
		if ( 'yes' !== $settings['show_column'] ) {
			return $columns;
		}

		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'order_status' === $key ) {
				$new['codwc_whatsapp'] = __( 'WhatsApp', 'cod-confirm-chat-for-woocommerce' );
			}
		}
		if ( ! isset( $new['codwc_whatsapp'] ) ) {
			$new['codwc_whatsapp'] = __( 'WhatsApp', 'cod-confirm-chat-for-woocommerce' );
		}
		return $new;
	}

	/**
	 * Renders the column content on legacy order screens.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Order post ID.
	 */
	public function order_list_column_content( $column, $post_id ) {
		if ( 'codwc_whatsapp' !== $column ) {
			return;
		}
		$this->render_column_button( wc_get_order( $post_id ) );
	}

	/**
	 * Renders the column content on HPOS order screens.
	 *
	 * @param string   $column Column key.
	 * @param WC_Order $order  Order object.
	 */
	public function order_list_column_content_hpos( $column, $order ) {
		if ( 'codwc_whatsapp' !== $column ) {
			return;
		}
		$this->render_column_button( $order );
	}

	/**
	 * Renders the small WhatsApp button for the orders list.
	 *
	 * @param WC_Order|false $order Order object.
	 */
	private function render_column_button( $order ) {
		if ( ! $order || ! self::order_eligible( $order ) ) {
			echo '—';
			return;
		}

		if ( self::order_confirmed( $order ) ) {
			echo '<span class="codwc-badge codwc-badge-confirmed">✅ ' . esc_html__( 'Confirmed', 'cod-confirm-chat-for-woocommerce' ) . '</span>';
			return;
		}

		$link = self::wa_link( $order );
		if ( '' === $link ) {
			echo '—';
			return;
		}

		echo '<a class="button button-small codwc-send" href="' . esc_attr( $link ) . '" target="_blank" rel="noopener noreferrer">';
		echo esc_html__( 'Confirm', 'cod-confirm-chat-for-woocommerce' ) . '</a>';
	}

	/**
	 * Enqueues admin styles on order screens only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}

		$order_screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		$allowed      = array( 'shop_order', $order_screen, 'woocommerce_page_wc-settings', 'edit-shop_order' );

		if ( ! in_array( $screen->id, $allowed, true ) ) {
			return;
		}

		wp_enqueue_style( 'codwc-admin', CODWC_URL . 'assets/css/admin.css', array(), CODWC_VERSION );
	}

	/**
	 * Adds the settings tab to WooCommerce settings.
	 *
	 * @param array $tabs Existing tabs.
	 * @return array
	 */
	public function settings_tab( $tabs ) {
		$tabs['codwc'] = __( 'WhatsApp Confirmation', 'cod-confirm-chat-for-woocommerce' );
		return $tabs;
	}

	/**
	 * Renders the settings page.
	 */
	public function settings_page() {
		woocommerce_admin_fields( self::settings_fields() );
	}

	/**
	 * Saves the settings.
	 */
	public function settings_save() {
		woocommerce_update_options( self::settings_fields() );
	}

	/**
	 * Settings field definitions.
	 *
	 * @return array
	 */
	private static function settings_fields() {
		$settings = self::get_settings();

		return array(
			array(
				'title' => __( 'WhatsApp confirmation settings', 'cod-confirm-chat-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'codwc_section_start',
			),
			array(
				'title'             => __( 'Default country code', 'cod-confirm-chat-for-woocommerce' ),
				'desc'              => __( 'Used to convert local numbers (for example Egyptian numbers starting with 01) into the international format WhatsApp needs. Digits only, without +.', 'cod-confirm-chat-for-woocommerce' ),
				'id'                => 'codwc_country_code',
				'type'              => 'text',
				'default'           => $settings['country_code'],
				'css'               => 'width:100px;',
				'custom_attributes' => array( 'inputmode' => 'numeric' ),
			),
			array(
				'title'   => __( 'Message template', 'cod-confirm-chat-for-woocommerce' ),
				'desc'    => __( 'Placeholders: {order_number}, {customer_name}, {items}, {total}, {address}, {store_name}', 'cod-confirm-chat-for-woocommerce' ),
				'id'      => 'codwc_message_template',
				'type'    => 'textarea',
				'default' => $settings['message_template'],
				'css'               => 'width:100%;max-width:520px;min-height:180px;',
				'custom_attributes' => array( 'dir' => 'auto' ),
			),
			array(
				'title'   => __( 'Orders list column', 'cod-confirm-chat-for-woocommerce' ),
				'desc'    => __( 'Show a WhatsApp button in the orders list', 'cod-confirm-chat-for-woocommerce' ),
				'id'      => 'codwc_show_column',
				'type'    => 'checkbox',
				'default' => $settings['show_column'],
			),
			array(
				'title'   => __( 'Order notes', 'cod-confirm-chat-for-woocommerce' ),
				'desc'    => __( 'Add an order note when an order is confirmed or unconfirmed', 'cod-confirm-chat-for-woocommerce' ),
				'id'      => 'codwc_auto_note',
				'type'    => 'checkbox',
				'default' => $settings['auto_note'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'codwc_section_end',
			),
		);
	}

	/**
	 * Adds a settings link on the plugins page.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=codwc' ) ) . '">' . esc_html__( 'Settings', 'cod-confirm-chat-for-woocommerce' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}
}
