<?php
/**
 * Calculator Form Templates
 * Renders the calculator form interface with tabbed navigation
 * @package PriceWise_Calculator_Pro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class PWCP_Calculator_Form_Templates {

    /**
     * Constructor
     *
     * @since 1.0.0
     */
    public function __construct() {
    }

    /**
     * Get translated field type label
     * 
     * @param string $type Field type
     * @return string Translated label
     * @since 1.0.0
     */
  private function pwcp_type_label($type) {
    $map = array(
        'text'     => __('Text', 'pricewise-calculator-pro'),
        'number'   => __('Number', 'pricewise-calculator-pro'),
        'dropdown' => __('Dropdown', 'pricewise-calculator-pro'),
        'radio'    => __('Radio Buttons', 'pricewise-calculator-pro'),
        'checkbox' => __('Checkboxes', 'pricewise-calculator-pro'),
        'slider'   => __('Slider', 'pricewise-calculator-pro'),
        'file'     => __('File Upload', 'pricewise-calculator-pro'),
        'price_table' => __('Price by size', 'pricewise-calculator-pro'),
        'price_matrix' => __('Price grid', 'pricewise-calculator-pro'),
        'measurement' => __('Measurement', 'pricewise-calculator-pro'),
        'date'        => __('Date / booking', 'pricewise-calculator-pro'),
        'addons'      => __('Add-ons (extras)', 'pricewise-calculator-pro'),
    );
    return isset($map[$type]) ? $map[$type] : __('Text', 'pricewise-calculator-pro');
}

    /**
     * Get calculator fields
     * 
     * @param int $calculator_id Calculator ID
     * @return array Fields data
     * @since 1.0.0
     */
    private function pwcp_get_calculator_fields($calculator_id) {
        if (class_exists('PWCP_Field_Manager')) {
            $field_manager = new PWCP_Field_Manager();
            return $field_manager->get_calculator_fields($calculator_id);
        }
        
        if (class_exists('PWCP_Admin_Calculator_Manager')) {
            $manager = new PWCP_Admin_Calculator_Manager();
            if (method_exists($manager, 'pwcp_get_calculator_fields')) {
                return $manager->pwcp_get_calculator_fields($calculator_id);
            }
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'pwcp_calculator_fields';
        $cols = 'id, calculator_id, field_key, field_label, field_type, field_options, field_validation, field_default, field_required, field_order, created_at, updated_at';
        return $wpdb->get_results(
            $wpdb->prepare("SELECT {$cols} FROM `{$table}` WHERE calculator_id = %d ORDER BY field_order ASC", $calculator_id)
        );
    }

   
    /**
     * Get active tab from URL parameter
     * 
     * @return string Active tab name
     * @since 1.0.0
     */
    private function pwcp_get_active_tab_from_request() {
        if (isset($_GET['tab'])) {
            $tab = sanitize_key($_GET['tab']);
            $valid_tabs = array('basic', 'formula', 'fields', 'settings', 'layout');
            if (in_array($tab, $valid_tabs, true)) {
                return $tab;
            }
        }
        return 'basic';
    }

    /**
     * Display admin notices
     * 
     * @since 1.0.0
     */
    private function pwcp_display_admin_notices() {
        if (!isset($_GET['message'])) {
            return;
        }

        $message = sanitize_text_field(wp_unslash($_GET['message']));
        $notices = array(
            'created' => array('type' => 'success', 'text' => esc_html__('Calculator created successfully!', 'pricewise-calculator-pro')),
            'updated' => array('type' => 'success', 'text' => esc_html__('Calculator updated successfully!', 'pricewise-calculator-pro')),
            'error'   => array('type' => 'error', 'text' => esc_html__('An error occurred. Please try again.', 'pricewise-calculator-pro')),
        );

        if (isset($notices[$message])) {
            $notice = $notices[$message];
            printf(
                '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
                esc_attr($notice['type']),
                $notice['text']
            );
        }
    }

    /**
     * Render calculator form
     * 
     * @param object|null $calculator Calculator object for editing
     * @since 1.0.0
     */
    public function pwcp_render_calculator_form($calculator = null) {
        $is_edit = !empty($calculator);
        $calculator_id = $is_edit ? absint($calculator->id) : 0;
        $fields = $is_edit ? $this->pwcp_get_calculator_fields($calculator_id) : array();

        $active_tab = $this->pwcp_get_active_tab_from_request();

        ?>
        <div class="wrap pwcp-modern-admin pwcp-page-add-calculator">
        <style>
        .pwcp-premium-badge{display:inline-block;margin-left:6px;padding:1px 8px;font-size:10px;font-weight:700;line-height:1.7;text-transform:uppercase;letter-spacing:.04em;color:#fff !important;background:linear-gradient(135deg,#7c3aed,#4f46e5);border-radius:10px;text-decoration:none;vertical-align:middle;}
        .pwcp-premium-badge:hover{filter:brightness(1.08);color:#fff !important;}
        .pwcp-premium-locked{opacity:.75;}
        .pwcp-premium-locked .pwcp-strategy-label{cursor:not-allowed;}
        .pwcp-premium-locked input:disabled,.pwcp-input-modern:disabled{background:#f3f4f6;cursor:not-allowed;}
        #modal-field-type option:disabled{color:#9ca3af;}
        </style>
            <div class="pwcp-hero-header">
                <div class="pwcp-hero-background">
                    <div class="pwcp-hero-particles"></div>
                    <div class="pwcp-hero-gradient"></div>
                </div>
                
                <div class="pwcp-hero-content">
                    <div class="pwcp-hero-left">
                        <div class="pwcp-hero-badge">
                            <?php echo $is_edit ? esc_html__('Edit Mode', 'pricewise-calculator-pro') : esc_html__('Create Mode', 'pricewise-calculator-pro'); ?>
                        </div>
                        <h1 class="pwcp-hero-title">
                            <?php echo $is_edit && $calculator ? esc_html($calculator->name) : esc_html__('New Calculator', 'pricewise-calculator-pro'); ?>
                        </h1>
                        <p class="pwcp-hero-subtitle">
                            <?php echo $is_edit ? 
                                esc_html__('Update your calculator settings and formula for enhanced user experience', 'pricewise-calculator-pro') : 
                                esc_html__('Create a powerful calculator with advanced features and smart field management', 'pricewise-calculator-pro'); ?>
                        </p>
                    </div>
                    
                    <div class="pwcp-hero-right">
                        <div class="pwcp-progress-tracker">
                            <div class="pwcp-progress-step <?php echo ($active_tab === 'basic') ? 'pwcp-step-active' : ''; ?>" data-step="1">
                                <div class="pwcp-step-number">1</div>
                                <div class="pwcp-step-label"><?php esc_html_e('Basic Info', 'pricewise-calculator-pro'); ?></div>
                            </div>
                            <div class="pwcp-progress-line"></div>
                            <div class="pwcp-progress-step <?php echo ($active_tab === 'formula') ? 'pwcp-step-active' : ''; ?>" data-step="2">
                                <div class="pwcp-step-number">2</div>
                                <div class="pwcp-step-label"><?php esc_html_e('Formula', 'pricewise-calculator-pro'); ?></div>
                            </div>
                            <div class="pwcp-progress-line"></div>
                            <div class="pwcp-progress-step <?php echo ($active_tab === 'fields') ? 'pwcp-step-active' : ''; ?>" data-step="3">
                                <div class="pwcp-step-number">3</div>
                                <div class="pwcp-step-label"><?php esc_html_e('Fields', 'pricewise-calculator-pro'); ?></div>
                            </div>
                            <div class="pwcp-progress-line"></div>
                            <div class="pwcp-progress-step <?php echo ($active_tab === 'settings') ? 'pwcp-step-active' : ''; ?>" data-step="4">
                                <div class="pwcp-step-number">4</div>
                                <div class="pwcp-step-label"><?php esc_html_e('Settings', 'pricewise-calculator-pro'); ?></div>
                            </div>
                            <div class="pwcp-progress-line"></div>
                            <div class="pwcp-progress-step <?php echo ($active_tab === 'layout') ? 'pwcp-step-active' : ''; ?>" data-step="5">
                                <div class="pwcp-step-number">5</div>
                                <div class="pwcp-step-label"><?php esc_html_e('Layout', 'pricewise-calculator-pro'); ?></div>
                            </div>
                        </div>
                        
                        <div class="pwcp-hero-actions">
                            <a href="<?php echo esc_url(admin_url('admin.php?page=pwcp-calculators')); ?>" 
                               class="pwcp-btn pwcp-btn-outline">
                                <svg class="pwcp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M3 3h18v18H3zM21 9H3M9 21V9"/>
                                </svg>
                                <?php esc_html_e('View All', 'pricewise-calculator-pro'); ?>
                            </a>
                            
                            <?php if ($is_edit && $calculator): ?>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=pwcp-add-calculator')); ?>" 
                               class="pwcp-btn pwcp-btn-primary">
                                <svg class="pwcp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="12" y1="5" x2="12" y2="19"/>
                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                </svg>
                                <?php esc_html_e('Add New', 'pricewise-calculator-pro'); ?>
                            </a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="pwcp-hero-save-action">
                            <button type="submit" form="pwcp-calculator-form" class="pwcp-btn pwcp-btn-primary pwcp-btn-lg">
                                <svg class="pwcp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                                    <polyline points="17,21 17,13 7,13 7,21"/>
                                    <polyline points="7,3 7,8 15,8"/>
                                </svg>
                                <?php echo $is_edit ? esc_html__('Update Calculator', 'pricewise-calculator-pro') : esc_html__('Save Calculator', 'pricewise-calculator-pro'); ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <?php $this->pwcp_display_admin_notices(); ?>

            <div class="pwcp-modern-container">
                <div class="pwcp-tab-navigation">
                    <button type="button" class="pwcp-tab-btn <?php echo ($active_tab === 'basic') ? 'pwcp-tab-active' : ''; ?>" data-tab="basic">
                        <svg class="pwcp-tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                            <polyline points="14,2 14,8 20,8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                            <polyline points="10,9 9,9 8,9"/>
                        </svg>
                        <?php esc_html_e('Basic Information', 'pricewise-calculator-pro'); ?>
                    </button>
                    
                    <button type="button" class="pwcp-tab-btn <?php echo ($active_tab === 'formula') ? 'pwcp-tab-active' : ''; ?>" data-tab="formula">
                        <svg class="pwcp-tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                            <path d="M8 12h8"/>
                            <path d="M12 8v8"/>
                        </svg>
                        <?php esc_html_e('Formula Editor', 'pricewise-calculator-pro'); ?>
                    </button>
                    
                    <button type="button" class="pwcp-tab-btn <?php echo ($active_tab === 'fields') ? 'pwcp-tab-active' : ''; ?>" data-tab="fields">
                        <svg class="pwcp-tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                            <line x1="9" y1="12" x2="15" y2="12"/>
                            <line x1="12" y1="9" x2="12" y2="15"/>
                        </svg>
                        <?php esc_html_e('Input Fields', 'pricewise-calculator-pro'); ?>
                        <?php if (!empty($fields)): ?>
                            <span class="pwcp-field-count"><?php echo esc_html((string) absint(count($fields))); ?></span>
                        <?php endif; ?>
                    </button>
                    
                    <button type="button" class="pwcp-tab-btn <?php echo ($active_tab === 'settings') ? 'pwcp-tab-active' : ''; ?>" data-tab="settings">
                        <svg class="pwcp-tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>
                        </svg>
                        <?php esc_html_e('Settings', 'pricewise-calculator-pro'); ?>
                    </button>

                    <button type="button" class="pwcp-tab-btn <?php echo ($active_tab === 'layout') ? 'pwcp-tab-active' : ''; ?>" data-tab="layout">
                        <svg class="pwcp-tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="18" height="7" rx="1"/>
                        </svg>
                        <?php esc_html_e('Layout', 'pricewise-calculator-pro'); ?>
                    </button>
                </div>

                <div class="pwcp-tab-content">
                    <form id="pwcp-calculator-form" class="pwcp-modern-form" data-ajax-save="true">
                        <?php wp_nonce_field('pwcp_calculator_action', 'pwcp_nonce'); ?>
                        <input type="hidden" name="calculator_id" value="<?php echo esc_attr((string) $calculator_id); ?>">

                        <div class="pwcp-tab-panel <?php echo ($active_tab === 'basic') ? 'pwcp-tab-active' : ''; ?>" data-panel="basic">
                            <div class="pwcp-panel-header">
                                <h2 class="pwcp-panel-title"><?php esc_html_e('Basic Information', 'pricewise-calculator-pro'); ?></h2>
                                <p class="pwcp-panel-description">
                                    <?php esc_html_e('Set up the fundamental details and assignment strategy for your calculator', 'pricewise-calculator-pro'); ?>
                                </p>
                            </div>

                            <div class="pwcp-form-grid">
                                <div class="pwcp-form-section">
                                    <div class="pwcp-field-group">
                                        <label for="calculator_name" class="pwcp-field-label pwcp-required">
                                            <?php esc_html_e('Calculator Name', 'pricewise-calculator-pro'); ?>
                                        </label>
                                        <div class="pwcp-input-wrapper">
                                            <input type="text" 
                                                   id="calculator_name" 
                                                   name="calculator_name" 
                                                   value="<?php echo $is_edit ? esc_attr((string) $calculator->name) : ''; ?>" 
                                                   class="pwcp-input-modern" 
                                                   required
                                                   placeholder="<?php esc_attr_e('e.g., Mortgage Calculator, BMI Calculator', 'pricewise-calculator-pro'); ?>">
                                            <div class="pwcp-input-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint">
                                            <?php esc_html_e('A clear, descriptive name that users will see', 'pricewise-calculator-pro'); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="pwcp-field-group">
                                        <label for="calculator_description" class="pwcp-field-label">
                                            <?php esc_html_e('Description', 'pricewise-calculator-pro'); ?>
                                        </label>
                                        <div class="pwcp-textarea-wrapper">
                                            <textarea id="calculator_description" 
                                                      name="calculator_description" 
                                                      rows="4" 
                                                      class="pwcp-textarea-modern"
                                                      placeholder="<?php esc_attr_e('Brief description of what this calculator does...', 'pricewise-calculator-pro'); ?>"><?php echo $is_edit ? esc_textarea((string) $calculator->description) : ''; ?></textarea>
                                            <div class="pwcp-textarea-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint">
                                            <?php esc_html_e('Optional description to help users understand the calculator\'s purpose', 'pricewise-calculator-pro'); ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="pwcp-form-section">
                                    <div class="pwcp-field-group">
                                        <label class="pwcp-field-label"><?php esc_html_e('Assignment Strategy', 'pricewise-calculator-pro'); ?></label>
                                        <div class="pwcp-field-hint pwcp-mb-md">
                                            <?php esc_html_e('Choose how and where this calculator will be displayed', 'pricewise-calculator-pro'); ?>
                                        </div>
                                        
                                        <div class="pwcp-strategy-grid">
                                            <div class="pwcp-strategy-card">
                                                <input type="radio" 
                                                       id="assignment_global" 
                                                       name="assignment_type" 
                                                       value="global" 
                                                       class="pwcp-strategy-input"
                                                       <?php checked($is_edit ? $calculator->assignment_type : 'global', 'global'); ?>>
                                                <label for="assignment_global" class="pwcp-strategy-label">
                                                    <div class="pwcp-strategy-icon pwcp-icon-global"></div>
                                                    <div class="pwcp-strategy-content">
                                                        <h4 class="pwcp-strategy-title"><?php esc_html_e('Global Calculator', 'pricewise-calculator-pro'); ?></h4>
                                                        <p class="pwcp-strategy-desc"><?php esc_html_e('Shows on every product in your shop', 'pricewise-calculator-pro'); ?></p>
                                                    </div>
                                                    <div class="pwcp-strategy-check"></div>
                                                </label>
                                            </div>
                                            
                                            <div class="pwcp-strategy-card pwcp-premium-locked">
                                                <input type="radio"
                                                       id="assignment_product"
                                                       name="assignment_type"
                                                       value="product"
                                                       class="pwcp-strategy-input"
                                                       disabled
                                                       <?php checked($is_edit ? $calculator->assignment_type : '', 'product'); ?>>
                                                <label for="assignment_product" class="pwcp-strategy-label">
                                                    <div class="pwcp-strategy-icon pwcp-icon-product"></div>
                                                    <div class="pwcp-strategy-content">
                                                        <h4 class="pwcp-strategy-title"><?php esc_html_e('Product Calculator', 'pricewise-calculator-pro'); ?> <?php if (class_exists('PWCP_Premium_Helper')) { echo wp_kses_post(PWCP_Premium_Helper::render_premium_badge()); } ?></h4>
                                                        <p class="pwcp-strategy-desc"><?php esc_html_e('Tied to specific products for targeted calculations', 'pricewise-calculator-pro'); ?></p>
                                                    </div>
                                                    <div class="pwcp-strategy-check"></div>
                                                </label>
                                            </div>
                                            
                                            <div class="pwcp-strategy-card pwcp-premium-locked">
                                                <input type="radio"
                                                       id="assignment_category"
                                                       name="assignment_type"
                                                       value="category"
                                                       class="pwcp-strategy-input"
                                                       disabled
                                                       <?php checked($is_edit ? $calculator->assignment_type : '', 'category'); ?>>
                                                <label for="assignment_category" class="pwcp-strategy-label">
                                                    <div class="pwcp-strategy-icon pwcp-icon-category"></div>
                                                    <div class="pwcp-strategy-content">
                                                        <h4 class="pwcp-strategy-title"><?php esc_html_e('Category Calculator', 'pricewise-calculator-pro'); ?> <?php if (class_exists('PWCP_Premium_Helper')) { echo wp_kses_post(PWCP_Premium_Helper::render_premium_badge()); } ?></h4>
                                                        <p class="pwcp-strategy-desc"><?php esc_html_e('Applied to entire product categories', 'pricewise-calculator-pro'); ?></p>
                                                    </div>
                                                    <div class="pwcp-strategy-check"></div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pwcp-tab-panel <?php echo ($active_tab === 'formula') ? 'pwcp-tab-active' : ''; ?>" data-panel="formula">
                            <div class="pwcp-panel-header">
                                <h2 class="pwcp-panel-title"><?php esc_html_e('Formula Editor', 'pricewise-calculator-pro'); ?></h2>
                                <p class="pwcp-panel-description">
                                    <?php esc_html_e('Define the calculation logic using field names and mathematical operators with smart field analysis', 'pricewise-calculator-pro'); ?>
                                </p>
                                <div class="pwcp-panel-actions">
                                    <button type="button" class="pwcp-btn pwcp-btn-ghost pwcp-btn-sm" id="formula-help">
                                        <svg class="pwcp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10"/>
                                            <path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/>
                                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                                        </svg>
                                        <?php esc_html_e('Help', 'pricewise-calculator-pro'); ?>
                                    </button>
                                </div>
                            </div>

                            <div class="pwcp-formula-workspace">
                                <div class="pwcp-formula-editor-container">
                                    <div class="pwcp-formula-toolbar">
                                        <div class="pwcp-toolbar-section">
                                            <span class="pwcp-toolbar-label"><?php esc_html_e('Operators:', 'pricewise-calculator-pro'); ?></span>
                                            <div class="pwcp-operator-buttons">
                                                <button type="button" class="pwcp-operator-btn" data-operator=" + " title="<?php esc_attr_e('Addition', 'pricewise-calculator-pro'); ?>">+</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator=" - " title="<?php esc_attr_e('Subtraction', 'pricewise-calculator-pro'); ?>">-</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator=" * " title="<?php esc_attr_e('Multiplication', 'pricewise-calculator-pro'); ?>">×</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator=" / " title="<?php esc_attr_e('Division', 'pricewise-calculator-pro'); ?>">÷</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator="(" title="<?php esc_attr_e('Open Parenthesis', 'pricewise-calculator-pro'); ?>">(</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator=")" title="<?php esc_attr_e('Close Parenthesis', 'pricewise-calculator-pro'); ?>">)</button>
                                            </div>
                                        </div>
                                        <div class="pwcp-toolbar-section">
                                            <span class="pwcp-toolbar-label"><?php esc_html_e('Functions:', 'pricewise-calculator-pro'); ?></span>
                                            <div class="pwcp-operator-buttons">
                                                <button type="button" class="pwcp-operator-btn" data-operator="max(" title="<?php esc_attr_e('Biggest value - use for a minimum charge', 'pricewise-calculator-pro'); ?>">max</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator="min(" title="<?php esc_attr_e('Smallest value - use for a maximum cap', 'pricewise-calculator-pro'); ?>">min</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator="round(" title="<?php esc_attr_e('Round to the nearest whole number', 'pricewise-calculator-pro'); ?>">round</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator="ceil(" title="<?php esc_attr_e('Round up', 'pricewise-calculator-pro'); ?>">ceil</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator="floor(" title="<?php esc_attr_e('Round down', 'pricewise-calculator-pro'); ?>">floor</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator="abs(" title="<?php esc_attr_e('Always positive number', 'pricewise-calculator-pro'); ?>">abs</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator="if(" title="<?php esc_attr_e('Choose a value based on a rule', 'pricewise-calculator-pro'); ?>">if</button>
                                            </div>
                                        </div>
                                        <div class="pwcp-toolbar-section">
                                            <span class="pwcp-toolbar-label"><?php esc_html_e('Compare:', 'pricewise-calculator-pro'); ?></span>
                                            <div class="pwcp-operator-buttons">
                                                <button type="button" class="pwcp-operator-btn" data-operator=" &gt; " title="<?php esc_attr_e('Greater than', 'pricewise-calculator-pro'); ?>">&gt;</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator=" &lt; " title="<?php esc_attr_e('Less than', 'pricewise-calculator-pro'); ?>">&lt;</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator=" &gt;= " title="<?php esc_attr_e('Greater than or equal', 'pricewise-calculator-pro'); ?>">&ge;</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator=" &lt;= " title="<?php esc_attr_e('Less than or equal', 'pricewise-calculator-pro'); ?>">&le;</button>
                                                <button type="button" class="pwcp-operator-btn" data-operator=", " title="<?php esc_attr_e('Comma - separates values inside a function', 'pricewise-calculator-pro'); ?>">,</button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="pwcp-formula-input-container">
                                        <div class="pwcp-formula-line-numbers"></div>
                                        <textarea id="calculator_formula" 
                                                  name="calculator_formula" 
                                                  class="pwcp-formula-input"
                                                  placeholder="<?php esc_attr_e('Enter your formula here... Example: length * width * price_per_sqft', 'pricewise-calculator-pro'); ?>"
                                                  rows="10"><?php echo $is_edit ? esc_textarea((string) $calculator->formula) : ''; ?></textarea>
                                    </div>
                                    
                                    <div class="pwcp-formula-status" id="formula-status">
                                        <div class="pwcp-status-indicator pwcp-status-pending">
                                            <svg class="pwcp-status-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <circle cx="12" cy="12" r="10"/>
                                                <path d="M12 6v6l4 2"/>
                                            </svg>
                                            <span><?php esc_html_e('Formula not validated', 'pricewise-calculator-pro'); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="pwcp-examples-section">
                                    <h4><?php esc_html_e('Formula Examples', 'pricewise-calculator-pro'); ?></h4>
                                    <div class="pwcp-examples-grid">
                                        <div class="pwcp-example-card" data-formula="length * width">
                                            <div class="pwcp-example-code">length * width</div>
                                            <p class="pwcp-example-desc"><?php esc_html_e('Area calculation', 'pricewise-calculator-pro'); ?></p>
                                        </div>
                                        <div class="pwcp-example-card" data-formula="principal * (rate / 100) * time">
                                            <div class="pwcp-example-code">principal * (rate / 100) * time</div>
                                            <p class="pwcp-example-desc"><?php esc_html_e('Simple interest', 'pricewise-calculator-pro'); ?></p>
                                        </div>
                                        <div class="pwcp-example-card" data-formula="weight / (height * height)">
                                            <div class="pwcp-example-code">weight / (height * height)</div>
                                            <p class="pwcp-example-desc"><?php esc_html_e('BMI calculation', 'pricewise-calculator-pro'); ?></p>
                                        </div>
                                        <div class="pwcp-example-card" data-formula="price * quantity * (1 + tax_rate / 100)">
                                            <div class="pwcp-example-code">price * quantity * (1 + tax_rate / 100)</div>
                                            <p class="pwcp-example-desc"><?php esc_html_e('Price with tax', 'pricewise-calculator-pro'); ?></p>
                                        </div>
                                        <div class="pwcp-example-card" data-formula="max(length * width * 50, 30)">
                                            <div class="pwcp-example-code">max(length * width * 50, 30)</div>
                                            <p class="pwcp-example-desc"><?php esc_html_e('Minimum charge of 30', 'pricewise-calculator-pro'); ?></p>
                                        </div>
                                        <div class="pwcp-example-card" data-formula="ceil(length / 10) * 10">
                                            <div class="pwcp-example-code">ceil(length / 10) * 10</div>
                                            <p class="pwcp-example-desc"><?php esc_html_e('Round up to whole units', 'pricewise-calculator-pro'); ?></p>
                                        </div>
                                        <div class="pwcp-example-card" data-formula="if(qty &gt; 100, qty * 0.9, qty)">
                                            <div class="pwcp-example-code">if(qty &gt; 100, qty * 0.9, qty)</div>
                                            <p class="pwcp-example-desc"><?php esc_html_e('10% off when over 100', 'pricewise-calculator-pro'); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pwcp-tab-panel <?php echo ($active_tab === 'fields') ? 'pwcp-tab-active' : ''; ?>" data-panel="fields">
                            <div class="pwcp-panel-header">
                                <h2 class="pwcp-panel-title"><?php esc_html_e('Input Fields', 'pricewise-calculator-pro'); ?></h2>
                                <p class="pwcp-panel-description">
                                    <?php esc_html_e('Configure the input fields that users will interact with. Click "Add Field" to open the field editor.', 'pricewise-calculator-pro'); ?>
                                </p>
                                <div class="pwcp-panel-actions">
                                    <button type="button" class="pwcp-btn pwcp-btn-primary pwcp-add-field <?php echo !$calculator_id ? 'pwcp-hidden' : ''; ?>">
                                        <svg class="pwcp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <line x1="12" y1="5" x2="12" y2="19"/>
                                            <line x1="5" y1="12" x2="19" y2="12"/>
                                        </svg>
                                        <?php esc_html_e('Add Field', 'pricewise-calculator-pro'); ?>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="pwcp-fields-workspace">
                                <div id="pwcp-fields-container" class="pwcp-fields-container">
                                    <?php if (!$calculator_id): ?>
                                        <div class="pwcp-info-card" id="save-calculator-first-message">
                                            <div class="pwcp-info-icon">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <circle cx="12" cy="12" r="10"/>
                                                    <path d="M12 16v-4"/>
                                                    <path d="M12 8h.01"/>
                                                </svg>
                                            </div>
                                            <div class="pwcp-info-content">
                                                <h4><?php esc_html_e('Save Calculator First', 'pricewise-calculator-pro'); ?></h4>
                                                <p><?php esc_html_e('Please save the calculator in the Basic Information tab to start adding input fields.', 'pricewise-calculator-pro'); ?></p>
                                            </div>
                                        </div>
                                    <?php elseif (empty($fields)): ?>
                                        <div class="pwcp-empty-state">
                                            <div class="pwcp-empty-illustration">
                                                <svg class="pwcp-empty-icon" viewBox="0 0 200 150">
                                                    <defs>
                                                        <linearGradient id="field-gradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                                            <stop offset="0%" style="stop-color:#6366f1;stop-opacity:0.1"/>
                                                            <stop offset="100%" style="stop-color:#a855f7;stop-opacity:0.1"/>
                                                        </linearGradient>
                                                    </defs>
                                                    <rect x="30" y="30" width="140" height="20" rx="4" fill="url(#field-gradient)" stroke="#6366f1" stroke-width="1"/>
                                                    <rect x="30" y="60" width="100" height="20" rx="4" fill="url(#field-gradient)" stroke="#8b5cf6" stroke-width="1"/>
                                                    <rect x="30" y="90" width="120" height="20" rx="4" fill="url(#field-gradient)" stroke="#a855f7" stroke-width="1"/>
                                                    <circle cx="180" cy="40" r="8" fill="#6366f1" opacity="0.3"/>
                                                    <circle cx="150" cy="70" r="6" fill="#8b5cf6" opacity="0.3"/>
                                                    <circle cx="170" cy="100" r="7" fill="#a855f7" opacity="0.3"/>
                                                </svg>
                                            </div>
                                            <h3><?php esc_html_e('No Fields Yet', 'pricewise-calculator-pro'); ?></h3>
                                            <p><?php esc_html_e('Add input fields to collect data from users for your calculations.', 'pricewise-calculator-pro'); ?></p>
                                            <button type="button" class="pwcp-btn pwcp-btn-primary pwcp-btn-icon pwcp-add-field">
                                                <svg class="pwcp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <line x1="12" y1="5" x2="12" y2="19"/>
                                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                                </svg>
                                                <?php esc_html_e('Add Your First Field', 'pricewise-calculator-pro'); ?>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($fields as $field) : ?>
                                            <?php $this->pwcp_render_field_editor($field); ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="pwcp-tab-panel <?php echo ($active_tab === 'settings') ? 'pwcp-tab-active' : ''; ?>" data-panel="settings">
                            <div class="pwcp-panel-header">
                                <h2 class="pwcp-panel-title"><?php esc_html_e('Calculator Settings', 'pricewise-calculator-pro'); ?></h2>
                                <p class="pwcp-panel-description">
                                    <?php esc_html_e('Configure publication settings for your calculator', 'pricewise-calculator-pro'); ?>
                                </p>
                            </div>

                            <div class="pwcp-settings-grid">
                                <div class="pwcp-settings-section">
                                    <h3><?php esc_html_e('Publication Settings', 'pricewise-calculator-pro'); ?></h3>
                                    
                                    <div class="pwcp-field-group">
                                        <label for="calculator_status" class="pwcp-field-label"><?php esc_html_e('Status', 'pricewise-calculator-pro'); ?></label>
                                        <div class="pwcp-select-wrapper">
                                            <select name="calculator_status" id="calculator_status" class="pwcp-select-modern">
                                                <option value="active" <?php selected($is_edit ? $calculator->status : 'active', 'active'); ?>>
                                                    <?php esc_html_e('Active', 'pricewise-calculator-pro'); ?>
                                                </option>
                                                <option value="inactive" <?php selected($is_edit ? $calculator->status : '', 'inactive'); ?>>
                                                    <?php esc_html_e('Inactive', 'pricewise-calculator-pro'); ?>
                                                </option>
                                            </select>
                                            <div class="pwcp-select-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint">
                                            <?php esc_html_e('Only active calculators will be displayed to users', 'pricewise-calculator-pro'); ?>
                                        </div>
                                    </div>

                                    <?php
                                    $pwcp_display_style = (class_exists('PWCP_Premium_Helper') && !PWCP_Premium_Helper::is_layout_available('steps')) ? 'all' : 'steps';
                                    if ($is_edit && isset($calculator->settings) && !empty($calculator->settings)) {
                                        $pwcp_dec = json_decode($calculator->settings, true);
                                        if (is_array($pwcp_dec) && !empty($pwcp_dec['display_style'])) {
                                            $pwcp_display_style = $pwcp_dec['display_style'];
                                        }
                                    }
                                    // Free version: never select the locked step-by-step layout; fall back to all-in-one.
                                    if (class_exists('PWCP_Premium_Helper') && !PWCP_Premium_Helper::is_layout_available($pwcp_display_style)) {
                                        $pwcp_display_style = 'all';
                                    }
                                    ?>
                                    <div class="pwcp-field-group">
                                        <label for="calculator_display_style" class="pwcp-field-label"><?php esc_html_e('Display style', 'pricewise-calculator-pro'); ?></label>
                                        <div class="pwcp-select-wrapper">
                                            <select name="calculator_display_style" id="calculator_display_style" class="pwcp-select-modern">
                                                <?php $pwcp_steps_free = !class_exists('PWCP_Premium_Helper') || PWCP_Premium_Helper::is_layout_available('steps'); ?>
                                                <option value="steps" <?php selected($pwcp_display_style, 'steps'); ?> <?php disabled(!$pwcp_steps_free); ?>>
                                                    <?php esc_html_e('Step-by-step (one question at a time)', 'pricewise-calculator-pro'); ?><?php echo $pwcp_steps_free ? '' : ' 🔒 (' . esc_html__('Premium', 'pricewise-calculator-pro') . ')'; ?>
                                                </option>
                                                <option value="all" <?php selected($pwcp_display_style, 'all'); ?>>
                                                    <?php esc_html_e('All-in-one (show every field together)', 'pricewise-calculator-pro'); ?>
                                                </option>
                                                <option value="inline" <?php selected($pwcp_display_style, 'inline'); ?>>
                                                    <?php esc_html_e('Inline (no box - blends into your theme)', 'pricewise-calculator-pro'); ?>
                                                </option>
                                            </select>
                                            <div class="pwcp-select-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint">
                                            <?php esc_html_e('How the calculator looks on the product page. A calculator with only one field always shows as a single panel.', 'pricewise-calculator-pro'); ?>
                                        </div>
                                    </div>

                                    <div class="pwcp-field-group">
                                        <label for="calculator_priority" class="pwcp-field-label"><?php esc_html_e('Priority', 'pricewise-calculator-pro'); ?></label>
                                        <div class="pwcp-input-wrapper">
                                            <input type="number" 
                                                   name="calculator_priority" 
                                                   id="calculator_priority" 
                                                   value="<?php echo esc_attr((string) ($is_edit ? absint($calculator->priority) : 1)); ?>" 
                                                   min="1" 
                                                   max="100" 
                                                   class="pwcp-input-modern">
                                            <div class="pwcp-input-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint">
                                            <?php esc_html_e('Higher numbers = higher priority when multiple calculators are available', 'pricewise-calculator-pro'); ?>
                                        </div>
                                    </div>

                                    <div class="pwcp-field-group">
                                        <div class="pwcp-checkbox-group">
                                            <label class="pwcp-checkbox-label">
                                                <input type="checkbox" 
                                                       id="hide_quantity_selector" 
                                                       name="hide_quantity_selector" 
                                                       value="1"
                                                       class="pwcp-checkbox-input"
                                                       <?php checked($is_edit && isset($calculator->hide_quantity_selector) ? $calculator->hide_quantity_selector : 0, 1); ?>>
                                                <div class="pwcp-checkbox-custom"></div>
                                                <span class="pwcp-checkbox-text"><?php esc_html_e('Hide Quantity Selector', 'pricewise-calculator-pro'); ?></span>
                                            </label>
                                        </div>
                                        <div class="pwcp-field-hint">
                                            <?php esc_html_e('Hide the quantity selector on product pages where this calculator is active', 'pricewise-calculator-pro'); ?>
                                        </div>
                                    </div>

                                    <?php
                                    $pwcp_settings_dec = ( $is_edit && ! empty( $calculator->settings ) ) ? json_decode( $calculator->settings, true ) : array();
                                    $pwcp_min_charge   = ( is_array( $pwcp_settings_dec ) && isset( $pwcp_settings_dec['min_charge'] ) ) ? $pwcp_settings_dec['min_charge'] : '';
                                    $pwcp_setup_fee    = ( is_array( $pwcp_settings_dec ) && isset( $pwcp_settings_dec['setup_fee'] ) ) ? $pwcp_settings_dec['setup_fee'] : '';
                                    $pwcp_var_mode     = ( is_array( $pwcp_settings_dec ) && ! empty( $pwcp_settings_dec['variation_price_mode'] ) ) ? $pwcp_settings_dec['variation_price_mode'] : 'replace';
                                    $pwcp_buy_mode     = ( is_array( $pwcp_settings_dec ) && ! empty( $pwcp_settings_dec['buy_button_mode'] ) ) ? $pwcp_settings_dec['buy_button_mode'] : 'add_to_cart';
                                    $pwcp_ship_weight  = ( is_array( $pwcp_settings_dec ) && isset( $pwcp_settings_dec['shipping_weight_formula'] ) ) ? $pwcp_settings_dec['shipping_weight_formula'] : '';
                                    $pwcp_ship_dims    = ( is_array( $pwcp_settings_dec ) && isset( $pwcp_settings_dec['shipping_dims_field'] ) ) ? $pwcp_settings_dec['shipping_dims_field'] : '';
                                    ?>
                                    <div class="pwcp-field-group">
                                        <label for="calculator_min_charge" class="pwcp-field-label"><?php esc_html_e('Minimum charge', 'pricewise-calculator-pro'); ?> <?php if (class_exists('PWCP_Premium_Helper')) { echo wp_kses_post(PWCP_Premium_Helper::render_premium_badge()); } ?></label>
                                        <div class="pwcp-input-wrapper">
                                            <input type="number" min="0" step="0.01" name="calculator_min_charge" id="calculator_min_charge" value="<?php echo esc_attr( (string) $pwcp_min_charge ); ?>" placeholder="0" class="pwcp-input-modern" disabled>
                                            <div class="pwcp-input-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint"><?php esc_html_e('Never charge less than this for a job. Leave at 0 for no minimum.', 'pricewise-calculator-pro'); ?></div>
                                    </div>

                                    <div class="pwcp-field-group">
                                        <label for="calculator_setup_fee" class="pwcp-field-label"><?php esc_html_e('One-time setup fee', 'pricewise-calculator-pro'); ?> <?php if (class_exists('PWCP_Premium_Helper')) { echo wp_kses_post(PWCP_Premium_Helper::render_premium_badge()); } ?></label>
                                        <div class="pwcp-input-wrapper">
                                            <input type="number" min="0" step="0.01" name="calculator_setup_fee" id="calculator_setup_fee" value="<?php echo esc_attr( (string) $pwcp_setup_fee ); ?>" placeholder="0" class="pwcp-input-modern" disabled>
                                            <div class="pwcp-input-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint"><?php esc_html_e('Added once to the price (not per item). Leave at 0 for none.', 'pricewise-calculator-pro'); ?></div>
                                    </div>

                                    <div class="pwcp-field-group">
                                        <label for="calculator_variation_price_mode" class="pwcp-field-label"><?php esc_html_e('Variable product price', 'pricewise-calculator-pro'); ?></label>
                                        <div class="pwcp-select-wrapper">
                                            <select name="calculator_variation_price_mode" id="calculator_variation_price_mode" class="pwcp-select-modern">
                                                <option value="replace" <?php selected( $pwcp_var_mode, 'replace' ); ?>><?php esc_html_e('Replace - the calculator decides the whole price', 'pricewise-calculator-pro'); ?></option>
                                                <option value="add" <?php selected( $pwcp_var_mode, 'add' ); ?>><?php esc_html_e('Add on top - chosen variation price + the calculator', 'pricewise-calculator-pro'); ?></option>
                                                <option value="formula" <?php selected( $pwcp_var_mode, 'formula' ); ?>><?php esc_html_e('Use base_price in the formula', 'pricewise-calculator-pro'); ?></option>
                                            </select>
                                            <div class="pwcp-select-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint"><?php esc_html_e('Only matters for variable products (size/colour with their own prices). "Replace" ignores the variation price. "Add on top" charges the variation price plus the calculator. "Use base_price" lets you put base_price in your formula, e.g. base_price + area * 10.', 'pricewise-calculator-pro'); ?></div>
                                    </div>

                                    <div class="pwcp-field-group">
                                        <label for="calculator_buy_button_mode" class="pwcp-field-label"><?php esc_html_e('Purchase button', 'pricewise-calculator-pro'); ?></label>
                                        <div class="pwcp-select-wrapper">
                                            <select name="calculator_buy_button_mode" id="calculator_buy_button_mode" class="pwcp-select-modern">
                                                <option value="add_to_cart" <?php selected( $pwcp_buy_mode, 'add_to_cart' ); ?>><?php esc_html_e('Add to cart (default)', 'pricewise-calculator-pro'); ?></option>
                                                <option value="buy_now" <?php selected( $pwcp_buy_mode, 'buy_now' ); ?>><?php esc_html_e('Buy now - skip the cart, go straight to checkout', 'pricewise-calculator-pro'); ?></option>
                                            </select>
                                            <div class="pwcp-select-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint"><?php esc_html_e('"Buy now" turns the button into one-click checkout: it adds the configured item and sends the customer straight to checkout, skipping the cart. Best for made-to-order products bought one at a time. The price is still worked out and checked on the server.', 'pricewise-calculator-pro'); ?></div>
                                    </div>

                                    <div class="pwcp-field-group">
                                        <label for="calculator_shipping_weight_formula" class="pwcp-field-label"><?php esc_html_e('Shipping weight formula (optional)', 'pricewise-calculator-pro'); ?> <?php if (class_exists('PWCP_Premium_Helper')) { echo wp_kses_post(PWCP_Premium_Helper::render_premium_badge()); } ?></label>
                                        <div class="pwcp-input-wrapper">
                                            <input type="text" name="calculator_shipping_weight_formula" id="calculator_shipping_weight_formula" value="<?php echo esc_attr( (string) $pwcp_ship_weight ); ?>" placeholder="<?php esc_attr_e('e.g. area * 0.45', 'pricewise-calculator-pro'); ?>" class="pwcp-input-modern" disabled>
                                            <div class="pwcp-input-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint"><?php esc_html_e('For weight-based shipping on made-to-order items (e.g. banners). Works out the line\'s weight from the customer\'s choices, same formula style as pricing. Uses your store\'s weight unit. Leave blank to use the product\'s normal weight.', 'pricewise-calculator-pro'); ?></div>
                                    </div>

                                    <div class="pwcp-field-group">
                                        <label for="calculator_shipping_dims_field" class="pwcp-field-label"><?php esc_html_e('Shipping dimensions from field (optional)', 'pricewise-calculator-pro'); ?> <?php if (class_exists('PWCP_Premium_Helper')) { echo wp_kses_post(PWCP_Premium_Helper::render_premium_badge()); } ?></label>
                                        <div class="pwcp-input-wrapper">
                                            <input type="text" name="calculator_shipping_dims_field" id="calculator_shipping_dims_field" value="<?php echo esc_attr( (string) $pwcp_ship_dims ); ?>" placeholder="<?php esc_attr_e('measurement field key, e.g. size', 'pricewise-calculator-pro'); ?>" class="pwcp-input-modern" disabled>
                                            <div class="pwcp-input-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint"><?php esc_html_e('The key of a measurement field. The width/length/height the customer enters become the item\'s shipping size (in your store\'s dimension unit). Leave blank to use the product\'s normal size.', 'pricewise-calculator-pro'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="pwcp-tab-panel <?php echo ($active_tab === 'layout') ? 'pwcp-tab-active' : ''; ?>" data-panel="layout">
                            <div class="pwcp-panel-header">
                                <div class="pwcp-section-title">
                                    <h2><?php esc_html_e('Layout', 'pricewise-calculator-pro'); ?></h2>
                                    <p><?php esc_html_e('A live preview of your calculator, the way customers see it. Set each field\'s width on its card in the Fields tab; the rows update here.', 'pricewise-calculator-pro'); ?></p>
                                </div>
                            </div>
                            <div id="pwcp-layout-canvas" class="pwcp-layout-canvas"></div>
                        </div>
                    </form>
                </div>
            </div>

            <div id="pwcp-field-modal" class="pwcp-modal pwcp-hidden">
                <div class="pwcp-modal-overlay"></div>
                <div class="pwcp-modal-container">
                    <div class="pwcp-modal-header">
                        <h3 class="pwcp-modal-title"><?php esc_html_e('Add New Field', 'pricewise-calculator-pro'); ?></h3>
                        <button type="button" class="pwcp-modal-close" id="pwcp-modal-close">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"/>
                                <line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    </div>
                    
                    <div class="pwcp-modal-content">
                        <form id="pwcp-field-modal-form">
                            <div class="pwcp-modal-grid">
                                <div class="pwcp-modal-section">
                                    <h4><?php esc_html_e('Basic Settings', 'pricewise-calculator-pro'); ?></h4>
                                    
                                    <div class="pwcp-field-group">
                                        <label class="pwcp-field-label pwcp-required">
                                            <?php esc_html_e('Field Label', 'pricewise-calculator-pro'); ?>
                                        </label>
                                        <div class="pwcp-input-wrapper">
                                            <input type="text" 
                                                   id="modal-field-label" 
                                                   class="pwcp-input-modern" 
                                                   placeholder="<?php esc_attr_e('e.g., Product Price, Quantity', 'pricewise-calculator-pro'); ?>"
                                                   required>
                                            <div class="pwcp-input-highlight"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="pwcp-field-group">
                                        <label class="pwcp-field-label pwcp-required">
                                            <?php esc_html_e('Field Key', 'pricewise-calculator-pro'); ?>
                                        </label>
                                        <div class="pwcp-input-wrapper">
                                            <input type="text" 
                                                   id="modal-field-key" 
                                                   class="pwcp-input-modern" 
                                                   placeholder="<?php esc_attr_e('e.g., product_price, quantity', 'pricewise-calculator-pro'); ?>"
                                                   required>
                                            <div class="pwcp-input-highlight"></div>
                                        </div>
                                        <div class="pwcp-field-hint">
                                            <?php esc_html_e('Used in formulas (lowercase, underscores only)', 'pricewise-calculator-pro'); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="pwcp-field-group">
                                        <label class="pwcp-field-label">
                                            <?php esc_html_e('Field Type', 'pricewise-calculator-pro'); ?>
                                        </label>
                                        <div class="pwcp-select-wrapper">
                                            <select id="modal-field-type" class="pwcp-select-modern">
                                                <?php
                                                $pwcp_field_types = array(
                                                    'text'         => __('Text', 'pricewise-calculator-pro'),
                                                    'number'       => __('Number', 'pricewise-calculator-pro'),
                                                    'dropdown'     => __('Dropdown', 'pricewise-calculator-pro'),
                                                    'radio'        => __('Radio Buttons', 'pricewise-calculator-pro'),
                                                    'checkbox'     => __('Checkboxes', 'pricewise-calculator-pro'),
                                                    'slider'       => __('Slider', 'pricewise-calculator-pro'),
                                                    'file'         => __('File Upload', 'pricewise-calculator-pro'),
                                                    'price_table'  => __('Price by size (table)', 'pricewise-calculator-pro'),
                                                    'price_matrix' => __('Price grid (size × quantity)', 'pricewise-calculator-pro'),
                                                    'measurement'  => __('Sell by measurement (area / length / volume / weight)', 'pricewise-calculator-pro'),
                                                    'date'         => __('Date / booking (single date or date range)', 'pricewise-calculator-pro'),
                                                    'addons'       => __('Add-ons (optional extras)', 'pricewise-calculator-pro'),
                                                );
                                                foreach ($pwcp_field_types as $pwcp_ft_value => $pwcp_ft_label) {
                                                    $pwcp_ft_free = !class_exists('PWCP_Premium_Helper') || PWCP_Premium_Helper::is_field_type_available($pwcp_ft_value);
                                                    $pwcp_ft_text = $pwcp_ft_label . ($pwcp_ft_free ? '' : ' 🔒 (' . __('Premium', 'pricewise-calculator-pro') . ')');
                                                    printf(
                                                        '<option value="%1$s"%2$s%3$s>%4$s</option>',
                                                        esc_attr($pwcp_ft_value),
                                                        ('number' === $pwcp_ft_value ? ' selected' : ''),
                                                        ($pwcp_ft_free ? '' : ' disabled'),
                                                        esc_html($pwcp_ft_text)
                                                    );
                                                }
                                                ?>
                                            </select>
                                            <div class="pwcp-select-highlight"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="pwcp-field-group">
                                        <label class="pwcp-field-label">
                                            <?php esc_html_e('Default Value', 'pricewise-calculator-pro'); ?>
                                        </label>
                                        <div class="pwcp-input-wrapper">
                                            <input type="text" 
                                                   id="modal-field-default" 
                                                   class="pwcp-input-modern" 
                                                   placeholder="<?php esc_attr_e('Optional default value', 'pricewise-calculator-pro'); ?>">
                                            <div class="pwcp-input-highlight"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="pwcp-checkbox-group">
                                        <label class="pwcp-checkbox-label">
                                            <input type="checkbox" id="modal-field-required" class="pwcp-checkbox-input">
                                            <div class="pwcp-checkbox-custom"></div>
                                            <span class="pwcp-checkbox-text"><?php esc_html_e('Required Field', 'pricewise-calculator-pro'); ?></span>
                                        </label>
                                    </div>

                                    <input type="hidden" id="modal-field-width" value="full">
                                </div>
                                
                                <div class="pwcp-modal-section">
                                    <h4><?php esc_html_e('Field Options', 'pricewise-calculator-pro'); ?></h4>
                                    
                                    <div id="modal-number-options" class="pwcp-field-options">
                                        <div class="pwcp-field-group">
                                            <label class="pwcp-field-label"><?php esc_html_e('Min Value', 'pricewise-calculator-pro'); ?></label>
                                            <div class="pwcp-input-wrapper">
                                                <input type="number" id="modal-field-min" class="pwcp-input-modern" value="0">
                                                <div class="pwcp-input-highlight"></div>
                                            </div>
                                        </div>
                                        <div class="pwcp-field-group">
                                            <label class="pwcp-field-label"><?php esc_html_e('Max Value', 'pricewise-calculator-pro'); ?></label>
                                            <div class="pwcp-input-wrapper">
                                                <input type="number" id="modal-field-max" class="pwcp-input-modern" value="1000">
                                                <div class="pwcp-input-highlight"></div>
                                            </div>
                                        </div>
                                        <div class="pwcp-field-group">
                                            <label class="pwcp-field-label"><?php esc_html_e('Step', 'pricewise-calculator-pro'); ?></label>
                                            <div class="pwcp-input-wrapper">
                                                <input type="number" id="modal-field-step" class="pwcp-input-modern" value="1" step="0.1">
                                                <div class="pwcp-input-highlight"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="modal-rate-options" class="pwcp-field-options pwcp-hidden">
                                        <div class="pwcp-field-group">
                                            <label class="pwcp-field-label" for="modal-field-price-per-unit"><?php esc_html_e('Price per unit (optional)', 'pricewise-calculator-pro'); ?></label>
                                            <div class="pwcp-input-wrapper">
                                                <input type="number" step="0.01" min="0" id="modal-field-price-per-unit" class="pwcp-input-modern" placeholder="<?php esc_attr_e('e.g. 4.50', 'pricewise-calculator-pro'); ?>">
                                                <div class="pwcp-input-highlight"></div>
                                            </div>
                                            <div class="pwcp-field-hint"><?php esc_html_e('No-formula pricing: price = this field value x this rate (e.g. area x 4.50). Used only when the Formula tab is left empty; if you write a formula, your formula is used instead. Leave blank for none.', 'pricewise-calculator-pro'); ?></div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <div class="pwcp-modal-footer">
                        <button type="button" class="pwcp-btn pwcp-btn-outline" id="pwcp-modal-cancel">
                            <?php esc_html_e('Cancel', 'pricewise-calculator-pro'); ?>
                        </button>
                        <button type="button" class="pwcp-btn pwcp-btn-primary" id="pwcp-modal-save">
                            <svg class="pwcp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            <?php esc_html_e('Add Field', 'pricewise-calculator-pro'); ?>
                        </button>
                    </div>
                </div>
            </div>

            <div id="pwcp-formula-help-modal" class="pwcp-modal pwcp-formula-help-modal pwcp-hidden">
                <div class="pwcp-modal-overlay"></div>
                <div class="pwcp-modal-container">
                    <div class="pwcp-modal-header">
                        <h3 class="pwcp-modal-title"><?php esc_html_e('Formula Editor Help', 'pricewise-calculator-pro'); ?></h3>
                        <button type="button" class="pwcp-modal-close" id="pwcp-formula-help-close">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"/>
                                <line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    </div>
                    
                    <div class="pwcp-modal-content">
                        <div class="pwcp-modal-grid">
                            <div class="pwcp-modal-section">
                                <h4><?php esc_html_e('Basic Formula Syntax', 'pricewise-calculator-pro'); ?></h4>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Field References', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <?php esc_html_e('Use exact field keys from your Fields tab:', 'pricewise-calculator-pro'); ?><br>
                                        <code>price</code>, <code>quantity</code>, <code>tax_rate</code><br>
                                        <?php esc_html_e('Must match exactly - case sensitive!', 'pricewise-calculator-pro'); ?>
                                    </div>
                                </div>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Mathematical Operators', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <code>+</code> <?php esc_html_e('Addition', 'pricewise-calculator-pro'); ?> &nbsp;&nbsp;
                                        <code>-</code> <?php esc_html_e('Subtraction', 'pricewise-calculator-pro'); ?><br>
                                        <code>*</code> <?php esc_html_e('Multiplication', 'pricewise-calculator-pro'); ?> &nbsp;&nbsp;
                                        <code>/</code> <?php esc_html_e('Division', 'pricewise-calculator-pro'); ?><br>
                                        <code>( )</code> <?php esc_html_e('Parentheses for grouping', 'pricewise-calculator-pro'); ?>
                                    </div>
                                </div>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Numbers & Decimals', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <?php esc_html_e('Whole numbers:', 'pricewise-calculator-pro'); ?> <code>10</code>, <code>100</code><br>
                                        <?php esc_html_e('Decimals:', 'pricewise-calculator-pro'); ?> <code>1.5</code>, <code>0.25</code>, <code>12.99</code><br>
                                        <?php esc_html_e('Percentages:', 'pricewise-calculator-pro'); ?> <code>price * 1.15</code> <?php esc_html_e('(15% markup)', 'pricewise-calculator-pro'); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="pwcp-modal-section">
                                <h4><?php esc_html_e('Common Formula Examples', 'pricewise-calculator-pro'); ?></h4>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Basic Calculations', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <strong><?php esc_html_e('Simple total:', 'pricewise-calculator-pro'); ?></strong><br>
                                        <code>price * quantity</code><br><br>
                                        <strong><?php esc_html_e('With tax:', 'pricewise-calculator-pro'); ?></strong><br>
                                        <code>price * quantity * (1 + tax_rate / 100)</code><br><br>
                                        <strong><?php esc_html_e('Area pricing:', 'pricewise-calculator-pro'); ?></strong><br>
                                        <code>length * width * price_per_sqm</code>
                                    </div>
                                </div>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Advanced Examples', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <strong><?php esc_html_e('Volume calculation:', 'pricewise-calculator-pro'); ?></strong><br>
                                        <code>length * width * height * rate</code><br><br>
                                        <strong><?php esc_html_e('Discount pricing:', 'pricewise-calculator-pro'); ?></strong><br>
                                        <code>price * (1 - discount_percent / 100)</code><br><br>
                                        <strong><?php esc_html_e('Complex formula:', 'pricewise-calculator-pro'); ?></strong><br>
                                        <code>(base_price + extras) * quantity</code>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="pwcp-modal-grid">
                            <div class="pwcp-modal-section">
                                <h4><?php esc_html_e('What\'s NOT Supported', 'pricewise-calculator-pro'); ?></h4>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Mathematical Functions', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <?php esc_html_e('Advanced functions are not supported:', 'pricewise-calculator-pro'); ?><br>
                                        <code>sin()</code>, <code>cos()</code>, <code>sqrt()</code><br>
                                        <code>log()</code>, <code>exp()</code>, <code>pow()</code>, <code>abs()</code>
                                    </div>
                                </div>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Conditional Logic', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <?php esc_html_e('No if/then statements:', 'pricewise-calculator-pro'); ?><br>
                                        <code>if (price > 100) then ...</code> ❌<br>
                                        <code>price > 50 ? value1 : value2</code> ❌<br>
                                        <?php esc_html_e('Use separate calculators for conditions.', 'pricewise-calculator-pro'); ?>
                                    </div>
                                </div>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Text Operations', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <?php esc_html_e('No text concatenation:', 'pricewise-calculator-pro'); ?><br>
                                        <code>"Total: " + price</code> ❌<br>
                                        <?php esc_html_e('Only numerical calculations supported.', 'pricewise-calculator-pro'); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="pwcp-modal-section">
                                <h4><?php esc_html_e('Common Mistakes', 'pricewise-calculator-pro'); ?></h4>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Field Name Errors', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <strong><?php esc_html_e('Wrong:', 'pricewise-calculator-pro'); ?></strong> <code>Product Price</code> <?php esc_html_e('(spaces)', 'pricewise-calculator-pro'); ?><br>
                                        <strong><?php esc_html_e('Right:', 'pricewise-calculator-pro'); ?></strong> <code>product_price</code><br><br>
                                        <strong><?php esc_html_e('Wrong:', 'pricewise-calculator-pro'); ?></strong> <code>Price</code> <?php esc_html_e('(wrong case)', 'pricewise-calculator-pro'); ?><br>
                                        <strong><?php esc_html_e('Right:', 'pricewise-calculator-pro'); ?></strong> <code>price</code> <?php esc_html_e('(exact match)', 'pricewise-calculator-pro'); ?>
                                    </div>
                                </div>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Syntax Errors', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <strong><?php esc_html_e('Wrong:', 'pricewise-calculator-pro'); ?></strong> <code>price x quantity</code><br>
                                        <strong><?php esc_html_e('Right:', 'pricewise-calculator-pro'); ?></strong> <code>price * quantity</code><br><br>
                                        <strong><?php esc_html_e('Wrong:', 'pricewise-calculator-pro'); ?></strong> <code>((price + tax)</code><br>
                                        <strong><?php esc_html_e('Right:', 'pricewise-calculator-pro'); ?></strong> <code>(price + tax)</code>
                                    </div>
                                </div>
                                
                                <div class="pwcp-field-group">
                                    <label class="pwcp-field-label"><?php esc_html_e('Missing Fields', 'pricewise-calculator-pro'); ?></label>
                                    <div class="pwcp-field-hint">
                                        <?php esc_html_e('Create fields first in Fields tab, then reference them. The editor shows warnings for missing fields.', 'pricewise-calculator-pro'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="pwcp-modal-footer">
                        <button type="button" class="pwcp-btn pwcp-btn-primary" id="pwcp-formula-help-close-footer">
                            <svg class="pwcp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 11l3 3L22 4"/>
                                <path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/>
                            </svg>
                            <?php esc_html_e('Got it, Thanks!', 'pricewise-calculator-pro'); ?>
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <style id="pwcp-layout-canvas-css">
        #pwcp-layout-canvas{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start;padding:6px 0;}
        #pwcp-layout-canvas .pwcp-lp-hint{flex:1 1 100%;color:#9a9a9a;font-size:12px;margin:0 0 2px;}
        #pwcp-layout-canvas .pwcp-lp-tile{position:relative;flex:1 1 100%;border:1px solid #e3e3e3;border-radius:10px;padding:14px 16px;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.04);}
        #pwcp-layout-canvas .pwcp-lp-tile.pwcp-card-w-half{flex:1 1 calc(50% - 8px);}
        #pwcp-layout-canvas .pwcp-lp-tile.pwcp-card-w-third{flex:1 1 calc(33.333% - 11px);}
        #pwcp-layout-canvas .pwcp-lp-bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:11px;color:#9a9a9a;text-transform:capitalize;}
        #pwcp-layout-canvas .pwcp-lp-wlabel{background:#f0f0f0;border-radius:4px;padding:1px 8px;color:#666;text-transform:none;}
        #pwcp-layout-canvas .pwcp-lp-wbtns{display:inline-flex;gap:3px;}
        #pwcp-layout-canvas .pwcp-lp-wbtn{border:1px solid #d9d9d9;background:#fff;color:#666;font-size:11px;padding:2px 9px;border-radius:5px;cursor:pointer;line-height:1.7;}
        #pwcp-layout-canvas .pwcp-lp-wbtn:hover{border-color:#844CA9;color:#844CA9;}
        #pwcp-layout-canvas .pwcp-lp-wbtn.on{background:#844CA9;border-color:#844CA9;color:#fff;}
        #pwcp-layout-canvas .pwcp-lp-label{font-weight:600;font-size:13px;margin-bottom:9px;color:#1c1b1f;}
        #pwcp-layout-canvas .pwcp-lp-req{color:#e45949;}
        #pwcp-layout-canvas .pwcp-lp-control{border:1px solid #d9d9d9;border-radius:7px;padding:11px 13px;color:#8a8a8a;font-size:13px;background:#fbfbfb;}
        #pwcp-layout-canvas .pwcp-lp-resize{position:absolute;top:8px;bottom:8px;right:-2px;width:16px;cursor:ew-resize;}
        #pwcp-layout-canvas .pwcp-lp-resize:after{content:"";position:absolute;top:50%;right:6px;transform:translateY(-50%);width:4px;height:28px;border-radius:3px;background:#cdb6e6;}
        #pwcp-layout-canvas .pwcp-lp-resize:hover:after{background:#844CA9;}
        #pwcp-layout-canvas .pwcp-lp-empty{flex:1 1 100%;color:#888;font-style:italic;padding:30px;text-align:center;border:1px dashed #ddd;border-radius:10px;}
        body.pwcp-lp-resizing{user-select:none;cursor:ew-resize;}
        #pwcp-layout-canvas .pwcp-lp-barleft{display:inline-flex;align-items:center;gap:7px;}
        #pwcp-layout-canvas .pwcp-lp-grip{cursor:grab;color:#bbb;font-size:15px;line-height:1;letter-spacing:-3px;user-select:none;padding:0 2px;}
        #pwcp-layout-canvas .pwcp-lp-grip:hover{color:#844CA9;}
        #pwcp-layout-canvas .pwcp-lp-tile.ui-sortable-helper{box-shadow:0 10px 26px rgba(0,0,0,.16);opacity:.97;}
        #pwcp-layout-canvas .pwcp-lp-placeholder{border:2px dashed #844CA9;border-radius:10px;background:#f7f1fb;visibility:visible !important;}
        body.pwcp-lp-dragging{cursor:grabbing;user-select:none;}
        @media (max-width:1100px){#pwcp-layout-canvas .pwcp-lp-tile{flex:1 1 100% !important;}}
        </style>
        <script>
        (function($){
            function esc(s){ return $('<div>').text(s==null?'':String(s)).html(); }
            function ctl(type){
                switch(type){
                    case 'dropdown': return 'Choose an option ▾';
                    case 'radio': return 'Pick one option';
                    case 'checkbox': return 'Tick options';
                    case 'slider': return 'Slide to choose';
                    case 'file': return 'Click to upload a file';
                    case 'price_table': return 'Enter a measurement';
                    case 'number': return 'Enter a number';
                    case 'measurement': return 'Enter measurements';
                    case 'addons': return 'Choose add-ons';
                    case 'price_matrix': return 'Pick size & quantity';
                    case 'date': return 'Pick a date';
                    default: return 'Enter text';
                }
            }
            function wlabel(w){ return w==='half'?'1/2 width':(w==='third'?'1/3 width':'Full width'); }
            function cardByFid(fid){ return $('#pwcp-fields-container > .pwcp-modern-field[data-field-id="'+fid+'"]').first(); }
            function readData($card){ var d={}; try{ d=JSON.parse($card.find('.pwcp-field-data-json').first().text())||{}; }catch(e){} return d; }
            function writeWidth($card,w){
                var FM = window.PWCPModernCalculatorForm && window.PWCPModernCalculatorForm.fieldDataManager;
                // Canonical path: setFieldData normalizes, updates the jQuery .data cache that
                // getFieldData (and therefore the saver) reads first, and rewrites the JSON.
                if (FM && FM.getFieldData && FM.setFieldData){
                    var data = FM.getFieldData($card) || {};
                    data.width = w;
                    FM.setFieldData($card, data);
                } else {
                    // Fallback (FM unavailable): write BOTH the .data cache and the JSON text.
                    var $s=$card.find('.pwcp-field-data-json').first(); var d={};
                    try{ d=JSON.parse($s.text())||{}; }catch(e){ d={}; }
                    d.width=w; if($s.length){ $s.text(JSON.stringify(d)); }
                    $card.data('field-data',d);
                }
                autosaveWidth($card);
            }
            // Persist a single field's width immediately, so the Layout tab is
            // what-you-see-is-what-you-get and matches the storefront without a
            // separate "Update Calculator" click (same idea as drag-to-reorder).
            var pwcpWidthTimers={};
            function autosaveWidth($card){
                var cfg=window.pwcpCalculatorForm||{};
                var fid=parseInt($card.attr('data-field-id'),10);
                if(!cfg.ajax_url || !cfg.nonce || !(fid>0)){ return; }
                var FM=window.PWCPModernCalculatorForm && window.PWCPModernCalculatorForm.fieldDataManager;
                var data=(FM&&FM.getFieldData)?FM.getFieldData($card):null;
                if(!data || !data.key){ return; }
                clearTimeout(pwcpWidthTimers[fid]);
                pwcpWidthTimers[fid]=setTimeout(function(){
                    $.ajax({
                        url:cfg.ajax_url, type:'POST',
                        data:{ action:'pwcp_update_calculator_field', field_id:fid, calculator_id:($('input[name="calculator_id"]').val()||0), field_data:data, pwcp_nonce:cfg.nonce },
                        success:function(){ var F=window.PWCPModernCalculatorForm; if(F&&F.showNotification){ F.showNotification('Width saved', 'success'); } },
                        error:function(){ var F=window.PWCPModernCalculatorForm; if(F&&F.showNotification){ F.showNotification('Could not save width — use Update Calculator.', 'error'); } }
                    });
                }, 400);
            }
            function build(){
                var $c=$('#pwcp-layout-canvas'); if(!$c.length){ return; }
                var cards=$('#pwcp-fields-container > .pwcp-modern-field');
                if(!cards.length){ $c.html('<div class="pwcp-lp-empty">Add fields in the Fields tab - they will appear here, the way your customers see them.</div>'); return; }
                var html='<div class="pwcp-lp-hint">Drag the <strong>⠿</strong> handle to reorder fields. Use the Full / 1/2 / 1/3 buttons (or drag the right edge) to set each field’s width. Changes save automatically — refresh your product page to see them live.</div>';
                cards.each(function(){
                    var $f=$(this), d=readData($f);
                    var fid=$f.attr('data-field-id')||'';
                    var label=d.label || $.trim($f.find('.pwcp-field-title').first().text()) || 'Field';
                    var w=(d.width==='half'||d.width==='third')?d.width:'full';
                    var req=d.required?' <span class="pwcp-lp-req">*</span>':'';
                    html+='<div class="pwcp-lp-tile pwcp-card-w-'+w+'" data-fid="'+esc(fid)+'" data-w="'+w+'">'
                        +'<div class="pwcp-lp-bar">'
                        +'<span class="pwcp-lp-barleft"><span class="pwcp-lp-grip" title="Drag to reorder">⠿</span><span class="pwcp-lp-type">'+esc(d.type||'text')+'</span></span>'
                        +'<span class="pwcp-lp-wbtns">'
                            +'<button type="button" class="pwcp-lp-wbtn'+(w==='full'?' on':'')+'" data-w="full">Full</button>'
                            +'<button type="button" class="pwcp-lp-wbtn'+(w==='half'?' on':'')+'" data-w="half">1/2</button>'
                            +'<button type="button" class="pwcp-lp-wbtn'+(w==='third'?' on':'')+'" data-w="third">1/3</button>'
                        +'</span></div>'
                        +'<div class="pwcp-lp-label">'+esc(label)+req+'</div>'
                        +'<div class="pwcp-lp-control">'+esc(ctl(d.type||'text'))+'</div>'
                        +'<div class="pwcp-lp-resize" title="Drag to resize"></div>'
                        +'</div>';
                });
                $c.html(html);
                initSortable();
            }
            // Drag-to-reorder: persist the new order using the dedicated reorder
            // endpoint, and mirror it onto the real field cards so a later Save
            // (and the next page load, which orders by field_order) stay in sync.
            function persistOrder(){
                var ids=[];
                $('#pwcp-layout-canvas .pwcp-lp-tile').each(function(){ ids.push($(this).attr('data-fid')); });
                if(!ids.length){ return; }
                var $container=$('#pwcp-fields-container');
                ids.forEach(function(fid){ var $card=cardByFid(fid); if($card.length){ $container.append($card); } });
                var FORM=window.PWCPModernCalculatorForm;
                if(FORM && typeof FORM.updateFieldOrder==='function'){ try{ FORM.updateFieldOrder(); }catch(e){} }
                var cfg=window.pwcpCalculatorForm||{};
                var realIds=ids.map(function(x){ return parseInt(x,10); }).filter(function(n){ return n>0; });
                if(cfg.ajax_url && cfg.nonce && realIds.length){
                    $.ajax({
                        url:cfg.ajax_url, type:'POST',
                        data:{ action:'pwcp_reorder_calculator_fields', field_order:realIds, calculator_id:($('input[name="calculator_id"]').val()||0), pwcp_nonce:cfg.nonce },
                        success:function(){ if(FORM&&FORM.showNotification){ FORM.showNotification('Field order saved', 'success'); } },
                        error:function(){ if(FORM&&FORM.showNotification){ FORM.showNotification('Could not save the new order. Try the Update Calculator button.', 'error'); } }
                    });
                }
            }
            function initSortable(){
                var $c=$('#pwcp-layout-canvas');
                if(!$c.length || typeof $c.sortable!=='function'){ return; }
                if($c.hasClass('ui-sortable')){ try{ $c.sortable('destroy'); }catch(e){} }
                $c.sortable({
                    items:'> .pwcp-lp-tile',
                    handle:'.pwcp-lp-grip',
                    cancel:'.pwcp-lp-wbtn,.pwcp-lp-resize',
                    placeholder:'pwcp-lp-placeholder',
                    forcePlaceholderSize:true,
                    tolerance:'pointer',
                    opacity:0.9,
                    start:function(){ $('body').addClass('pwcp-lp-dragging'); },
                    stop:function(){ $('body').removeClass('pwcp-lp-dragging'); },
                    update:function(){ persistOrder(); setTimeout(build,40); }
                });
            }
            var rz=null;
            $(document).on('mousedown','.pwcp-lp-resize',function(e){
                e.preventDefault();
                var $t=$(this).closest('.pwcp-lp-tile');
                rz={ $t:$t, fid:$t.attr('data-fid'), cw:$('#pwcp-layout-canvas').width(), left:$t.offset().left };
                $('body').addClass('pwcp-lp-resizing');
            });
            $(document).on('mousemove',function(e){
                if(!rz){ return; }
                var frac=(e.pageX - rz.left)/Math.max(1, rz.cw);
                var w = frac>=0.7 ? 'full' : (frac>=0.42 ? 'half' : 'third');
                if(rz.$t.attr('data-w')!==w){
                    rz.$t.attr('data-w',w).removeClass('pwcp-card-w-full pwcp-card-w-half pwcp-card-w-third').addClass('pwcp-card-w-'+w);
                    rz.$t.find('.pwcp-lp-wlabel').text(wlabel(w));
                }
            });
            $(document).on('mouseup',function(){
                if(!rz){ return; }
                var w=rz.$t.attr('data-w')||'full';
                var $card=cardByFid(rz.fid);
                if($card.length){ writeWidth($card,w); }
                $('body').removeClass('pwcp-lp-resizing');
                rz=null;
            });
            // Reliable width control: click Full / 1/2 / 1/3 on a field.
            $(document).on('click','.pwcp-lp-wbtn',function(e){
                e.preventDefault();
                var $tile=$(this).closest('.pwcp-lp-tile');
                var $card=cardByFid($tile.attr('data-fid'));
                var w=$(this).attr('data-w')||'full';
                if($card.length){ writeWidth($card,w); }
                build();
            });
            $(function(){
                build();
                $(document).on('click','.pwcp-tab-btn[data-tab="layout"]',function(){ setTimeout(build,30); });
                var fc=document.getElementById('pwcp-fields-container');
                if(fc){ try{ new MutationObserver(function(){ build(); }).observe(fc,{childList:true,subtree:true,characterData:true}); }catch(e){} }
            });
        })(jQuery);
        </script>
        <script type="text/html" id="pwcp-field-template">
            <?php $this->pwcp_render_field_template(); ?>
        </script>
        <?php
    }

    /**
     * Render single field editor
     * 
     * @param object $field Field object
     * @since 1.0.0
     */
    private function pwcp_render_field_editor($field) {
        $field_id = isset($field->id) ? absint($field->id) : 0;
        $field_key = isset($field->field_key) ? sanitize_key($field->field_key) : '';
        $field_label = isset($field->field_label) ? sanitize_text_field($field->field_label) : '';
        $field_type = isset($field->field_type) ? sanitize_text_field($field->field_type) : 'text';
        $field_required = isset($field->field_required) ? (bool) $field->field_required : false;
        $field_default = isset($field->field_default) ? sanitize_text_field($field->field_default) : '';
        $field_options = isset($field->field_options) ? $field->field_options : '';
        $field_order = isset($field->field_order) ? absint($field->field_order) : 0;
        
        $validation_rules = array();
        if (isset($field->field_validation) && !empty($field->field_validation)) {
            $decoded = json_decode($field->field_validation, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $validation_rules = $decoded;
            }
        }
        
        $field_data = array(
            'id' => $field_id,
            'label' => $field_label,
            'key' => $field_key,
            'type' => $field_type,
            'required' => $field_required ? 1 : 0,
            'default_value' => $field_default,
            'order' => $field_order,
            'options' => $field_options,
            'min' => isset($validation_rules['min']) ? $validation_rules['min'] : '',
            'max' => isset($validation_rules['max']) ? $validation_rules['max'] : '',
            'step' => isset($validation_rules['step']) ? $validation_rules['step'] : '',
            'show_if' => isset($validation_rules['show_if']) ? $validation_rules['show_if'] : '',
            'width' => isset($validation_rules['width']) ? $validation_rules['width'] : 'full',
            'allowed_types' => isset($validation_rules['allowed_types']) ? $validation_rules['allowed_types'] : '',
            'max_size' => isset($validation_rules['max_size']) ? $validation_rules['max_size'] : '',
            'measure_mode' => isset($validation_rules['measure_mode']) ? $validation_rules['measure_mode'] : '',
            'unit_label' => isset($validation_rules['unit_label']) ? $validation_rules['unit_label'] : '',
            'measure_waste' => isset($validation_rules['measure_waste']) ? $validation_rules['measure_waste'] : '',
            'measure_round' => isset($validation_rules['measure_round']) ? $validation_rules['measure_round'] : '',
            'table_mode' => isset($validation_rules['table_mode']) ? $validation_rules['table_mode'] : 'band',
            'swatch_mode' => isset($validation_rules['swatch_mode']) ? $validation_rules['swatch_mode'] : 'text',
            'matrix_row_label' => isset($validation_rules['matrix_row_label']) ? $validation_rules['matrix_row_label'] : '',
            'matrix_col_label' => isset($validation_rules['matrix_col_label']) ? $validation_rules['matrix_col_label'] : '',
            'price_per_unit' => isset($validation_rules['price_per_unit']) ? $validation_rules['price_per_unit'] : '',
            'date_mode' => isset($validation_rules['date_mode']) ? $validation_rules['date_mode'] : 'single',
            'date_unit' => isset($validation_rules['date_unit']) ? $validation_rules['date_unit'] : 'nights'
        );

        $pwcp_cw = ( isset( $field_data['width'] ) && in_array( $field_data['width'], array( 'half', 'third' ), true ) ) ? $field_data['width'] : 'full';
        ?>
        <div class="pwcp-modern-field<?php echo ( 'full' !== $pwcp_cw ) ? ' pwcp-card-w-' . esc_attr( $pwcp_cw ) : ''; ?>"
             data-field-id="<?php echo esc_attr((string) $field_id); ?>">
            <div class="pwcp-field-header">
                <div class="pwcp-field-info">
                    <div class="pwcp-field-title"><?php echo esc_html($field_label ?: __('New Field', 'pricewise-calculator-pro')); ?></div>
                    <div class="pwcp-field-meta">
                        <span class="pwcp-field-type-badge pwcp-type-<?php echo esc_attr($field_type); ?>">
                            <?php echo esc_html($this->pwcp_type_label($field_type)); ?>
                        </span>
                        <?php if ($field_required): ?>
                            <span class="pwcp-field-required-badge"><?php esc_html_e('Required', 'pricewise-calculator-pro'); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="pwcp-field-actions">
                    <button type="button" class="pwcp-field-btn pwcp-toggle-field" title="<?php esc_attr_e('Edit Field', 'pricewise-calculator-pro'); ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </button>
                    <button type="button" class="pwcp-field-btn pwcp-remove-field" title="<?php esc_attr_e('Remove Field', 'pricewise-calculator-pro'); ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3,6 5,6 21,6"/>
                            <path d="M19,6v14a2,2 0 01-2,2H7a2,2 0 01-2-2V6m3,0V4a2,2 0 012-2h4a2,2 0 012,2v2"/>
                            <line x1="10" y1="11" x2="10" y2="17"/>
                            <line x1="14" y1="11" x2="14" y2="17"/>
                        </svg>
                    </button>
                </div>
            </div>
            
            <div class="pwcp-field-content pwcp-field-collapsed">
                <script type="application/json" class="pwcp-field-data-json"><?php echo wp_json_encode($field_data); ?></script>
                
                <input type="hidden" 
                       name="fields[<?php echo esc_attr((string) $field_id); ?>][order]" 
                       value="<?php echo esc_attr((string) $field_order); ?>" 
                       class="pwcp-field-order">
                <input type="hidden" 
                       name="fields[<?php echo esc_attr((string) $field_id); ?>][id]" 
                       value="<?php echo esc_attr((string) $field_id); ?>">
            </div> 
        </div>
        <?php
    }

    /**
     * Render field template for JavaScript
     * 
     * @since 1.0.0
     */
    private function pwcp_render_field_template() {
        ?>
        <div class="pwcp-modern-field" data-field-id="TEMPLATE_INDEX">
            <div class="pwcp-field-header">
                <div class="pwcp-field-info">
                    <div class="pwcp-field-title"><?php esc_html_e('New Field', 'pricewise-calculator-pro'); ?></div>
                    <div class="pwcp-field-meta">
                        <span class="pwcp-field-type-badge pwcp-type-text"><?php esc_html_e('Text', 'pricewise-calculator-pro'); ?></span>
                    </div>
                </div>
                
                <div class="pwcp-field-actions">
                    <button type="button" class="pwcp-field-btn pwcp-toggle-field" title="<?php esc_attr_e('Edit Field', 'pricewise-calculator-pro'); ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </button>
                    <button type="button" class="pwcp-field-btn pwcp-remove-field" title="<?php esc_attr_e('Remove Field', 'pricewise-calculator-pro'); ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3,6 5,6 21,6"/>
                            <path d="M19,6v14a2,2 0 01-2,2H7a2,2 0 01-2-2V6m3,0V4a2,2 0 012-2h4a2,2 0 012,2v2"/>
                            <line x1="10" y1="11" x2="10" y2="17"/>
                            <line x1="14" y1="11" x2="14" y2="17"/>
                        </svg>
                    </button>
                </div>
            </div>
            
            <div class="pwcp-field-content pwcp-field-collapsed">
                <input type="hidden" name="fields[TEMPLATE_INDEX][order]" value="0" class="pwcp-field-order">
                <input type="hidden" name="fields[TEMPLATE_INDEX][id]" value="0">
                <input type="hidden" name="fields[TEMPLATE_INDEX][temp_id]" value="">
            </div>
        </div>
        <?php
    }

    /**
     * Render add calculator page
     * 
     * @since 1.0.0
     */
    public function pwcp_render_add_page() {
        $this->pwcp_render_calculator_form();
    }

    /**
     * Render edit calculator page
     * 
     * @param int $calculator_id Calculator ID
     * @since 1.0.0
     */
    public function pwcp_render_edit_page($calculator_id) {
        $calculator = null;
        if (class_exists('PWCP_Admin_Calculator_Manager')) {
            $manager = new PWCP_Admin_Calculator_Manager();
            if (method_exists($manager, 'pwcp_get_calculator')) {
                $calculator = $manager->pwcp_get_calculator($calculator_id);
            }
        }
        
        if (!$calculator) {
            global $wpdb;
            $table = $wpdb->prefix . 'pwcp_calculators';
            $calculator = $wpdb->get_row( 
                $wpdb->prepare( 
                    "SELECT id, name, description, formula, status, assignment_type, assignment_ids, 
                     priority, hide_quantity_selector, created_at, updated_at 
                     FROM `{$table}` WHERE id = %d", 
                    $calculator_id 
                ) 
            );
        }
        
        if (!$calculator) {
            wp_die(esc_html__('Calculator not found.', 'pricewise-calculator-pro'));
        }
        
        $this->pwcp_render_calculator_form($calculator);
    }
}