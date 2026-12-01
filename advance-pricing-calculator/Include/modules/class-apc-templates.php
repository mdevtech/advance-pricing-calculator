<?php
/**
 * Calculator templates, import / export and the guided setup checklist (FEAT-04, GAP-05, FEAT-09).
 *
 * - Price Calculators > Templates: library of ready-made calculators (templates/library/templates.json).
 *   "Use template" creates a draft calculator and opens it in the editor.
 * - Price Calculators > Import / Export: JSON export (row action, bulk action, "Export all") and import as drafts.
 * - Calculators list: "Get your calculator live" checklist card (dismissible per user).
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/apc-templates-strings.php';

/**
 * Template library, import / export and setup checklist.
 */
class APC_Templates {

	const CAP             = 'edit_products';
	const PAGE_TEMPLATES  = 'apc-templates';
	const PAGE_IMPORT     = 'apc-import-export';
	const USE_ACTION      = 'apc_use_template';
	const EXPORT_ACTION   = 'apc_export_calculators';
	const IMPORT_ACTION   = 'apc_import_calculators';
	const DISMISS_ACTION  = 'apc_dismiss_checklist';
	const BULK_EXPORT     = 'apc_export';
	const META_DISMISSED  = 'apc_checklist_dismissed';
	const META_PREVIEWED  = 'apc_checklist_previewed';
	const META_CALC_SEEN  = '_apc_previewed';
	const META_TEMPLATE   = '_apc_template';
	const RESULT_PREFIX   = 'apc_import_result_';
	const EXPORT_FORMAT   = 1;
	const MAX_IMPORT_SIZE = 1048576; // 1 MB.
	const MAX_CALCULATORS = 200;

	/**
	 * Loaded template library.
	 *
	 * @var array|null
	 */
	private static $library = null;

	/**
	 * Hook up.
	 */
	public static function init() {
		// Front end (any request): remember that an admin has seen a calculator on a product page.
		add_action( 'apc_calculator_after_total', array( __CLASS__, 'mark_previewed' ), 10, 1 );

		if ( ! is_admin() ) {
			return;
		}
		$type = APC_Calculator::POST_TYPE;

		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );

		// Templates.
		add_action( 'admin_post_' . self::USE_ACTION, array( __CLASS__, 'use_template' ) );
		add_action( 'admin_notices', array( __CLASS__, 'template_notice' ) );

		// Export / import.
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 20, 2 );
		add_filter( 'bulk_actions-edit-' . $type, array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-' . $type, array( __CLASS__, 'handle_bulk_export' ), 10, 3 );
		add_action( 'admin_post_' . self::EXPORT_ACTION, array( __CLASS__, 'export_request' ) );
		add_action( 'admin_post_' . self::IMPORT_ACTION, array( __CLASS__, 'import_request' ) );

		// Checklist.
		add_filter( 'views_edit-' . $type, array( __CLASS__, 'checklist' ) );
		add_action( 'admin_post_' . self::DISMISS_ACTION, array( __CLASS__, 'dismiss_checklist' ) );
		add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'progress_meta_box' ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Menu + assets
	|--------------------------------------------------------------------------
	*/

	/**
	 * Parent menu slug (the calculators list).
	 *
	 * @return string
	 */
	private static function parent_slug() {
		return 'edit.php?post_type=' . APC_Calculator::POST_TYPE;
	}

	/**
	 * Admin page URL.
	 *
	 * @param string $page Page slug.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function page_url( $page, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( self::parent_slug() ) );
	}

	/**
	 * Submenus under Price Calculators.
	 */
	public static function menu() {
		add_submenu_page(
			self::parent_slug(),
			__( 'Calculator templates', 'advance-pricing-calculator' ),
			__( 'Templates', 'advance-pricing-calculator' ),
			self::CAP,
			self::PAGE_TEMPLATES,
			array( __CLASS__, 'render_templates_page' )
		);
		add_submenu_page(
			self::parent_slug(),
			__( 'Import / Export calculators', 'advance-pricing-calculator' ),
			__( 'Import / Export', 'advance-pricing-calculator' ),
			self::CAP,
			self::PAGE_IMPORT,
			array( __CLASS__, 'render_import_page' )
		);
	}

	/**
	 * Is the current admin screen one of ours.
	 *
	 * @param string $page Page slug.
	 * @return bool
	 */
	private static function is_page( $page ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && false !== strpos( (string) $screen->id, $page );
	}

	/**
	 * Assets on the templates page, the import page and the calculators list.
	 */
	public static function enqueue() {
		$screen = get_current_screen();
		if ( ! $screen || ! current_user_can( self::CAP ) ) {
			return;
		}
		$is_list      = ( 'edit-' . APC_Calculator::POST_TYPE === $screen->id );
		$is_editor    = ( 'post' === $screen->base && APC_Calculator::POST_TYPE === $screen->post_type );
		$is_templates = self::is_page( self::PAGE_TEMPLATES );
		$is_import    = self::is_page( self::PAGE_IMPORT );
		if ( ! $is_list && ! $is_editor && ! $is_templates && ! $is_import ) {
			return;
		}

		$url     = PC_PCALCULATOR_INVOICES_URL . 'assets/modules/';
		$version = defined( 'PC_PCALCULATOR_VERSION' ) ? PC_PCALCULATOR_VERSION : '1.0.0';
		$css_ver = (string) @filemtime( PC_PCALCULATOR_INVOICES_DIR . 'assets/modules/templates.css' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- cache-buster only.
		wp_enqueue_style( 'apc-templates', $url . 'templates.css', array( 'dashicons' ), $version . ( $css_ver ? '.' . $css_ver : '' ) );

		if ( $is_import || $is_editor ) {
			return; // CSS only.
		}

		$js_ver = (string) @filemtime( PC_PCALCULATOR_INVOICES_DIR . 'assets/modules/templates.js' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- cache-buster only.
		$deps   = array( 'wp-i18n' );
		if ( $is_templates ) {
			if ( ! wp_script_is( 'apc-formula', 'registered' ) ) {
				wp_register_script( 'apc-formula', PC_PCALCULATOR_INVOICES_URL . 'assets/calculator/apc-formula.js', array(), $version, true );
			}
			$deps[] = 'apc-formula';
		}
		wp_enqueue_script( 'apc-templates', $url . 'templates.js', $deps, $version . ( $js_ver ? '.' . $js_ver : '' ), true );
		wp_set_script_translations( 'apc-templates', 'advance-pricing-calculator', PC_PCALCULATOR_INVOICES_DIR . 'languages' );

		$data = array(
			'titleActions' => array(),
			'money'        => array(
				'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				'format'   => get_woocommerce_price_format(),
				'decimals' => wc_get_price_decimals(),
				'dec'      => wc_get_price_decimal_separator(),
				'thou'     => wc_get_price_thousand_separator(),
			),
		);
		if ( $is_list ) {
			$data['titleActions'] = array(
				array(
					'url'   => self::page_url( self::PAGE_TEMPLATES ),
					'label' => __( 'Start from template', 'advance-pricing-calculator' ),
				),
				array(
					'url'   => self::page_url( self::PAGE_IMPORT ),
					'label' => __( 'Import', 'advance-pricing-calculator' ),
				),
			);
		}
		wp_add_inline_script( 'apc-templates', 'window.apcTemplates = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/*
	|--------------------------------------------------------------------------
	| Template library (FEAT-04)
	|--------------------------------------------------------------------------
	*/

	/**
	 * All templates (shipped JSON, filterable).
	 *
	 * @return array List of templates with id, name, category, icon, badge, description, config.
	 */
	public static function library() {
		if ( null !== self::$library ) {
			return self::$library;
		}
		$file = PC_PCALCULATOR_INVOICES_DIR . 'templates/library/templates.json';
		$raw  = array();
		if ( is_readable( $file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			$raw = json_decode( (string) file_get_contents( $file ), true );
		}

		/**
		 * Filters the calculator template library.
		 *
		 * @since 1.2.0
		 * @param array $raw Templates (each: id, name, category, icon, badge, description, config).
		 */
		$raw = apply_filters( 'apc_template_library', is_array( $raw ) ? $raw : array() );

		self::$library = array();
		foreach ( (array) $raw as $t ) {
			if ( ! is_array( $t ) || empty( $t['id'] ) || empty( $t['name'] ) || empty( $t['config'] ) || ! is_array( $t['config'] ) ) {
				continue;
			}
			$id                   = sanitize_key( $t['id'] );
			self::$library[ $id ] = array(
				'id'          => $id,
				'name'        => self::tr( $t['name'] ),
				'category'    => isset( $t['category'] ) ? self::tr( $t['category'] ) : '',
				'icon'        => ( isset( $t['icon'] ) && preg_match( '/^dashicons-[a-z0-9-]+$/', $t['icon'] ) ) ? $t['icon'] : 'dashicons-calculator',
				'badge'       => isset( $t['badge'] ) ? self::tr( $t['badge'] ) : '',
				'description' => isset( $t['description'] ) ? self::tr( $t['description'] ) : '',
				'config'      => self::translate_config( $t['config'] ),
			);
		}
		return self::$library;
	}

	/**
	 * Translate a library text (the strings are listed in apc-templates-strings.php).
	 *
	 * @param mixed $text Text from the JSON file.
	 * @return string
	 */
	private static function tr( $text ) {
		$text = is_scalar( $text ) ? (string) $text : '';
		// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction, WordPress.WP.I18n.NonSingularStringLiteralText -- texts listed in apc-templates-strings.php.
		return '' === $text ? '' : translate( $text, 'advance-pricing-calculator' );
	}

	/**
	 * Translate the labels, units and option labels of a template config.
	 *
	 * @param array $config Raw template config.
	 * @return array
	 */
	private static function translate_config( $config ) {
		if ( isset( $config['result_label'] ) ) {
			$config['result_label'] = self::tr( $config['result_label'] );
		}
		if ( isset( $config['fields'] ) && is_array( $config['fields'] ) ) {
			foreach ( $config['fields'] as $i => $f ) {
				if ( ! is_array( $f ) ) {
					continue;
				}
				foreach ( array( 'label', 'unit' ) as $key ) {
					if ( isset( $f[ $key ] ) ) {
						$config['fields'][ $i ][ $key ] = self::tr( $f[ $key ] );
					}
				}
				if ( isset( $f['options'] ) && is_array( $f['options'] ) ) {
					foreach ( $f['options'] as $j => $o ) {
						if ( is_array( $o ) && isset( $o['label'] ) ) {
							$config['fields'][ $i ]['options'][ $j ]['label'] = self::tr( $o['label'] );
						}
					}
				}
			}
		}
		return $config;
	}

	/**
	 * Categories in library order.
	 *
	 * @return array
	 */
	private static function categories() {
		$out = array();
		foreach ( self::library() as $t ) {
			if ( '' !== $t['category'] && ! in_array( $t['category'], $out, true ) ) {
				$out[] = $t['category'];
			}
		}
		return $out;
	}

	/**
	 * Lower-case text for the live search.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text );
	}

	/**
	 * Templates screen.
	 */
	public static function render_templates_page() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'advance-pricing-calculator' ) );
		}
		$templates = self::library();
		$total     = count( $templates );
		?>
		<div class="wrap apc-tpl">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Find a calculator for your business', 'advance-pricing-calculator' ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . APC_Calculator::POST_TYPE ) ); ?>" class="page-title-action"><?php esc_html_e( 'Start from scratch', 'advance-pricing-calculator' ); ?></a>
			<hr class="wp-header-end">
			<p class="apc-tpl__intro"><?php esc_html_e( 'Choose your store type; fields and formula are set up for you. Each template creates a draft calculator that you can change before you publish it.', 'advance-pricing-calculator' ); ?></p>

			<?php if ( ! $templates ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'The template library could not be loaded.', 'advance-pricing-calculator' ); ?></p></div>
			<?php else : ?>
				<div class="apc-tpl__toolbar hide-if-no-js">
					<div class="apc-tpl__filters" role="group" aria-label="<?php esc_attr_e( 'Filter templates by category', 'advance-pricing-calculator' ); ?>">
						<button type="button" class="button button-primary apc-tpl__filter" data-category="" aria-pressed="true"><?php esc_html_e( 'All', 'advance-pricing-calculator' ); ?></button>
						<?php foreach ( self::categories() as $category ) : ?>
							<button type="button" class="button apc-tpl__filter" data-category="<?php echo esc_attr( $category ); ?>" aria-pressed="false"><?php echo esc_html( $category ); ?></button>
						<?php endforeach; ?>
					</div>
					<div class="apc-tpl__search">
						<label class="screen-reader-text" for="apc-tpl-search"><?php esc_html_e( 'Search templates', 'advance-pricing-calculator' ); ?></label>
						<input type="search" id="apc-tpl-search" class="apc-tpl__search-input" placeholder="<?php esc_attr_e( 'Search templates…', 'advance-pricing-calculator' ); ?>" autocomplete="off">
					</div>
				</div>
				<p class="apc-tpl__count" id="apc-tpl-count" aria-live="polite">
					<?php
					/* translators: %s: number of templates */
					echo esc_html( sprintf( _n( '%s template', '%s templates', $total, 'advance-pricing-calculator' ), number_format_i18n( $total ) ) );
					?>
				</p>

				<div class="apc-tpl__grid">
					<?php foreach ( $templates as $t ) : ?>
						<?php self::render_card( $t ); ?>
					<?php endforeach; ?>
				</div>
				<p class="apc-tpl__empty" hidden><?php esc_html_e( 'No templates match your search.', 'advance-pricing-calculator' ); ?></p>

				<?php foreach ( $templates as $t ) : ?>
					<template id="apc-tpl-preview-<?php echo esc_attr( $t['id'] ); ?>"><?php self::render_preview( $t ); ?></template>
				<?php endforeach; ?>

				<dialog class="apc-tpl-modal" id="apc-tpl-modal" aria-labelledby="apc-tpl-modal-title">
					<div class="apc-tpl-modal__header">
						<h2 class="apc-tpl-modal__title" id="apc-tpl-modal-title"></h2>
						<button type="button" class="apc-tpl-modal__close" data-apc-close>
							<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
							<span class="screen-reader-text"><?php esc_html_e( 'Close preview', 'advance-pricing-calculator' ); ?></span>
						</button>
					</div>
					<div class="apc-tpl-modal__body"></div>
					<div class="apc-tpl-modal__footer">
						<button type="button" class="button" data-apc-close><?php esc_html_e( 'Close', 'advance-pricing-calculator' ); ?></button>
						<?php self::use_form( '', 'apc-tpl-modal__use' ); ?>
					</div>
				</dialog>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * "Use template" form (POST + nonce).
	 *
	 * @param string $template_id Template ID ('' = filled in by the preview script).
	 * @param string $css_class   Extra form class.
	 * @param string $name        Template name for the accessible label.
	 */
	private static function use_form( $template_id, $css_class = '', $name = '' ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="apc-tpl__use <?php echo esc_attr( $css_class ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::USE_ACTION ); ?>">
			<input type="hidden" name="template" value="<?php echo esc_attr( $template_id ); ?>">
			<?php wp_nonce_field( self::USE_ACTION, '_apc_nonce', false ); ?>
			<button type="submit" class="button button-primary"
				<?php
				if ( '' !== $name ) {
					/* translators: %s: template name */
					echo ' aria-label="' . esc_attr( sprintf( __( 'Use template: %s', 'advance-pricing-calculator' ), $name ) ) . '"';
				}
				?>
			><?php esc_html_e( 'Use template', 'advance-pricing-calculator' ); ?></button>
		</form>
		<?php
	}

	/**
	 * One template card.
	 *
	 * @param array $t Template.
	 */
	private static function render_card( $t ) {
		$formula = trim( preg_replace( '/\s+/', ' ', isset( $t['config']['formula'] ) ? (string) $t['config']['formula'] : '' ) );
		$search  = self::lower( implode( ' ', array( $t['name'], $t['description'], $t['category'], $t['badge'] ) ) );
		$title   = 'apc-tpl-name-' . $t['id'];
		?>
		<?php $image = self::image_url( $t ); ?>
		<div class="apc-tpl-card<?php echo '' !== $image ? ' apc-tpl-card--image' : ''; ?>" data-category="<?php echo esc_attr( $t['category'] ); ?>" data-search="<?php echo esc_attr( $search ); ?>" role="group" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<?php if ( '' !== $image ) : ?>
				<img class="apc-tpl-card__bg" src="<?php echo esc_url( $image ); ?>" alt="" width="640" height="400" loading="lazy" decoding="async" />
				<?php if ( '' !== $t['badge'] ) : ?>
					<span class="apc-tpl-card__badge"><?php echo esc_html( $t['badge'] ); ?></span>
				<?php endif; ?>
			<?php else : ?>
			<div class="apc-tpl-card__head">
				<span class="dashicons <?php echo esc_attr( $t['icon'] ); ?> apc-tpl-card__icon" aria-hidden="true"></span>
				<?php if ( '' !== $t['badge'] ) : ?>
					<span class="apc-tpl-card__badge"><?php echo esc_html( $t['badge'] ); ?></span>
				<?php endif; ?>
			</div>
			<?php endif; ?>
			<div class="apc-tpl-card__body">
				<h2 class="apc-tpl-card__name" id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $t['name'] ); ?></h2>
				<div class="apc-tpl-card__more"><div class="apc-tpl-card__more-inner">
					<?php if ( '' !== $t['description'] ) : ?>
						<p class="apc-tpl-card__desc"><?php echo esc_html( $t['description'] ); ?></p>
					<?php endif; ?>
					<code class="apc-tpl-card__formula" title="<?php echo esc_attr( $formula ); ?>"><?php echo esc_html( $formula ); ?></code>
					<div class="apc-tpl-card__actions">
						<button type="button" class="button apc-tpl-card__preview hide-if-no-js" data-template="<?php echo esc_attr( $t['id'] ); ?>" data-name="<?php echo esc_attr( $t['name'] ); ?>" aria-haspopup="dialog"
							<?php /* translators: %s: template name */ ?>
							aria-label="<?php echo esc_attr( sprintf( __( 'Preview: %s', 'advance-pricing-calculator' ), $t['name'] ) ); ?>"><?php esc_html_e( 'Preview', 'advance-pricing-calculator' ); ?></button>
						<?php self::use_form( $t['id'], '', $t['name'] ); ?>
					</div>
				</div></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Card image URL for a template (bundled WebP named after the template ID), or '' to fall back to the icon.
	 *
	 * @param array $t Template.
	 * @return string
	 */
	private static function image_url( $t ) {
		// One bundled image per template: assets/modules/template-images/<template id>.webp.
		$file = (string) $t['id'];
		$file = (string) apply_filters( 'apc_template_image', $file, $t );
		if ( '' === $file ) {
			return '';
		}
		if ( preg_match( '#^https?://#', $file ) ) {
			return $file;
		}
		$file = sanitize_file_name( $file );
		if ( ! file_exists( PC_PCALCULATOR_INVOICES_DIR . 'assets/modules/template-images/' . $file . '.webp' ) ) {
			return '';
		}
		return PC_PCALCULATOR_INVOICES_URL . 'assets/modules/template-images/' . $file . '.webp';
	}

	/**
	 * Field type label.
	 *
	 * @param string $type Type.
	 * @return string
	 */
	private static function type_label( $type ) {
		$labels = array(
			'number'   => __( 'Number', 'advance-pricing-calculator' ),
			'slider'   => __( 'Slider', 'advance-pricing-calculator' ),
			'dropdown' => __( 'Dropdown', 'advance-pricing-calculator' ),
			'radio'    => __( 'Radio buttons', 'advance-pricing-calculator' ),
			'swatch'   => __( 'Image swatches', 'advance-pricing-calculator' ),
			'checkbox' => __( 'Checkbox', 'advance-pricing-calculator' ),
			'hidden'   => __( 'Fixed value', 'advance-pricing-calculator' ),
		);
		return isset( $labels[ $type ] ) ? $labels[ $type ] : $type;
	}

	/**
	 * Number for display.
	 *
	 * @param mixed $value Number.
	 * @return string
	 */
	private static function num( $value ) {
		if ( '' === $value || null === $value ) {
			return '';
		}
		$value    = (float) $value;
		$decimals = ( floor( $value ) == $value ) ? 0 : min( 6, strlen( substr( strrchr( rtrim( sprintf( '%.6F', $value ), '0' ), '.' ), 1 ) ) ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- float compare.
		return number_format_i18n( $value, $decimals );
	}

	/**
	 * Details column of the preview table.
	 *
	 * @param array $f Field.
	 * @return string Plain text.
	 */
	private static function field_details( $f ) {
		switch ( $f['type'] ) {
			case 'dropdown':
				$parts = array();
				foreach ( $f['options'] as $o ) {
					/* translators: 1: option label, 2: option value */
					$parts[] = sprintf( __( '%1$s (%2$s)', 'advance-pricing-calculator' ), $o['label'], self::num( $o['value'] ) );
				}
				return implode( ', ', $parts );
			case 'hidden':
				/* translators: %s: value */
				return sprintf( __( 'Value: %s', 'advance-pricing-calculator' ), self::num( $f['value'] ) );
			case 'checkbox':
				/* translators: %s: value */
				return sprintf( __( 'Value when ticked: %s', 'advance-pricing-calculator' ), self::num( '' === $f['value'] ? 1 : $f['value'] ) );
			default:
				$parts = array();
				if ( '' !== $f['min'] ) {
					/* translators: %s: minimum */
					$parts[] = sprintf( __( 'Min %s', 'advance-pricing-calculator' ), self::num( $f['min'] ) );
				}
				if ( '' !== $f['max'] ) {
					/* translators: %s: maximum */
					$parts[] = sprintf( __( 'Max %s', 'advance-pricing-calculator' ), self::num( $f['max'] ) );
				}
				if ( '' !== $f['step'] ) {
					/* translators: %s: step */
					$parts[] = sprintf( __( 'Step %s', 'advance-pricing-calculator' ), self::num( $f['step'] ) );
				}
				return implode( ', ', $parts );
		}
	}

	/**
	 * Run the template's sample through the real price engine.
	 *
	 * @param array $config Sanitized config.
	 * @return array array( float|null result, string[] input lines ).
	 */
	private static function sample_result( $config ) {
		$sample = is_array( $config['sample'] ) ? $config['sample'] : array();
		$input  = array();
		foreach ( $sample as $name => $value ) {
			$input[ $name ] = (string) $value;
		}
		list( $values, $display, $errors ) = APC_Calculator::read_values( $config, $input );

		$lines = array();
		foreach ( $config['fields'] as $f ) {
			if ( 'hidden' === $f['type'] || ! isset( $display[ $f['name'] ] ) ) {
				continue;
			}
			/* translators: 1: field label, 2: value */
			$lines[] = sprintf( __( '%1$s: %2$s', 'advance-pricing-calculator' ), $f['label'], $display[ $f['name'] ] );
		}
		$price = isset( $sample['price'] ) && '' !== $sample['price'] ? (float) $sample['price'] : 0.0;
		if ( isset( $sample['price'] ) && '' !== $sample['price'] ) {
			/* translators: %s: product price */
			$lines[] = sprintf( __( 'Product price: %s', 'advance-pricing-calculator' ), wp_strip_all_tags( wc_price( $price ) ) );
		}
		if ( $errors ) {
			return array( null, $lines );
		}
		try {
			return array( APC_Calculator::price( $config, $values, $price ), $lines );
		} catch ( Exception $e ) {
			return array( null, $lines );
		}
	}

	/**
	 * Preview panel content (inside a <template>).
	 *
	 * @param array $t Template.
	 */
	private static function render_preview( $t ) {
		list( $config )         = APC_Calculator::sanitize_config( $t['config'] );
		list( $result, $lines ) = self::sample_result( $config );
		$sample                 = is_array( $config['sample'] ) ? $config['sample'] : array();
		$uses_price             = (bool) preg_match( '/\bprice\b/i', (string) $config['formula'] );
		$client                 = array(
			'formula' => (string) $config['formula'],
			'fields'  => array(),
		);
		foreach ( $config['fields'] as $f ) {
			$client['fields'][] = array(
				'name'       => $f['name'],
				'type'       => $f['type'],
				'value'      => $f['value'],
				'required'   => ! empty( $f['required'] ),
				'options'    => array_values( array_map( function ( $o ) { return (float) $o['value']; }, (array) $f['options'] ) ),
				'percent'    => APC_Calculator::is_percent( $f ),
				'conditions' => isset( $f['conditions'] ) ? $f['conditions'] : null,
				'hidden'     => APC_Calculator::hidden_value( $f ),
			);
		}
		?>
		<?php if ( '' !== $t['description'] ) : ?>
			<p class="apc-tpl-modal__desc"><?php echo esc_html( $t['description'] ); ?></p>
		<?php endif; ?>
		<div class="apc-tpl-live" data-config="<?php echo esc_attr( wp_json_encode( $client ) ); ?>">
			<h3 class="apc-tpl-live__title"><?php esc_html_e( 'Live preview', 'advance-pricing-calculator' ); ?></h3>
			<p class="apc-tpl-live__hint"><?php esc_html_e( 'Change the values to see how the price is worked out on the product page.', 'advance-pricing-calculator' ); ?></p>
			<div class="apc-tpl-live__fields">
				<?php if ( $uses_price ) : ?>
					<p class="apc-tpl-live__field">
						<label for="apc-live-price"><?php esc_html_e( 'Product price', 'advance-pricing-calculator' ); ?></label>
						<input type="number" id="apc-live-price" data-name="price" step="any" min="0" value="<?php echo esc_attr( isset( $sample['price'] ) ? (string) $sample['price'] : '1' ); ?>" />
					</p>
				<?php endif; ?>
				<?php foreach ( $config['fields'] as $f ) : ?>
					<?php
					if ( 'hidden' === $f['type'] ) {
						continue;
					}
					$fid = 'apc-live-' . $f['name'];
					$val = isset( $sample[ $f['name'] ] ) ? (string) $sample[ $f['name'] ] : (string) $f['default'];
					?>
					<p class="apc-tpl-live__field apc-tpl-live__field--<?php echo esc_attr( $f['type'] ); ?>" data-field="<?php echo esc_attr( $f['name'] ); ?>">
						<?php if ( 'checkbox' === $f['type'] ) : ?>
							<label for="<?php echo esc_attr( $fid ); ?>"><input type="checkbox" id="<?php echo esc_attr( $fid ); ?>" data-name="<?php echo esc_attr( $f['name'] ); ?>" <?php checked( '' !== $val && '0' !== $val ); ?> /> <?php echo esc_html( $f['label'] ); ?></label>
						<?php elseif ( in_array( $f['type'], APC_Calculator::CHOICE_TYPES, true ) ) : ?>
							<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $f['label'] ); ?></label>
							<select id="<?php echo esc_attr( $fid ); ?>" data-name="<?php echo esc_attr( $f['name'] ); ?>">
								<?php if ( '' === $val ) : ?>
									<option value=""><?php esc_html_e( 'Choose…', 'advance-pricing-calculator' ); ?></option>
								<?php endif; ?>
								<?php foreach ( (array) $f['options'] as $i => $o ) : ?>
									<option value="<?php echo esc_attr( (string) $i ); ?>" <?php selected( $val, (string) $i ); ?>><?php echo esc_html( $o['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php else : ?>
							<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( trim( $f['label'] . ( '' !== $f['unit'] ? ' (' . $f['unit'] . ')' : '' ) ) ); ?></label>
							<input type="number" id="<?php echo esc_attr( $fid ); ?>" data-name="<?php echo esc_attr( $f['name'] ); ?>" value="<?php echo esc_attr( $val ); ?>" step="<?php echo esc_attr( '' !== (string) $f['step'] ? (string) $f['step'] : 'any' ); ?>"<?php echo '' !== (string) $f['min'] ? ' min="' . esc_attr( (string) $f['min'] ) . '"' : ''; ?><?php echo '' !== (string) $f['max'] ? ' max="' . esc_attr( (string) $f['max'] ) . '"' : ''; ?> />
						<?php endif; ?>
					</p>
				<?php endforeach; ?>
			</div>
			<div class="apc-tpl-live__total">
				<span><?php echo esc_html( $config['result_label'] ); ?></span>
				<strong class="apc-tpl-live__price" aria-live="polite"><?php echo null === $result ? '&mdash;' : wp_kses_post( wc_price( $result ) ); ?></strong>
			</div>
			<p class="apc-tpl-live__error" aria-live="polite"></p>
		</div>
		<details class="apc-tpl-modal__details">
		<summary><?php esc_html_e( 'Fields and formula', 'advance-pricing-calculator' ); ?></summary>
		<h3><?php esc_html_e( 'Fields', 'advance-pricing-calculator' ); ?></h3>
		<div class="apc-tpl-modal__table">
			<table class="widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Label', 'advance-pricing-calculator' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Name', 'advance-pricing-calculator' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Type', 'advance-pricing-calculator' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Unit', 'advance-pricing-calculator' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Options / value', 'advance-pricing-calculator' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $config['fields'] as $f ) : ?>
						<tr>
							<td><?php echo esc_html( $f['label'] ); ?></td>
							<td><code><?php echo esc_html( $f['name'] ); ?></code></td>
							<td><?php echo esc_html( self::type_label( $f['type'] ) ); ?></td>
							<td><?php echo '' !== $f['unit'] ? esc_html( $f['unit'] ) : '<span aria-hidden="true">&mdash;</span>'; ?></td>
							<td><?php echo esc_html( self::field_details( $f ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<h3><?php esc_html_e( 'Formula', 'advance-pricing-calculator' ); ?></h3>
		<p><code class="apc-tpl-modal__formula"><?php echo esc_html( $config['formula'] ); ?></code></p>
		<h3><?php esc_html_e( 'Sample test', 'advance-pricing-calculator' ); ?></h3>
		<?php if ( $lines ) : ?>
			<p class="apc-tpl-modal__sample"><?php echo esc_html( implode( ' · ', $lines ) ); ?></p>
		<?php endif; ?>
		<p class="apc-tpl-modal__result">
			<?php if ( null === $result ) : ?>
				<?php esc_html_e( 'No sample result.', 'advance-pricing-calculator' ); ?>
			<?php else : ?>
				<span><?php echo esc_html( $config['result_label'] ); ?>:</span>
				<strong class="apc-tpl-modal__price" data-value="<?php echo esc_attr( (string) round( $result, 6 ) ); ?>"><?php echo wp_kses_post( wc_price( $result ) ); ?></strong>
			<?php endif; ?>
		</p>
		</details>
		<?php
	}

	/**
	 * Create a draft calculator from a template and open it.
	 */
	public static function use_template() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to create calculators.', 'advance-pricing-calculator' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::USE_ACTION, '_apc_nonce' );

		$id        = isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : '';
		$templates = self::library();
		if ( '' === $id || ! isset( $templates[ $id ] ) ) {
			wp_die( esc_html__( 'Template not found.', 'advance-pricing-calculator' ), '', array( 'response' => 404 ) );
		}
		$t = $templates[ $id ];

		list( $config ) = APC_Calculator::sanitize_config( $t['config'] );

		$post_id = wp_insert_post(
			array(
				'post_type'   => APC_Calculator::POST_TYPE,
				'post_status' => 'draft',
				'post_title'  => sanitize_text_field( $t['name'] ),
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			wp_die( esc_html( $post_id->get_error_message() ) );
		}
		APC_Calculator::save_config( $post_id, $config );
		update_post_meta( $post_id, self::META_TEMPLATE, $id );

		wp_safe_redirect( add_query_arg( 'apc_template', $id, get_edit_post_link( $post_id, 'raw' ) ) );
		exit;
	}

	/**
	 * Notice on the editor right after a calculator was created from a template.
	 */
	public static function template_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || APC_Calculator::POST_TYPE !== $screen->post_type || empty( $_GET['apc_template'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			return;
		}
		$id        = sanitize_key( wp_unslash( $_GET['apc_template'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$templates = self::library();
		if ( ! isset( $templates[ $id ] ) ) {
			return;
		}
		?>
		<div class="notice notice-info is-dismissible">
			<p>
				<?php
				/* translators: %s: template name */
				echo esc_html( sprintf( __( 'Draft created from the "%s" template. Check the fields, prices and Apply to settings, then publish.', 'advance-pricing-calculator' ), $templates[ $id ]['name'] ) );
				?>
			</p>
		</div>
		<?php
	}

	/*
	|--------------------------------------------------------------------------
	| Export (GAP-05)
	|--------------------------------------------------------------------------
	*/

	/**
	 * Export URL for one calculator or all.
	 *
	 * @param int[]|string $ids Calculator IDs or 'all'.
	 * @return string
	 */
	public static function export_url( $ids ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::EXPORT_ACTION,
					'ids'    => 'all' === $ids ? 'all' : implode( ',', array_map( 'absint', (array) $ids ) ),
				),
				admin_url( 'admin-post.php' )
			),
			self::EXPORT_ACTION
		);
	}

	/**
	 * Row action "Export" (before Trash).
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_actions( $actions, $post ) {
		if ( APC_Calculator::POST_TYPE !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( self::CAP ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}
		$link = sprintf(
			'<a href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( self::export_url( array( $post->ID ) ) ),
			/* translators: %s: calculator title */
			esc_attr( sprintf( __( 'Export &#8220;%s&#8221; as JSON', 'advance-pricing-calculator' ), get_the_title( $post ) ) ),
			esc_html__( 'Export', 'advance-pricing-calculator' )
		);
		$out = array();
		foreach ( $actions as $key => $html ) {
			if ( 'trash' === $key ) {
				$out['apc_export'] = $link;
			}
			$out[ $key ] = $html;
		}
		if ( ! isset( $out['apc_export'] ) ) {
			$out['apc_export'] = $link;
		}
		return $out;
	}

	/**
	 * Bulk action "Export".
	 *
	 * @param array $actions Bulk actions.
	 * @return array
	 */
	public static function bulk_actions( $actions ) {
		if ( current_user_can( self::CAP ) ) {
			$actions[ self::BULK_EXPORT ] = __( 'Export', 'advance-pricing-calculator' );
		}
		return $actions;
	}

	/**
	 * Handle the bulk export (core already checked the bulk-posts nonce).
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param int[]  $ids      Post IDs.
	 * @return string
	 */
	public static function handle_bulk_export( $redirect, $action, $ids ) {
		if ( self::BULK_EXPORT !== $action ) {
			return $redirect;
		}
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to export calculators.', 'advance-pricing-calculator' ), '', array( 'response' => 403 ) );
		}
		self::send_export( array_map( 'absint', (array) $ids ) );
		return $redirect; // Not reached.
	}

	/**
	 * Export link / "Export all" button.
	 */
	public static function export_request() {
		check_admin_referer( self::EXPORT_ACTION );
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to export calculators.', 'advance-pricing-calculator' ), '', array( 'response' => 403 ) );
		}
		$raw = isset( $_REQUEST['ids'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ids'] ) ) : '';
		if ( 'all' === $raw ) {
			$ids = get_posts(
				array(
					'post_type'      => APC_Calculator::POST_TYPE,
					'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'posts_per_page' => self::MAX_CALCULATORS,
					'orderby'        => 'date',
					'order'          => 'ASC',
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
		} else {
			$ids = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
		}
		self::send_export( $ids, 'all' === $raw );
	}

	/**
	 * Export data of calculators.
	 *
	 * @param int[] $ids Calculator IDs.
	 * @return array
	 */
	public static function export_data( $ids ) {
		$calculators = array();
		foreach ( array_slice( array_unique( $ids ), 0, self::MAX_CALCULATORS ) as $id ) {
			$post = get_post( $id );
			if ( ! $post || APC_Calculator::POST_TYPE !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$settings = array();
			foreach ( self::settings_keys() as $key ) {
				$value = get_post_meta( $id, $key, true );
				if ( is_scalar( $value ) && '' !== (string) $value ) {
					$settings[ $key ] = (string) $value;
				}
			}
			$calculators[] = array(
				'title'      => $post->post_title,
				'config'     => APC_Calculator::get_config( $id ),
				'assignment' => class_exists( 'APC_Assignment' ) ? APC_Assignment::get_rule( $id ) : array(),
				'settings'   => (object) $settings,
			);
		}
		return array(
			'plugin'      => 'advance-pricing-calculator',
			'version'     => self::EXPORT_FORMAT,
			'calculators' => $calculators,
		);
	}

	/**
	 * Calculator settings saved by other modules (design, minimum charge / setup fee, weight, quotes)
	 * that travel with an export. Values are plain text; each module checks them again when it reads them.
	 *
	 * @return string[] Meta keys.
	 */
	public static function settings_keys() {
		$keys = array(
			'_apc_design_layout',
			'_apc_design_steppers',
			'_apc_min_charge',
			'_apc_setup_fee',
			'_apc_weight_formula',
			'_apc_quote_mode',
			'_apc_quote_threshold_total',
			'_apc_quote_threshold_qty',
		);
		/**
		 * Filters the calculator meta keys that are exported and imported with a calculator.
		 *
		 * @since 1.2.0
		 * @param string[] $keys Meta keys (must start with _apc_).
		 */
		$keys = apply_filters( 'apc_calculator_export_meta_keys', $keys );
		return array_values(
			array_filter(
				array_unique( (array) $keys ),
				function ( $key ) {
					return is_string( $key ) && 0 === strpos( $key, '_apc_' ) && ! in_array( $key, array( APC_Calculator::META, '_apc_assignment', self::META_TEMPLATE, self::META_CALC_SEEN ), true );
				}
			)
		);
	}

	/**
	 * Send the JSON download and stop.
	 *
	 * @param int[] $ids Calculator IDs.
	 * @param bool  $all All calculators.
	 */
	private static function send_export( $ids, $all = false ) {
		$data = self::export_data( $ids );
		if ( empty( $data['calculators'] ) ) {
			wp_safe_redirect( self::page_url( self::PAGE_IMPORT, array( 'apc_export' => 'empty' ) ) );
			exit;
		}
		if ( 1 === count( $data['calculators'] ) && ! $all ) {
			$slug = sanitize_title( $data['calculators'][0]['title'] );
			$name = 'apc-calculator-' . ( '' !== $slug ? $slug : 'export' );
		} else {
			$name = 'apc-calculators';
		}
		$name .= '-' . gmdate( 'Y-m-d' ) . '.json';

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		// Shortest float form (0.01, not 0.01000000000000000020816681711721685132943093776702880859375).
		$precision = ini_get( 'serialize_precision' );
		ini_set( 'serialize_precision', '-1' ); // phpcs:ignore WordPress.PHP.IniSet.Risky -- restored right after encoding.
		$json = wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		ini_set( 'serialize_precision', $precision ); // phpcs:ignore WordPress.PHP.IniSet.Risky -- restore.
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file download.
		exit;
	}

	/*
	|--------------------------------------------------------------------------
	| Import (GAP-05)
	|--------------------------------------------------------------------------
	*/

	/**
	 * Import / Export screen.
	 */
	public static function render_import_page() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'advance-pricing-calculator' ) );
		}
		$count = (int) array_sum( array_intersect_key( (array) wp_count_posts( APC_Calculator::POST_TYPE ), array_flip( array( 'publish', 'draft', 'pending', 'private', 'future' ) ) ) );
		?>
		<div class="wrap apc-io">
			<h1><?php esc_html_e( 'Import / Export calculators', 'advance-pricing-calculator' ); ?></h1>
			<hr class="wp-header-end">
			<?php self::import_result_notice(); ?>

			<div class="apc-io__box">
				<h2><?php esc_html_e( 'Export', 'advance-pricing-calculator' ); ?></h2>
				<p><?php esc_html_e( 'Download your calculators (fields, formula, Apply to rule, design, extra charges and quote settings) as a JSON file. To export only some calculators, use the Export link or bulk action on the Calculators list.', 'advance-pricing-calculator' ); ?></p>
				<p>
					<?php if ( $count ) : ?>
						<a class="button button-primary" href="<?php echo esc_url( self::export_url( 'all' ) ); ?>">
							<?php
							/* translators: %s: number of calculators */
							echo esc_html( sprintf( _n( 'Export all (%s calculator)', 'Export all (%s calculators)', $count, 'advance-pricing-calculator' ), number_format_i18n( $count ) ) );
							?>
						</a>
					<?php else : ?>
						<button type="button" class="button" disabled><?php esc_html_e( 'Export all', 'advance-pricing-calculator' ); ?></button>
						<span class="description"><?php esc_html_e( 'There are no calculators to export yet.', 'advance-pricing-calculator' ); ?></span>
					<?php endif; ?>
				</p>
			</div>

			<div class="apc-io__box">
				<h2><?php esc_html_e( 'Import', 'advance-pricing-calculator' ); ?></h2>
				<p><?php esc_html_e( 'Choose a .json file exported from this plugin (maximum 1 MB). Every calculator is checked and imported as a draft; its Apply to settings start working when you publish it.', 'advance-pricing-calculator' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="apc-io__form">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::IMPORT_ACTION ); ?>">
					<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo esc_attr( (string) self::MAX_IMPORT_SIZE ); ?>">
					<?php wp_nonce_field( self::IMPORT_ACTION, '_apc_nonce' ); ?>
					<label for="apc-import-file"><?php esc_html_e( 'JSON file', 'advance-pricing-calculator' ); ?></label>
					<input type="file" id="apc-import-file" name="apc_import_file" accept=".json,application/json" required>
					<?php submit_button( __( 'Import', 'advance-pricing-calculator' ), 'secondary', 'apc_import_submit', false ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Result of the last import (or export) for this user.
	 */
	private static function import_result_notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		if ( isset( $_GET['apc_export'] ) && 'empty' === $_GET['apc_export'] ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Nothing was exported: no calculator you can edit was selected.', 'advance-pricing-calculator' ) . '</p></div>';
		}
		if ( empty( $_GET['apc_imported'] ) ) {
			return;
		}
		// phpcs:enable
		$key    = self::RESULT_PREFIX . get_current_user_id();
		$result = get_transient( $key );
		if ( ! is_array( $result ) ) {
			return;
		}
		delete_transient( $key );

		if ( ! empty( $result['error'] ) ) {
			echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'Nothing was imported.', 'advance-pricing-calculator' ) . '</strong> ' . esc_html( $result['error'] ) . '</p></div>';
			return;
		}

		$imported = isset( $result['imported'] ) ? (array) $result['imported'] : array();
		$skipped  = isset( $result['skipped'] ) ? (array) $result['skipped'] : array();
		$class    = $imported ? ( $skipped ? 'notice-warning' : 'notice-success' ) : 'notice-error';
		?>
		<div class="notice <?php echo esc_attr( $class ); ?> is-dismissible apc-io__result">
			<p>
				<strong>
					<?php
					/* translators: %s: number of calculators */
					echo esc_html( sprintf( _n( '%s calculator imported as a draft.', '%s calculators imported as drafts.', count( $imported ), 'advance-pricing-calculator' ), number_format_i18n( count( $imported ) ) ) );
					if ( $skipped ) {
						echo ' ';
						/* translators: %s: number of calculators */
						echo esc_html( sprintf( _n( '%s skipped.', '%s skipped.', count( $skipped ), 'advance-pricing-calculator' ), number_format_i18n( count( $skipped ) ) ) );
					}
					?>
				</strong>
			</p>
			<?php if ( $imported ) : ?>
				<ul>
					<?php foreach ( $imported as $id ) : ?>
						<?php
						if ( ! get_post( $id ) ) {
							continue;
						}
						?>
						<li><a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $skipped ) : ?>
				<p><?php esc_html_e( 'Skipped:', 'advance-pricing-calculator' ); ?></p>
				<ul>
					<?php foreach ( $skipped as $reason ) : ?>
						<li><?php echo esc_html( $reason ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Save the import result and go back to the screen.
	 *
	 * @param array $result Result.
	 */
	private static function finish_import( $result ) {
		set_transient( self::RESULT_PREFIX . get_current_user_id(), $result, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( self::page_url( self::PAGE_IMPORT, array( 'apc_imported' => 1 ) ) );
		exit;
	}

	/**
	 * Handle the uploaded file.
	 */
	public static function import_request() {
		check_admin_referer( self::IMPORT_ACTION, '_apc_nonce' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to import calculators.', 'advance-pricing-calculator' ), '', array( 'response' => 403 ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- file array; each part is checked below.
		$file = isset( $_FILES['apc_import_file'] ) && is_array( $_FILES['apc_import_file'] ) ? $_FILES['apc_import_file'] : null;
		$data = self::read_upload( $file );
		if ( is_wp_error( $data ) ) {
			self::finish_import( array( 'error' => $data->get_error_message() ) );
		}
		self::finish_import( self::import_data( $data ) );
	}

	/**
	 * Check the upload and decode it.
	 *
	 * @param array|null $file Entry of $_FILES.
	 * @return array|WP_Error Decoded data.
	 */
	public static function read_upload( $file ) {
		$error = ( $file && isset( $file['error'] ) ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
		if ( UPLOAD_ERR_INI_SIZE === $error || UPLOAD_ERR_FORM_SIZE === $error ) {
			return new WP_Error( 'apc_size', __( 'The file is larger than 1 MB.', 'advance-pricing-calculator' ) );
		}
		if ( UPLOAD_ERR_NO_FILE === $error ) {
			return new WP_Error( 'apc_nofile', __( 'Choose a JSON file to import.', 'advance-pricing-calculator' ) );
		}
		if ( UPLOAD_ERR_OK !== $error || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'apc_upload', __( 'The file could not be uploaded. Please try again.', 'advance-pricing-calculator' ) );
		}
		$name = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( $file['name'] ) ) : '';
		if ( 'json' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			return new WP_Error( 'apc_type', __( 'Choose a .json file exported from this plugin.', 'advance-pricing-calculator' ) );
		}
		$size = (int) filesize( $file['tmp_name'] );
		if ( $size > self::MAX_IMPORT_SIZE ) {
			return new WP_Error( 'apc_size', __( 'The file is larger than 1 MB.', 'advance-pricing-calculator' ) );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- uploaded temp file.
		$json = (string) file_get_contents( $file['tmp_name'] );
		$json = preg_replace( '/^\xEF\xBB\xBF/', '', $json ); // UTF-8 BOM.
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'apc_json', __( 'The file is not valid JSON.', 'advance-pricing-calculator' ) );
		}
		return $data;
	}

	/**
	 * Import decoded export data as draft calculators.
	 *
	 * @param array $data Decoded file.
	 * @return array array( imported => int[], skipped => string[] ) or array( error => string ).
	 */
	public static function import_data( $data ) {
		if ( ! isset( $data['plugin'] ) || 'advance-pricing-calculator' !== $data['plugin'] ) {
			return array( 'error' => __( 'This file was not exported from Measurement Price & Cost Calculator.', 'advance-pricing-calculator' ) );
		}
		if ( ! isset( $data['version'] ) || self::EXPORT_FORMAT !== (int) $data['version'] ) {
			return array( 'error' => __( 'This export file version is not supported.', 'advance-pricing-calculator' ) );
		}
		if ( empty( $data['calculators'] ) || ! is_array( $data['calculators'] ) ) {
			return array( 'error' => __( 'The file has no calculators.', 'advance-pricing-calculator' ) );
		}
		if ( count( $data['calculators'] ) > self::MAX_CALCULATORS ) {
			/* translators: %s: maximum number */
			return array( 'error' => sprintf( __( 'The file has more than %s calculators. Split it into smaller files.', 'advance-pricing-calculator' ), number_format_i18n( self::MAX_CALCULATORS ) ) );
		}

		$imported = array();
		$skipped  = array();
		$n        = 0;
		foreach ( array_values( $data['calculators'] ) as $item ) {
			++$n;
			/* translators: %s: position in the file */
			$fallback = sprintf( __( 'Calculator %s', 'advance-pricing-calculator' ), number_format_i18n( $n ) );
			if ( ! is_array( $item ) || empty( $item['config'] ) || ! is_array( $item['config'] ) ) {
				/* translators: %s: calculator title */
				$skipped[] = sprintf( __( '%s: no calculator settings found.', 'advance-pricing-calculator' ), $fallback );
				continue;
			}
			$title = isset( $item['title'] ) && is_scalar( $item['title'] ) ? sanitize_text_field( (string) $item['title'] ) : '';
			$title = '' !== $title ? $title : $fallback;

			list( $config, $errors ) = APC_Calculator::sanitize_config( $item['config'] );
			if ( $errors ) {
				/* translators: 1: calculator title, 2: first problem */
				$skipped[] = sprintf( __( '%1$s: %2$s', 'advance-pricing-calculator' ), $title, $errors[0] );
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'   => APC_Calculator::POST_TYPE,
					'post_status' => 'draft',
					'post_title'  => $title,
					'post_author' => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				/* translators: 1: calculator title, 2: error */
				$skipped[] = sprintf( __( '%1$s: %2$s', 'advance-pricing-calculator' ), $title, $post_id->get_error_message() );
				continue;
			}
			APC_Calculator::save_config( $post_id, $config );
			if ( class_exists( 'APC_Assignment' ) && isset( $item['assignment'] ) && is_array( $item['assignment'] ) ) {
				update_post_meta( $post_id, APC_Assignment::META, self::sanitize_rule( $item['assignment'] ) );
			}
			if ( isset( $item['settings'] ) && is_array( $item['settings'] ) ) {
				self::import_settings( $post_id, $item['settings'], $config );
			}
			$imported[] = (int) $post_id;
		}

		return array(
			'imported' => $imported,
			'skipped'  => $skipped,
		);
	}

	/**
	 * Save the module settings of an imported calculator (known keys only, plain text).
	 *
	 * @param int   $post_id  New calculator ID.
	 * @param array $settings Raw settings from the file.
	 * @param array $config   Sanitized config (for the weight formula check).
	 */
	private static function import_settings( $post_id, $settings, $config ) {
		$names = wp_list_pluck( $config['fields'], 'name' );
		foreach ( self::settings_keys() as $key ) {
			if ( ! isset( $settings[ $key ] ) || ! is_scalar( $settings[ $key ] ) ) {
				continue;
			}
			$value = substr( trim( sanitize_text_field( (string) $settings[ $key ] ) ), 0, 500 );
			if ( '' === $value ) {
				continue;
			}
			if ( '_apc_weight_formula' === $key && true !== APC_Formula::validate( $value, $names ) ) {
				continue;
			}
			update_post_meta( $post_id, $key, $value );
		}
	}

	/**
	 * Clean an imported Apply to rule. Products / categories that do not exist on this site are dropped.
	 *
	 * @param array $raw Raw rule.
	 * @return array
	 */
	private static function sanitize_rule( $raw ) {
		$rule         = APC_Assignment::default_rule();
		$rule['mode'] = ( isset( $raw['mode'] ) && in_array( $raw['mode'], APC_Assignment::MODES, true ) ) ? $raw['mode'] : 'none';
		foreach ( array( 'products', 'exclude' ) as $key ) {
			$ids          = isset( $raw[ $key ] ) ? array_slice( array_filter( array_map( 'absint', (array) $raw[ $key ] ) ), 0, 1000 ) : array();
			$rule[ $key ] = array_values(
				array_filter(
					$ids,
					function ( $id ) {
						return 'product' === get_post_type( $id );
					}
				)
			);
		}
		$cats               = isset( $raw['categories'] ) ? array_slice( array_filter( array_map( 'absint', (array) $raw['categories'] ) ), 0, 1000 ) : array();
		$rule['categories'] = array_values(
			array_filter(
				$cats,
				function ( $id ) {
					$term = get_term( $id, 'product_cat' );
					return $term && ! is_wp_error( $term );
				}
			)
		);
		$rule['priority']   = isset( $raw['priority'] ) ? (int) $raw['priority'] : 10;
		return $rule;
	}

	/*
	|--------------------------------------------------------------------------
	| Guided setup checklist (FEAT-09)
	|--------------------------------------------------------------------------
	*/

	/**
	 * Remember that this admin saw a calculator on the product page (for the user and for the calculator).
	 *
	 * @param int $calculator_id Calculator shown.
	 */
	public static function mark_previewed( $calculator_id = 0 ) {
		if ( ! is_user_logged_in() || ! current_user_can( self::CAP ) ) {
			return;
		}
		$user = get_current_user_id();
		if ( ! get_user_meta( $user, self::META_PREVIEWED, true ) ) {
			update_user_meta( $user, self::META_PREVIEWED, time() );
		}
		$calculator_id = absint( $calculator_id );
		if ( $calculator_id && 'publish' === get_post_status( $calculator_id ) && ! get_post_meta( $calculator_id, self::META_CALC_SEEN, true ) ) {
			update_post_meta( $calculator_id, self::META_CALC_SEEN, time() );
		}
	}

	/**
	 * Hide the checklist for good.
	 */
	public static function dismiss_checklist() {
		check_admin_referer( self::DISMISS_ACTION );
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'advance-pricing-calculator' ), '', array( 'response' => 403 ) );
		}
		update_user_meta( get_current_user_id(), self::META_DISMISSED, 1 );
		wp_safe_redirect( admin_url( self::parent_slug() ) );
		exit;
	}

	/**
	 * Step status + links.
	 *
	 * @return array List of steps: label, done, url, link.
	 */
	public static function steps() {
		global $wpdb;

		$published = get_posts(
			array(
				'post_type'      => APC_Calculator::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$valid     = 0;
		foreach ( $published as $id ) {
			$config = APC_Calculator::get_config( $id );
			if ( ! empty( $config['fields'] ) ) {
				list( , $errors ) = APC_Calculator::sanitize_config( $config );
				if ( ! $errors ) {
					$valid = (int) $id;
					break;
				}
			}
		}
		$any = get_posts(
			array(
				'post_type'      => APC_Calculator::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 1,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		// Product with a published calculator selected on the product itself.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded LIMIT 1 status check.
		$product_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT pm.post_id FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_type = 'product' AND p.post_status = 'publish'
				INNER JOIN {$wpdb->posts} c ON c.ID = pm.meta_value AND c.post_type = %s AND c.post_status = 'publish'
				WHERE pm.meta_key = %s
				ORDER BY pm.post_id DESC LIMIT 1",
				APC_Calculator::POST_TYPE,
				APC_Calculator::PRODUCT_META
			)
		);
		$rules      = class_exists( 'APC_Assignment' ) ? APC_Assignment::rules() : array();
		$assigned   = $product_id || ! empty( $rules );
		if ( ! $product_id && $rules ) {
			$product_id = self::product_from_rule( $rules[0] );
		}

		$ordered = self::has_order();

		$new_url  = admin_url( 'post-new.php?post_type=' . APC_Calculator::POST_TYPE );
		$edit_any = $any ? get_edit_post_link( $any[0], 'raw' ) : $new_url;
		$edit_ok  = $valid ? get_edit_post_link( $valid, 'raw' ) : $edit_any;
		$product  = $product_id ? get_permalink( $product_id ) : '';

		return array(
			array(
				'label' => __( 'Create a calculator', 'advance-pricing-calculator' ),
				'hint'  => __( 'Start from a template or from scratch, then publish it.', 'advance-pricing-calculator' ),
				'done'  => ! empty( $published ),
				'url'   => $any ? $edit_any : self::page_url( self::PAGE_TEMPLATES ),
			),
			array(
				'label' => __( 'Add fields and a formula', 'advance-pricing-calculator' ),
				'hint'  => __( 'A published calculator needs at least one field and a valid formula.', 'advance-pricing-calculator' ),
				'done'  => (bool) $valid,
				'url'   => ( $any && $edit_any ) ? $edit_any . '#apc-calc-fields' : (string) $edit_any,
			),
			array(
				'label' => __( 'Assign it to products or categories', 'advance-pricing-calculator' ),
				'hint'  => __( 'Use the Apply to box of the calculator, or pick it in Product data.', 'advance-pricing-calculator' ),
				'done'  => $assigned,
				'url'   => ( $any && $edit_ok ) ? $edit_ok . '#apc-assignment' : (string) $edit_ok,
			),
			array(
				'label' => __( 'Preview it on the product page', 'advance-pricing-calculator' ),
				'hint'  => $product ? '' : __( 'Assign the calculator to a product first.', 'advance-pricing-calculator' ),
				'done'  => (bool) get_user_meta( get_current_user_id(), self::META_PREVIEWED, true ),
				'url'   => $product,
			),
			array(
				'label' => __( 'Place a test order', 'advance-pricing-calculator' ),
				'hint'  => $product ? '' : __( 'Assign the calculator to a product first.', 'advance-pricing-calculator' ),
				'done'  => $ordered,
				'url'   => $product,
			),
		);
	}

	/**
	 * A published product covered by an Apply to rule.
	 *
	 * @param array $rule          Rule.
	 * @param int   $calculator_id Only products where this calculator wins (0 = any calculator).
	 * @return int
	 */
	private static function product_from_rule( $rule, $calculator_id = 0 ) {
		$exclude = array_map( 'intval', (array) $rule['exclude'] );
		if ( 'products' === $rule['mode'] ) {
			foreach ( (array) $rule['products'] as $id ) {
				if ( ! in_array( (int) $id, $exclude, true ) && 'publish' === get_post_status( $id ) ) {
					return (int) $id;
				}
			}
			return 0;
		}
		$args = array(
			'status'  => 'publish',
			'type'    => array( 'simple', 'variable' ),
			'limit'   => 5,
			'return'  => 'ids',
			'exclude' => $exclude,
		);
		if ( 'categories' === $rule['mode'] ) {
			$slugs = array();
			foreach ( (array) $rule['categories'] as $term_id ) {
				$term = get_term( (int) $term_id, 'product_cat' );
				if ( $term && ! is_wp_error( $term ) ) {
					$slugs[] = $term->slug;
				}
			}
			if ( ! $slugs ) {
				return 0;
			}
			$args['category'] = $slugs;
		}
		foreach ( wc_get_products( $args ) as $id ) {
			$shown = APC_Calculator::for_product( $id );
			if ( $shown && ( ! $calculator_id || (int) $shown === (int) $calculator_id ) ) {
				return (int) $id;
			}
		}
		return 0;
	}

	/**
	 * Step list (shared by the list card and the editor box).
	 *
	 * @param array $steps Steps from steps() / calculator_steps().
	 */
	private static function render_steps( $steps ) {
		?>
		<ol class="apc-checklist__steps">
			<?php foreach ( $steps as $step ) : ?>
				<li class="apc-checklist__step<?php echo $step['done'] ? ' is-done' : ''; ?>">
					<span class="apc-checklist__mark dashicons <?php echo $step['done'] ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>" aria-hidden="true"></span>
					<span class="apc-checklist__text">
						<span class="apc-checklist__label"><?php echo esc_html( $step['label'] ); ?></span>
						<span class="screen-reader-text"><?php echo $step['done'] ? esc_html__( '(completed)', 'advance-pricing-calculator' ) : esc_html__( '(not completed)', 'advance-pricing-calculator' ); ?></span>
						<?php if ( ! $step['done'] && '' !== $step['hint'] ) : ?>
							<span class="apc-checklist__hint"><?php echo esc_html( $step['hint'] ); ?></span>
						<?php endif; ?>
					</span>
					<?php if ( ! $step['done'] && '' !== $step['url'] ) : ?>
						<a class="apc-checklist__go" href="<?php echo esc_url( $step['url'] ); ?>">
							<?php esc_html_e( 'Go', 'advance-pricing-calculator' ); ?>
							<span class="screen-reader-text"><?php echo esc_html( $step['label'] ); ?></span>
						</a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php
	}

	/**
	 * Has an order line been placed with this calculator (or any calculator).
	 *
	 * @param int $calculator_id Calculator ID, 0 = any.
	 * @return bool
	 */
	private static function has_order( $calculator_id = 0 ) {
		global $wpdb;
		if ( $calculator_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded LIMIT 1 status check.
			return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT order_item_id FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = %s AND meta_value = %s LIMIT 1", '_apc_calculator_id', (string) absint( $calculator_id ) ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded LIMIT 1 status check.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT order_item_id FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = %s LIMIT 1", '_apc_calculator_id' ) );
	}

	/**
	 * Published product that shows this calculator (picked on the product, or through its Apply to rule).
	 *
	 * @param int $calculator_id Calculator ID.
	 * @return int Product ID or 0.
	 */
	private static function product_for_calculator( $calculator_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded LIMIT 1 lookup.
		$product_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT pm.post_id FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_type = 'product' AND p.post_status = 'publish'
				WHERE pm.meta_key = %s AND pm.meta_value = %s
				ORDER BY pm.post_id DESC LIMIT 1",
				APC_Calculator::PRODUCT_META,
				(string) absint( $calculator_id )
			)
		);
		if ( $product_id || ! class_exists( 'APC_Assignment' ) ) {
			return $product_id;
		}
		$rule = APC_Assignment::get_rule( $calculator_id );
		return 'none' === $rule['mode'] ? 0 : self::product_from_rule( $rule, $calculator_id );
	}

	/**
	 * Setup steps of one calculator (editor box).
	 *
	 * @param WP_Post $post Calculator.
	 * @return array
	 */
	public static function calculator_steps( $post ) {
		$config         = APC_Calculator::get_config( $post->ID );
		list( , $errs ) = APC_Calculator::sanitize_config( is_array( $config ) ? $config : array() );
		$rule           = class_exists( 'APC_Assignment' ) ? APC_Assignment::get_rule( $post->ID ) : array( 'mode' => 'none' );
		$published      = 'publish' === $post->post_status;
		$product_id     = self::product_for_calculator( $post->ID );
		$product        = ( $published && $product_id ) ? get_permalink( $product_id ) : '';
		$need           = $published ? __( 'Assign the calculator to a product first.', 'advance-pricing-calculator' ) : __( 'Publish the calculator first.', 'advance-pricing-calculator' );

		return array(
			array(
				'label' => __( 'Add fields and a formula', 'advance-pricing-calculator' ),
				'hint'  => __( 'At least one field and a formula without errors.', 'advance-pricing-calculator' ),
				'done'  => ! $errs,
				'url'   => '#apc-calc-fields',
			),
			array(
				'label' => __( 'Assign it to products or categories', 'advance-pricing-calculator' ),
				'hint'  => __( 'Use the Apply to box, or pick the calculator in Product data.', 'advance-pricing-calculator' ),
				'done'  => 'none' !== $rule['mode'] || (bool) $product_id,
				'url'   => '#apc-assignment',
			),
			array(
				'label' => __( 'Publish the calculator', 'advance-pricing-calculator' ),
				'hint'  => __( 'Drafts are not shown in the store.', 'advance-pricing-calculator' ),
				'done'  => $published,
				'url'   => '#submitdiv',
			),
			array(
				'label' => __( 'Preview it on the product page', 'advance-pricing-calculator' ),
				'hint'  => $product ? '' : $need,
				'done'  => (bool) get_post_meta( $post->ID, self::META_CALC_SEEN, true ),
				'url'   => $product,
			),
			array(
				'label' => __( 'Place a test order', 'advance-pricing-calculator' ),
				'hint'  => $product ? '' : $need,
				'done'  => self::has_order( $post->ID ),
				'url'   => $product,
			),
		);
	}

	/**
	 * "Setup progress" box on the calculator editor.
	 */
	public static function progress_meta_box() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		add_meta_box( 'apc-setup-progress', __( 'Setup progress', 'advance-pricing-calculator' ), array( __CLASS__, 'render_progress_box' ), APC_Calculator::POST_TYPE, 'side', 'default' );
	}

	/**
	 * Editor box content.
	 *
	 * @param WP_Post $post Calculator.
	 */
	public static function render_progress_box( $post ) {
		$steps = self::calculator_steps( $post );
		$total = count( $steps );
		$done  = count( wp_list_filter( $steps, array( 'done' => true ) ) );
		?>
		<div class="apc-checklist apc-checklist--box">
			<p class="apc-checklist__count">
				<?php
				if ( $done >= $total ) {
					esc_html_e( 'All steps completed. This calculator is live.', 'advance-pricing-calculator' );
				} else {
					/* translators: 1: completed steps, 2: total steps */
					echo esc_html( sprintf( __( '%1$s/%2$s completed', 'advance-pricing-calculator' ), number_format_i18n( $done ), number_format_i18n( $total ) ) );
				}
				?>
			</p>
			<div class="apc-checklist__bar" role="progressbar" aria-label="<?php esc_attr_e( 'Setup progress', 'advance-pricing-calculator' ); ?>" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( (string) $total ); ?>" aria-valuenow="<?php echo esc_attr( (string) $done ); ?>">
				<span style="width:<?php echo esc_attr( (string) (int) round( $done / $total * 100 ) ); ?>%"></span>
			</div>
			<?php self::render_steps( $steps ); ?>
		</div>
		<?php
	}

	/**
	 * Checklist card at the top of the calculators list (printed through the views filter, so it sits under the heading).
	 *
	 * @param array $views List views.
	 * @return array
	 */
	public static function checklist( $views ) {
		if ( ! current_user_can( self::CAP ) || get_user_meta( get_current_user_id(), self::META_DISMISSED, true ) ) {
			return $views;
		}
		$steps = self::steps();
		$total = count( $steps );
		$done  = count( wp_list_filter( $steps, array( 'done' => true ) ) );
		if ( $done >= $total ) {
			return $views;
		}
		$dismiss = wp_nonce_url( add_query_arg( 'action', self::DISMISS_ACTION, admin_url( 'admin-post.php' ) ), self::DISMISS_ACTION );
		$percent = (int) round( $done / $total * 100 );
		?>
		<div class="apc-checklist" role="region" aria-labelledby="apc-checklist-title">
			<div class="apc-checklist__head">
				<h2 class="apc-checklist__title" id="apc-checklist-title"><?php esc_html_e( 'Get your calculator live', 'advance-pricing-calculator' ); ?></h2>
				<span class="apc-checklist__count">
					<?php
					/* translators: 1: completed steps, 2: total steps */
					echo esc_html( sprintf( __( '%1$s/%2$s completed', 'advance-pricing-calculator' ), number_format_i18n( $done ), number_format_i18n( $total ) ) );
					?>
				</span>
				<a class="apc-checklist__dismiss" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'advance-pricing-calculator' ); ?></a>
			</div>
			<div class="apc-checklist__bar" role="progressbar" aria-labelledby="apc-checklist-title" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( (string) $total ); ?>" aria-valuenow="<?php echo esc_attr( (string) $done ); ?>">
				<span style="width:<?php echo esc_attr( (string) $percent ); ?>%"></span>
			</div>
			<?php self::render_steps( $steps ); ?>
		</div>
		<?php
		return $views;
	}
}

APC_Templates::init();
