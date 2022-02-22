<?php
/**
 * Plugin Name: Chart Block
 * Description: Represent your data by symbols, such as bars, lines, or pie charts.
 * Version: 1.1.0
 * Author: bPlugins LLC
 * Author URI: http://bplugins.com
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.txt
 * Text Domain: chart-block
 */

// ABS PATH
if ( !defined( 'ABSPATH' ) ) { exit; }

// Constant
define( 'BCHART_PLUGIN_VERSION', 'localhost' === $_SERVER['HTTP_HOST'] ? time() : '1.1.0' );
define( 'BCHART_ASSETS_DIR', plugin_dir_url( __FILE__ ) . 'assets/' );

// Generate Styles
class BChartStyleGenerator {
    public static $styles = [];
    public static function addStyle( $selector, $styles ){
        if( array_key_exists( $selector, self::$styles ) ){
           self::$styles[$selector] = wp_parse_args( self::$styles[$selector], $styles );
        }else { self::$styles[$selector] = $styles; }
    }
    public static function renderStyle(){
        $output = '';
        foreach( self::$styles as $selector => $style ){
            $new = '';
            foreach( $style as $property => $value ){
                if( $value == '' ){ $new .= $property; }else { $new .= " $property: $value;"; }
            }
            $output .= "$selector { $new }";
        }
        return $output;
    }
}

// Chart Block
class BChartBlock{
    protected static $_instance = null;

    function __construct(){
        add_action( 'enqueue_block_assets', [$this, 'enqueue_block_assets'] );
        add_action( 'init', [$this, 'onInit'] );
    }

    public static function instance(){
        if( self::$_instance === null ){
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    function enqueue_block_assets(){ wp_enqueue_script( 'chartJS', BCHART_ASSETS_DIR . 'js/chart.min.js', [], '3.5.1', true ); }

    function onInit() {
        wp_register_style( 'b-chart-chart-editor-style', plugins_url( 'dist/editor.css', __FILE__ ), [ 'wp-edit-blocks' ], BCHART_PLUGIN_VERSION ); // Backend Style
        wp_register_style( 'b-chart-chart-style', plugins_url( 'dist/style.css', __FILE__ ), [ 'wp-editor' ], BCHART_PLUGIN_VERSION ); // Frontend Style

        register_block_type( __DIR__, [
            'editor_style'      => 'b-chart-chart-editor-style',
            'style'             => 'b-chart-chart-style',
            'render_callback'   => [$this, 'render']
        ] ); // Register Block
        
        wp_set_script_translations( 'b-chart-chart-editor-script', 'chart-block', plugin_dir_path( __FILE__ ) . 'languages' ); // Translate
    }

    function render( $attributes ){
        extract( $attributes );

        $chartStyle = new BChartStyleGenerator(); // Generate Styles
        $chartStyle::addStyle( "#bChart-$cId", [
            'text-align' => $alignment
        ] );
        $chartStyle::addStyle( "#bChart-$cId .bChart, #bChart-$cId .downloadArea", [
            'width' => $width
        ] );
        $chartStyle::addStyle( "#bChart-$cId .bChart canvas", [
            $background['styles'] ?? 'background-color: #0000;' => ''
        ] );

        $jsonData = wp_json_encode( [ 'data' => $data, 'type' => $type, 'textColor' => $textColor, 'isXScale' => $isXScale, 'isXGridLine' => $isXGridLine, 'isYScale' => $isYScale, 'isYGridLine' => $isYGridLine, 'gridLineColor' => $gridLineColor, 'isTitle' => $isTitle, 'title' => $title, 'titleFontSize' => $titleFontSize, 'titleColor' => $titleColor, 'isSubtitle' => $isSubtitle, 'subtitle' => $subtitle, 'subtitleFontSize' => $subtitleFontSize, 'subtitleColor' => $subtitleColor, 'isDownload' => $isDownload ] );

        ob_start(); ?>
        <div class='wp-block-b-chart-chart <?php echo 'align' . esc_attr( $align ); ?>' id='bChart-<?php echo esc_attr( $cId ) ?>' data-chart='<?php echo esc_attr( $jsonData ); ?>'>
            <style><?php echo wp_kses( $chartStyle::renderStyle(), [] ) ?></style>

            <?php echo $isDownload ? "<div class='downloadArea'>
                <div class='downloadChart'>Download Chart</div>
            </div>" : ''; ?>

            <div class='bChart'>
                <canvas>Your browser does not support the canvas element.</canvas>
            </div>
        </div>

        <?php $chartStyle::$styles = []; // Empty styles
        return ob_get_clean();
    } // Render
}
BChartBlock::instance();