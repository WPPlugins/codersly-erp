<?php
/**
 * Admin menu pages.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP\Admin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Codersly_ERP\DataStore;
use Codersly_ERP\Placeholders\Placeholder_Renderer;

/**
 * Admin menu class.
 */
final class AdminMenu {
    /**
     * Instance.
     *
     * @var AdminMenu|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return AdminMenu
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Init hooks.
     *
     * @return void
     */
    public function init() {
        add_action( 'admin_menu', [ $this, 'register_menus' ] );
        add_filter( 'plugin_action_links_' . CODERSLY_ERP_BASENAME, [ $this, 'plugin_action_links' ] );
    }

    /**
     * Get the WordPress admin menu icon as an SVG data URI.
     *
     * The SVG itself is white; WordPress core image opacity makes the normal
     * state look muted and the hover/current state look bright, matching other
     * admin menu image icons without separate hover/active files.
     *
     * @return string
     */
    private function get_menu_icon() {
        $svg_file = CODERSLY_ERP_PATH . 'assets/images/codersly-erp-icon.svg';

        if ( is_readable( $svg_file ) ) {
            $svg = file_get_contents( $svg_file );

            if ( false !== $svg ) {
                return 'data:image/svg+xml;base64,' . base64_encode( $svg );
            }
        }

        return 'dashicons-admin-generic';
    }

    /**
     * Find a dynamic top-level menu position immediately after another menu.
     *
     * No WordPress core position number is hard-coded here. The current admin
     * menu is inspected at runtime and the midpoint between the target menu and
     * the next registered numeric position is used. If the target menu is not
     * available for the current user, null lets WordPress place Codersly ERP at
     * the end of the visible menu instead of guessing a position.
     *
     * @param string $after_slug Menu slug to position after, for example upload.php.
     * @return float|null
     */
    private function menu_position_after( $after_slug ) {
        global $menu;

        if ( ! is_array( $menu ) || empty( $menu ) ) {
            return null;
        }

        $after_slug     = sanitize_key( str_replace( '.php', '', (string) $after_slug ) );
        $target_position = null;
        $positions       = [];

        foreach ( $menu as $position => $item ) {
            if ( ! is_numeric( $position ) || ! is_array( $item ) || empty( $item[2] ) ) {
                continue;
            }

            $numeric_position = (float) $position;
            $positions[]      = $numeric_position;

            $item_slug = sanitize_key( str_replace( '.php', '', (string) $item[2] ) );
            if ( $item_slug === $after_slug ) {
                $target_position = $numeric_position;
            }
        }

        if ( null === $target_position ) {
            return null;
        }

        sort( $positions, SORT_NUMERIC );
        foreach ( $positions as $position ) {
            if ( $position > $target_position ) {
                return $target_position + ( ( $position - $target_position ) / 2 );
            }
        }

        return null;
    }


    /**
     * Register admin menus. Free plugin does not register license menu.
     *
     * @return void
     */
    public function register_menus() {
        $access        = codersly_erp_capability();
        $menu_position = $this->menu_position_after( 'upload.php' );
        $has_pro       = codersly_erp_has_active_pro();

        add_menu_page( __( 'Codersly ERP', 'codersly-erp' ), __( 'Codersly ERP', 'codersly-erp' ), $access, 'codersly-erp', [ $this, 'render_dashboard' ], $this->get_menu_icon(), $menu_position );
        add_submenu_page( 'codersly-erp', __( 'Dashboard', 'codersly-erp' ), $this->menu_title( __( 'Dashboard', 'codersly-erp' ) ), $access, 'codersly-erp', [ $this, 'render_dashboard' ] );

        // HRM is intentionally one primary ERP area. Employee, leave, attendance,
        // payroll, recruitment, assets, documents, training, performance and
        // approvals live as tabs inside this page rather than separate sidebar rows.
        add_submenu_page( 'codersly-erp', __( 'HRM', 'codersly-erp' ), $this->menu_title( __( 'HRM', 'codersly-erp' ) ), 'codersly_erp_manage_hrm', 'codersly-erp-hrm', [ $this, 'render_hrm' ] );

        add_submenu_page( 'codersly-erp', __( 'CRM', 'codersly-erp' ), $this->menu_title( __( 'CRM', 'codersly-erp' ) ), 'codersly_erp_manage_crm', 'codersly-erp-crm', [ $this, 'render_crm' ] );
        add_submenu_page( 'codersly-erp', __( 'Accounting', 'codersly-erp' ), $this->menu_title( __( 'Accounting', 'codersly-erp' ) ), 'codersly_erp_manage_accounting', 'codersly-erp-accounting', [ $this, 'render_accounting' ] );
        add_submenu_page( 'codersly-erp', __( 'Inventory & Purchase', 'codersly-erp' ), $this->menu_title( __( 'Inventory & Purchase', 'codersly-erp' ) ), 'codersly_erp_manage_inventory', 'codersly-erp-inventory', [ $this, 'render_inventory' ] );

        // WooCommerce stays visible in Free as a Pro placeholder. The actual sync
        // implementation is supplied only by the Pro add-on.
        add_submenu_page( 'codersly-erp', __( 'WooCommerce', 'codersly-erp' ), $this->menu_title( __( 'WooCommerce', 'codersly-erp' ) ), 'codersly_erp_manage_integrations', 'codersly-erp-woocommerce', [ $this, 'render_woocommerce' ] );

        add_submenu_page( 'codersly-erp', __( 'Reports', 'codersly-erp' ), $this->menu_title( __( 'Reports', 'codersly-erp' ) ), 'codersly_erp_view_reports', 'codersly-erp-reports', [ $this, 'render_reports' ] );
        add_submenu_page( 'codersly-erp', __( 'Company', 'codersly-erp' ), $this->menu_title( __( 'Company', 'codersly-erp' ) ), 'codersly_erp_manage_settings', 'codersly-erp-company', [ $this, 'render_company' ] );
        add_submenu_page( 'codersly-erp', __( 'Tools', 'codersly-erp' ), $this->menu_title( __( 'Tools', 'codersly-erp' ) ), 'codersly_erp_manage_settings', 'codersly-erp-tools', [ $this, 'render_tools' ] );
        add_submenu_page( 'codersly-erp', __( 'Settings', 'codersly-erp' ), $this->menu_title( __( 'Settings', 'codersly-erp' ) ), 'codersly_erp_manage_settings', 'codersly-erp-settings', [ $this, 'render_settings' ] );

        if ( ! $has_pro ) {
            add_submenu_page( 'codersly-erp', __( 'Upgrade Pro', 'codersly-erp' ), $this->menu_title( __( 'Upgrade Pro', 'codersly-erp' ) ), $access, 'codersly-erp-upgrade-pro', [ $this, 'render_upgrade_pro' ] );
        }
    }


    /**
     * Build a plain label for Codersly ERP submenu items.
     *
     * Submenu icons were removed intentionally so the WordPress sidebar stays
     * compact and only the main Codersly ERP menu keeps the brand icon.
     *
     * @param string $label Menu label.
     * @param string $icon Unused legacy icon argument.
     * @return string
     */
    private function menu_title( $label, $icon = '' ) {
        return esc_html( $label );
    }

    /**
     * Plugin action links.
     *
     * @param array<int,string> $links Links.
     * @return array<int,string>
     */
    public function plugin_action_links( $links ) {
        array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=codersly-erp-settings' ) ), esc_html__( 'Settings', 'codersly-erp' ) ) );
        if ( ! codersly_erp_has_active_pro() ) {
            $links[] = sprintf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( Placeholder_Renderer::PURCHASE_URL ), esc_html__( 'Get Pro', 'codersly-erp' ) );
        }
        return $links;
    }

    /**
     * Page shell start.
     *
     * @param string $title Title.
     * @param string $icon Dashicon class.
     * @return void
     */
    private function page_start( $title, $icon = '' ) {
        $required_capability = codersly_erp_page_capability( codersly_erp_current_page() );
        if ( ! codersly_erp_user_can( $required_capability ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'codersly-erp' ) );
        }
        echo '<div class="wrap hrmh-wrap">';
        $icon = sanitize_html_class( (string) $icon );
        if ( $icon ) {
            echo '<h1 class="hrmh-page-title"><span class="hrmh-page-title-icon dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span><span>' . esc_html( $title ) . '</span></h1>';
        } else {
            echo '<h1>' . esc_html( $title ) . '</h1>';
        }
        $this->notice();
    }

    /**
     * Page shell end.
     *
     * @return void
     */
    private function page_end() {
        echo '</div>';
    }

    /**
     * Admin notice.
     *
     * @return void
     */
    private function notice() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect status.
        if ( empty( $_GET['codersly_erp_status'] ) ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect status.
        $status = sanitize_key( wp_unslash( $_GET['codersly_erp_status'] ) );
        $messages = [
            'saved'        => __( 'Saved successfully.', 'codersly-erp' ),
            'imported'        => __( 'CSV imported successfully.', 'codersly-erp' ),
            'missing-file'    => __( 'Please choose a CSV file to import.', 'codersly-erp' ),
            'deleted'         => __( 'Record deleted from the active list.', 'codersly-erp' ),
            'deleted-all'    => __( 'All records in this table were deleted.', 'codersly-erp' ),
            'status-updated' => __( 'Status updated successfully.', 'codersly-erp' ),
            'demo-data'      => __( 'Demo data loaded successfully. Existing records were not duplicated.', 'codersly-erp' ),
        ];

        /**
         * Let add-ons contribute status messages without shipping their
         * feature-specific copy or implementation inside the Free plugin.
         *
         * @param array<string,string> $messages Status message map.
         */
        $messages = apply_filters( 'codersly_erp/admin/status_messages', $messages );
        $message  = $messages[ $status ] ?? __( 'Action completed.', 'codersly-erp' );
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
    }

    /**
     * Get a module-appropriate Dashicon for a tab key/label.
     *
     * @param string $key Tab key.
     * @param string $label Tab label.
     * @return string
     */
    private function tab_icon( $key, $label = '' ) {
        $key   = sanitize_key( (string) $key );
        $label = strtolower( (string) $label );
        $map   = [
            'overview'         => 'dashicons-dashboard',
            'dashboard'        => 'dashicons-dashboard',
            'people'           => 'dashicons-groups',
            'employees'        => 'dashicons-groups',
            'cv-import'        => 'dashicons-media-document',
            'requests'         => 'dashicons-clipboard',
            'departments'      => 'dashicons-building',
            'designations'     => 'dashicons-id',
            'announcements'    => 'dashicons-megaphone',
            'custom-fields'    => 'dashicons-admin-generic',
            'org-chart'        => 'dashicons-networking',
            'leave'            => 'dashicons-calendar-alt',
            'payroll'          => 'dashicons-money-alt',
            'attendance'       => 'dashicons-clock',
            'assets'           => 'dashicons-archive',
            'recruitment'      => 'dashicons-businessperson',
            'documents'        => 'dashicons-media-document',
            'training'         => 'dashicons-welcome-learn-more',
            'performance'      => 'dashicons-chart-line',
            'approvals'        => 'dashicons-yes-alt',
            'reports'          => 'dashicons-chart-bar',
            'contacts'         => 'dashicons-businessperson',
            'tasks'            => 'dashicons-clipboard',
            'follow-ups'       => 'dashicons-calendar-alt',
            'deals'            => 'dashicons-chart-line',
            'automation'       => 'dashicons-update',
            'users'            => 'dashicons-groups',
            'customers'        => 'dashicons-businessperson',
            'vendors'          => 'dashicons-businessperson',
            'transactions'     => 'dashicons-money-alt',
            'products'         => 'dashicons-products',
            'reimbursements'   => 'dashicons-money',
            'inventory'        => 'dashicons-archive',
            'purchase-orders'  => 'dashicons-clipboard',
            'woocommerce'      => 'dashicons-cart',
            'settings'         => 'dashicons-admin-settings',
            'setup-wizard'     => 'dashicons-admin-generic',
            'working-days'     => 'dashicons-calendar-alt',
            'fiscal-year'      => 'dashicons-calendar',
            'demo-data'        => 'dashicons-database-add',
            'upgrade-pro'      => 'dashicons-star-filled',
            'sales'            => 'dashicons-money-alt',
            'banking'          => 'dashicons-bank',
            'tax-vat'          => 'dashicons-clipboard',
            'basic'            => 'dashicons-chart-bar',
            'pro'              => 'dashicons-star-filled',
            'orders'           => 'dashicons-list-view',
            'orders-sync'      => 'dashicons-list-view',
            'customers-sync'   => 'dashicons-businessperson',
            'products-sync'    => 'dashicons-products',
            'inventory-sync'   => 'dashicons-archive',
            'sales-reports'    => 'dashicons-chart-line',
            'sync-logs'        => 'dashicons-list-view',
        ];

        if ( isset( $map[ $key ] ) ) {
            return $map[ $key ];
        }
        if ( false !== strpos( $label, 'order' ) ) {
            return 'dashicons-list-view';
        }
        if ( false !== strpos( $label, 'customer' ) || false !== strpos( $label, 'contact' ) || false !== strpos( $label, 'people' ) ) {
            return 'dashicons-businessperson';
        }
        if ( false !== strpos( $label, 'product' ) ) {
            return 'dashicons-products';
        }
        if ( false !== strpos( $label, 'stock' ) || false !== strpos( $label, 'inventory' ) ) {
            return 'dashicons-archive';
        }
        if ( false !== strpos( $label, 'report' ) || false !== strpos( $label, 'sales' ) ) {
            return 'dashicons-chart-line';
        }
        if ( false !== strpos( $label, 'sync' ) || false !== strpos( $label, 'log' ) ) {
            return 'dashicons-update';
        }

        return 'dashicons-admin-generic';
    }

    /**
     * Render nav tabs.
     *
     * @param string $page Active page slug.
     * @param array  $tabs Tabs.
     * @param string $active Active tab.
     * @return void
     */
    private function render_tabs( $page, array $tabs, $active ) {
        echo '<nav class="nav-tab-wrapper hrmh-tabs hrmh-tabs-' . esc_attr( sanitize_html_class( $page ) ) . '">';
        foreach ( $tabs as $key => $tab ) {
            $label = is_array( $tab ) ? $tab['label'] : $tab;
            $is_pro = is_array( $tab ) && ! empty( $tab['pro'] ) && ! codersly_erp_has_active_pro();
            $url = codersly_erp_admin_url( $page, [ 'section' => $key ] );
            $class = 'nav-tab' . ( $active === $key ? ' nav-tab-active' : '' ) . ( $is_pro ? ' hrmh-is-pro-tab' : '' );
            if ( $is_pro ) {
                /* translators: %s: tab label. */
                $pro_label = sprintf( __( '%s - Pro feature', 'codersly-erp' ), $label );
                printf( '<a class="%1$s" href="%2$s" data-pro-label="%3$s" aria-label="%4$s"><span>%5$s</span></a>', esc_attr( $class ), esc_url( $url ), esc_attr__( 'Pro', 'codersly-erp' ), esc_attr( $pro_label ), esc_html( $label ) );
                continue;
            }
            printf( '<a class="%1$s" href="%2$s"><span>%3$s</span></a>', esc_attr( $class ), esc_url( $url ), esc_html( $label ) );
        }
        echo '</nav>';
    }

    /**
     * Render sub tabs.
     *
     * @param string $page Page.
     * @param string $section Section.
     * @param array  $tabs Tabs.
     * @param string $active Active.
     * @return void
     */
    private function render_sub_tabs( $page, $section, array $tabs, $active ) {
        echo '<nav class="hrmh-sub-tabs">';
        foreach ( $tabs as $key => $tab ) {
            $label = is_array( $tab ) ? $tab['label'] : $tab;
            $is_pro = is_array( $tab ) && ! empty( $tab['pro'] ) && ! codersly_erp_has_active_pro();
            $url = codersly_erp_admin_url( $page, [ 'section' => $section, 'sub-section' => $key ] );
            $class = 'hrmh-sub-tab' . ( $active === $key ? ' is-active' : '' ) . ( $is_pro ? ' hrmh-is-pro-tab' : '' );
            if ( $is_pro ) {
                /* translators: %s: sub-tab label. */
                $pro_label = sprintf( __( '%s - Pro feature', 'codersly-erp' ), $label );
                printf( '<a class="%1$s" href="%2$s" data-pro-label="%3$s" aria-label="%4$s"><span>%5$s</span></a>', esc_attr( $class ), esc_url( $url ), esc_attr__( 'Pro', 'codersly-erp' ), esc_attr( $pro_label ), esc_html( $label ) );
                continue;
            }
            printf( '<a class="%1$s" href="%2$s"><span>%3$s</span></a>', esc_attr( $class ), esc_url( $url ), esc_html( $label ) );
        }
        echo '</nav>';
    }

    /**
     * Render card grid.
     *
     * @param array<int,array<string,string>> $cards Cards.
     * @return void
     */
    private function cards( array $cards ) {
        echo '<div class="hrmh-card-grid">';
        foreach ( $cards as $card ) {
            $icon       = isset( $card['icon'] ) ? sanitize_html_class( (string) $card['icon'] ) : '';
            $badge_text = isset( $card['badge'] ) ? trim( (string) $card['badge'] ) : '';
            $badge_key  = strtolower( $badge_text );
            $needs_pro  = ! empty( $card['pro'] ) || in_array( $badge_key, [ 'pro', 'codersly erp pro' ], true );
            $is_locked  = $needs_pro && ! codersly_erp_has_active_pro();
            $is_unlocked = $needs_pro && codersly_erp_has_active_pro();
            $classes    = 'hrmh-card' . ( $icon ? ' has-card-icon' : '' ) . ( $is_locked ? ' is-pro' : '' ) . ( $is_unlocked ? ' is-unlocked' : '' );
            echo '<div class="' . esc_attr( $classes ) . '">';
            if ( $icon ) {
                echo '<span class="hrmh-card-icon dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
            }
            if ( $is_locked ) {
                echo '<span class="hrmh-card-badge">' . esc_html__( 'Pro', 'codersly-erp' ) . '</span>';
            } elseif ( $is_unlocked ) {
                echo '<span class="hrmh-card-badge is-unlocked">' . esc_html__( 'Unlocked', 'codersly-erp' ) . '</span>';
            } elseif ( '' !== $badge_text ) {
                echo '<span class="hrmh-card-badge">' . esc_html( $badge_text ) . '</span>';
            }
            echo '<h3>' . esc_html( $card['title'] ) . '</h3>';
            echo '<p>' . esc_html( $card['description'] ) . '</p>';
            if ( ! empty( $card['url'] ) ) {
                $button_label = ! empty( $card['button'] ) ? $card['button'] : __( 'Open', 'codersly-erp' );
                echo '<p class="hrmh-actions"><a class="button button-small" href="' . esc_url( $card['url'] ) . '">' . esc_html( $button_label ) . '</a></p>';
            }
            echo '</div>';
        }
        echo '</div>';
    }

    /**
     * Get collection count.
     *
     * @param string $collection Collection.
     * @return int
     */
    private function count( $collection ) {
        return count( DataStore::get_records( $collection ) );
    }

    /**
     * Render dashboard.
     *
     * @return void
     */
    public function render_dashboard() {
        $this->page_start( __( 'Codersly ERP Dashboard', 'codersly-erp' ), 'dashicons-dashboard' );
        $pro_active         = codersly_erp_has_active_pro();
        $woocommerce_url    = codersly_erp_admin_url( 'codersly-erp-woocommerce' );
        $woocommerce_title  = $pro_active ? __( 'WooCommerce Integration Active', 'codersly-erp' ) : __( 'WooCommerce Integration Pro', 'codersly-erp' );
        $woocommerce_badge  = $pro_active ? __( 'Active', 'codersly-erp' ) : __( 'Pro', 'codersly-erp' );
        $woocommerce_desc   = $pro_active ? __( 'Open the live WooCommerce module to sync orders, customers, products, stock, reports, and ERP accounting records.', 'codersly-erp' ) : __( 'Premium sync holder for WooCommerce orders, customers, products, stock, sales reports, and ERP accounting records.', 'codersly-erp' );
        $woocommerce_button = $pro_active ? __( 'Open WooCommerce Module', 'codersly-erp' ) : __( 'View Pro Feature', 'codersly-erp' );
        $this->cards(
            [
                [ 'title' => sprintf( '%d %s', $this->count( 'employees' ), __( 'Employees', 'codersly-erp' ) ), 'description' => __( 'Employee records saved in the Free plugin.', 'codersly-erp' ), 'icon' => 'dashicons-groups' ],
                [ 'title' => sprintf( '%d %s', $this->count( 'leave_requests' ), __( 'Leave Requests', 'codersly-erp' ) ), 'description' => __( 'Basic leave requests awaiting HR review.', 'codersly-erp' ), 'icon' => 'dashicons-calendar-alt' ],
                [ 'title' => sprintf( '%d %s', $this->count( 'contacts' ), __( 'CRM Contacts', 'codersly-erp' ) ), 'description' => __( 'People and contacts in CRM.', 'codersly-erp' ), 'icon' => 'dashicons-businessperson' ],
                [ 'title' => sprintf( '%d %s', $this->count( 'tasks' ), __( 'Tasks', 'codersly-erp' ) ), 'description' => __( 'CRM task records.', 'codersly-erp' ), 'icon' => 'dashicons-clipboard' ],
                [ 'title' => sprintf( '%d %s', $this->count( 'crm_followups' ), __( 'Follow-ups', 'codersly-erp' ) ), 'description' => __( 'Upcoming CRM follow-up reminders.', 'codersly-erp' ), 'icon' => 'dashicons-calendar-alt', 'url' => codersly_erp_admin_url( 'codersly-erp-crm', [ 'section' => 'follow-ups' ] ), 'button' => __( 'Open Follow-ups', 'codersly-erp' ) ],
                [ 'title' => sprintf( '%d %s', $this->count( 'transactions' ), __( 'Transactions', 'codersly-erp' ) ), 'description' => __( 'Sales, expenses, payments, and journals.', 'codersly-erp' ), 'icon' => 'dashicons-money-alt' ],
                [ 'title' => sprintf( '%d %s', $this->count( 'products' ), __( 'Products', 'codersly-erp' ) ), 'description' => __( 'Products and services for your business records.', 'codersly-erp' ), 'icon' => 'dashicons-products', 'url' => codersly_erp_admin_url( 'codersly-erp-inventory', [ 'section' => 'products' ] ), 'button' => __( 'Open Products', 'codersly-erp' ) ],
                [ 'title' => __( 'Setup Wizard', 'codersly-erp' ), 'description' => __( 'Start with company profile, working days, currency, HRM, CRM, and accounting setup.', 'codersly-erp' ), 'icon' => 'dashicons-admin-generic', 'url' => codersly_erp_admin_url( 'codersly-erp-company', [ 'section' => 'setup-wizard' ] ), 'button' => __( 'Open Setup Wizard', 'codersly-erp' ) ],
                [ 'title' => __( 'Demo Data', 'codersly-erp' ), 'description' => __( 'Load safe sample records to preview HRM, CRM, and accounting screens quickly.', 'codersly-erp' ), 'icon' => 'dashicons-database-add', 'url' => codersly_erp_admin_url( 'codersly-erp-tools', [ 'section' => 'demo-data' ] ), 'button' => __( 'Open Demo Data', 'codersly-erp' ) ],
                [ 'title' => __( 'Reports Center', 'codersly-erp' ), 'description' => __( 'Open consolidated HR, CRM, and basic accounting reports.', 'codersly-erp' ), 'icon' => 'dashicons-chart-bar', 'url' => codersly_erp_admin_url( 'codersly-erp-reports' ), 'button' => __( 'Open Reports', 'codersly-erp' ) ],
                [ 'title' => __( 'Pro Feature Highlights', 'codersly-erp' ), 'description' => __( 'Payroll, Attendance, Assets, Recruitment, Documents, Training, Portal, Approvals, Performance, and advanced reports.', 'codersly-erp' ), 'icon' => 'dashicons-star-filled' ],
                [ 'title' => $woocommerce_title, 'description' => $woocommerce_desc, 'icon' => 'dashicons-cart', 'badge' => $woocommerce_badge, 'url' => $woocommerce_url, 'button' => $woocommerce_button ],
            ]
        );
        if ( ! codersly_erp_has_active_pro() ) { Placeholder_Renderer::render( 'payroll', [ __( 'Payroll Summary', 'codersly-erp' ), __( 'Attendance Summary', 'codersly-erp' ), __( 'Recruitment Pipeline', 'codersly-erp' ), __( 'Document Expiry Alerts', 'codersly-erp' ), __( 'Performance Summary', 'codersly-erp' ), __( 'Advanced Reports', 'codersly-erp' ) ] ); }
        $this->page_end();
    }

    /**
     * Format a table cell value.
     *
     * @param string $collection Collection.
     * @param string $key Column key.
     * @param array  $record Record data.
     * @return string
     */
    private function table_cell_value( $collection, $key, array $record ) {
        if ( 'employees' === $collection ) {
            if ( 'contact' === $key ) {
                $parts = array_filter(
                    [
                        $record['phone'] ?? '',
                        $record['email'] ?? '',
                    ]
                );
                return implode( "\n", $parts );
            }
            if ( 'job_info' === $key ) {
                $parts = array_filter( [ $record['department'] ?? '', $record['designation'] ?? '' ] );
                return implode( "\n", $parts );
            }
            if ( 'joining_status' === $key ) {
                $parts = array_filter( [ $record['joining_date'] ?? '', $record['status'] ?? '' ] );
                return implode( "\n", $parts );
            }
        }

        $value = $record[ $key ] ?? '';
        return is_scalar( $value ) ? (string) $value : (string) wp_json_encode( $value );
    }

    /**
     * Render generic table.
     *
     * @param string $collection Collection.
     * @param array  $columns Column map.
     * @return void
     */
    private function render_table( $collection, array $columns, $allow_add_button = true ) {
        $records = DataStore::get_records( $collection );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only table search filter.
        $search = isset( $_GET[ 'hrmh_search_' . $collection ] ) ? sanitize_text_field( wp_unslash( $_GET[ 'hrmh_search_' . $collection ] ) ) : '';

        if ( '' !== $search ) {
            $records = array_values(
                array_filter(
                    $records,
                    static function ( $record ) use ( $search ) {
                        return false !== stripos( wp_json_encode( $record ), $search );
                    }
                )
            );
        }

        $per_page = 20;
        $page_key = 'hrmh_page_' . sanitize_key( $collection );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination value.
        $current_page = isset( $_GET[ $page_key ] ) ? max( 1, absint( wp_unslash( $_GET[ $page_key ] ) ) ) : 1;
        $total = count( $records );
        $total_pages = max( 1, (int) ceil( $total / $per_page ) );
        $current_page = min( $current_page, $total_pages );
        $offset = ( $current_page - 1 ) * $per_page;
        $page_records = array_slice( $records, $offset, $per_page );
        $form_target = $allow_add_button ? '#hrmh-form-' . sanitize_html_class( $collection ) : '';

        echo '<div class="hrmh-panel hrmh-table-panel" data-hrmh-table-panel="' . esc_attr( sanitize_key( $collection ) ) . '">';
        echo '<div class="hrmh-panel__header"><h3>' . esc_html__( 'Records', 'codersly-erp' ) . '</h3></div>';
        $this->table_search_form( $collection, $search, $form_target );
        echo '<div class="hrmh-table-wrap"><table class="widefat striped hrmh-table hrmh-table-' . esc_attr( sanitize_html_class( $collection ) ) . '" data-hrmh-live-table="' . esc_attr( sanitize_key( $collection ) ) . '"><thead><tr>';
        foreach ( $columns as $label ) {
            echo '<th>' . esc_html( $label ) . '</th>';
        }
        echo '<th class="hrmh-actions-col">' . esc_html__( 'Action', 'codersly-erp' ) . '</th></tr></thead><tbody>';
        if ( empty( $page_records ) ) {
            echo '<tr class="hrmh-empty-row"><td colspan="' . esc_attr( count( $columns ) + 1 ) . '">' . esc_html__( 'No records found yet.', 'codersly-erp' ) . '</td></tr>';
        }
        foreach ( $page_records as $record ) {
            echo '<tr data-hrmh-search-row="1">';
            foreach ( array_keys( $columns ) as $key ) {
                $value = $this->table_cell_value( $collection, $key, $record );
                echo '<td>' . nl2br( esc_html( $value ) ) . '</td>';
            }
            $record_id = $record['id'] ?? '';
            $actions = [];
            if ( 'employees' === $collection ) {
                $actions[] = '<a class="button button-small" href="' . esc_url( $this->employee_profile_url( $record_id ) ) . '">' . esc_html__( 'View', 'codersly-erp' ) . '</a>';
            }
            $actions[] = '<a class="button button-small" href="' . esc_url( $this->edit_url( $collection, $record_id ) ) . '">' . esc_html__( 'Edit', 'codersly-erp' ) . '</a>';
            if ( 'leave_requests' === $collection ) {
                $current_status = sanitize_key( (string) ( $record['status'] ?? '' ) );
                if ( 'approved' !== $current_status ) {
                    $actions[] = '<a class="button button-small" href="' . esc_url( $this->status_url( $collection, $record_id, 'approved' ) ) . '">' . esc_html__( 'Approve', 'codersly-erp' ) . '</a>';
                }
                if ( 'rejected' !== $current_status ) {
                    $actions[] = '<a class="button button-small" href="' . esc_url( $this->status_url( $collection, $record_id, 'rejected' ) ) . '">' . esc_html__( 'Reject', 'codersly-erp' ) . '</a>';
                }
            }
            if ( 'crm_followups' === $collection && 'done' !== sanitize_key( (string) ( $record['status'] ?? '' ) ) ) {
                $actions[] = '<a class="button button-small" href="' . esc_url( $this->status_url( $collection, $record_id, 'done' ) ) . '">' . esc_html__( 'Mark Done', 'codersly-erp' ) . '</a>';
            }
            $actions[] = '<a class="button button-small hrmh-delete-link" onclick="return confirm(\'' . esc_js( __( 'Are you sure you want to delete this record from the active list?', 'codersly-erp' ) ) . '\');" href="' . esc_url( $this->delete_url( $collection, $record_id ) ) . '">' . esc_html__( 'Delete', 'codersly-erp' ) . '</a>';
            echo '<td class="hrmh-row-actions">' . wp_kses_post( implode( ' ', $actions ) ) . '</td>';
            echo '</tr>';
        }
        echo '<tr class="hrmh-live-empty-row" style="display:none"><td colspan="' . esc_attr( count( $columns ) + 1 ) . '">' . esc_html__( 'No matching records found.', 'codersly-erp' ) . '</td></tr>';
        echo '</tbody></table></div>';
        $this->pagination( $collection, $current_page, $total_pages );
        echo '</div>';
    }

    /**
     * Render table search.
     *
     * @param string $collection Collection.
     * @param string $search Search term.
     * @return void
     */
    private function table_search_form( $collection, $search, $form_target = '' ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current admin page.
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'codersly-erp';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current section.
        $section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current sub-section.
        $sub_section = isset( $_GET['sub-section'] ) ? sanitize_key( wp_unslash( $_GET['sub-section'] ) ) : '';
        echo '<div class="hrmh-table-toolbar">';
        echo '<div class="hrmh-table-toolbar-left">';
        echo '<form class="hrmh-search hrmh-table-search" method="get" data-hrmh-live-search="' . esc_attr( sanitize_key( $collection ) ) . '">';
        echo '<input type="hidden" name="page" value="' . esc_attr( $page ) . '">';
        if ( '' !== $section ) {
            echo '<input type="hidden" name="section" value="' . esc_attr( $section ) . '">';
        }
        if ( '' !== $sub_section ) {
            echo '<input type="hidden" name="sub-section" value="' . esc_attr( $sub_section ) . '">';
        }
        echo '<input class="hrmh-live-search-input" type="search" name="hrmh_search_' . esc_attr( sanitize_key( $collection ) ) . '" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Type to search...', 'codersly-erp' ) . '" autocomplete="off">';
        echo '</form>';
        if ( '' !== $form_target ) {
            $show_form_url = add_query_arg( 'hrmh_show_form', sanitize_key( $collection ) );
            $add_label     = 'crm_followups' === $collection ? __( 'Add Follow-up', 'codersly-erp' ) : __( 'Add New', 'codersly-erp' );
            echo '<a href="' . esc_url( $show_form_url ) . '" class="button button-primary hrmh-add-new-button" data-target="' . esc_attr( $form_target ) . '">' . esc_html( $add_label ) . '</a>';
        }
        echo wp_kses_post( $this->export_link( $collection ) );
        if ( '' !== $search ) {
            echo '<a class="button" href="' . esc_url( remove_query_arg( [ 'hrmh_search_' . sanitize_key( $collection ), 'hrmh_page_' . sanitize_key( $collection ) ] ) ) . '">' . esc_html__( 'Reset', 'codersly-erp' ) . '</a>';
        }
        echo '</div>';
        echo '<div class="hrmh-table-toolbar-danger">' . wp_kses_post( $this->delete_all_link( $collection ) ) . '</div>';
        echo '</div>';
    }

    /**
     * Render pagination.
     *
     * @param string $collection Collection.
     * @param int    $current_page Current page.
     * @param int    $total_pages Total pages.
     * @return void
     */
    private function pagination( $collection, $current_page, $total_pages ) {
        if ( $total_pages <= 1 ) {
            return;
        }
        $page_key = 'hrmh_page_' . sanitize_key( $collection );
        echo '<div class="hrmh-pagination">';
        if ( $current_page > 1 ) {
            echo '<a class="button" href="' . esc_url( add_query_arg( $page_key, $current_page - 1 ) ) . '">' . esc_html__( 'Previous', 'codersly-erp' ) . '</a>';
        }
        /* translators: 1: current page number, 2: total pages. */
        echo '<span>' . esc_html( sprintf( __( 'Page %1$d of %2$d', 'codersly-erp' ), $current_page, $total_pages ) ) . '</span>';
        if ( $current_page < $total_pages ) {
            echo '<a class="button" href="' . esc_url( add_query_arg( $page_key, $current_page + 1 ) ) . '">' . esc_html__( 'Next', 'codersly-erp' ) . '</a>';
        }
        echo '</div>';
    }

    /**
     * Edit URL.
     *
     * @param string $collection Collection.
     * @param string $id Record ID.
     * @return string
     */
    private function edit_url( $collection, $id ) {
        $args = [
            'edit_collection' => sanitize_key( $collection ),
            'edit_id'         => sanitize_text_field( $id ),
        ];

        $targets = [
            'employees'       => [ 'page' => 'codersly-erp-hrm', 'section' => 'people', 'sub-section' => 'employees' ],
            'contacts'        => [ 'page' => 'codersly-erp-crm', 'section' => 'contacts', 'sub-section' => 'people' ],
            'crm_companies'   => [ 'page' => 'codersly-erp-crm', 'section' => 'contacts', 'sub-section' => 'companies' ],
            'contact_groups'  => [ 'page' => 'codersly-erp-crm', 'section' => 'contacts', 'sub-section' => 'groups' ],
            'crm_notes'       => [ 'page' => 'codersly-erp-crm', 'section' => 'contacts', 'sub-section' => 'notes' ],
            'crm_followups'   => [ 'page' => 'codersly-erp-crm', 'section' => 'follow-ups', 'sub-section' => 'list' ],
            'tasks'           => [ 'page' => 'codersly-erp-crm', 'section' => 'tasks' ],
            'customers'       => [ 'page' => 'codersly-erp-accounting', 'section' => 'parties', 'sub-section' => 'customers' ],
            'vendors'         => [ 'page' => 'codersly-erp-accounting', 'section' => 'parties', 'sub-section' => 'vendors' ],
            'transactions'    => [ 'page' => 'codersly-erp-accounting', 'section' => 'transactions' ],
            'products'        => [ 'page' => 'codersly-erp-inventory', 'section' => 'products' ],
            'leave_requests'  => [ 'page' => 'codersly-erp-hrm', 'section' => 'leave', 'sub-section' => 'requests' ],
            'leave_policies'  => [ 'page' => 'codersly-erp-hrm', 'section' => 'leave', 'sub-section' => 'policies' ],
            'leave_entitlements' => [ 'page' => 'codersly-erp-hrm', 'section' => 'leave', 'sub-section' => 'entitlements' ],
            'holidays'        => [ 'page' => 'codersly-erp-hrm', 'section' => 'leave', 'sub-section' => 'holidays' ],
            'employee_requests' => [ 'page' => 'codersly-erp-hrm', 'section' => 'requests' ],
            'departments'     => [ 'page' => 'codersly-erp-hrm', 'section' => 'people', 'sub-section' => 'departments' ],
            'designations'    => [ 'page' => 'codersly-erp-hrm', 'section' => 'people', 'sub-section' => 'designations' ],
            'announcements'   => [ 'page' => 'codersly-erp-hrm', 'section' => 'people', 'sub-section' => 'announcements' ],
        ];

        if ( isset( $targets[ $collection ] ) ) {
            $args = array_merge( $targets[ $collection ], $args );
            return add_query_arg( $args, admin_url( 'admin.php' ) );
        }

        return add_query_arg( $args );
    }

    /**
     * Employee profile URL.
     *
     * @param string $id Record ID.
     * @return string
     */
    private function employee_profile_url( $id ) {
        return codersly_erp_admin_url( 'codersly-erp-hrm', [ 'section' => 'people', 'sub-section' => 'employees', 'employee_id' => sanitize_text_field( $id ) ] );
    }

    /**
     * Quick status update URL.
     *
     * @param string $collection Collection key.
     * @param string $id Record ID.
     * @param string $status New status.
     * @return string
     */
    private function status_url( $collection, $id, $status ) {
        $collection = sanitize_key( $collection );
        $id         = sanitize_text_field( $id );
        $status     = sanitize_key( $status );
        return wp_nonce_url( add_query_arg( [ 'action' => 'codersly_erp_update_record_status', 'collection' => $collection, 'record_id' => $id, 'record_status' => $status ], admin_url( 'admin-post.php' ) ), 'codersly_erp_update_status_' . $collection . '_' . $id . '_' . $status );
    }

    /**
     * Delete URL.
     *
     * @param string $collection Collection.
     * @param string $id Record ID.
     * @return string
     */
    private function delete_url( $collection, $id ) {
        return wp_nonce_url( add_query_arg( [ 'action' => 'codersly_erp_delete_record', 'collection' => sanitize_key( $collection ), 'record_id' => sanitize_text_field( $id ) ], admin_url( 'admin-post.php' ) ), 'codersly_erp_delete_record_' . sanitize_key( $collection ) . '_' . sanitize_text_field( $id ) );
    }

    /**
     * Export link.
     *
     * @param string $collection Collection.
     * @return string
     */
    private function export_link( $collection ) {
        $url = wp_nonce_url( add_query_arg( [ 'action' => 'codersly_erp_export_csv', 'collection' => sanitize_key( $collection ) ], admin_url( 'admin-post.php' ) ), 'codersly_erp_export_' . sanitize_key( $collection ) );
        return '<a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Export CSV', 'codersly-erp' ) . '</a>';
    }


    /**
     * Delete all link.
     *
     * @param string $collection Collection.
     * @return string
     */
    private function delete_all_link( $collection ) {
        $url = wp_nonce_url( add_query_arg( [ 'action' => 'codersly_erp_delete_all_records', 'collection' => sanitize_key( $collection ) ], admin_url( 'admin-post.php' ) ), 'codersly_erp_delete_all_records_' . sanitize_key( $collection ) );
        return '<a class="button hrmh-delete-all-link" onclick="return confirm(\'' . esc_js( __( 'Are you sure you want to permanently delete all rows in this table? This cannot be undone.', 'codersly-erp' ) ) . '\');" href="' . esc_url( $url ) . '">' . esc_html__( 'Delete All', 'codersly-erp' ) . '</a>';
    }

    /**
     * Render record form.
     *
     * @param string $collection Collection.
     * @param string $title Form title.
     * @param array  $fields Fields.
     * @return void
     */
    private function record_form( $collection, $title, array $fields, $redirect_to = '', $force_visible = false ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only edit query values; saving still requires a nonce.
        $edit_id = isset( $_GET['edit_id'], $_GET['edit_collection'] ) && sanitize_key( wp_unslash( $_GET['edit_collection'] ) ) === $collection ? sanitize_text_field( wp_unslash( $_GET['edit_id'] ) ) : '';
        $editing = '' !== $edit_id;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only UI toggle.
        $showing = isset( $_GET['hrmh_show_form'] ) && sanitize_key( wp_unslash( $_GET['hrmh_show_form'] ) ) === sanitize_key( $collection );
        $edit_record = [];

        if ( $editing ) {
            foreach ( DataStore::get_records( $collection, true ) as $record ) {
                if ( (string) ( $record['id'] ?? '' ) === $edit_id ) {
                    $edit_record = $record;
                    break;
                }
            }
        }

        foreach ( $fields as $field_key => $field ) {
            if ( isset( $edit_record[ $field_key ] ) ) {
                $fields[ $field_key ]['value'] = $edit_record[ $field_key ];
            }
        }

        /* translators: %s: record form title. */
        $form_title = $editing ? sprintf( __( 'Edit %s', 'codersly-erp' ), $title ) : $title;
        $panel_classes = 'hrmh-panel hrmh-record-form-panel' . ( $editing ? ' is-editing' : ( ( $showing || $force_visible ) ? '' : ' hrmh-is-hidden' ) );
        echo '<div id="hrmh-form-' . esc_attr( sanitize_html_class( $collection ) ) . '" class="' . esc_attr( $panel_classes ) . '" data-collection="' . esc_attr( sanitize_key( $collection ) ) . '"><h3>' . esc_html( $form_title ) . '</h3>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="hrmh-form">';
        wp_nonce_field( 'codersly_erp_admin_action' );
        echo '<input type="hidden" name="action" value="codersly_erp_save_record">';
        echo '<input type="hidden" name="collection" value="' . esc_attr( $collection ) . '">';
        $redirect_to = '' !== $redirect_to ? $redirect_to : remove_query_arg( [ 'edit_id', 'edit_collection', 'hrmh_show_form' ] );
        echo '<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '">';
        if ( $editing ) {
            echo '<input type="hidden" name="record_id" value="' . esc_attr( $edit_id ) . '">';
        }
        $this->fields( $fields );
        echo '<p class="submit">';
        submit_button( $editing ? __( 'Update', 'codersly-erp' ) : __( 'Save', 'codersly-erp' ), 'primary', 'submit', false );
        echo ' <button type="button" class="button hrmh-cancel-form">' . esc_html__( 'Cancel', 'codersly-erp' ) . '</button>';
        echo '</p>';
        echo '</form></div>';
    }

    /**
     * Render settings form.
     *
     * @param string $key Settings key.
     * @param string $title Title.
     * @param array  $fields Fields.
     * @return void
     */
    private function settings_form( $key, $title, array $fields ) {
        $values = DataStore::get_settings( $key );
        foreach ( $fields as $field_key => $field ) {
            $fields[ $field_key ]['value'] = $values[ $field_key ] ?? ( $field['value'] ?? '' );
        }
        echo '<div class="hrmh-panel"><h3>' . esc_html( $title ) . '</h3>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="hrmh-form">';
        wp_nonce_field( 'codersly_erp_admin_action' );
        echo '<input type="hidden" name="action" value="codersly_erp_save_settings">';
        echo '<input type="hidden" name="settings_key" value="' . esc_attr( $key ) . '">';
        $this->fields( $fields );
        submit_button( __( 'Save Settings', 'codersly-erp' ) );
        echo '</form></div>';
    }

    /**
     * Render fields.
     *
     * @param array $fields Fields.
     * @return void
     */
    private function fields( array $fields ) {
        echo '<div class="hrmh-form-grid">';
        foreach ( $fields as $key => $field ) {
            $key = sanitize_key( $key );
            $type = $field['type'] ?? 'text';
            $label = $field['label'] ?? $key;
            $value = $field['value'] ?? '';
            $field_id = 'hrmh-field-' . $key;
            if ( ! empty( $field['hidden'] ) ) {
                continue;
            }
            $field_classes = 'hrmh-field';
            if ( 'checkbox' === $type ) {
                $field_classes .= ' hrmh-field-checkbox';
            }
            if ( ! empty( $field['class'] ) ) {
                $field_classes .= ' ' . sanitize_html_class( (string) $field['class'] );
            }
            echo '<div class="' . esc_attr( $field_classes ) . '">';
            if ( 'checkbox' !== $type ) {
                echo '<label for="' . esc_attr( $field_id ) . '">' . esc_html( $label ) . '</label>';
            }
            if ( 'textarea' === $type ) {
                echo '<textarea id="' . esc_attr( $field_id ) . '" name="fields[' . esc_attr( $key ) . ']" rows="3"';
                if ( ! empty( $field['required'] ) ) {
                    echo ' required';
                }
                if ( ! empty( $field['readonly'] ) ) {
                    echo ' readonly';
                }
                echo '>' . esc_textarea( $value ) . '</textarea>';
            } elseif ( 'select' === $type ) {
                echo '<select id="' . esc_attr( $field_id ) . '" name="fields[' . esc_attr( $key ) . ']"';
                if ( ! empty( $field['required'] ) ) {
                    echo ' required';
                }
                echo '>';
                foreach ( $field['options'] ?? [] as $option_key => $option_label ) {
                    echo '<option value="' . esc_attr( $option_key ) . '" ' . selected( (string) $value, (string) $option_key, false ) . '>' . esc_html( $option_label ) . '</option>';
                }
                echo '</select>';
            } elseif ( 'checkbox' === $type ) {
                $checked_value  = isset( $field['checked_value'] ) ? (string) $field['checked_value'] : '1';
                $checkbox_label = ! empty( $field['checkbox_label'] ) ? (string) $field['checkbox_label'] : __( 'Enable this option', 'codersly-erp' );
                echo '<span class="hrmh-field-label">' . esc_html( $label ) . '</span>';
                echo '<input type="hidden" name="fields[' . esc_attr( $key ) . ']" value="0">';
                echo '<label class="hrmh-checkbox-line" for="' . esc_attr( $field_id ) . '">';
                echo '<input id="' . esc_attr( $field_id ) . '" class="hrmh-native-checkbox" type="checkbox" name="fields[' . esc_attr( $key ) . ']" value="' . esc_attr( $checked_value ) . '" ' . checked( (string) $value, $checked_value, false ) . '>';
                echo '<span>' . esc_html( $checkbox_label ) . '</span>';
                echo '</label>';
            } else {
                echo '<input id="' . esc_attr( $field_id ) . '" type="' . esc_attr( $type ) . '" name="fields[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '"';
                if ( ! empty( $field['required'] ) ) {
                    echo ' required';
                }
                if ( ! empty( $field['readonly'] ) ) {
                    echo ' readonly';
                }
                echo '>';
            }
            if ( ! empty( $field['description'] ) ) {
                echo '<p class="description hrmh-field-help">' . esc_html( (string) $field['description'] ) . '</p>';
            }
            echo '</div>';
        }
        echo '</div>';
    }

    /**
     * Render import form.
     *
     * @param string $collection Collection.
     * @return void
     */
    private function import_form( $collection ) {
        echo '<div class="hrmh-panel"><h3>' . esc_html__( 'Import CSV', 'codersly-erp' ) . '</h3>';
        echo '<p class="hrmh-muted">' . esc_html__( 'First row should contain column names like name,email,phone,status.', 'codersly-erp' ) . '</p>';
        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="hrmh-form">';
        wp_nonce_field( 'codersly_erp_admin_action' );
        echo '<input type="hidden" name="action" value="codersly_erp_import_csv">';
        echo '<input type="hidden" name="collection" value="' . esc_attr( $collection ) . '">';
        echo '<div class="hrmh-form-grid"><div class="hrmh-field"><label for="hrmh-csv-file">' . esc_html__( 'CSV File', 'codersly-erp' ) . '</label><input id="hrmh-csv-file" type="file" name="csv_file" accept=".csv,text/csv"></div></div>';
        submit_button( __( 'Import CSV', 'codersly-erp' ) );
        echo '</form></div>';
    }

    /**
     * Render export-only panel.
     *
     * @param string $collection Collection.
     * @param string $title Export title.
     * @return void
     */
    private function export_panel( $collection, $title = '' ) {
        $title = '' !== $title ? $title : __( 'Export CSV', 'codersly-erp' );
        echo '<div class="hrmh-panel"><h3>' . esc_html( $title ) . '</h3>';
        echo '<p class="hrmh-muted">' . esc_html__( 'Download only this list as a CSV file. No form or table is shown in this export tab.', 'codersly-erp' ) . '</p>';
        echo '<p class="hrmh-actions">' . wp_kses_post( $this->export_link( $collection ) ) . '</p>';
        echo '</div>';
    }

    /**
     * Render Employees as a focused sidebar module.
     *
     * @return void
     */
    public function render_employees() {
        $this->page_start( __( 'Employees', 'codersly-erp' ), 'dashicons-groups' );
        $this->render_people();
        $this->page_end();
    }

    /**
     * Render Leave & Attendance as one closely-related people operations area.
     *
     * @return void
     */
    public function render_leave_attendance() {
        $has_pro = codersly_erp_has_active_pro();
        $section = $has_pro ? codersly_erp_current_section( 'leave' ) : 'leave';
        $this->page_start( $has_pro ? __( 'Leave & Attendance', 'codersly-erp' ) : __( 'Leave', 'codersly-erp' ), 'dashicons-clock' );
        if ( $has_pro ) {
            $tabs = [ 'leave' => __( 'Leave', 'codersly-erp' ), 'attendance' => __( 'Attendance', 'codersly-erp' ) ];
            if ( ! isset( $tabs[ $section ] ) ) { $section = 'leave'; }
            $this->render_tabs( 'codersly-erp-leave-attendance', $tabs, $section );
        }
        if ( 'attendance' === $section && $has_pro ) {
            $this->render_pro_or_placeholder( 'attendance', 'attendance', [ 'Overview', 'Records', 'Clock In / Out', 'Manual Attendance', 'Shifts', 'Roster', 'Corrections', 'Monthly Sheet', 'Settings' ] );
        } else {
            $this->render_leave();
        }
        $this->page_end();
    }

    /**
     * Render Payroll as a focused Pro module. The Pro module supplies its own tabs.
     *
     * @return void
     */
    public function render_payroll() {
        $this->page_start( __( 'Payroll', 'codersly-erp' ), 'dashicons-money-alt' );
        $this->render_pro_or_placeholder( 'payroll', 'payroll', [ 'Salary Setup', 'Pay Runs', 'Payslips', 'Loans / Advances', 'Allowances / Deductions', 'Settings' ] );
        $this->page_end();
    }

    /**
     * Render Inventory & Purchase.
     *
     * Free includes the product/service catalogue. Stock control, warehouses,
     * movements, receipts and purchasing are visible placeholders whose engine
     * is provided only by Codersly ERP Pro.
     *
     * @return void
     */
    public function render_inventory() {
        $section = codersly_erp_current_section( 'products' );
        $tabs = [
            'products'        => __( 'Products / Services', 'codersly-erp' ),
            'stock'           => [ 'label' => __( 'Stock', 'codersly-erp' ), 'pro' => true ],
            'warehouses'      => [ 'label' => __( 'Warehouses', 'codersly-erp' ), 'pro' => true ],
            'stock-movements' => [ 'label' => __( 'Stock Movements', 'codersly-erp' ), 'pro' => true ],
            'stock-transfers' => [ 'label' => __( 'Transfers', 'codersly-erp' ), 'pro' => true ],
            'goods-receipts'  => [ 'label' => __( 'Goods Receipts', 'codersly-erp' ), 'pro' => true ],
            'purchase-orders' => [ 'label' => __( 'Purchase Orders', 'codersly-erp' ), 'pro' => true ],
            'low-stock'       => [ 'label' => __( 'Low Stock', 'codersly-erp' ), 'pro' => true ],
        ];
        if ( ! isset( $tabs[ $section ] ) ) {
            $section = 'products';
        }

        $this->page_start( __( 'Inventory & Purchase', 'codersly-erp' ), 'dashicons-archive' );
        $this->render_tabs( 'codersly-erp-inventory', $tabs, $section );

        if ( 'products' === $section ) {
            $this->record_form( 'products', __( 'Add Product / Service', 'codersly-erp' ), [
                'name' => [ 'label' => __( 'Name', 'codersly-erp' ) ],
                'category' => [ 'label' => __( 'Category', 'codersly-erp' ) ],
                'price' => [ 'label' => __( 'Price', 'codersly-erp' ), 'type' => 'number' ],
                'cost' => [ 'label' => __( 'Cost', 'codersly-erp' ), 'type' => 'number' ],
                'status' => [ 'label' => __( 'Status', 'codersly-erp' ), 'type' => 'select', 'options' => [
                    'active' => __( 'Active', 'codersly-erp' ),
                    'inactive' => __( 'Inactive', 'codersly-erp' ),
                ] ],
            ] );
            $this->render_table( 'products', [
                'name' => __( 'Name', 'codersly-erp' ),
                'category' => __( 'Category', 'codersly-erp' ),
                'price' => __( 'Price', 'codersly-erp' ),
                'cost' => __( 'Cost', 'codersly-erp' ),
                'status' => __( 'Status', 'codersly-erp' ),
            ] );
        } elseif ( 'purchase-orders' === $section ) {
            $this->render_pro_or_placeholder( 'accounting-pro', 'purchase-orders', [ 'Purchase Orders', 'Goods Receipts', 'Vendor Bills', 'Vendor Payments', 'Due List' ] );
        } else {
            $this->render_pro_or_placeholder( 'accounting-pro', 'inventory', [ 'Stock', 'Warehouses', 'Stock Movements', 'Transfers', 'Goods Receipts', 'Low Stock', 'Valuation' ] );
        }
        $this->page_end();
    }

    /**
     * Render Assets as a focused Pro module.
     *
     * @return void
     */
    public function render_assets() {
        $this->page_start( __( 'Assets', 'codersly-erp' ), 'dashicons-archive' );
        $this->render_pro_or_placeholder( 'assets', 'assets', [ 'Asset List', 'Categories', 'Requests / Assignments', 'Returns', 'Maintenance' ] );
        $this->page_end();
    }

    /**
     * Render Recruitment as a focused Pro module.
     *
     * @return void
     */
    public function render_recruitment() {
        $this->page_start( __( 'Recruitment', 'codersly-erp' ), 'dashicons-businessperson' );
        $this->render_pro_or_placeholder( 'recruitment', 'recruitment', [ 'Jobs', 'Candidates', 'Pipeline', 'Interviews', 'Offers' ] );
        $this->page_end();
    }

    /**
     * Render performance and training together; these workflows are closely related.
     *
     * @return void
     */
    public function render_performance_training() {
        $section = codersly_erp_current_section( 'performance' );
        $tabs = [
            'performance' => [ 'label' => __( 'Performance', 'codersly-erp' ), 'pro' => true ],
            'training'    => [ 'label' => __( 'Training', 'codersly-erp' ), 'pro' => true ],
        ];
        if ( ! isset( $tabs[ $section ] ) ) {
            $section = 'performance';
        }
        $this->page_start( __( 'Performance & Training', 'codersly-erp' ), 'dashicons-chart-line' );
        $this->render_tabs( 'codersly-erp-performance-training', $tabs, $section );
        if ( 'training' === $section ) {
            $this->render_pro_or_placeholder( 'training', 'training', [ 'Programs', 'Sessions', 'Participants', 'Certificates', 'Feedback' ] );
        } else {
            $this->render_pro_or_placeholder( 'performance', 'performance', [ 'Goals / OKR', 'Reviews', 'Self Review', 'Manager Feedback', 'Rating Scale', 'Promotion Notes', 'Increment History' ] );
        }
        $this->page_end();
    }

    /**
     * Render employee/portal requests and approval workflows in one inbox area.
     *
     * @return void
     */
    public function render_requests_approvals() {
        $section = codersly_erp_current_section( 'employee-requests' );
        $tabs = [
            'employee-requests' => __( 'Employee Requests', 'codersly-erp' ),
            'portal-requests'   => [ 'label' => __( 'Portal Requests', 'codersly-erp' ), 'pro' => true ],
            'approvals'         => [ 'label' => __( 'Approvals', 'codersly-erp' ), 'pro' => true ],
        ];
        if ( ! isset( $tabs[ $section ] ) ) {
            $section = 'employee-requests';
        }
        $this->page_start( __( 'Requests & Approvals', 'codersly-erp' ), 'dashicons-clipboard' );
        $this->render_tabs( 'codersly-erp-frontend-portal', $tabs, $section );
        if ( 'portal-requests' === $section ) {
            $this->render_pro_or_placeholder( 'frontend-portal', 'frontend-portal', [ 'Requests Inbox', 'Leave Requests', 'Payslip Requests', 'Salary Certificate Requests' ] );
        } elseif ( 'approvals' === $section ) {
            $this->render_pro_or_placeholder( 'approvals', 'approvals', [ 'Inbox', 'Leave', 'Attendance Corrections', 'Reimbursements', 'Assets', 'Documents', 'Offers', 'Workflow Builder' ] );
        } else {
            $this->record_form( 'employee_requests', __( 'Add Employee Request', 'codersly-erp' ), [ 'employee' => [ 'label' => __( 'Employee', 'codersly-erp' ) ], 'request_type' => [ 'label' => __( 'Request Type', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'profile-update' => __( 'Profile Update', 'codersly-erp' ), 'document-update' => __( 'Document Update', 'codersly-erp' ), 'general' => __( 'General Request', 'codersly-erp' ) ] ], 'status' => [ 'label' => __( 'Status', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'pending' => __( 'Pending', 'codersly-erp' ), 'approved' => __( 'Approved', 'codersly-erp' ), 'rejected' => __( 'Rejected', 'codersly-erp' ) ] ], 'message' => [ 'label' => __( 'Message', 'codersly-erp' ), 'type' => 'textarea' ] ] );
            $this->render_table( 'employee_requests', [ 'employee' => __( 'Employee', 'codersly-erp' ), 'request_type' => __( 'Type', 'codersly-erp' ), 'status' => __( 'Status', 'codersly-erp' ), 'message' => __( 'Message', 'codersly-erp' ) ] );
        }
        $this->page_end();
    }

    /**
     * Render HRM.
     *
     * @return void
     */
    public function render_hrm() {
        $section = codersly_erp_current_section( 'overview' );
        $tabs = [
            'overview'    => __( 'Overview', 'codersly-erp' ),
            'people'      => __( 'People', 'codersly-erp' ),
            'leave'       => __( 'Leave', 'codersly-erp' ),
            'requests'    => __( 'Requests', 'codersly-erp' ),
            'attendance'  => [ 'label' => __( 'Attendance', 'codersly-erp' ), 'pro' => true ],
            'payroll'     => [ 'label' => __( 'Payroll', 'codersly-erp' ), 'pro' => true ],
            'recruitment' => [ 'label' => __( 'Recruitment', 'codersly-erp' ), 'pro' => true ],
            'assets'      => [ 'label' => __( 'Assets', 'codersly-erp' ), 'pro' => true ],
            'documents'   => [ 'label' => __( 'Documents', 'codersly-erp' ), 'pro' => true ],
            'performance' => [ 'label' => __( 'Performance', 'codersly-erp' ), 'pro' => true ],
            'training'    => [ 'label' => __( 'Training', 'codersly-erp' ), 'pro' => true ],
            'approvals'   => [ 'label' => __( 'Approvals', 'codersly-erp' ), 'pro' => true ],
        ];
        if ( ! isset( $tabs[ $section ] ) ) {
            $section = 'overview';
        }
        $this->page_start( __( 'HRM', 'codersly-erp' ), 'dashicons-groups' );
        $this->render_tabs( 'codersly-erp-hrm', $tabs, $section );
        $this->render_hrm_section( $section );
        $this->page_end();
    }

    /**
     * Render a Pro module from the active Pro add-on or show the Free placeholder.
     *
     * @param string $module_slug Pro module slug.
     * @param string $feature Placeholder feature key.
     * @param array  $tabs Placeholder tab labels.
     * @return void
     */
    private function render_pro_or_placeholder( $module_slug, $feature, array $tabs = [] ) {
        if ( codersly_erp_has_active_pro() ) {
            // Render the Pro module directly. Capturing then re-echoing Pro HTML can be broken by
            // sanitizers/output filters and may strip form controls from Pro Add New/Edit screens.
            if ( has_action( 'codersly_erp/pro/render_module' ) ) {
                do_action( 'codersly_erp/pro/render_module', sanitize_key( $module_slug ), [
                    'page'        => codersly_erp_current_page(),
                    'section'     => codersly_erp_current_section( 'overview' ),
                    'sub_section' => codersly_erp_current_sub_section( '' ),
                    'feature'     => sanitize_key( $feature ),
                ] );
                return;
            }

            echo '<div class="hrmh-panel hrmh-pro-unlocked"><h3>' . esc_html__( 'Pro feature unlocked', 'codersly-erp' ) . '</h3><p>' . esc_html__( 'Your Codersly ERP Pro license is active. Please update Codersly ERP Pro if this module content does not appear.', 'codersly-erp' ) . '</p></div>';
            return;
        }

        Placeholder_Renderer::render( $feature, $tabs );
    }

    /**
     * Render Free employee requests inside HRM.
     *
     * Advanced portal requests and multi-step approval workflows are Pro-only
     * and are intentionally not implemented in the Free package.
     *
     * @return void
     */
    private function render_basic_employee_requests() {
        echo '<h2>' . esc_html__( 'Employee Requests', 'codersly-erp' ) . '</h2>';
        $this->record_form( 'employee_requests', __( 'Add Employee Request', 'codersly-erp' ), [
            'employee' => [ 'label' => __( 'Employee', 'codersly-erp' ) ],
            'request_type' => [ 'label' => __( 'Request Type', 'codersly-erp' ), 'type' => 'select', 'options' => [
                'profile-update' => __( 'Profile Update', 'codersly-erp' ),
                'document-update' => __( 'Document Update', 'codersly-erp' ),
                'general' => __( 'General Request', 'codersly-erp' ),
            ] ],
            'status' => [ 'label' => __( 'Status', 'codersly-erp' ), 'type' => 'select', 'options' => [
                'pending' => __( 'Pending', 'codersly-erp' ),
                'approved' => __( 'Approved', 'codersly-erp' ),
                'rejected' => __( 'Rejected', 'codersly-erp' ),
            ] ],
            'message' => [ 'label' => __( 'Message', 'codersly-erp' ), 'type' => 'textarea' ],
        ] );
        $this->render_table( 'employee_requests', [
            'employee' => __( 'Employee', 'codersly-erp' ),
            'request_type' => __( 'Type', 'codersly-erp' ),
            'status' => __( 'Status', 'codersly-erp' ),
            'message' => __( 'Message', 'codersly-erp' ),
        ] );
        $this->render_pro_or_placeholder( 'frontend-portal', 'frontend-portal', [
            'Employee Dashboard', 'Leave Requests', 'Payslip Requests', 'Salary Certificate Requests', 'Portal Notifications',
        ] );
    }

    /**
     * Render HRM section.
     *
     * @param string $section Section.
     * @return void
     */
    private function render_hrm_section( $section ) {
        switch ( $section ) {
            case 'people':
                $this->render_people();
                break;
            case 'leave':
                $this->render_leave();
                break;
            case 'requests':
                $this->render_basic_employee_requests();
                break;
            case 'reports':
                $this->cards( [
                    [ 'title' => __( 'Employee Report', 'codersly-erp' ), 'description' => sprintf( '%d employees.', $this->count( 'employees' ) ), 'icon' => 'dashicons-groups' ],
                    [ 'title' => __( 'Department Report', 'codersly-erp' ), 'description' => sprintf( '%d departments.', $this->count( 'departments' ) ), 'icon' => 'dashicons-building' ],
                    [ 'title' => __( 'Leave Report', 'codersly-erp' ), 'description' => sprintf( '%d leave requests.', $this->count( 'leave_requests' ) ), 'icon' => 'dashicons-calendar-alt' ],
                    [ 'title' => __( 'Basic Activity Report', 'codersly-erp' ), 'description' => sprintf( '%d recent log entries.', $this->count( 'activity_logs' ) ), 'icon' => 'dashicons-list-view' ],
                ] );
                $this->render_pro_or_placeholder( 'reports-pro', 'advanced-export', [ 'Attendance Report', 'Payroll Report', 'Asset Report', 'Recruitment Report', 'Performance Report' ] );
                break;
            case 'payroll':
                $this->render_pro_or_placeholder( 'payroll', 'payroll', [ 'Salary Setup', 'Monthly Salary Sheet', 'Loans / Advances', 'Bonuses', 'Overtime', 'Deductions', 'Pay Runs', 'Payslips', 'Reports' ] );
                break;
            case 'attendance':
                $this->render_pro_or_placeholder( 'attendance', 'attendance', [ 'Overview', 'Records', 'Clock In / Clock Out', 'Manual Attendance', 'Shifts', 'Roster', 'Bulk Shift Assignment', 'Attendance Import', 'Correction Requests', 'Reports' ] );
                break;
            case 'assets':
                $this->render_pro_or_placeholder( 'assets', 'assets', [ 'Asset List', 'Asset Categories', 'Asset Requests', 'Asset Allotments', 'Return / Handover', 'Maintenance', 'Reports' ] );
                break;
            case 'recruitment':
                $this->render_pro_or_placeholder( 'recruitment', 'recruitment', [ 'Job Openings', 'Candidates', 'Question Sets', 'Interviews', 'Offer Letters', 'Hiring Pipeline', 'Recruitment Reports' ] );
                break;
            case 'documents':
                $this->render_pro_or_placeholder( 'documents', 'documents', [ 'Employee Documents', 'Company Documents', 'Document Requests', 'Expiry Reminders', 'Version History', 'Document Reports' ] );
                break;
            case 'training':
                $this->render_pro_or_placeholder( 'training', 'training', [ 'Programs', 'Sessions', 'Participants', 'Certificates', 'Feedback', 'Training Reports' ] );
                break;
            case 'performance':
                $this->render_pro_or_placeholder( 'performance', 'performance', [ 'Goals / OKR', 'Reviews', 'Self Review', 'Manager Feedback', 'Rating Scale', 'Promotion Notes', 'Increment History', 'Performance Reports' ] );
                break;
            case 'approvals':
                $this->render_pro_or_placeholder( 'approvals', 'approvals', [ 'Approval Dashboard', 'Leave Approvals', 'Attendance Corrections', 'Reimbursement Approvals', 'Asset Request Approvals', 'Document Requests', 'Offer Approvals', 'Workflow Builder' ] );
                break;
            default:
                $this->cards( [
                    [ 'title' => __( 'HR Dashboard', 'codersly-erp' ), 'description' => __( 'Employee, department, leave, and announcement summary.', 'codersly-erp' ), 'icon' => 'dashicons-dashboard' ],
                    [ 'title' => sprintf( '%d %s', $this->count( 'employees' ), __( 'Employees', 'codersly-erp' ) ), 'description' => __( 'Saved employee records.', 'codersly-erp' ), 'icon' => 'dashicons-groups' ],
                    [ 'title' => sprintf( '%d %s', $this->count( 'departments' ), __( 'Departments', 'codersly-erp' ) ), 'description' => __( 'Saved departments.', 'codersly-erp' ), 'icon' => 'dashicons-building' ],
                    [ 'title' => sprintf( '%d %s', $this->count( 'leave_requests' ), __( 'Leave Requests', 'codersly-erp' ) ), 'description' => __( 'Basic leave requests.', 'codersly-erp' ), 'icon' => 'dashicons-calendar-alt' ],
                ] );
                break;
        }
    }

    /**
     * Render People.
     *
     * @return void
     */
    private function render_people() {
        $sub = codersly_erp_current_sub_section( 'employees' );
        $tabs = [
            'employees'     => __( 'Employees', 'codersly-erp' ),
            'departments'   => __( 'Departments', 'codersly-erp' ),
            'designations'  => __( 'Designations', 'codersly-erp' ),
            'announcements' => __( 'Announcements', 'codersly-erp' ),
        ];
        $tabs['cv-import']     = [ 'label' => __( 'Import CV', 'codersly-erp' ), 'pro' => true ];
        $tabs['custom-fields'] = [ 'label' => __( 'Custom Fields', 'codersly-erp' ), 'pro' => true ];
        $tabs['org-chart']     = [ 'label' => __( 'Org Chart', 'codersly-erp' ), 'pro' => true ];
        if ( ! isset( $tabs[ $sub ] ) ) {
            $sub = 'employees';
        }
        echo '<h2>' . esc_html__( 'People', 'codersly-erp' ) . '</h2>';
        $this->render_sub_tabs( 'codersly-erp-hrm', 'people', $tabs, $sub );
        switch ( $sub ) {
            case 'departments':
                $this->record_form( 'departments', __( 'Add Department', 'codersly-erp' ), [ 'name' => [ 'label' => __( 'Department Name', 'codersly-erp' ) ], 'manager' => [ 'label' => __( 'Manager', 'codersly-erp' ) ], 'description' => [ 'label' => __( 'Description', 'codersly-erp' ), 'type' => 'textarea' ] ] );
                $this->render_table( 'departments', [ 'name' => __( 'Department', 'codersly-erp' ), 'manager' => __( 'Manager', 'codersly-erp' ), 'description' => __( 'Description', 'codersly-erp' ) ] );
                break;
            case 'designations':
                $this->record_form( 'designations', __( 'Add Designation', 'codersly-erp' ), [ 'name' => [ 'label' => __( 'Designation Name', 'codersly-erp' ) ], 'department' => [ 'label' => __( 'Department', 'codersly-erp' ) ], 'description' => [ 'label' => __( 'Description', 'codersly-erp' ), 'type' => 'textarea' ] ] );
                $this->render_table( 'designations', [ 'name' => __( 'Designation', 'codersly-erp' ), 'department' => __( 'Department', 'codersly-erp' ), 'description' => __( 'Description', 'codersly-erp' ) ] );
                break;
            case 'announcements':
                $this->record_form( 'announcements', __( 'Add Announcement', 'codersly-erp' ), [ 'title' => [ 'label' => __( 'Title', 'codersly-erp' ) ], 'audience' => [ 'label' => __( 'Audience', 'codersly-erp' ) ], 'message' => [ 'label' => __( 'Message', 'codersly-erp' ), 'type' => 'textarea' ], 'status' => [ 'label' => __( 'Status', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'draft' => __( 'Draft', 'codersly-erp' ), 'published' => __( 'Published', 'codersly-erp' ) ] ] ] );
                $this->render_table( 'announcements', [ 'title' => __( 'Title', 'codersly-erp' ), 'audience' => __( 'Audience', 'codersly-erp' ), 'status' => __( 'Status', 'codersly-erp' ), 'created_at' => __( 'Date', 'codersly-erp' ) ] );
                break;
            case 'custom-fields':
                $this->render_pro_or_placeholder( 'custom-fields', 'custom-fields', [ 'Employee Custom Fields', 'Text / Number / Date / Email / Select / Checkbox Types', 'Required/Optional Rules', 'Employee Profile Integration' ] );
                break;
            case 'org-chart':
                $this->render_pro_or_placeholder( 'performance', 'org-chart', [ 'Organization Chart', 'Department Tree', 'Reporting Manager Tree' ] );
                break;
            case 'cv-import':
                $this->render_pro_or_placeholder( 'cv-import', 'cv-import', [ 'PDF / DOCX / CSV Import', 'Field Mapping', 'Preview Before Save', 'Duplicate Review' ] );
                break;
            case 'employees':
            default:
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only profile view.
                $employee_id = isset( $_GET['employee_id'] ) ? sanitize_text_field( wp_unslash( $_GET['employee_id'] ) ) : '';
                if ( '' !== $employee_id ) {
                    $this->render_employee_profile( $employee_id );
                    break;
                }
                $this->employee_form();
                $this->render_table( 'employees', $this->employee_columns() );
                break;
        }
    }

    /**
     * Render a simple employee profile view in the Free plugin.
     *
     * @param string $employee_record_id Record ID.
     * @return void
     */
    private function render_employee_profile( $employee_record_id ) {
        $employee = [];
        foreach ( DataStore::get_records( 'employees' ) as $record ) {
            if ( (string) ( $record['id'] ?? '' ) === (string) $employee_record_id ) {
                $employee = $record;
                break;
            }
        }

        echo '<p><a class="button" href="' . esc_url( codersly_erp_admin_url( 'codersly-erp-hrm', [ 'section' => 'people', 'sub-section' => 'employees' ] ) ) . '">&larr; ' . esc_html__( 'Back to Employees', 'codersly-erp' ) . '</a></p>';
        if ( empty( $employee ) ) {
            echo '<div class="hrmh-panel"><p>' . esc_html__( 'Employee not found.', 'codersly-erp' ) . '</p></div>';
            return;
        }

        $name = $employee['name'] ?? __( 'Employee Profile', 'codersly-erp' );
        echo '<div class="hrmh-panel hrmh-profile-panel"><h3>' . esc_html( $name ) . '</h3>';
        echo '<div class="hrmh-card-grid">';
        $items = [
            __( 'Employee ID', 'codersly-erp' ) => $employee['employee_id'] ?? '',
            __( 'Email', 'codersly-erp' )       => $employee['email'] ?? '',
            __( 'Phone', 'codersly-erp' )       => $employee['phone'] ?? '',
            __( 'Department', 'codersly-erp' )  => $employee['department'] ?? '',
            __( 'Designation', 'codersly-erp' ) => $employee['designation'] ?? '',
            __( 'Joining Date', 'codersly-erp' ) => $employee['joining_date'] ?? '',
            __( 'Blood Group', 'codersly-erp' ) => $employee['blood_group'] ?? '',
            __( 'Emergency Contact', 'codersly-erp' ) => $employee['emergency_contact'] ?? '',
            __( 'Status', 'codersly-erp' )      => $employee['status'] ?? '',
        ];
        foreach ( $items as $label => $value ) {
            echo '<div class="hrmh-card"><h3>' . esc_html( $label ) . '</h3><p>' . esc_html( (string) $value ) . '</p></div>';
        }
        echo '</div>';
        if ( ! empty( $employee['address'] ) ) {
            echo '<h4>' . esc_html__( 'Address', 'codersly-erp' ) . '</h4><p>' . nl2br( esc_html( (string) $employee['address'] ) ) . '</p>';
        }
        echo '<p class="hrmh-actions"><a class="button button-primary" href="' . esc_url( $this->edit_url( 'employees', $employee_record_id ) ) . '">' . esc_html__( 'Edit Employee', 'codersly-erp' ) . '</a> <a class="button" href="' . esc_url( codersly_erp_admin_url( 'codersly-erp-hrm', [ 'section' => 'leave', 'sub-section' => 'requests', 'hrmh_show_form' => 'leave_requests' ] ) ) . '">' . esc_html__( 'Add Leave Request', 'codersly-erp' ) . '</a></p>';
        echo '</div>';
    }

    /**
     * Employee columns.
     *
     * @return array<string,string>
     */
    private function employee_columns() {
        return [ 'employee_id' => __( 'Employee ID', 'codersly-erp' ), 'name' => __( 'Employee Name', 'codersly-erp' ), 'contact' => __( 'Phone / Email', 'codersly-erp' ), 'address' => __( 'Address', 'codersly-erp' ), 'job_info' => __( 'Department / Designation', 'codersly-erp' ), 'status' => __( 'Status', 'codersly-erp' ) ];
    }

    /**
     * Employee form.
     *
     * @return void
     */
    private function employee_form( $redirect_to = '', array $prefill = [] ) {
        $fields = [
            'employee_id'       => [ 'label' => __( 'Employee ID', 'codersly-erp' ) ],
            'name'              => [ 'label' => __( 'Full Name', 'codersly-erp' ) ],
            'email'             => [ 'label' => __( 'Email', 'codersly-erp' ), 'type' => 'email' ],
            'phone'             => [ 'label' => __( 'Phone', 'codersly-erp' ) ],
            'address'           => [ 'label' => __( 'Address', 'codersly-erp' ), 'type' => 'textarea' ],
            'department'        => [ 'label' => __( 'Department', 'codersly-erp' ) ],
            'designation'       => [ 'label' => __( 'Designation', 'codersly-erp' ) ],
            'joining_date'      => [ 'label' => __( 'Joining Date', 'codersly-erp' ), 'type' => 'date' ],
            'blood_group'       => [ 'label' => __( 'Blood Group', 'codersly-erp' ) ],
            'emergency_contact' => [ 'label' => __( 'Emergency Contact', 'codersly-erp' ) ],
            'status'            => [ 'label' => __( 'Status', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'active' => __( 'Active', 'codersly-erp' ), 'inactive' => __( 'Inactive', 'codersly-erp' ), 'imported' => __( 'Imported', 'codersly-erp' ) ] ],
        ];

        /**
         * Allow add-ons to provide transient/pipeline prefill data without
         * bundling the premium importer inside the Free plugin.
         *
         * @param array<string,mixed> $prefill Prefill values.
         */
        $prefill = apply_filters( 'codersly_erp/employee/prefill', $prefill );
        if ( ! is_array( $prefill ) ) {
            $prefill = [];
        }

        foreach ( $prefill as $key => $value ) {
            $key = sanitize_key( $key );
            if ( isset( $fields[ $key ] ) && is_scalar( $value ) ) {
                $fields[ $key ]['value'] = (string) $value;
            }
        }

        /**
         * Allow add-ons to extend the employee form with extra fields.
         *
         * @param array<string,array<string,mixed>> $fields  Employee form fields.
         * @param array<string,mixed>               $prefill Prefilled values from CV import or other sources.
         */
        $fields = apply_filters( 'codersly_erp/employee/form_fields', $fields, $prefill );

        $this->record_form( 'employees', __( 'Add Employee', 'codersly-erp' ), $fields, $redirect_to );
    }

    /**
     * Employee search.
     *
     * @return void
     */
    private function employee_search() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only employee search query.
        $query = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        echo '<form class="hrmh-search" method="get"><input type="hidden" name="page" value="codersly-erp-hrm"><input type="hidden" name="section" value="people"><input type="hidden" name="sub-section" value="search"><input type="search" name="s" value="' . esc_attr( $query ) . '" placeholder="' . esc_attr__( 'Search employees...', 'codersly-erp' ) . '" autocomplete="off"></form>';
        $records = DataStore::get_records( 'employees' );
        if ( '' !== $query ) {
            $records = array_filter( $records, static function ( $record ) use ( $query ) { return false !== stripos( wp_json_encode( $record ), $query ); } );
        }
        echo '<div class="hrmh-panel"><h3>' . esc_html__( 'Search Results', 'codersly-erp' ) . '</h3><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Employee ID', 'codersly-erp' ) . '</th><th>' . esc_html__( 'Name', 'codersly-erp' ) . '</th><th>' . esc_html__( 'Email', 'codersly-erp' ) . '</th><th>' . esc_html__( 'Department', 'codersly-erp' ) . '</th></tr></thead><tbody>';
        if ( empty( $records ) ) {
            echo '<tr><td colspan="4">' . esc_html__( 'No employees found.', 'codersly-erp' ) . '</td></tr>';
        }
        foreach ( $records as $record ) {
            echo '<tr><td>' . esc_html( $record['employee_id'] ?? '' ) . '</td><td>' . esc_html( $record['name'] ?? '' ) . '</td><td>' . esc_html( $record['email'] ?? '' ) . '</td><td>' . esc_html( $record['department'] ?? '' ) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }

    /**
     * Render Leave.
     *
     * @return void
     */
    private function render_leave() {
        $sub = codersly_erp_current_sub_section( 'requests' );
        $tabs = [ 'requests' => __( 'Requests', 'codersly-erp' ), 'entitlements' => __( 'Leave Entitlements', 'codersly-erp' ), 'holidays' => __( 'Holidays', 'codersly-erp' ), 'policies' => __( 'Policies', 'codersly-erp' ), 'calendar' => __( 'Calendar', 'codersly-erp' ) ];
        echo '<h2>' . esc_html__( 'Leave', 'codersly-erp' ) . '</h2>';
        $this->render_sub_tabs( 'codersly-erp-hrm', 'leave', $tabs, $sub );
        switch ( $sub ) {
            case 'policies':
                $this->record_form( 'leave_policies', __( 'Add Leave Policy', 'codersly-erp' ), [ 'name' => [ 'label' => __( 'Policy Name', 'codersly-erp' ) ], 'days' => [ 'label' => __( 'Allowed Days', 'codersly-erp' ), 'type' => 'number' ], 'description' => [ 'label' => __( 'Description', 'codersly-erp' ), 'type' => 'textarea' ] ] );
                $this->render_table( 'leave_policies', [ 'name' => __( 'Policy', 'codersly-erp' ), 'days' => __( 'Days', 'codersly-erp' ), 'description' => __( 'Description', 'codersly-erp' ) ] );
                break;
            case 'holidays':
                $this->record_form( 'holidays', __( 'Add Holiday', 'codersly-erp' ), [ 'name' => [ 'label' => __( 'Holiday Name', 'codersly-erp' ) ], 'date' => [ 'label' => __( 'Date', 'codersly-erp' ), 'type' => 'date' ], 'description' => [ 'label' => __( 'Description', 'codersly-erp' ), 'type' => 'textarea' ] ] );
                $this->render_table( 'holidays', [ 'name' => __( 'Holiday', 'codersly-erp' ), 'date' => __( 'Date', 'codersly-erp' ), 'description' => __( 'Description', 'codersly-erp' ) ] );
                break;
            case 'calendar':
                $this->render_leave_calendar();
                break;
            case 'entitlements':
                $this->render_leave_entitlements();
                break;
            case 'requests':
            default:
                $this->record_form( 'leave_requests', __( 'Add Leave Request', 'codersly-erp' ), [ 'employee' => [ 'label' => __( 'Employee', 'codersly-erp' ) ], 'leave_type' => [ 'label' => __( 'Leave Type', 'codersly-erp' ) ], 'from_date' => [ 'label' => __( 'From Date', 'codersly-erp' ), 'type' => 'date' ], 'to_date' => [ 'label' => __( 'To Date', 'codersly-erp' ), 'type' => 'date' ], 'status' => [ 'label' => __( 'Status', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'pending' => __( 'Pending', 'codersly-erp' ), 'approved' => __( 'Approved', 'codersly-erp' ), 'rejected' => __( 'Rejected', 'codersly-erp' ) ] ], 'reason' => [ 'label' => __( 'Reason', 'codersly-erp' ), 'type' => 'textarea' ] ] );
                $this->render_table( 'leave_requests', [ 'employee' => __( 'Employee', 'codersly-erp' ), 'leave_type' => __( 'Type', 'codersly-erp' ), 'from_date' => __( 'From', 'codersly-erp' ), 'to_date' => __( 'To', 'codersly-erp' ), 'status' => __( 'Status', 'codersly-erp' ) ] );
                break;
        }
    }


    /**
     * Render real employee leave entitlements with used and remaining balances.
     * Free keeps manual yearly entitlement; accrual/carry-forward automation remains Pro.
     */
    private function render_leave_entitlements() {
        $employees = DataStore::get_records( 'employees' );
        $employee_options = [ '' => __( 'Select employee', 'codersly-erp' ) ];
        foreach ( $employees as $employee ) {
            $name = (string) ( $employee['name'] ?? '' );
            $employee_id = (string) ( $employee['employee_id'] ?? '' );
            if ( '' !== $name ) {
                $employee_options[ $employee_id ? $employee_id : $name ] = $employee_id ? $employee_id . ' - ' . $name : $name;
            }
        }
        $this->record_form( 'leave_entitlements', __( 'Add Leave Entitlement', 'codersly-erp' ), [
            'employee_id'   => [ 'label' => __( 'Employee', 'codersly-erp' ), 'type' => 'select', 'options' => $employee_options, 'required' => true ],
            'leave_type'    => [ 'label' => __( 'Leave Type', 'codersly-erp' ), 'required' => true ],
            'year'          => [ 'label' => __( 'Year', 'codersly-erp' ), 'type' => 'number', 'value' => current_time( 'Y' ), 'required' => true ],
            'entitled_days' => [ 'label' => __( 'Entitled Days', 'codersly-erp' ), 'type' => 'number', 'required' => true ],
            'notes'         => [ 'label' => __( 'Notes', 'codersly-erp' ), 'type' => 'textarea' ],
        ] );

        $employee_map = [];
        foreach ( $employees as $employee ) {
            $employee_map[ (string) ( $employee['employee_id'] ?? '' ) ] = (string) ( $employee['name'] ?? '' );
        }
        $requests = DataStore::get_records( 'leave_requests' );
        echo '<div class="hrmh-panel hrmh-table-panel"><div class="hrmh-toolbar"><strong>' . esc_html__( 'Leave Balances', 'codersly-erp' ) . '</strong></div>';
        echo '<table class="widefat striped hrmh-table"><thead><tr><th>' . esc_html__( 'Employee', 'codersly-erp' ) . '</th><th>' . esc_html__( 'Leave Type', 'codersly-erp' ) . '</th><th>' . esc_html__( 'Year', 'codersly-erp' ) . '</th><th>' . esc_html__( 'Entitled', 'codersly-erp' ) . '</th><th>' . esc_html__( 'Used', 'codersly-erp' ) . '</th><th>' . esc_html__( 'Remaining', 'codersly-erp' ) . '</th><th>' . esc_html__( 'Actions', 'codersly-erp' ) . '</th></tr></thead><tbody>';
        $entitlements = DataStore::get_records( 'leave_entitlements' );
        if ( empty( $entitlements ) ) {
            echo '<tr><td colspan="7">' . esc_html__( 'No leave entitlements found. Add a yearly entitlement for an employee.', 'codersly-erp' ) . '</td></tr>';
        }
        foreach ( $entitlements as $entitlement ) {
            $employee_id = (string) ( $entitlement['employee_id'] ?? '' );
            $employee_name = $employee_map[ $employee_id ] ?? $employee_id;
            $leave_type = (string) ( $entitlement['leave_type'] ?? '' );
            $year = absint( $entitlement['year'] ?? current_time( 'Y' ) );
            $entitled = (float) ( $entitlement['entitled_days'] ?? 0 );
            $used = 0.0;
            foreach ( $requests as $request ) {
                if ( 'approved' !== sanitize_key( (string) ( $request['status'] ?? '' ) ) ) { continue; }
                $request_employee = (string) ( $request['employee_id'] ?? $request['employee'] ?? '' );
                if ( $request_employee !== $employee_id && $request_employee !== $employee_name ) { continue; }
                if ( strtolower( trim( (string) ( $request['leave_type'] ?? '' ) ) ) !== strtolower( trim( $leave_type ) ) ) { continue; }
                $from = (string) ( $request['from_date'] ?? '' );
                $to   = (string) ( $request['to_date'] ?? '' );
                if ( ! $from || (int) substr( $from, 0, 4 ) !== $year ) { continue; }
                $from_ts = strtotime( $from );
                $to_ts   = strtotime( $to ? $to : $from );
                if ( false !== $from_ts && false !== $to_ts && $to_ts >= $from_ts ) {
                    $used += floor( ( $to_ts - $from_ts ) / DAY_IN_SECONDS ) + 1;
                }
            }
            $remaining = max( 0, $entitled - $used );
            $id = (string) ( $entitlement['id'] ?? '' );
            echo '<tr><td>' . esc_html( $employee_name ) . '</td><td>' . esc_html( $leave_type ) . '</td><td>' . esc_html( (string) $year ) . '</td><td>' . esc_html( number_format_i18n( $entitled, 1 ) ) . '</td><td>' . esc_html( number_format_i18n( $used, 1 ) ) . '</td><td><strong>' . esc_html( number_format_i18n( $remaining, 1 ) ) . '</strong></td><td>';
            if ( $id ) {
                echo '<a class="button button-small" href="' . esc_url( $this->edit_url( 'leave_entitlements', $id ) ) . '">' . esc_html__( 'Edit', 'codersly-erp' ) . '</a> ';
                echo '<a class="button button-small" href="' . esc_url( $this->delete_url( 'leave_entitlements', $id ) ) . '" onclick="return confirm(\'' . esc_js( __( 'Archive this entitlement?', 'codersly-erp' ) ) . '\');">' . esc_html__( 'Archive', 'codersly-erp' ) . '</a>';
            }
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
        echo '<p class="description">' . esc_html__( 'Free calculates balances from manually assigned yearly entitlement and approved leave requests. Automated monthly accrual, carry-forward and encashment belong to Pro.', 'codersly-erp' ) . '</p>';
    }

    /** Render a real monthly calendar containing holidays and leave requests. */
    private function render_leave_calendar() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only calendar month filter.
        $month = isset( $_GET['leave_month'] ) ? sanitize_text_field( wp_unslash( $_GET['leave_month'] ) ) : current_time( 'Y-m' );
        if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) { $month = current_time( 'Y-m' ); }
        $first = strtotime( $month . '-01' );
        if ( false === $first ) { $first = current_time( 'timestamp' ); }
        $days_in_month = (int) gmdate( 't', $first );
        $start_weekday = (int) gmdate( 'N', $first );
        $events = [];
        foreach ( DataStore::get_records( 'holidays' ) as $holiday ) {
            $date = (string) ( $holiday['date'] ?? '' );
            if ( 0 === strpos( $date, $month . '-' ) ) {
                $day = (int) substr( $date, 8, 2 );
                $events[ $day ][] = 'Holiday: ' . (string) ( $holiday['name'] ?? '' );
            }
        }
        foreach ( DataStore::get_records( 'leave_requests' ) as $request ) {
            if ( 'rejected' === sanitize_key( (string) ( $request['status'] ?? '' ) ) ) { continue; }
            $from = strtotime( (string) ( $request['from_date'] ?? '' ) );
            $to   = strtotime( (string) ( $request['to_date'] ?? $request['from_date'] ?? '' ) );
            if ( false === $from || false === $to ) { continue; }
            for ( $ts = $from; $ts <= $to; $ts += DAY_IN_SECONDS ) {
                if ( gmdate( 'Y-m', $ts ) !== $month ) { continue; }
                $day = (int) gmdate( 'j', $ts );
                $events[ $day ][] = sprintf( '%s: %s (%s)', (string) ( $request['leave_type'] ?? __( 'Leave', 'codersly-erp' ) ), (string) ( $request['employee'] ?? $request['employee_id'] ?? '' ), ucfirst( (string) ( $request['status'] ?? 'pending' ) ) );
            }
        }
        $prev = gmdate( 'Y-m', strtotime( '-1 month', $first ) );
        $next = gmdate( 'Y-m', strtotime( '+1 month', $first ) );
        $base = codersly_erp_admin_url( 'codersly-erp-hrm', [ 'section' => 'leave', 'sub-section' => 'calendar' ] );
        echo '<div class="hrmh-panel"><div class="hrmh-toolbar"><a class="button" href="' . esc_url( add_query_arg( 'leave_month', $prev, $base ) ) . '">&larr; ' . esc_html__( 'Previous', 'codersly-erp' ) . '</a><strong>' . esc_html( wp_date( 'F Y', $first ) ) . '</strong><a class="button" href="' . esc_url( add_query_arg( 'leave_month', $next, $base ) ) . '">' . esc_html__( 'Next', 'codersly-erp' ) . ' &rarr;</a></div>';
        echo '<table class="widefat fixed hrmh-leave-calendar"><thead><tr>';
        foreach ( [ __( 'Mon', 'codersly-erp' ), __( 'Tue', 'codersly-erp' ), __( 'Wed', 'codersly-erp' ), __( 'Thu', 'codersly-erp' ), __( 'Fri', 'codersly-erp' ), __( 'Sat', 'codersly-erp' ), __( 'Sun', 'codersly-erp' ) ] as $label ) { echo '<th>' . esc_html( $label ) . '</th>'; }
        echo '</tr></thead><tbody><tr>';
        $cell = 1;
        for ( ; $cell < $start_weekday; $cell++ ) { echo '<td>&nbsp;</td>'; }
        for ( $day = 1; $day <= $days_in_month; $day++, $cell++ ) {
            if ( $cell > 7 ) { echo '</tr><tr>'; $cell = 1; }
            echo '<td style="vertical-align:top;min-height:90px"><strong>' . esc_html( (string) $day ) . '</strong>';
            foreach ( $events[ $day ] ?? [] as $event ) { echo '<div class="hrmh-muted" style="margin-top:6px">' . esc_html( $event ) . '</div>'; }
            echo '</td>';
        }
        while ( $cell <= 7 ) { echo '<td>&nbsp;</td>'; $cell++; }
        echo '</tr></tbody></table></div>';
    }

    /**
     * Render CRM.
     *
     * @return void
     */
    public function render_crm() {
        $section = codersly_erp_current_section( 'contacts' );
        $tabs = [
            'contacts'   => __( 'Contacts & Companies', 'codersly-erp' ),
            'tasks'      => __( 'Tasks', 'codersly-erp' ),
            'follow-ups' => __( 'Follow-ups', 'codersly-erp' ),
            'deals'      => [ 'label' => __( 'Deals / Pipeline', 'codersly-erp' ), 'pro' => true ],
            'automation' => [ 'label' => __( 'Automation', 'codersly-erp' ), 'pro' => true ],
        ];
        if ( ! isset( $tabs[ $section ] ) ) {
            $section = 'contacts';
        }
        $this->page_start( __( 'CRM', 'codersly-erp' ), 'dashicons-businessperson' );
        $this->render_tabs( 'codersly-erp-crm', $tabs, $section );
        if ( in_array( $section, [ 'deals', 'automation' ], true ) ) {
            $map = [ 'deals' => 'crm-deals', 'automation' => 'crm-automation' ];
            $this->render_pro_or_placeholder( $map[ $section ], $map[ $section ] );
        } elseif ( 'contacts' === $section ) {
            $this->render_crm_contacts();
        } elseif ( 'tasks' === $section ) {
            $this->render_crm_tasks();
        } elseif ( 'follow-ups' === $section ) {
            $this->render_crm_followups();
        } else {
            $this->render_crm_contacts();
        }
        $this->page_end();
    }

    /**
     * Render CRM contacts.
     *
     * @return void
     */
    private function render_crm_contacts() {
        $sub = codersly_erp_current_sub_section( 'people' );
        $tabs = [
            'people'     => __( 'Contacts', 'codersly-erp' ),
            'companies'  => __( 'Companies', 'codersly-erp' ),
            'groups'     => __( 'Contact Groups', 'codersly-erp' ),
            'notes'      => __( 'Notes', 'codersly-erp' ),
        ];
        $tabs['pro-fields'] = [ 'label' => __( 'Advanced Fields', 'codersly-erp' ), 'pro' => true ];
        if ( ! isset( $tabs[ $sub ] ) ) { $sub = 'people'; }
        $this->render_sub_tabs( 'codersly-erp-crm', 'contacts', $tabs, $sub );
        switch ( $sub ) {
            case 'companies':
                $this->record_form( 'crm_companies', __( 'Add Company', 'codersly-erp' ), [ 'name' => [ 'label' => __( 'Company Name', 'codersly-erp' ) ], 'email' => [ 'label' => __( 'Email', 'codersly-erp' ), 'type' => 'email' ], 'phone' => [ 'label' => __( 'Phone', 'codersly-erp' ) ], 'website' => [ 'label' => __( 'Website', 'codersly-erp' ) ] ] );
                $this->render_table( 'crm_companies', [ 'name' => __( 'Company', 'codersly-erp' ), 'email' => __( 'Email', 'codersly-erp' ), 'phone' => __( 'Phone', 'codersly-erp' ), 'website' => __( 'Website', 'codersly-erp' ) ] );
                break;
            case 'groups':
                $this->record_form( 'contact_groups', __( 'Add Contact Group', 'codersly-erp' ), [ 'name' => [ 'label' => __( 'Group Name', 'codersly-erp' ) ], 'description' => [ 'label' => __( 'Description', 'codersly-erp' ), 'type' => 'textarea' ] ] );
                $this->render_table( 'contact_groups', [ 'name' => __( 'Group', 'codersly-erp' ), 'description' => __( 'Description', 'codersly-erp' ) ] );
                break;
            case 'notes':
                $this->record_form( 'crm_notes', __( 'Add Basic Note', 'codersly-erp' ), [ 'contact' => [ 'label' => __( 'Contact / Company', 'codersly-erp' ) ], 'title' => [ 'label' => __( 'Title', 'codersly-erp' ) ], 'notes' => [ 'label' => __( 'Notes', 'codersly-erp' ), 'type' => 'textarea' ], 'status' => [ 'label' => __( 'Status', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'open' => __( 'Open', 'codersly-erp' ), 'closed' => __( 'Closed', 'codersly-erp' ) ] ] ] );
                $this->render_table( 'crm_notes', [ 'contact' => __( 'Contact / Company', 'codersly-erp' ), 'title' => __( 'Title', 'codersly-erp' ), 'notes' => __( 'Notes', 'codersly-erp' ), 'status' => __( 'Status', 'codersly-erp' ) ] );
                break;
            case 'import':
                $this->import_form( 'contacts' );
                break;
            case 'export':
                $this->export_panel( 'contacts', __( 'Export Contacts', 'codersly-erp' ) );
                break;
            case 'pro-fields':
                $this->render_pro_or_placeholder( 'crm-pro', 'advanced-contacts', [ 'Advanced contact fields', 'Contact timeline', 'Email history', 'Deal association', 'Lead scoring', 'CRM segmentation' ] );
                break;
            default:
                $this->record_form( 'contacts', __( 'Add Contact', 'codersly-erp' ), [ 'name' => [ 'label' => __( 'Name', 'codersly-erp' ) ], 'email' => [ 'label' => __( 'Email', 'codersly-erp' ), 'type' => 'email' ], 'phone' => [ 'label' => __( 'Phone', 'codersly-erp' ) ], 'company' => [ 'label' => __( 'Company', 'codersly-erp' ) ], 'group' => [ 'label' => __( 'Group', 'codersly-erp' ) ], 'notes' => [ 'label' => __( 'Notes', 'codersly-erp' ), 'type' => 'textarea' ] ] );
                $this->render_table( 'contacts', [ 'name' => __( 'Name', 'codersly-erp' ), 'email' => __( 'Email', 'codersly-erp' ), 'phone' => __( 'Phone', 'codersly-erp' ), 'company' => __( 'Company', 'codersly-erp' ), 'group' => __( 'Group', 'codersly-erp' ) ] );
                break;
        }
    }

    /**
     * Render Basic CRM Follow-ups.
     *
     * @return void
     */
    private function render_crm_followups() {
        $sub = codersly_erp_current_sub_section( 'list' );
        $tabs = [
            'list' => __( 'Follow-up List', 'codersly-erp' ),
        ];
        if ( ! isset( $tabs[ $sub ] ) ) {
            $sub = 'list';
        }
        $this->render_sub_tabs( 'codersly-erp-crm', 'follow-ups', $tabs, $sub );

        $fields = [
            'contact'       => [ 'label' => __( 'Contact / Company', 'codersly-erp' ) ],
            'followup_date' => [ 'label' => __( 'Follow-up Date', 'codersly-erp' ), 'type' => 'date' ],
            'type'          => [ 'label' => __( 'Type', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'call' => __( 'Call', 'codersly-erp' ), 'email' => __( 'Email', 'codersly-erp' ), 'meeting' => __( 'Meeting', 'codersly-erp' ), 'other' => __( 'Other', 'codersly-erp' ) ] ],
            'priority'      => [ 'label' => __( 'Priority', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'low' => __( 'Low', 'codersly-erp' ), 'medium' => __( 'Medium', 'codersly-erp' ), 'high' => __( 'High', 'codersly-erp' ) ] ],
            'status'        => [ 'label' => __( 'Status', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'open' => __( 'Open', 'codersly-erp' ), 'done' => __( 'Done', 'codersly-erp' ), 'closed' => __( 'Closed', 'codersly-erp' ) ] ],
            'notes'         => [ 'label' => __( 'Notes', 'codersly-erp' ), 'type' => 'textarea' ],
        ];

        if ( 'automation' === $sub ) {
            $this->render_pro_or_placeholder( 'crm-pro', 'crm-automation', [ 'Automatic Follow-up Reminders', 'Email Follow-up Automation', 'Lead Scoring', 'Pipeline Follow-up Rules' ] );
            return;
        }

        $this->cards( [
            [ 'title' => __( 'Basic Follow-up Lite', 'codersly-erp' ), 'description' => __( 'Manual follow-up reminders are managed from one clean list. Click Add New above the table to open the AJAX follow-up form without a separate tab.', 'codersly-erp' ), 'icon' => 'dashicons-calendar-alt' ],
        ] );
        $this->record_form( 'crm_followups', __( 'Add Follow-up', 'codersly-erp' ), $fields, codersly_erp_admin_url( 'codersly-erp-crm', [ 'section' => 'follow-ups', 'sub-section' => 'list' ] ), false );
        $this->render_table( 'crm_followups', [ 'contact' => __( 'Contact / Company', 'codersly-erp' ), 'followup_date' => __( 'Date', 'codersly-erp' ), 'type' => __( 'Type', 'codersly-erp' ), 'priority' => __( 'Priority', 'codersly-erp' ), 'status' => __( 'Status', 'codersly-erp' ) ] );
    }

    /**
     * Render CRM tasks with separate list/add screens.
     *
     * @return void
     */
    private function render_crm_tasks() {
        $this->record_form( 'tasks', __( 'Add Task', 'codersly-erp' ), [ 'title' => [ 'label' => __( 'Task Title', 'codersly-erp' ) ], 'owner' => [ 'label' => __( 'Owner', 'codersly-erp' ) ], 'due_date' => [ 'label' => __( 'Due Date', 'codersly-erp' ), 'type' => 'date' ], 'status' => [ 'label' => __( 'Status', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'open' => __( 'Open', 'codersly-erp' ), 'in-progress' => __( 'In Progress', 'codersly-erp' ), 'done' => __( 'Done', 'codersly-erp' ) ] ], 'notes' => [ 'label' => __( 'Notes', 'codersly-erp' ), 'type' => 'textarea' ] ] );
        $this->render_table( 'tasks', [ 'title' => __( 'Task', 'codersly-erp' ), 'owner' => __( 'Owner', 'codersly-erp' ), 'due_date' => __( 'Due Date', 'codersly-erp' ), 'status' => __( 'Status', 'codersly-erp' ) ] );
    }

    /**
     * Render CRM reports with basic/pro screens separated.
     *
     * @return void
     */
    private function render_crm_reports() {
        $sub = codersly_erp_current_sub_section( 'basic' );
        $tabs = [ 'basic' => __( 'Basic Reports', 'codersly-erp' ), 'pro' => [ 'label' => __( 'Advanced Reports', 'codersly-erp' ), 'pro' => true ] ];
        $this->render_sub_tabs( 'codersly-erp-crm', 'reports', $tabs, $sub );
        if ( 'pro' === $sub ) {
            $this->render_pro_or_placeholder( 'crm-pro', 'crm-reports', [ 'Deal Report', 'Pipeline Report', 'Conversion Report', 'Automation Report', 'Advanced CRM Analytics' ] );
            return;
        }
        $this->cards( [ [ 'title' => __( 'Contact Report', 'codersly-erp' ), 'description' => sprintf( '%d contacts.', $this->count( 'contacts' ) ), 'icon' => 'dashicons-businessperson' ], [ 'title' => __( 'Company Report', 'codersly-erp' ), 'description' => sprintf( '%d companies.', $this->count( 'crm_companies' ) ), 'icon' => 'dashicons-building' ], [ 'title' => __( 'Task Report', 'codersly-erp' ), 'description' => sprintf( '%d tasks.', $this->count( 'tasks' ) ), 'icon' => 'dashicons-clipboard' ], [ 'title' => __( 'Follow-up Report', 'codersly-erp' ), 'description' => sprintf( '%d follow-ups.', $this->count( 'crm_followups' ) ), 'icon' => 'dashicons-calendar-alt' ] ] );
    }

    /**
     * Render WooCommerce integration page.
     *
     * @return void
     */
    public function render_woocommerce() {
        $tabs = $this->woocommerce_placeholder_tabs();

        if ( codersly_erp_has_active_pro() ) {
            $this->page_start( __( 'WooCommerce', 'codersly-erp' ), 'dashicons-cart' );
            $this->render_pro_or_placeholder( 'woocommerce', 'woocommerce-integration', array_map( static function ( $tab ) {
                return $tab['label'];
            }, $tabs ) );
            $this->page_end();
            return;
        }

        $section = codersly_erp_current_section( 'overview' );
        if ( ! isset( $tabs[ $section ] ) ) {
            $section = 'overview';
        }

        $this->page_start( __( 'WooCommerce', 'codersly-erp' ), 'dashicons-cart' );
        $this->render_tabs( 'codersly-erp-woocommerce', $tabs, $section );
        $this->render_woocommerce_placeholder_section( $section );
        $this->page_end();
    }

    /**
     * WooCommerce placeholder tabs.
     *
     * @return array<string,array<string,mixed>>
     */
    private function woocommerce_placeholder_tabs() {
        return [
            'overview'  => [ 'label' => __( 'Overview', 'codersly-erp' ), 'pro' => true ],
            'settings'  => [ 'label' => __( 'Settings', 'codersly-erp' ), 'pro' => true ],
            'orders'    => [ 'label' => __( 'Orders Sync', 'codersly-erp' ), 'pro' => true ],
            'customers' => [ 'label' => __( 'Customers Sync', 'codersly-erp' ), 'pro' => true ],
            'products'  => [ 'label' => __( 'Products Sync', 'codersly-erp' ), 'pro' => true ],
            'inventory' => [ 'label' => __( 'Inventory Sync', 'codersly-erp' ), 'pro' => true ],
            'mapping'   => [ 'label' => __( 'Accounting Mapping', 'codersly-erp' ), 'pro' => true ],
            'logs'      => [ 'label' => __( 'Sync Logs', 'codersly-erp' ), 'pro' => true ],
        ];
    }

    /**
     * Render clean WooCommerce Pro placeholder content for the Free plugin.
     *
     * @param string $section Current placeholder section.
     * @return void
     */
    private function render_woocommerce_placeholder_section( $section ) {
        $content = [
            'overview'  => [
                'title'       => __( 'Premium store sync placeholder', 'codersly-erp' ),
                'description' => __( 'Connect online store orders, customers, products, inventory, sales reports, and ERP accounting records with Codersly ERP Pro.', 'codersly-erp' ),
                'cards'       => [
                    [ 'title' => __( 'Orders Sync', 'codersly-erp' ), 'description' => __( 'Create ERP sales transactions from WooCommerce orders.', 'codersly-erp' ), 'icon' => 'dashicons-list-view', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Customers Sync', 'codersly-erp' ), 'description' => __( 'Send WooCommerce customer details to CRM and accounting customers.', 'codersly-erp' ), 'icon' => 'dashicons-groups', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Products Sync', 'codersly-erp' ), 'description' => __( 'Sync product name, SKU, price, stock status, and product ID.', 'codersly-erp' ), 'icon' => 'dashicons-tag', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Inventory Sync', 'codersly-erp' ), 'description' => __( 'Match products and stock quantities with ERP inventory.', 'codersly-erp' ), 'icon' => 'dashicons-archive', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Sales Reports', 'codersly-erp' ), 'description' => __( 'Review ecommerce revenue, product sales, and customer summaries.', 'codersly-erp' ), 'icon' => 'dashicons-chart-area', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Sync Logs', 'codersly-erp' ), 'description' => __( 'Track success logs, error logs, and last synced records.', 'codersly-erp' ), 'icon' => 'dashicons-list-view', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                ],
            ],
            'settings'  => [
                'title'       => __( 'Integration settings placeholder', 'codersly-erp' ),
                'description' => __( 'Configure auto sync, order statuses, duplicate prevention, accounting mapping, and stock sync rules in Pro.', 'codersly-erp' ),
                'cards'       => [
                    [ 'title' => __( 'Auto Sync Control', 'codersly-erp' ), 'description' => __( 'Enable or disable automatic order, customer, product, and inventory sync.', 'codersly-erp' ), 'icon' => 'dashicons-controls-repeat', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Order Status Mapping', 'codersly-erp' ), 'description' => __( 'Choose which order statuses should be synced to ERP.', 'codersly-erp' ), 'icon' => 'dashicons-filter', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Accounting Mapping', 'codersly-erp' ), 'description' => __( 'Map store sales to ERP accounting transaction records.', 'codersly-erp' ), 'icon' => 'dashicons-money-alt', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                ],
            ],
            'orders'    => [
                'title'       => __( 'Orders sync placeholder', 'codersly-erp' ),
                'description' => __( 'Sync WooCommerce order ID, customer, total, payment method, status, and date to ERP accounting.', 'codersly-erp' ),
                'cards'       => [
                    [ 'title' => __( 'Manual Order Sync', 'codersly-erp' ), 'description' => __( 'Run order sync from the admin screen when needed.', 'codersly-erp' ), 'icon' => 'dashicons-update', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Duplicate Protection', 'codersly-erp' ), 'description' => __( 'Prevent the same order from creating duplicate ERP transactions.', 'codersly-erp' ), 'icon' => 'dashicons-shield-alt', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'HPOS Ready', 'codersly-erp' ), 'description' => __( 'Use WooCommerce CRUD-safe order access for modern stores.', 'codersly-erp' ), 'icon' => 'dashicons-database', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                ],
            ],
            'customers' => [
                'title'       => __( 'Customers sync placeholder', 'codersly-erp' ),
                'description' => __( 'Sync billing name, email, phone, and address into ERP customer and CRM records.', 'codersly-erp' ),
                'cards'       => [
                    [ 'title' => __( 'Customer Profiles', 'codersly-erp' ), 'description' => __( 'Create CRM/accounting customer records from store customers.', 'codersly-erp' ), 'icon' => 'dashicons-id', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Email Matching', 'codersly-erp' ), 'description' => __( 'Update existing customers by email instead of creating duplicates.', 'codersly-erp' ), 'icon' => 'dashicons-email-alt', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                ],
            ],
            'products'  => [
                'title'       => __( 'Products sync placeholder', 'codersly-erp' ),
                'description' => __( 'Sync product name, SKU, regular price, sale price, stock status, and product ID to ERP products.', 'codersly-erp' ),
                'cards'       => [
                    [ 'title' => __( 'Product Catalogue', 'codersly-erp' ), 'description' => __( 'Keep ERP product/service records aligned with store products.', 'codersly-erp' ), 'icon' => 'dashicons-tag', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'SKU Matching', 'codersly-erp' ), 'description' => __( 'Use SKU/product IDs to match ecommerce items with ERP records.', 'codersly-erp' ), 'icon' => 'dashicons-index-card', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                ],
            ],
            'inventory' => [
                'title'       => __( 'Inventory sync placeholder', 'codersly-erp' ),
                'description' => __( 'Sync WooCommerce stock quantity and stock status with ERP inventory records.', 'codersly-erp' ),
                'cards'       => [
                    [ 'title' => __( 'Stock Quantity', 'codersly-erp' ), 'description' => __( 'Update inventory quantity from WooCommerce products.', 'codersly-erp' ), 'icon' => 'dashicons-archive', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Low Stock View', 'codersly-erp' ), 'description' => __( 'Review low stock and out-of-stock items from one place.', 'codersly-erp' ), 'icon' => 'dashicons-warning', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                ],
            ],
            'mapping'   => [
                'title'       => __( 'Accounting mapping placeholder', 'codersly-erp' ),
                'description' => __( 'Map WooCommerce paid orders, refunds, shipping, discounts, taxes, and product sales into ERP accounting records in Codersly ERP Pro.', 'codersly-erp' ),
                'cards'       => [
                    [ 'title' => __( 'Sales Account Mapping', 'codersly-erp' ), 'description' => __( 'Create accounting transactions from completed store orders.', 'codersly-erp' ), 'icon' => 'dashicons-money-alt', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Tax and Shipping Mapping', 'codersly-erp' ), 'description' => __( 'Separate taxes, discounts, shipping, and refunds in Pro accounting reports.', 'codersly-erp' ), 'icon' => 'dashicons-clipboard', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                ],
            ],
            'reports'   => [
                'title'       => __( 'Sales reports placeholder', 'codersly-erp' ),
                'description' => __( 'Review ecommerce totals, paid/unpaid summaries, product-wise sales, and customer-wise sales reports.', 'codersly-erp' ),
                'cards'       => [
                    [ 'title' => __( 'Revenue Summary', 'codersly-erp' ), 'description' => __( 'Track sales totals from synced WooCommerce orders.', 'codersly-erp' ), 'icon' => 'dashicons-chart-line', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Product Sales', 'codersly-erp' ), 'description' => __( 'See which products are selling most from ERP reports.', 'codersly-erp' ), 'icon' => 'dashicons-chart-bar', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Customer Sales', 'codersly-erp' ), 'description' => __( 'Review customer-wise sales summaries.', 'codersly-erp' ), 'icon' => 'dashicons-businessperson', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                ],
            ],
            'logs'      => [
                'title'       => __( 'Sync logs placeholder', 'codersly-erp' ),
                'description' => __( 'Track manual sync, auto sync, success status, error status, and last synced records in Pro.', 'codersly-erp' ),
                'cards'       => [
                    [ 'title' => __( 'Success Logs', 'codersly-erp' ), 'description' => __( 'See which records synced successfully.', 'codersly-erp' ), 'icon' => 'dashicons-yes-alt', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Error Logs', 'codersly-erp' ), 'description' => __( 'Review failed sync attempts and error messages.', 'codersly-erp' ), 'icon' => 'dashicons-dismiss', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                    [ 'title' => __( 'Last Sync Time', 'codersly-erp' ), 'description' => __( 'Check when WooCommerce data was last synced.', 'codersly-erp' ), 'icon' => 'dashicons-clock', 'badge' => __( 'Pro', 'codersly-erp' ) ],
                ],
            ],
        ];

        $data = $content[ $section ] ?? $content['overview'];

        echo '<div class="hrmh-panel hrmh-woocommerce-placeholder-panel">';
        echo '<div class="hrmh-woocommerce-placeholder-head">';
        echo '<span class="hrmh-card-icon dashicons dashicons-cart" aria-hidden="true"></span>';
        echo '<div><h2>' . esc_html( $data['title'] ) . '</h2><p class="hrmh-muted">' . esc_html( $data['description'] ) . '</p></div>';
        echo '<span class="hrmh-card-badge">' . esc_html__( 'Pro', 'codersly-erp' ) . '</span>';
        echo '</div>';
        $this->cards( $data['cards'] );
        echo '<p class="hrmh-actions">';
        echo '<a class="button button-primary" href="' . esc_url( Placeholder_Renderer::PURCHASE_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Upgrade to Pro', 'codersly-erp' ) . '</a> ';
        echo '<a class="button" href="' . esc_url( Placeholder_Renderer::PURCHASE_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View Pro Features', 'codersly-erp' ) . '</a> ';
        echo '<a class="button" href="' . esc_url( Placeholder_Renderer::SUPPORT_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Contact Support', 'codersly-erp' ) . '</a>';
        echo '</p>';
        echo '</div>';
    }

    /**
     * Render Accounting.
     *
     * @return void
     */
    public function render_accounting() {
        $section = codersly_erp_current_section( 'overview' );
        $tabs = [
            'overview'        => __( 'Overview', 'codersly-erp' ),
            'parties'         => __( 'Customers & Vendors', 'codersly-erp' ),
            'transactions'    => __( 'Transactions', 'codersly-erp' ),
            'sales'           => [ 'label' => __( 'Sales & Invoices', 'codersly-erp' ), 'pro' => true ],
            'bills'           => [ 'label' => __( 'Purchases & Bills', 'codersly-erp' ), 'pro' => true ],
            'banking'         => [ 'label' => __( 'Banking', 'codersly-erp' ), 'pro' => true ],
            'books'           => [ 'label' => __( 'Books & Statements', 'codersly-erp' ), 'pro' => true ],
            'tax-vat'         => [ 'label' => __( 'Tax / VAT', 'codersly-erp' ), 'pro' => true ],
            'reimbursements'  => [ 'label' => __( 'Reimbursements', 'codersly-erp' ), 'pro' => true ],
            'settings'        => __( 'Settings', 'codersly-erp' ),
        ];
        if ( ! isset( $tabs[ $section ] ) ) {
            $section = 'overview';
        }
        $this->page_start( __( 'Accounting', 'codersly-erp' ), 'dashicons-money-alt' );
        $this->render_tabs( 'codersly-erp-accounting', $tabs, $section );

        if ( in_array( $section, [ 'sales', 'bills', 'banking', 'books', 'tax-vat', 'reimbursements' ], true ) ) {
            $features = [
                'sales'          => 'invoices',
                'bills'          => 'bills',
                'banking'        => 'banking',
                'books'          => 'accounting-books',
                'tax-vat'        => 'tax-vat',
                'reimbursements' => 'reimbursements',
            ];
            $feature_tabs = [
                'sales'          => [ 'Invoices', 'Quotes', 'Payments Received', 'Due List' ],
                'bills'          => [ 'Bills', 'Vendor Payments', 'Due List' ],
                'banking'        => [ 'Bank Accounts', 'Transfers', 'Reconciliation' ],
                'books'          => [ 'Chart of Accounts', 'Journal Entries', 'General Ledger', 'Trial Balance', 'Profit & Loss', 'Balance Sheet', 'Cash Flow' ],
                'tax-vat'        => [ 'Tax / VAT', 'Tax Mapping', 'Tax Summary' ],
                'reimbursements' => [ 'Requests', 'Approvals', 'Payments', 'Categories', 'Reports' ],
            ];
            $this->render_pro_or_placeholder( 'accounting-pro', $features[ $section ], $feature_tabs[ $section ] );
        } elseif ( 'parties' === $section ) {
            $sub = codersly_erp_current_sub_section( 'customers' );
            $this->render_sub_tabs( 'codersly-erp-accounting', 'parties', [ 'customers' => __( 'Customers', 'codersly-erp' ), 'vendors' => __( 'Vendors', 'codersly-erp' ) ], $sub );
            if ( 'vendors' === $sub ) {
                $this->record_form( 'vendors', __( 'Add Vendor', 'codersly-erp' ), [ 'name' => [ 'label' => __( 'Vendor Name', 'codersly-erp' ) ], 'email' => [ 'label' => __( 'Email', 'codersly-erp' ), 'type' => 'email' ], 'phone' => [ 'label' => __( 'Phone', 'codersly-erp' ) ], 'address' => [ 'label' => __( 'Address', 'codersly-erp' ), 'type' => 'textarea' ] ] );
                $this->render_table( 'vendors', [ 'name' => __( 'Vendor', 'codersly-erp' ), 'email' => __( 'Email', 'codersly-erp' ), 'phone' => __( 'Phone', 'codersly-erp' ) ] );
            } else {
                $this->record_form( 'customers', __( 'Add Customer', 'codersly-erp' ), [ 'name' => [ 'label' => __( 'Customer Name', 'codersly-erp' ) ], 'email' => [ 'label' => __( 'Email', 'codersly-erp' ), 'type' => 'email' ], 'phone' => [ 'label' => __( 'Phone', 'codersly-erp' ) ], 'address' => [ 'label' => __( 'Address', 'codersly-erp' ), 'type' => 'textarea' ] ] );
                $this->render_table( 'customers', [ 'name' => __( 'Customer', 'codersly-erp' ), 'email' => __( 'Email', 'codersly-erp' ), 'phone' => __( 'Phone', 'codersly-erp' ) ] );
            }
        } elseif ( 'transactions' === $section ) {
            $this->record_form( 'transactions', __( 'Add Transaction', 'codersly-erp' ), [ 'type' => [ 'label' => __( 'Type', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'sale' => __( 'Sale', 'codersly-erp' ), 'expense' => __( 'Expense', 'codersly-erp' ), 'payment' => __( 'Payment', 'codersly-erp' ), 'journal' => __( 'Journal Entry', 'codersly-erp' ) ] ], 'title' => [ 'label' => __( 'Title', 'codersly-erp' ) ], 'amount' => [ 'label' => __( 'Amount', 'codersly-erp' ), 'type' => 'number' ], 'date' => [ 'label' => __( 'Date', 'codersly-erp' ), 'type' => 'date' ], 'status' => [ 'label' => __( 'Status', 'codersly-erp' ), 'type' => 'select', 'options' => [ 'draft' => __( 'Draft', 'codersly-erp' ), 'completed' => __( 'Completed', 'codersly-erp' ) ] ] ] );
            $this->render_table( 'transactions', [ 'type' => __( 'Type', 'codersly-erp' ), 'title' => __( 'Title', 'codersly-erp' ), 'amount' => __( 'Amount', 'codersly-erp' ), 'date' => __( 'Date', 'codersly-erp' ), 'status' => __( 'Status', 'codersly-erp' ) ] );
        } elseif ( 'settings' === $section ) {
            $this->settings_form( 'accounting_settings', __( 'Accounting Settings', 'codersly-erp' ), [ 'currency' => [ 'label' => __( 'Currency', 'codersly-erp' ), 'value' => 'BDT' ], 'fiscal_year_start' => [ 'label' => __( 'Fiscal Year Start', 'codersly-erp' ), 'value' => 'January' ] ] );
        } else {
            $this->render_basic_accounting_summary();
            $this->cards( [
                [ 'title' => sprintf( '%d %s', $this->count( 'customers' ), __( 'Customers', 'codersly-erp' ) ), 'description' => __( 'Saved customers.', 'codersly-erp' ), 'icon' => 'dashicons-businessperson' ],
                [ 'title' => sprintf( '%d %s', $this->count( 'vendors' ), __( 'Vendors', 'codersly-erp' ) ), 'description' => __( 'Saved vendors.', 'codersly-erp' ), 'icon' => 'dashicons-businessperson' ],
                [ 'title' => sprintf( '%d %s', $this->count( 'transactions' ), __( 'Transactions', 'codersly-erp' ) ), 'description' => __( 'Saved transactions.', 'codersly-erp' ), 'icon' => 'dashicons-money-alt' ],
            ] );
        }
        $this->page_end();
    }

    /**
     * Render basic accounting profit/loss summary from Free transactions.
     *
     * @return void
     */
    private function render_basic_accounting_summary() {
        $income = 0.0;
        $expense = 0.0;
        $payments = 0.0;
        foreach ( DataStore::get_records( 'transactions' ) as $transaction ) {
            $amount = isset( $transaction['amount'] ) ? (float) $transaction['amount'] : 0.0;
            $type = sanitize_key( (string) ( $transaction['type'] ?? '' ) );
            if ( in_array( $type, [ 'sale', 'income' ], true ) ) {
                $income += $amount;
            } elseif ( 'expense' === $type ) {
                $expense += $amount;
            } elseif ( 'payment' === $type ) {
                $payments += $amount;
            }
        }
        $profit = $income - $expense;
        $currency_settings = DataStore::get_settings( 'company_fiscal', [] );
        $symbol = ! empty( $currency_settings['currency_symbol'] ) ? (string) $currency_settings['currency_symbol'] : '৳';
        $fmt = static function ( $value ) use ( $symbol ) {
            return $symbol . ' ' . number_format_i18n( (float) $value, 2 );
        };

        $this->cards( [
            [ 'title' => __( 'Income', 'codersly-erp' ), 'description' => $fmt( $income ), 'icon' => 'dashicons-arrow-up-alt' ],
            [ 'title' => __( 'Expense', 'codersly-erp' ), 'description' => $fmt( $expense ), 'icon' => 'dashicons-arrow-down-alt' ],
            [ 'title' => __( 'Basic Profit / Loss', 'codersly-erp' ), 'description' => $fmt( $profit ), 'icon' => 'dashicons-chart-line' ],
            [ 'title' => __( 'Payments / Journals', 'codersly-erp' ), 'description' => $fmt( $payments ), 'icon' => 'dashicons-money-alt' ],
            [ 'title' => __( 'Advanced Reports', 'codersly-erp' ), 'description' => __( 'Ledger, trial balance, balance sheet, tax reports, PDF export, and scheduled reports are included with Pro.', 'codersly-erp' ), 'icon' => 'dashicons-star-filled', 'pro' => true ],
        ] );
    }

    /**
     * Render consolidated Reports menu.
     *
     * @return void
     */
    public function render_reports() {
        $section = codersly_erp_current_section( 'hr' );
        $tabs = [
            'hr'          => __( 'HR', 'codersly-erp' ),
            'crm'         => __( 'CRM', 'codersly-erp' ),
            'accounting'  => __( 'Accounting', 'codersly-erp' ),
            'attendance'  => [ 'label' => __( 'Attendance', 'codersly-erp' ), 'pro' => true ],
            'payroll'     => [ 'label' => __( 'Payroll', 'codersly-erp' ), 'pro' => true ],
            'inventory'   => [ 'label' => __( 'Inventory', 'codersly-erp' ), 'pro' => true ],
            'assets'      => [ 'label' => __( 'Assets', 'codersly-erp' ), 'pro' => true ],
            'recruitment' => [ 'label' => __( 'Recruitment', 'codersly-erp' ), 'pro' => true ],
            'documents'   => [ 'label' => __( 'Documents', 'codersly-erp' ), 'pro' => true ],
            'training'    => [ 'label' => __( 'Training', 'codersly-erp' ), 'pro' => true ],
            'performance' => [ 'label' => __( 'Performance', 'codersly-erp' ), 'pro' => true ],
            'approvals'   => [ 'label' => __( 'Approvals', 'codersly-erp' ), 'pro' => true ],
            'woocommerce' => [ 'label' => __( 'WooCommerce', 'codersly-erp' ), 'pro' => true ],
            'export'      => [ 'label' => __( 'Export / PDF', 'codersly-erp' ), 'pro' => true ],
        ];
        if ( ! isset( $tabs[ $section ] ) ) {
            $section = 'hr';
        }

        $this->page_start( __( 'Reports', 'codersly-erp' ), 'dashicons-chart-bar' );
        $this->render_tabs( 'codersly-erp-reports', $tabs, $section );

        if ( 'hr' === $section ) {
            $this->render_report_cards( [
                [ 'title' => __( 'Employees', 'codersly-erp' ), 'description' => sprintf( '%d employees.', $this->count( 'employees' ) ), 'icon' => 'dashicons-groups' ],
                [ 'title' => __( 'Departments', 'codersly-erp' ), 'description' => sprintf( '%d departments.', $this->count( 'departments' ) ), 'icon' => 'dashicons-building' ],
                [ 'title' => __( 'Leave Requests', 'codersly-erp' ), 'description' => sprintf( '%d leave requests.', $this->count( 'leave_requests' ) ), 'icon' => 'dashicons-calendar-alt' ],
                [ 'title' => __( 'Activity Log', 'codersly-erp' ), 'description' => sprintf( '%d recent core activity entries.', $this->count( 'activity_logs' ) ), 'icon' => 'dashicons-list-view' ],
            ] );
        } elseif ( 'crm' === $section ) {
            $this->render_report_cards( [
                [ 'title' => __( 'Contacts', 'codersly-erp' ), 'description' => sprintf( '%d contacts.', $this->count( 'contacts' ) ), 'icon' => 'dashicons-businessperson' ],
                [ 'title' => __( 'Companies', 'codersly-erp' ), 'description' => sprintf( '%d companies.', $this->count( 'crm_companies' ) ), 'icon' => 'dashicons-building' ],
                [ 'title' => __( 'Tasks', 'codersly-erp' ), 'description' => sprintf( '%d tasks.', $this->count( 'tasks' ) ), 'icon' => 'dashicons-clipboard' ],
                [ 'title' => __( 'Follow-ups', 'codersly-erp' ), 'description' => sprintf( '%d follow-ups.', $this->count( 'crm_followups' ) ), 'icon' => 'dashicons-calendar-alt' ],
                [ 'title' => __( 'Deals & Pipeline', 'codersly-erp' ), 'description' => __( 'Advanced deal and pipeline analytics are available in Pro.', 'codersly-erp' ), 'icon' => 'dashicons-chart-line', 'pro' => true ],
            ] );
        } elseif ( 'accounting' === $section ) {
            $this->render_basic_accounting_summary();
            $this->render_report_cards( [
                [ 'title' => __( 'Ledger', 'codersly-erp' ), 'description' => __( 'Account-wise ledger and balance reporting.', 'codersly-erp' ), 'icon' => 'dashicons-list-view', 'pro' => true ],
                [ 'title' => __( 'Trial Balance', 'codersly-erp' ), 'description' => __( 'Debit and credit balance checking.', 'codersly-erp' ), 'icon' => 'dashicons-yes-alt', 'pro' => true ],
                [ 'title' => __( 'Balance Sheet', 'codersly-erp' ), 'description' => __( 'Assets, liabilities, and equity reporting.', 'codersly-erp' ), 'icon' => 'dashicons-chart-area', 'pro' => true ],
                [ 'title' => __( 'Tax / VAT', 'codersly-erp' ), 'description' => __( 'Tax and VAT reporting.', 'codersly-erp' ), 'icon' => 'dashicons-clipboard', 'pro' => true ],
            ] );
        } elseif ( 'woocommerce' === $section ) {
            $this->render_pro_or_placeholder( 'woocommerce', 'woocommerce-reports', [ 'Sales Reports', 'Revenue', 'Products', 'Customers' ] );
        } elseif ( in_array( $section, [ 'attendance', 'payroll', 'inventory', 'assets', 'recruitment', 'documents', 'training', 'performance', 'approvals', 'export' ], true ) ) {
            $feature = 'export' === $section ? 'advanced-export' : 'advanced-reports';
            $this->render_pro_or_placeholder( 'reports-pro', $feature, [ ucfirst( $section ) . ' Reports', 'Filters', 'CSV / PDF Export', 'Scheduled Reports' ] );
        }
        $this->page_end();
    }

    /**
     * Render Report cards.
     *
     * @param array $cards Cards.
     * @return void
     */
    private function render_report_cards( array $cards ) {
        echo '<div class="hrmh-report-card-grid">';
        foreach ( $cards as $card ) {
            $icon        = isset( $card['icon'] ) ? sanitize_html_class( (string) $card['icon'] ) : 'dashicons-chart-bar';
            $needs_pro   = ! empty( $card['pro'] );
            $is_locked   = $needs_pro && ! codersly_erp_has_active_pro();
            $is_unlocked = $needs_pro && codersly_erp_has_active_pro();
            echo '<div class="hrmh-report-card' . ( $is_locked ? ' is-pro' : '' ) . ( $is_unlocked ? ' is-unlocked' : '' ) . '">';
            echo '<span class="hrmh-report-card-icon dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
            if ( $is_locked ) {
                echo '<span class="hrmh-report-card-badge">' . esc_html__( 'Pro', 'codersly-erp' ) . '</span>';
            } elseif ( $is_unlocked ) {
                echo '<span class="hrmh-report-card-badge is-unlocked">' . esc_html__( 'Unlocked', 'codersly-erp' ) . '</span>';
            }
            echo '<div><h3>' . esc_html( $card['title'] ) . '</h3><p>' . esc_html( $card['description'] ) . '</p>';
            if ( ! empty( $card['url'] ) ) {
                $button_label = ! empty( $card['button'] ) ? $card['button'] : __( 'Open', 'codersly-erp' );
                echo '<p class="hrmh-actions"><a class="button button-small" href="' . esc_url( $card['url'] ) . '">' . esc_html( $button_label ) . '</a></p>';
            }
            echo '</div></div>';
        }
        echo '</div>';
    }

    /**
     * Render Upgrade Pro comparison page.
     *
     * @return void
     */
    public function render_upgrade_pro() {
        $this->page_start( __( 'Upgrade to Codersly ERP Pro', 'codersly-erp' ), 'dashicons-star-filled' );
        echo '<div class="hrmh-upgrade-hero"><span class="dashicons dashicons-star-filled"></span><div><h2>' . esc_html__( 'Keep Free simple. Unlock Pro for real business operation.', 'codersly-erp' ) . '</h2>';
        echo '<p class="hrmh-muted">' . esc_html__( 'Codersly ERP Free is a clean starter ERP. Pro unlocks payroll, advanced attendance, employee portal, WooCommerce sync, invoices, banking, tax, reports, automation, and permissions.', 'codersly-erp' ) . '</p>';
        echo '<p class="hrmh-actions"><a class="button button-primary" href="' . esc_url( Placeholder_Renderer::PURCHASE_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Upgrade to Pro', 'codersly-erp' ) . '</a><a class="button" href="' . esc_url( Placeholder_Renderer::SUPPORT_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Contact Support', 'codersly-erp' ) . '</a></p></div></div>';

        echo '<h2 class="hrmh-section-title">' . esc_html__( 'Free includes', 'codersly-erp' ) . '</h2>';
        $this->render_upgrade_cards( [
            [ 'title' => __( 'Company Setup', 'codersly-erp' ), 'description' => __( 'Company profile, setup wizard, working days, currency, and fiscal year.', 'codersly-erp' ), 'icon' => 'dashicons-building' ],
            [ 'title' => __( 'Employee Records', 'codersly-erp' ), 'description' => __( 'Employees, departments, designations, profile view, and basic HR records.', 'codersly-erp' ), 'icon' => 'dashicons-groups' ],
            [ 'title' => __( 'Basic Leave', 'codersly-erp' ), 'description' => __( 'Leave requests with approve/reject workflow and simple leave records.', 'codersly-erp' ), 'icon' => 'dashicons-calendar-alt' ],
            [ 'title' => __( 'CRM Contacts', 'codersly-erp' ), 'description' => __( 'Contacts, companies, groups, notes, tasks, and follow-ups lite.', 'codersly-erp' ), 'icon' => 'dashicons-businessperson' ],
            [ 'title' => __( 'Basic Accounting', 'codersly-erp' ), 'description' => __( 'Users, transactions, products, income, expense, and profit/loss summary.', 'codersly-erp' ), 'icon' => 'dashicons-money-alt' ],
            [ 'title' => __( 'Tools & Reports', 'codersly-erp' ), 'description' => __( 'Demo data, basic import/export, system info, and summary report cards.', 'codersly-erp' ), 'icon' => 'dashicons-chart-bar' ],
        ] );

        echo '<h2 class="hrmh-section-title">' . esc_html__( 'Pro unlocks', 'codersly-erp' ) . '</h2>';
        $this->render_upgrade_cards( [
            [ 'title' => __( 'Payroll', 'codersly-erp' ), 'description' => __( 'Salary setup, pay runs, allowance, deduction, loan, overtime, and PDF/email payslips.', 'codersly-erp' ), 'icon' => 'dashicons-money-alt', 'pro' => true ],
            [ 'title' => __( 'Advanced Attendance', 'codersly-erp' ), 'description' => __( 'Clock in/out, shifts, roster, monthly sheet, correction requests, and reports.', 'codersly-erp' ), 'icon' => 'dashicons-clock', 'pro' => true ],
            [ 'title' => __( 'Employee Requests', 'codersly-erp' ), 'description' => __( 'Leave, payslip and salary certificate requests from employee dashboard.', 'codersly-erp' ), 'icon' => 'dashicons-clipboard', 'pro' => true ],
            [ 'title' => __( 'Accounting Pro', 'codersly-erp' ), 'description' => __( 'Invoices, quotes, payments, due list, bills, vendor payments, bank, ledger, tax/VAT.', 'codersly-erp' ), 'icon' => 'dashicons-chart-line', 'pro' => true ],
            [ 'title' => __( 'Inventory & Purchase', 'codersly-erp' ), 'description' => __( 'Inventory, purchase orders, stock reports, vendor bills, and approval reports.', 'codersly-erp' ), 'icon' => 'dashicons-archive', 'pro' => true ],
            [ 'title' => __( 'WooCommerce Sync', 'codersly-erp' ), 'description' => __( 'Orders, customers, products, inventory sync, sales reports, and accounting mapping.', 'codersly-erp' ), 'icon' => 'dashicons-cart', 'pro' => true ],
            [ 'title' => __( 'CRM Deals & Automation', 'codersly-erp' ), 'description' => __( 'Deals pipeline, executable automation rules, outbound email notifications, activities, and advanced CRM reports.', 'codersly-erp' ), 'icon' => 'dashicons-update', 'pro' => true ],
            [ 'title' => __( 'HR Operations', 'codersly-erp' ), 'description' => __( 'Assets, recruitment, documents, training, performance reviews, and approvals.', 'codersly-erp' ), 'icon' => 'dashicons-admin-users', 'pro' => true ],
            [ 'title' => __( 'Reports & Control', 'codersly-erp' ), 'description' => __( 'PDF export, scheduled reports, advanced filters, audit logs, roles, and permissions.', 'codersly-erp' ), 'icon' => 'dashicons-shield-alt', 'pro' => true ],
        ] );

        echo '<div class="hrmh-feature-panel"><h3>' . esc_html__( 'Recommended upgrade trigger', 'codersly-erp' ) . '</h3>';
        echo '<p class="hrmh-muted">' . esc_html__( 'Free users can start with basic records. Pro becomes necessary when they need payroll, attendance automation, invoices, WooCommerce accounting, employee portal access, permissions, PDF export, or management reports.', 'codersly-erp' ) . '</p>';
        echo '</div>';
        $this->page_end();
    }

    /**
     * Render Upgrade cards.
     *
     * @param array $cards Cards.
     * @return void
     */
    private function render_upgrade_cards( array $cards ) {
        echo '<div class="hrmh-upgrade-card-grid">';
        foreach ( $cards as $card ) {
            $icon        = isset( $card['icon'] ) ? sanitize_html_class( (string) $card['icon'] ) : 'dashicons-star-filled';
            $needs_pro   = ! empty( $card['pro'] );
            $is_locked   = $needs_pro && ! codersly_erp_has_active_pro();
            $is_unlocked = $needs_pro && codersly_erp_has_active_pro();
            echo '<div class="hrmh-upgrade-feature-card' . ( $is_locked ? ' is-pro' : '' ) . ( $is_unlocked ? ' is-unlocked' : '' ) . '">';
            echo '<span class="hrmh-upgrade-feature-card-icon dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
            if ( $is_locked ) {
                echo '<span class="hrmh-upgrade-feature-card-badge">' . esc_html__( 'Pro', 'codersly-erp' ) . '</span>';
            } elseif ( $is_unlocked ) {
                echo '<span class="hrmh-upgrade-feature-card-badge is-unlocked">' . esc_html__( 'Unlocked', 'codersly-erp' ) . '</span>';
            }
            echo '<div><h3>' . esc_html( $card['title'] ) . '</h3><p>' . esc_html( $card['description'] ) . '</p></div>';
            echo '</div>';
        }
        echo '</div>';
    }

    /**
     * Render Company.
     *
     * @return void
     */
    public function render_company() {
        $section = codersly_erp_current_section( 'profile' );
        $tabs = [
            'profile'      => __( 'Profile', 'codersly-erp' ),
            'working-days' => __( 'Working Days', 'codersly-erp' ),
            'fiscal-year'  => __( 'Fiscal Year & Currency', 'codersly-erp' ),
            'documents'    => [ 'label' => __( 'Company Documents', 'codersly-erp' ), 'pro' => true ],
            'branding'     => [ 'label' => __( 'Branding', 'codersly-erp' ), 'pro' => true ],
        ];
        $allowed_sections = array_merge( array_keys( $tabs ), [ 'setup-wizard' ] );
        if ( ! in_array( $section, $allowed_sections, true ) ) {
            $section = 'profile';
        }

        $this->page_start( __( 'Company', 'codersly-erp' ), 'dashicons-building' );
        if ( 'setup-wizard' !== $section ) {
            $this->render_tabs( 'codersly-erp-company', $tabs, $section );
        }

        if ( 'setup-wizard' === $section ) {
            echo '<div class="hrmh-section-hero"><span class="dashicons dashicons-admin-generic"></span><div><h2>' . esc_html__( 'Setup Checklist', 'codersly-erp' ) . '</h2><p>' . esc_html__( 'This checklist is launched from the Dashboard instead of occupying a permanent Company tab.', 'codersly-erp' ) . '</p></div></div>';
            $this->cards( [
                [ 'title' => __( '1. Company Profile', 'codersly-erp' ), 'description' => __( 'Add company name, email, phone, website, and address.', 'codersly-erp' ), 'icon' => 'dashicons-building', 'url' => codersly_erp_admin_url( 'codersly-erp-company', [ 'section' => 'profile' ] ), 'button' => __( 'Open Profile', 'codersly-erp' ) ],
                [ 'title' => __( '2. Employees', 'codersly-erp' ), 'description' => __( 'Create departments, designations, and your first employee.', 'codersly-erp' ), 'icon' => 'dashicons-groups', 'url' => codersly_erp_admin_url( 'codersly-erp-hrm', [ 'sub-section' => 'employees' ] ), 'button' => __( 'Open Employees', 'codersly-erp' ) ],
                [ 'title' => __( '3. CRM', 'codersly-erp' ), 'description' => __( 'Add contacts, companies, tasks, and follow-ups.', 'codersly-erp' ), 'icon' => 'dashicons-businessperson', 'url' => codersly_erp_admin_url( 'codersly-erp-crm', [ 'section' => 'contacts' ] ), 'button' => __( 'Open CRM', 'codersly-erp' ) ],
                [ 'title' => __( '4. Accounting', 'codersly-erp' ), 'description' => __( 'Add customers, vendors, and income/expense transactions.', 'codersly-erp' ), 'icon' => 'dashicons-money-alt', 'url' => codersly_erp_admin_url( 'codersly-erp-accounting' ), 'button' => __( 'Open Accounting', 'codersly-erp' ) ],
                [ 'title' => __( '5. Products / Services', 'codersly-erp' ), 'description' => __( 'Add the products or services used by your business.', 'codersly-erp' ), 'icon' => 'dashicons-products', 'url' => codersly_erp_admin_url( 'codersly-erp-inventory', [ 'section' => 'products' ] ), 'button' => __( 'Open Inventory', 'codersly-erp' ) ],
                [ 'title' => __( 'Demo Data', 'codersly-erp' ), 'description' => __( 'Load safe sample records to understand the workflow quickly.', 'codersly-erp' ), 'icon' => 'dashicons-database-add', 'url' => codersly_erp_admin_url( 'codersly-erp-tools', [ 'section' => 'demo-data' ] ), 'button' => __( 'Open Demo Data', 'codersly-erp' ) ],
            ] );
        } elseif ( 'working-days' === $section ) {
            $this->settings_form( 'company_working_days', __( 'Working Days', 'codersly-erp' ), [ 'working_days' => [ 'label' => __( 'Working Days', 'codersly-erp' ), 'value' => 'Sunday-Thursday' ], 'weekend_days' => [ 'label' => __( 'Weekend Days', 'codersly-erp' ), 'value' => 'Friday-Saturday' ], 'office_start' => [ 'label' => __( 'Office Start Time', 'codersly-erp' ), 'value' => '09:00' ], 'office_end' => [ 'label' => __( 'Office End Time', 'codersly-erp' ), 'value' => '17:00' ] ] );
        } elseif ( 'fiscal-year' === $section ) {
            $this->settings_form( 'company_fiscal', __( 'Fiscal Year & Currency', 'codersly-erp' ), [ 'currency' => [ 'label' => __( 'Currency', 'codersly-erp' ), 'value' => 'BDT' ], 'currency_symbol' => [ 'label' => __( 'Currency Symbol', 'codersly-erp' ), 'value' => '৳' ], 'fiscal_year_start' => [ 'label' => __( 'Fiscal Year Start', 'codersly-erp' ), 'value' => 'July' ], 'country' => [ 'label' => __( 'Country', 'codersly-erp' ), 'value' => 'Bangladesh' ] ] );
        } elseif ( in_array( $section, [ 'documents', 'branding' ], true ) ) {
            if ( 'documents' === $section ) {
                $this->render_pro_or_placeholder( 'documents', 'documents', [ 'Company Documents', 'Expiry Reminders', 'Version History' ] );
            } else {
                $this->render_pro_or_placeholder( 'settings-pro', 'white-label', [ 'Logo', 'Brand Name', 'Admin Branding', 'Portal Branding' ] );
            }
        } else {
            $this->settings_form( 'company_profile', __( 'Company Profile', 'codersly-erp' ), [ 'company_name' => [ 'label' => __( 'Company Name', 'codersly-erp' ) ], 'email' => [ 'label' => __( 'Email', 'codersly-erp' ), 'type' => 'email' ], 'phone' => [ 'label' => __( 'Phone', 'codersly-erp' ) ], 'website' => [ 'label' => __( 'Website', 'codersly-erp' ) ], 'address' => [ 'label' => __( 'Address', 'codersly-erp' ), 'type' => 'textarea' ], 'currency' => [ 'label' => __( 'Currency', 'codersly-erp' ), 'value' => 'BDT' ], 'fiscal_year' => [ 'label' => __( 'Fiscal Year', 'codersly-erp' ), 'value' => gmdate( 'Y' ) ], 'working_days' => [ 'label' => __( 'Working Days', 'codersly-erp' ), 'value' => 'Sunday-Thursday' ] ] );
        }
        $this->page_end();
    }

    /**
     * Render Tools.
     *
     * @return void
     */
    public function render_tools() {
        $section = codersly_erp_current_section( 'data' );
        $tabs = [
            'data'       => __( 'Import / Export', 'codersly-erp' ),
            'demo-data'  => __( 'Demo Data', 'codersly-erp' ),
            'system-info'=> __( 'System Info', 'codersly-erp' ),
        ];
        $tabs['audit-logs'] = [ 'label' => __( 'Audit Logs', 'codersly-erp' ), 'pro' => true ];
        if ( ! isset( $tabs[ $section ] ) ) {
            $section = 'data';
        }

        $this->page_start( __( 'Tools', 'codersly-erp' ), 'dashicons-admin-tools' );
        $this->render_tabs( 'codersly-erp-tools', $tabs, $section );

        if ( 'demo-data' === $section ) {
            $url = wp_nonce_url( add_query_arg( [ 'action' => 'codersly_erp_load_demo_data' ], admin_url( 'admin-post.php' ) ), 'codersly_erp_load_demo_data' );
            echo '<div class="hrmh-panel"><h3>' . esc_html__( 'Load Demo Data', 'codersly-erp' ) . '</h3>';
            echo '<p class="hrmh-muted">' . esc_html__( 'Load a small non-duplicate sample data set. Existing records are not overwritten.', 'codersly-erp' ) . '</p>';
            echo '<p class="hrmh-actions"><a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Load Demo Data', 'codersly-erp' ) . '</a></p></div>';
        } elseif ( 'system-info' === $section ) {
            $database_description = __( 'Database table unavailable; check database permissions.', 'codersly-erp' );
            if ( Database::is_ready() ) {
                /* translators: %s: Codersly ERP operational database schema version. */
                $database_description = sprintf( __( 'Dedicated record table active · schema %s', 'codersly-erp' ), Database::SCHEMA_VERSION );
            }
            $this->cards( [
                [ 'title' => __( 'WordPress', 'codersly-erp' ), 'description' => get_bloginfo( 'version' ), 'icon' => 'dashicons-wordpress' ],
                [ 'title' => __( 'PHP', 'codersly-erp' ), 'description' => PHP_VERSION, 'icon' => 'dashicons-admin-tools' ],
                [ 'title' => __( 'Codersly ERP', 'codersly-erp' ), 'description' => CODERSLY_ERP_VERSION, 'icon' => 'dashicons-info' ],
                [ 'title' => __( 'Operational Database', 'codersly-erp' ), 'description' => $database_description, 'icon' => Database::is_ready() ? 'dashicons-database' : 'dashicons-warning' ],
                [ 'title' => __( 'Data Preservation', 'codersly-erp' ), 'description' => __( 'Deactivation and plugin deletion do not remove Codersly ERP Free business data.', 'codersly-erp' ), 'icon' => 'dashicons-shield-alt' ],
            ] );
        } elseif ( 'audit-logs' === $section ) {
            $this->render_pro_or_placeholder( 'reports-pro', 'audit-logs', [ 'Create / Update / Delete Events', 'Approval Events', 'Export Events', 'User and Timestamp' ] );
        } else {
            $this->cards( [
                [ 'title' => __( 'Employees', 'codersly-erp' ), 'description' => __( 'Import and export employee records from the Employees module.', 'codersly-erp' ), 'icon' => 'dashicons-groups', 'url' => codersly_erp_admin_url( 'codersly-erp-hrm', [ 'sub-section' => 'employees' ] ), 'button' => __( 'Open Employees', 'codersly-erp' ) ],
                [ 'title' => __( 'CRM', 'codersly-erp' ), 'description' => __( 'Import and export contacts from the CRM module.', 'codersly-erp' ), 'icon' => 'dashicons-businessperson', 'url' => codersly_erp_admin_url( 'codersly-erp-crm', [ 'section' => 'contacts', 'sub-section' => 'import' ] ), 'button' => __( 'Open CRM Import', 'codersly-erp' ) ],
                [ 'title' => __( 'Inventory', 'codersly-erp' ), 'description' => __( 'Export product/service data from Inventory.', 'codersly-erp' ), 'icon' => 'dashicons-archive', 'url' => codersly_erp_admin_url( 'codersly-erp-inventory' ), 'button' => __( 'Open Inventory', 'codersly-erp' ) ],
                [ 'title' => __( 'Advanced Export', 'codersly-erp' ), 'description' => __( 'Scheduled export, PDF, advanced filters, and report delivery are available in Pro.', 'codersly-erp' ), 'icon' => 'dashicons-database-export', 'pro' => true ],
            ] );
        }
        $this->page_end();
    }

    /**
     * Render Settings.
     *
     * @return void
     */
    public function render_settings() {
        $section = codersly_erp_current_section( 'general' );
        $tabs = [
            'general'       => __( 'General', 'codersly-erp' ),
            'notifications' => __( 'Notifications', 'codersly-erp' ),
            'permissions'   => __( 'Permissions', 'codersly-erp' ),
            'data-privacy'  => __( 'Data & Privacy', 'codersly-erp' ),
        ];
        $tabs['employee-portal'] = [ 'label' => __( 'Employee Portal', 'codersly-erp' ), 'pro' => true ];
        $tabs['integrations'] = [ 'label' => __( 'Integrations', 'codersly-erp' ), 'pro' => true ];
        if ( ! isset( $tabs[ $section ] ) ) {
            $section = 'general';
        }
        $this->page_start( __( 'Settings', 'codersly-erp' ), 'dashicons-admin-settings' );
        $this->render_tabs( 'codersly-erp-settings', $tabs, $section );

        if ( 'notifications' === $section ) {
            $this->settings_form( 'general_settings', __( 'Notification Settings', 'codersly-erp' ), [ 'enable_email_notifications' => [ 'label' => __( 'Enable Basic Email Notifications? yes/no', 'codersly-erp' ), 'value' => 'no' ], 'email_from' => [ 'label' => __( 'Notification Email', 'codersly-erp' ), 'type' => 'email', 'value' => get_option( 'admin_email' ) ] ] );
            $this->render_pro_or_placeholder( 'settings-pro', 'notifications', [ 'Notification Rules', 'Approval Notifications', 'Email Templates' ] );
        } elseif ( 'permissions' === $section ) {
            $this->cards( [
                [ 'title' => __( 'ERP HR Manager', 'codersly-erp' ), 'description' => __( 'Employees, leave, attendance, payroll, assets, recruitment, approvals, reports, and exports.', 'codersly-erp' ), 'icon' => 'dashicons-groups' ],
                [ 'title' => __( 'ERP Accountant', 'codersly-erp' ), 'description' => __( 'Accounting, inventory, reports, exports, and WooCommerce/integration access.', 'codersly-erp' ), 'icon' => 'dashicons-money-alt' ],
                [ 'title' => __( 'ERP CRM Manager', 'codersly-erp' ), 'description' => __( 'CRM contacts, companies, tasks, follow-ups, reports, and exports.', 'codersly-erp' ), 'icon' => 'dashicons-businessperson' ],
            ] );
            $this->render_pro_or_placeholder( 'settings-pro', 'advanced-permissions', [ 'Custom Role Matrix', 'Per-module View / Edit / Approve / Export Rules' ] );
        } elseif ( 'employee-portal' === $section ) {
            $this->render_pro_or_placeholder( 'settings-pro', 'frontend-portal', [ 'Employee Dashboard', 'Login Rules', 'Portal Page', 'Employee Self-service' ] );
        } elseif ( 'integrations' === $section ) {
            $this->render_pro_or_placeholder( 'settings-pro', 'integrations', [ 'WooCommerce', 'Webhooks', 'External Services', 'Integration Settings' ] );
        } elseif ( 'data-privacy' === $section ) {
            $this->cards( [
                [ 'title' => __( 'Data Preservation', 'codersly-erp' ), 'description' => __( 'Business data is preserved when the Free plugin is deactivated or deleted.', 'codersly-erp' ), 'icon' => 'dashicons-database' ],
                [ 'title' => __( 'CSV Safety', 'codersly-erp' ), 'description' => __( 'CSV exports neutralize spreadsheet formulas that begin with =, +, -, or @.', 'codersly-erp' ), 'icon' => 'dashicons-shield-alt' ],
                [ 'title' => __( 'WordPress Privacy Tools', 'codersly-erp' ), 'description' => __( 'Codersly ERP participates in WordPress personal-data Export and Erase requests for employee, contact, customer, and vendor records.', 'codersly-erp' ), 'icon' => 'dashicons-privacy' ],
                [ 'title' => __( 'Activity Log', 'codersly-erp' ), 'description' => __( 'Core record changes are logged with user and timestamp information.', 'codersly-erp' ), 'icon' => 'dashicons-list-view' ],
            ] );
            $this->cards( [
                [ 'title' => __( 'Extended Audit Logs', 'codersly-erp' ), 'description' => __( 'Detailed Pro audit history is centralized under Tools → Audit Logs.', 'codersly-erp' ), 'icon' => 'dashicons-list-view', 'url' => codersly_erp_admin_url( 'codersly-erp-tools', [ 'section' => 'audit-logs' ] ), 'button' => __( 'Open Audit Logs', 'codersly-erp' ), 'pro' => true ],
            ] );
        } else {
            $this->settings_form( 'general_settings', __( 'General Settings', 'codersly-erp' ), [ 'date_format' => [ 'label' => __( 'Date Format', 'codersly-erp' ), 'value' => get_option( 'date_format' ) ], 'currency' => [ 'label' => __( 'Currency', 'codersly-erp' ), 'value' => 'BDT' ], 'email_from' => [ 'label' => __( 'Default Email', 'codersly-erp' ), 'type' => 'email', 'value' => get_option( 'admin_email' ) ] ] );
        }
        $this->page_end();
    }

    /**
     * Render employee requests placeholder.
     *
     * @return void
     */
    public function render_frontend_portal() {
        $this->render_requests_approvals();
    }
}
