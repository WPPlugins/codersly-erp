<?php
/**
 * Backward-compatible placeholder wrapper.
 *
 * @package Codersly_ERP
 */

namespace Codersly_ERP\Admin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Codersly_ERP\Placeholders\Placeholder_Renderer;

/**
 * Placeholder wrapper class.
 */
final class Placeholder {
    /**
     * Render a Pro placeholder.
     *
     * @param string $feature Feature key.
     * @param array  $tabs Tabs.
     * @return void
     */
    public static function render( $feature = 'pro', array $tabs = [] ) {
        Placeholder_Renderer::render( $feature, $tabs );
    }
}
