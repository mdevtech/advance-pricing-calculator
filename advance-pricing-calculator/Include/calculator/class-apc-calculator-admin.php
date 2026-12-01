<?php
/**
 * Formula calculator: admin side (FEAT-01).
 *
 * - Calculators list columns and the Duplicate row action.
 * - Calculator editor (Fields, Formula and Test boxes). The whole config is posted as JSON in one hidden input.
 * - "Price calculator" select in Product data > General.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Calculator_Admin {

	const NONCE_ACTION   = 'apc_calculator_save';
	const NONCE_NAME     = 'apc_calculator_nonce';
	const JSON_FIELD     = 'apc_config_json';
	const DUPLICATE      = 'apc_duplicate_calculator';
	const ERRORS_PREFIX  = 'apc_calc_errors_';
	const PRODUCT_LIMIT  = 200;
	const FORMULA_LENGTH = 60;

	/**
	 * Result of the config check done in wp_insert_post_data, reused in save_post. Post ID => array( config, errors, forced ).
	 *
	 * @var array
	 */
	private static $pending = array();

	/**
	 * Product counts per calculator for the current list page.
	 *
	 * @var array|null
	 */
	private static $product_counts = null;

	/**
	 * Hook up.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		$type = APC_Calculator::POST_TYPE;

		// List screen.
		add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_action_' . self::DUPLICATE, array( __CLASS__, 'duplicate' ) );

		// Editor.
		add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'meta_boxes' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'check_before_save' ), 20, 2 );
		add_action( 'save_post_' . $type, array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'redirect_post_location', array( __CLASS__, 'redirect_location' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'updated_messages' ) );
		add_action( 'admin_notices', array( __CLASS__, 'error_notice' ) );

		// Assets.
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );

		// Product edit screen.
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_field' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product_field' ) );
	}

	/*
	|--------------------------------------------------------------------------
	| List screen
	|--------------------------------------------------------------------------
	*/

	/**
	 * List table columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$out = array();
		if ( isset( $columns['cb'] ) ) {
			$out['cb'] = $columns['cb'];
		}
		$out['title']        = __( 'Title', 'advance-pricing-calculator' );
		$out['apc_fields']   = __( 'Fields', 'advance-pricing-calculator' );
		$out['apc_formula']  = __( 'Formula', 'advance-pricing-calculator' );
		$out['apc_products'] = __( 'Products', 'advance-pricing-calculator' );
		$out['date']         = isset( $columns['date'] ) ? $columns['date'] : __( 'Date', 'advance-pricing-calculator' );
		return $out;
	}

	/**
	 * Column content.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Calculator ID.
	 */
	public static function column_content( $column, $post_id ) {
		if ( ! in_array( $column, array( 'apc_fields', 'apc_formula', 'apc_products' ), true ) ) {
			return;
		}
		$config = APC_Calculator::get_config( $post_id );
		$config = is_array( $config ) ? $config : APC_Calculator::default_config();

		switch ( $column ) {
			case 'apc_fields':
				$count = is_array( $config['fields'] ) ? count( $config['fields'] ) : 0;
				/* translators: %s: number of fields */
				echo esc_html( sprintf( _n( '%s field', '%s fields', $count, 'advance-pricing-calculator' ), number_format_i18n( $count ) ) );
				break;

			case 'apc_formula':
				$formula = trim( preg_replace( '/\s+/', ' ', (string) $config['formula'] ) );
				if ( '' === $formula ) {
					echo '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__( 'No formula', 'advance-pricing-calculator' ) . '</span>';
					break;
				}
				$short = self::truncate( $formula, self::FORMULA_LENGTH );
				echo '<code class="apc-list-formula" title="' . esc_attr( $formula ) . '">' . esc_html( $short ) . '</code>';
				break;

			case 'apc_products':
				$counts = self::product_counts();
				$count  = isset( $counts[ $post_id ] ) ? (int) $counts[ $post_id ] : 0;
				echo esc_html( number_format_i18n( $count ) );
				break;
		}
	}

	/**
	 * Shorten text to a number of characters (multibyte safe).
	 *
	 * @param string $text   Text.
	 * @param int    $length Max characters.
	 * @return string
	 */
	private static function truncate( $text, $length ) {
		if ( function_exists( 'mb_strlen' ) ) {
			return mb_strlen( $text ) > $length ? rtrim( mb_substr( $text, 0, $length - 1 ) ) . "\u{2026}" : $text;
		}
		return strlen( $text ) > $length ? rtrim( substr( $text, 0, $length - 1 ) ) . '...' : $text;
	}

	/**
	 * Number of products per calculator shown on this list page (one grouped COUNT query).
	 *
	 * @return array Calculator ID => count.
	 */
	private static function product_counts() {
		global $wp_query, $wpdb;

		if ( null !== self::$product_counts ) {
			return self::$product_counts;
		}
		self::$product_counts = array();

		$ids = array();
		if ( $wp_query && ! empty( $wp_query->posts ) ) {
			foreach ( $wp_query->posts as $post ) {
				$ids[] = (string) absint( is_object( $post ) ? $post->ID : $post );
			}
		}
		$ids = array_slice( array_filter( array_unique( $ids ) ), 0, 999 );
		if ( empty( $ids ) ) {
			return self::$product_counts;
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%s' ) );
		$sql          = "SELECT pm.meta_value AS calculator_id, COUNT( DISTINCT pm.post_id ) AS total
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			WHERE pm.meta_key = %s
			AND p.post_type = 'product'
			AND p.post_status NOT IN ( 'trash', 'auto-draft' )
			AND pm.meta_value IN ( {$placeholders} )
			GROUP BY pm.meta_value";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- placeholders built above, values prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( array( APC_Calculator::PRODUCT_META ), $ids ) ) );

		foreach ( (array) $rows as $row ) {
			self::$product_counts[ absint( $row->calculator_id ) ] = (int) $row->total;
		}
		return self::$product_counts;
	}

	/**
	 * Add the Duplicate row action.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_actions( $actions, $post ) {
		if ( APC_Calculator::POST_TYPE !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'edit_products' ) ) {
			return $actions;
		}
		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::DUPLICATE,
					'post'   => $post->ID,
				),
				admin_url( 'admin.php' )
			),
			self::DUPLICATE . '_' . $post->ID
		);

		$link = sprintf(
			'<a href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( $url ),
			/* translators: %s: calculator title */
			esc_attr( sprintf( __( 'Duplicate &#8220;%s&#8221;', 'advance-pricing-calculator' ), get_the_title( $post ) ) ),
			esc_html__( 'Duplicate', 'advance-pricing-calculator' )
		);

		// Put Duplicate before Trash.
		$out = array();
		foreach ( $actions as $key => $html ) {
			if ( 'trash' === $key ) {
				$out['apc_duplicate'] = $link;
			}
			$out[ $key ] = $html;
		}
		if ( ! isset( $out['apc_duplicate'] ) ) {
			$out['apc_duplicate'] = $link;
		}
		return $out;
	}

	/**
	 * Duplicate a calculator as a draft and open it.
	 */
	public static function duplicate() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified below.
		check_admin_referer( self::DUPLICATE . '_' . $id );

		$post = $id ? get_post( $id ) : null;
		if ( ! $post || APC_Calculator::POST_TYPE !== $post->post_type ) {
			wp_die( esc_html__( 'Calculator not found.', 'advance-pricing-calculator' ), '', array( 'response' => 404 ) );
		}
		if ( ! current_user_can( 'edit_products' ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to duplicate this calculator.', 'advance-pricing-calculator' ), '', array( 'response' => 403 ) );
		}

		$new_id = wp_insert_post(
			array(
				'post_type'   => APC_Calculator::POST_TYPE,
				'post_status' => 'draft',
				/* translators: %s: original calculator title */
				'post_title'  => sprintf( __( '%s (copy)', 'advance-pricing-calculator' ), $post->post_title ),
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ) );
		}

		$config = APC_Calculator::get_config( $id );
		if ( is_array( $config ) ) {
			APC_Calculator::save_config( $new_id, $config );
		}

		wp_safe_redirect( get_edit_post_link( $new_id, 'raw' ) );
		exit;
	}

	/*
	|--------------------------------------------------------------------------
	| Editor
	|--------------------------------------------------------------------------
	*/

	/**
	 * Title placeholder.
	 *
	 * @param string  $text Placeholder.
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function title_placeholder( $text, $post ) {
		if ( $post && APC_Calculator::POST_TYPE === $post->post_type ) {
			return __( 'Calculator name', 'advance-pricing-calculator' );
		}
		return $text;
	}

	/**
	 * Register the editor boxes.
	 */
	public static function meta_boxes() {
		$type = APC_Calculator::POST_TYPE;
		add_meta_box( 'apc-calc-fields', __( 'Fields', 'advance-pricing-calculator' ), array( __CLASS__, 'box_fields' ), $type, 'normal', 'high' );
		add_meta_box( 'apc-calc-formula', __( 'Formula', 'advance-pricing-calculator' ), array( __CLASS__, 'box_formula' ), $type, 'normal', 'high' );
		add_meta_box( 'apc-calc-test', __( 'Test', 'advance-pricing-calculator' ), array( __CLASS__, 'box_test' ), $type, 'normal', 'default' );
	}

	/**
	 * Fields box. Rows are drawn by admin.js from the JSON below.
	 *
	 * @param WP_Post $post Calculator.
	 */
	public static function box_fields( $post ) {
		$config = APC_Calculator::get_config( $post->ID );
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<input type="hidden" name="<?php echo esc_attr( self::JSON_FIELD ); ?>" id="apc-config-json" value="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" />
		<p class="apc-box-intro"><?php esc_html_e( 'Add the inputs customers fill in on the product page. Use each field name in the formula.', 'advance-pricing-calculator' ); ?></p>
		<div id="apc-fields-undo" class="apc-undo" aria-live="polite"></div>
		<div id="apc-fields-list" class="apc-fields"></div>
		<p class="apc-fields-empty" id="apc-fields-empty" hidden><?php esc_html_e( 'No fields yet. Click "Add field" to start.', 'advance-pricing-calculator' ); ?></p>
		<p class="apc-fields-actions">
			<button type="button" class="button" id="apc-add-field"><?php esc_html_e( 'Add field', 'advance-pricing-calculator' ); ?></button>
		</p>
		<noscript><p class="description"><?php esc_html_e( 'Please enable JavaScript to edit calculators.', 'advance-pricing-calculator' ); ?></p></noscript>
		<?php
	}

	/**
	 * Formula box.
	 *
	 * @param WP_Post $post Calculator.
	 */
	public static function box_formula( $post ) {
		$config = APC_Calculator::get_config( $post->ID );
		?>
		<p class="apc-formula-wrap">
			<label for="apc-formula" class="screen-reader-text"><?php esc_html_e( 'Formula', 'advance-pricing-calculator' ); ?></label>
			<textarea id="apc-formula" class="large-text code apc-formula" rows="3" spellcheck="false" autocomplete="off" aria-describedby="apc-formula-status apc-formula-help"><?php echo esc_textarea( $config['formula'] ); ?></textarea>
		</p>
		<p id="apc-formula-status" class="apc-formula-status" role="status" aria-live="polite"></p>
		<div class="apc-insert">
			<span class="apc-insert__label"><?php esc_html_e( 'Insert:', 'advance-pricing-calculator' ); ?></span>
			<span id="apc-chips-fields" class="apc-insert__group"></span>
			<span id="apc-chips-functions" class="apc-insert__group"></span>
		</div>
		<p id="apc-formula-help" class="description">
			<?php esc_html_e( 'Use numbers, field names, + - * / ^ ( ) and the functions above. "price" is the product or variation price. if( condition, value if true, value if false ) supports < > <= >= == !=.', 'advance-pricing-calculator' ); ?>
		</p>
		<table class="form-table apc-form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="apc-result-label"><?php esc_html_e( 'Result label', 'advance-pricing-calculator' ); ?></label>
				</th>
				<td>
					<input type="text" id="apc-result-label" class="regular-text" value="<?php echo esc_attr( $config['result_label'] ); ?>" />
					<p class="description"><?php esc_html_e( 'Shown before the calculated price on the product page.', 'advance-pricing-calculator' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Test box.
	 */
	public static function box_test() {
		?>
		<p class="apc-box-intro"><?php esc_html_e( 'Try the formula with sample values. These values are saved with the calculator.', 'advance-pricing-calculator' ); ?></p>
		<div id="apc-test-inputs" class="apc-grid apc-test-grid"></div>
		<p id="apc-test-result" class="apc-test-result" role="status" aria-live="polite"></p>
		<?php
	}

	/**
	 * Is this request a calculator editor save with a valid nonce?
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	private static function is_editor_save( $post_id ) {
		if ( ! $post_id || ! isset( $_POST[ self::NONCE_NAME ], $_POST[ self::JSON_FIELD ] ) ) {
			return false;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return false;
		}
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Check the posted config before the post row is written; an invalid calculator never gets published.
	 *
	 * @param array $data    Slashed post data to be saved.
	 * @param array $postarr Raw post array.
	 * @return array
	 */
	public static function check_before_save( $data, $postarr ) {
		if ( APC_Calculator::POST_TYPE !== $data['post_type'] || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return $data;
		}
		$post_id     = isset( $postarr['ID'] ) ? absint( $postarr['ID'] ) : 0;
		$publishing  = in_array( $data['post_status'], array( 'publish', 'future', 'private' ), true );
		$editor_save = self::is_editor_save( $post_id );

		if ( $editor_save ) {
			$raw = json_decode( wp_unslash( $_POST[ self::JSON_FIELD ] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON; every value is sanitized by APC_Calculator::sanitize_config().
			list( $config, $errors ) = APC_Calculator::sanitize_config( is_array( $raw ) ? $raw : array() );
			if ( ! is_array( $raw ) ) {
				array_unshift( $errors, __( 'The calculator settings could not be read. Please try again.', 'advance-pricing-calculator' ) );
			}
		} elseif ( $post_id && $publishing && self::is_list_status_change() ) {
			// Quick Edit / Bulk Edit: check the stored config.
			$stored                  = APC_Calculator::get_config( $post_id );
			list( $config, $errors ) = APC_Calculator::sanitize_config( is_array( $stored ) ? $stored : array() );
			$config                  = null; // Nothing to save.
		} else {
			return $data;
		}

		$forced = false;
		if ( $errors && $publishing ) {
			$data['post_status'] = 'draft';
			$forced              = true;
			if ( 'publish' !== get_post_status( $post_id ) ) {
				$data['post_date_gmt'] = '0000-00-00 00:00:00'; // Keep "Publish immediately" for a draft that was never published.
			}
		}

		self::$pending[ $post_id ] = array(
			'config' => $config,
			'errors' => $errors,
			'forced' => $forced,
		);

		if ( $errors ) {
			set_transient(
				self::ERRORS_PREFIX . get_current_user_id() . '_' . $post_id,
				array(
					'errors' => array_values( array_unique( $errors ) ),
					'forced' => $forced,
				),
				5 * MINUTE_IN_SECONDS
			);
		} else {
			delete_transient( self::ERRORS_PREFIX . get_current_user_id() . '_' . $post_id );
		}

		return $data;
	}

	/**
	 * Quick Edit or Bulk Edit request from the list screen.
	 *
	 * @return bool
	 */
	private static function is_list_status_change() {
		// phpcs:disable WordPress.Security.NonceVerification -- core verifies these requests; read-only check of the action.
		if ( wp_doing_ajax() && isset( $_POST['action'] ) && 'inline-save' === $_POST['action'] ) {
			return true;
		}
		return isset( $_REQUEST['bulk_edit'] );
		// phpcs:enable
	}

	/**
	 * Save the calculator config.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! isset( self::$pending[ $post_id ] ) || ! is_array( self::$pending[ $post_id ]['config'] ) ) {
			return;
		}
		// Nonce and capability were checked in check_before_save(); check again for safety.
		if ( ! self::is_editor_save( $post_id ) ) {
			return;
		}
		APC_Calculator::save_config( $post_id, self::$pending[ $post_id ]['config'] );
	}

	/**
	 * After a forced draft, show "draft updated" instead of "published".
	 *
	 * @param string $location Redirect URL.
	 * @param int    $post_id  Post ID.
	 * @return string
	 */
	public static function redirect_location( $location, $post_id ) {
		if ( isset( self::$pending[ $post_id ] ) && self::$pending[ $post_id ]['forced'] ) {
			$location = add_query_arg( 'message', 10, $location );
		}
		return $location;
	}

	/**
	 * Messages after saving a calculator.
	 *
	 * @param array $messages Messages per post type.
	 * @return array
	 */
	public static function updated_messages( $messages ) {
		$messages[ APC_Calculator::POST_TYPE ] = array(
			0  => '',
			1  => __( 'Calculator updated.', 'advance-pricing-calculator' ),
			2  => __( 'Calculator updated.', 'advance-pricing-calculator' ),
			3  => __( 'Calculator updated.', 'advance-pricing-calculator' ),
			4  => __( 'Calculator updated.', 'advance-pricing-calculator' ),
			5  => __( 'Calculator restored.', 'advance-pricing-calculator' ),
			6  => __( 'Calculator published.', 'advance-pricing-calculator' ),
			7  => __( 'Calculator saved.', 'advance-pricing-calculator' ),
			8  => __( 'Calculator submitted.', 'advance-pricing-calculator' ),
			9  => __( 'Calculator scheduled.', 'advance-pricing-calculator' ),
			10 => __( 'Calculator draft updated.', 'advance-pricing-calculator' ),
		);
		return $messages;
	}

	/**
	 * Show the problems found on the last save.
	 */
	public static function error_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || APC_Calculator::POST_TYPE !== $screen->post_type ) {
			return;
		}
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( ! $post_id ) {
			return;
		}
		$key  = self::ERRORS_PREFIX . get_current_user_id() . '_' . $post_id;
		$data = get_transient( $key );
		if ( ! is_array( $data ) || empty( $data['errors'] ) ) {
			return;
		}
		delete_transient( $key );

		$heading = $data['forced']
			? __( 'The calculator was saved as a draft and not published. Fix these problems, then publish again:', 'advance-pricing-calculator' )
			: __( 'The calculator was saved, but it has problems. Fix them before you publish:', 'advance-pricing-calculator' );
		?>
		<div class="notice notice-error apc-notice">
			<p><strong><?php echo esc_html( $heading ); ?></strong></p>
			<ul>
				<?php foreach ( $data['errors'] as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/*
	|--------------------------------------------------------------------------
	| Assets
	|--------------------------------------------------------------------------
	*/

	/**
	 * Enqueue on the calculator screens and the product edit screen only.
	 */
	public static function enqueue() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$url     = PC_PCALCULATOR_INVOICES_URL . 'assets/calculator/';
		$version = defined( 'PC_PCALCULATOR_VERSION' ) ? PC_PCALCULATOR_VERSION : '1.0.0';

		if ( 'product' === $screen->post_type && 'post' === $screen->base ) {
			wp_enqueue_style( 'apc-calculator-admin', $url . 'admin.css', array(), $version );
			return;
		}
		if ( APC_Calculator::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style( 'apc-calculator-admin', $url . 'admin.css', array(), $version );
		if ( 'post' !== $screen->base ) {
			return; // List screen: CSS only.
		}

		global $post;
		$config = ( $post instanceof WP_Post ) ? APC_Calculator::get_config( $post->ID ) : APC_Calculator::default_config();

		if ( wp_style_is( 'woocommerce_admin_styles', 'registered' ) ) {
			wp_enqueue_style( 'woocommerce_admin_styles' ); // Help tip icon and tooltip look.
		}
		$deps = array( 'jquery', 'jquery-ui-sortable', 'apc-formula' );
		foreach ( array( 'wc-jquery-tiptip', 'jquery-tiptip' ) as $handle ) {
			if ( wp_script_is( $handle, 'registered' ) ) {
				$deps[] = $handle;
				break;
			}
		}

		if ( ! wp_script_is( 'apc-formula', 'registered' ) ) {
			wp_register_script( 'apc-formula', $url . 'apc-formula.js', array(), $version, true );
		}
		wp_add_inline_script( 'apc-formula', 'window.apcFormulaI18n = ' . wp_json_encode( self::formula_i18n() ) . ';', 'before' );
		wp_enqueue_media(); // Image swatches.
		$deps[] = 'media-editor';
		wp_enqueue_script( 'apc-calculator-admin', $url . 'admin.js', $deps, $version, true );

		// Preview URLs of swatch images already in the config.
		$images = array();
		foreach ( (array) $config['fields'] as $field ) {
			if ( empty( $field['options'] ) || ! is_array( $field['options'] ) ) {
				continue;
			}
			foreach ( $field['options'] as $option ) {
				$image_id = ! empty( $option['image'] ) ? absint( $option['image'] ) : 0;
				$src      = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
				if ( $src ) {
					$images[ $image_id ] = $src;
				}
			}
		}

		wp_localize_script(
			'apc-calculator-admin',
			'apcCalcAdmin',
			array(
				'config'   => $config,
				'decimals' => function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2,
				'decSep'   => function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.',
				'thouSep'  => function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',',
				'types'    => array(
					'number'   => __( 'Number', 'advance-pricing-calculator' ),
					'slider'   => __( 'Slider', 'advance-pricing-calculator' ),
					'dropdown' => __( 'Dropdown', 'advance-pricing-calculator' ),
					'radio'    => __( 'Radio buttons', 'advance-pricing-calculator' ),
					'swatch'   => __( 'Image swatches', 'advance-pricing-calculator' ),
					'checkbox' => __( 'Checkbox', 'advance-pricing-calculator' ),
					'hidden'   => __( 'Fixed value', 'advance-pricing-calculator' ),
				),
				'images'   => (object) $images,
				'strings'  => self::editor_i18n(),
			)
		);
	}

	/**
	 * Messages of the JS formula parser (same text as the PHP parser).
	 *
	 * @return array
	 */
	private static function formula_i18n() {
		return array(
			/* translators: %s: character */
			'badChar'          => __( 'Character "%s" is not allowed in the formula.', 'advance-pricing-calculator' ),
			/* translators: %s: missing character */
			'missing'          => __( 'Missing "%s" in the formula.', 'advance-pricing-calculator' ),
			'divZero'          => __( 'Division by zero.', 'advance-pricing-calculator' ),
			'early'            => __( 'The formula ends too early.', 'advance-pricing-calculator' ),
			/* translators: %s: field name */
			'unknownField'     => __( 'Unknown field "%s".', 'advance-pricing-calculator' ),
			/* translators: %s: unexpected text in the formula */
			'unexpected'       => __( 'Unexpected "%s" in the formula.', 'advance-pricing-calculator' ),
			/* translators: %s: function name */
			'unknownFunc'      => __( 'Unknown function "%s".', 'advance-pricing-calculator' ),
			/* translators: %s: function name */
			'argCount'         => __( 'Wrong number of values in %s().', 'advance-pricing-calculator' ),
			'sqrtNeg'          => __( 'Square root of a negative number.', 'advance-pricing-calculator' ),
			'empty'            => __( 'The formula is empty.', 'advance-pricing-calculator' ),
			'nan'              => __( 'The formula result is not a number.', 'advance-pricing-calculator' ),
			/* translators: %s: variable name */
			'unknownFieldList' => __( 'Unknown field "%s". Use one of the field names listed.', 'advance-pricing-calculator' ),
		);
	}

	/**
	 * Editor strings.
	 *
	 * @return array
	 */
	private static function editor_i18n() {
		return array(
			'label'          => __( 'Label', 'advance-pricing-calculator' ),
			'labelTip'       => __( 'Shown to customers next to the input.', 'advance-pricing-calculator' ),
			'name'           => __( 'Name', 'advance-pricing-calculator' ),
			'nameTip'        => __( 'Used in the formula. Letters, numbers and _ only, starting with a letter. Filled in from the label until you change it.', 'advance-pricing-calculator' ),
			'type'           => __( 'Type', 'advance-pricing-calculator' ),
			'typeTip'        => __( 'Number: free input. Slider: range between min and max. Dropdown, Radio buttons, Image swatches: customer picks one option with its own value (swatches show an image). Checkbox: adds a value when ticked. Fixed value: a constant the customer does not see.', 'advance-pricing-calculator' ),
			'unit'           => __( 'Unit', 'advance-pricing-calculator' ),
			'unitTip'        => __( 'Optional text after the input, for example m, cm or kg.', 'advance-pricing-calculator' ),
			'min'            => __( 'Min', 'advance-pricing-calculator' ),
			'max'            => __( 'Max', 'advance-pricing-calculator' ),
			'step'           => __( 'Step', 'advance-pricing-calculator' ),
			'stepTip'        => __( 'Allowed increment, for example 0.1. Leave empty for any value.', 'advance-pricing-calculator' ),
			'default'        => __( 'Default', 'advance-pricing-calculator' ),
			'defaultTip'     => __( 'Value filled in when the page loads. Leave empty for a blank input.', 'advance-pricing-calculator' ),
			'required'       => __( 'Required', 'advance-pricing-calculator' ),
			'requiredTip'    => __( 'Customers must fill this in before adding to cart.', 'advance-pricing-calculator' ),
			'checkedValue'   => __( 'Value when ticked', 'advance-pricing-calculator' ),
			'checkedTip'     => __( 'Used in the formula when the box is ticked; 0 when not ticked. Empty = 1.', 'advance-pricing-calculator' ),
			'fixedValue'     => __( 'Value', 'advance-pricing-calculator' ),
			'fixedTip'       => __( 'Constant used in the formula, for example a setup fee. Not shown to customers.', 'advance-pricing-calculator' ),
			'options'        => __( 'Options', 'advance-pricing-calculator' ),
			'optionLabel'    => __( 'Option label', 'advance-pricing-calculator' ),
			'optionValue'    => __( 'Price / value', 'advance-pricing-calculator' ),
			'optionValueTip' => __( 'Number used in the formula when this option is chosen.', 'advance-pricing-calculator' ),
			'optionPercent'  => __( 'Percent (%)', 'advance-pricing-calculator' ),
			'optionPctTip'   => __( 'Percentage of the formula total added when this option is chosen, for example 10. Use a minus sign for a discount.', 'advance-pricing-calculator' ),
			'optionImage'    => __( 'Image', 'advance-pricing-calculator' ),
			'chooseImage'    => __( 'Choose image', 'advance-pricing-calculator' ),
			'changeImage'    => __( 'Change', 'advance-pricing-calculator' ),
			'removeImage'    => __( 'Remove image', 'advance-pricing-calculator' ),
			'mediaTitle'     => __( 'Swatch image', 'advance-pricing-calculator' ),
			'mediaButton'    => __( 'Use this image', 'advance-pricing-calculator' ),
			'priceMode'      => __( 'Price type', 'advance-pricing-calculator' ),
			'priceModeTip'   => __( 'Value in formula: the number is used where the field name appears in the formula. Percent of total: the number is a percentage added to the formula result; do not use the field name in the formula.', 'advance-pricing-calculator' ),
			'modeValue'      => __( 'Value in formula', 'advance-pricing-calculator' ),
			'modePercent'    => __( 'Percent of total', 'advance-pricing-calculator' ),
			'checkedPercent' => __( 'Percent when ticked', 'advance-pricing-calculator' ),
			'checkedPctTip'  => __( 'Percentage of the formula total added when the box is ticked, for example 5.', 'advance-pricing-calculator' ),
			/* translators: %s: field name */
			'percentInFormula' => __( '"%s" adds a percentage of the total, so it cannot be used in the formula.', 'advance-pricing-calculator' ),
			'addOption'      => __( 'Add option', 'advance-pricing-calculator' ),
			'removeOption'   => __( 'Remove option', 'advance-pricing-calculator' ),
			'noOptions'      => __( 'No options yet.', 'advance-pricing-calculator' ),
			'remove'         => __( 'Remove', 'advance-pricing-calculator' ),
			/* translators: %s: field label */
			'removeField'    => __( 'Remove field %s', 'advance-pricing-calculator' ),
			'moveUp'         => __( 'Move up', 'advance-pricing-calculator' ),
			'moveDown'       => __( 'Move down', 'advance-pricing-calculator' ),
			'drag'           => __( 'Drag to reorder', 'advance-pricing-calculator' ),
			'noLabel'        => __( '(no label)', 'advance-pricing-calculator' ),
			/* translators: %s: field label */
			'removed'        => __( 'Field "%s" removed.', 'advance-pricing-calculator' ),
			'undo'           => __( 'Undo', 'advance-pricing-calculator' ),
			'nameEmpty'      => __( 'Enter a name.', 'advance-pricing-calculator' ),
			'nameInvalid'    => __( 'Use letters, numbers and _ only, and start with a letter.', 'advance-pricing-calculator' ),
			'nameReserved'   => __( 'This name is reserved. Choose another one.', 'advance-pricing-calculator' ),
			'nameDuplicate'  => __( 'This name is already used by another field.', 'advance-pricing-calculator' ),
			'valid'          => __( 'Formula is valid.', 'advance-pricing-calculator' ),
			'enterFormula'   => __( 'Enter a formula, for example Width * Height * price.', 'advance-pricing-calculator' ),
			'fieldNamesBad'  => __( 'Fix the field names marked in red.', 'advance-pricing-calculator' ),
			'noFieldsChips'  => __( 'Add fields to insert their names.', 'advance-pricing-calculator' ),
			'priceInput'     => __( 'price (product price)', 'advance-pricing-calculator' ),
			'priceTip'       => __( 'The product or variation price used for "price" in the formula.', 'advance-pricing-calculator' ),
			'choose'         => __( 'Choose an option', 'advance-pricing-calculator' ),
			'ticked'         => __( 'Ticked', 'advance-pricing-calculator' ),
			'test'           => __( 'Test:', 'advance-pricing-calculator' ),
			'result'         => __( 'Result:', 'advance-pricing-calculator' ),
			'fixFormula'     => __( 'Fix the formula to see a test result.', 'advance-pricing-calculator' ),
			'negative'       => __( 'Negative results are shown to customers as 0.', 'advance-pricing-calculator' ),
			'noTestFields'   => __( 'Add fields to test the formula.', 'advance-pricing-calculator' ),
			'conditions'      => __( 'Conditions', 'advance-pricing-calculator' ),
			'conditionsTip'   => __( 'Show this field only when fields above it have certain values. A hidden field is not required, is not shown in the cart, and counts as its default (number, slider) or 0 in the formula.', 'advance-pricing-calculator' ),
			'condShowOne'     => __( 'Show this field only when this condition matches:', 'advance-pricing-calculator' ),
			'condShowWhen'    => __( 'Show this field only when', 'advance-pricing-calculator' ),
			'condAll'         => __( 'all conditions match', 'advance-pricing-calculator' ),
			'condAny'         => __( 'any condition matches', 'advance-pricing-calculator' ),
			'condField'       => __( 'Field', 'advance-pricing-calculator' ),
			'condOp'          => __( 'Condition', 'advance-pricing-calculator' ),
			'condValue'       => __( 'Value', 'advance-pricing-calculator' ),
			'opIs'            => __( 'is', 'advance-pricing-calculator' ),
			'opNot'           => __( 'is not', 'advance-pricing-calculator' ),
			'opGt'            => __( 'is more than', 'advance-pricing-calculator' ),
			'opLt'            => __( 'is less than', 'advance-pricing-calculator' ),
			'notTicked'       => __( 'Not ticked', 'advance-pricing-calculator' ),
			'addCondition'    => __( 'Add condition', 'advance-pricing-calculator' ),
			'removeCondition' => __( 'Remove condition', 'advance-pricing-calculator' ),
			'condAbove'       => __( 'Choose a field above this one. Conditions can only use fields higher in the list.', 'advance-pricing-calculator' ),
			'condNoFields'    => __( 'Conditions can use the fields above this one.', 'advance-pricing-calculator' ),
		);
	}

	/*
	|--------------------------------------------------------------------------
	| Product edit screen
	|--------------------------------------------------------------------------
	*/

	/**
	 * "Price calculator" select in Product data > General (simple and variable; hidden for Measurement products).
	 */
	public static function product_field() {
		global $post;
		if ( ! $post ) {
			return;
		}
		$current = absint( get_post_meta( $post->ID, APC_Calculator::PRODUCT_META, true ) );

		$ids = get_posts(
			array(
				'post_type'              => APC_Calculator::POST_TYPE,
				'post_status'            => 'publish',
				'numberposts'            => self::PRODUCT_LIMIT,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
				'suppress_filters'       => false,
			)
		);

		$options = array( '' => __( 'None', 'advance-pricing-calculator' ) );
		foreach ( $ids as $id ) {
			$options[ $id ] = self::calculator_title( $id );
		}
		// Keep a saved calculator selectable when it is not published (or beyond the limit).
		if ( $current && ! isset( $options[ $current ] ) && APC_Calculator::POST_TYPE === get_post_type( $current ) ) {
			$status = get_post_status_object( get_post_status( $current ) );
			/* translators: 1: calculator title, 2: post status */
			$options[ $current ] = 'publish' === get_post_status( $current ) ? self::calculator_title( $current ) : sprintf( __( '%1$s (%2$s)', 'advance-pricing-calculator' ), self::calculator_title( $current ), $status ? $status->label : get_post_status( $current ) );
		}

		echo '<div class="options_group hide_if_price_calculator hide_if_grouped hide_if_external apc-product-calculator">';
		woocommerce_wp_select(
			array(
				'id'          => APC_Calculator::PRODUCT_META,
				'label'       => __( 'Price calculator', 'advance-pricing-calculator' ),
				'options'     => $options,
				'value'       => $current ? (string) $current : '',
				'desc_tip'    => true,
				'description' => __( 'Shows this calculator on the product page and uses its formula for the price.', 'advance-pricing-calculator' ),
			)
		);
		printf(
			'<p class="form-field apc-product-calculator__links"><a href="%1$s">%2$s</a></p>',
			esc_url( admin_url( 'edit.php?post_type=' . APC_Calculator::POST_TYPE ) ),
			esc_html__( 'Manage calculators', 'advance-pricing-calculator' )
		);
		echo '</div>';
	}

	/**
	 * Calculator title or a fallback.
	 *
	 * @param int $id Calculator ID.
	 * @return string
	 */
	private static function calculator_title( $id ) {
		$title = get_the_title( $id );
		/* translators: %d: calculator ID */
		return '' !== $title ? $title : sprintf( __( 'Calculator #%d', 'advance-pricing-calculator' ), $id );
	}

	/**
	 * Save the product's calculator. WooCommerce has verified the product nonce and capability before this hook runs.
	 *
	 * @param int $post_id Product ID.
	 */
	public static function save_product_field( $post_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by WooCommerce (woocommerce_meta_nonce) before woocommerce_process_product_meta.
		if ( ! isset( $_POST[ APC_Calculator::PRODUCT_META ] ) || ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}
		$id = absint( wp_unslash( $_POST[ APC_Calculator::PRODUCT_META ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $id && APC_Calculator::POST_TYPE !== get_post_type( $id ) ) {
			$id = 0;
		}
		if ( $id ) {
			update_post_meta( $post_id, APC_Calculator::PRODUCT_META, $id );
		} else {
			delete_post_meta( $post_id, APC_Calculator::PRODUCT_META );
		}
	}
}

APC_Calculator_Admin::init();
