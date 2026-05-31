<?php
/**
 * Upgrade placeholder renderer.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP\Placeholders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Placeholder renderer.
 */
final class Placeholder_Renderer {
    /**
     * Purchase URL.
     */
    const PURCHASE_URL = 'https://codersly.com/product/codersly-erp-pro-for-small-business-wordpress-plugin-license/';

    /**
     * Support URL.
     */
    const SUPPORT_URL = 'https://codersly.com/support';

    /**
     * Render placeholder.
     *
     * @param string $feature Feature key.
     * @param array  $tabs Optional tab labels.
     * @return void
     */
    public static function render( $feature = 'pro', array $tabs = [] ) {
        $feature_data = Feature_Map::get_feature( $feature );
        ?>
        <div class="hrmh-pro-placeholder">
            <div class="hrmh-pro-placeholder__badge"><?php esc_html_e( 'Codersly ERP Pro', 'codersly-erp' ); ?></div>
            <h2><?php echo esc_html( $feature_data['title'] ); ?></h2>
            <p class="hrmh-muted"><?php echo esc_html( $feature_data['description'] ); ?></p>
            <p>
                <?php
                echo esc_html__(
                    'This feature is available in Codersly ERP Pro. Upgrade to unlock Payroll, Attendance, Assets, Recruitment, Documents, Training, Employee Portal, Approval Workflows, Performance Management, and advanced reports.',
                    'codersly-erp'
                );
                ?>
            </p>

            <?php if ( ! empty( $tabs ) ) : ?>
                <div class="hrmh-placeholder-grid">
                    <?php foreach ( $tabs as $tab ) : ?>
                        <?php $tab_icon = self::tab_icon( $tab ); ?>
                        <div class="hrmh-placeholder-card has-placeholder-icon" data-pro-label="<?php esc_attr_e( 'Pro', 'codersly-erp' ); ?>">
                            <span class="hrmh-placeholder-card-icon dashicons <?php echo esc_attr( $tab_icon ); ?>" aria-hidden="true"></span>
                            <strong><?php echo esc_html( $tab ); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <p class="hrmh-actions">
                <a class="button button-primary" href="<?php echo esc_url( self::PURCHASE_URL ); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'Upgrade to Pro', 'codersly-erp' ); ?>
                </a>
                <a class="button" href="<?php echo esc_url( self::PURCHASE_URL ); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'View Pro Features', 'codersly-erp' ); ?>
                </a>
                <a class="button" href="<?php echo esc_url( self::SUPPORT_URL ); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'Contact Support', 'codersly-erp' ); ?>
                </a>
            </p>
        </div>
        <?php
    }

    /**
     * Pick a relevant icon for a Pro placeholder card label.
     *
     * @param string $label Placeholder label.
     * @return string
     */
    private static function tab_icon( $label ) {
        $label = strtolower( (string) $label );
        $map   = [
            'payroll'              => 'dashicons-money-alt',
            'salary'               => 'dashicons-money-alt',
            'payslip'              => 'dashicons-media-spreadsheet',
            'attendance'           => 'dashicons-clock',
            'clock'                => 'dashicons-clock',
            'shift'                => 'dashicons-calendar-alt',
            'roster'               => 'dashicons-calendar',
            'asset'                => 'dashicons-archive',
            'recruitment'          => 'dashicons-businessperson',
            'candidate'            => 'dashicons-id',
            'interview'            => 'dashicons-format-chat',
            'document'             => 'dashicons-media-document',
            'training'             => 'dashicons-welcome-learn-more',
            'certificate'          => 'dashicons-awards',
            'performance'          => 'dashicons-chart-line',
            'goal'                 => 'dashicons-flag',
            'review'               => 'dashicons-star-filled',
            'approval'             => 'dashicons-yes-alt',
            'workflow'             => 'dashicons-randomize',
            'portal'               => 'dashicons-admin-home',
            'profile'              => 'dashicons-id',
            'leave'                => 'dashicons-calendar-alt',
            'report'               => 'dashicons-chart-bar',
            'export'               => 'dashicons-download',
            'import'               => 'dashicons-upload',
            'pdf'                  => 'dashicons-media-document',
            'email'                => 'dashicons-email-alt',
            'notification'         => 'dashicons-bell',
            'audit'                => 'dashicons-shield-alt',
            'integration'          => 'dashicons-admin-plugins',
            'permission'           => 'dashicons-lock',
            'role'                 => 'dashicons-lock',
            'white label'          => 'dashicons-art',
            'contact'              => 'dashicons-businessperson',
            'deal'                 => 'dashicons-chart-line',
            'pipeline'             => 'dashicons-chart-line',
            'automation'           => 'dashicons-update',
            'cash flow'            => 'dashicons-chart-area',
            'inventory'            => 'dashicons-archive',
            'purchase'             => 'dashicons-clipboard',
            'reimbursement'        => 'dashicons-money',
            'order'                => 'dashicons-list-view',
            'customer'             => 'dashicons-businessperson',
            'product'              => 'dashicons-products',
            'stock'                => 'dashicons-archive',
            'sales'                => 'dashicons-chart-line',
            'log'                  => 'dashicons-list-view',
            'hpos'                 => 'dashicons-database',
        ];

        foreach ( $map as $needle => $icon ) {
            if ( false !== strpos( $label, $needle ) ) {
                return $icon;
            }
        }

        return 'dashicons-star-filled';
    }
}
