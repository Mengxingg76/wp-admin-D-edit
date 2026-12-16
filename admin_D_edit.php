<?php
/**
 * 前台 ACF 编辑器。复制整个 admin_D_edit 目录后，在 functions.php 引入本文件即可。
 *
 * admin_D_edit(['post_id' => get_the_ID(), 'fields' => ['home_hero'], 'name' => '首页 Hero']);
 * 短代码：[admin_D_edit post_id="123" fields="home_hero" name="首页 Hero" position="right"]
 */

if (!defined('ABSPATH')) {
    exit;
}

if (defined('ADMIN_D_EDIT_LOADED')) {
    return;
}
define('ADMIN_D_EDIT_LOADED', true);

add_action('acf/submit_form', 'admin_D_edit_mark_saved', 1);
add_action('wp', 'admin_D_edit_process_form', 5);
add_action('template_redirect', 'admin_D_edit_on_request', 0);
add_action('wp_enqueue_scripts', 'admin_D_edit_enqueue', 100);
add_action('wp_footer', 'admin_D_edit_footer_assets', 99);
add_shortcode('admin_D_edit', 'admin_D_edit_shortcode');

function admin_D_edit_can()
{
    return is_user_logged_in() && current_user_can('manage_options');
}

function admin_D_edit_dir()
{
    return dirname(__FILE__);
}

function admin_D_edit_uri()
{
    $dir = wp_normalize_path(admin_D_edit_dir());
    $content = wp_normalize_path(WP_CONTENT_DIR);
    if (strpos($dir, $content) === 0) {
        return content_url(ltrim(substr($dir, strlen($content)), '/'));
    }
    return get_stylesheet_directory_uri() . '/admin_D_edit';
}

function admin_D_edit_mark_saved()
{
    $GLOBALS['admin_D_edit_saved'] = true;
}

function admin_D_edit_process_form()
{
    if (is_admin() || !admin_D_edit_can()) {
        return;
    }

    if (function_exists('acf_form_head')) {
        acf_form_head();
    }
}

function admin_D_edit_on_request()
{
    if (is_admin() || !admin_D_edit_can()) {
        return;
    }

    // Fallback if the form was not processed on wp.
    if (function_exists('acf_form_head') && empty($GLOBALS['admin_D_edit_saved'])) {
        acf_form_head();
    }

    // Only redirect after ACF actually saved. Otherwise a failed nonce/_acf_form
    // would still bounce back and look like a successful save with old values.
    if (empty($GLOBALS['admin_D_edit_saved']) || empty($_POST['admin_D_edit-form']) || empty($_POST['admin_D_edit-anchor'])) {
        return;
    }

    $url = esc_url_raw(wp_unslash($_POST['admin_D_edit-anchor']));
    if ($url) {
        wp_safe_redirect($url);
        exit;
    }
}

function admin_D_edit_enqueue()
{
    if (!admin_D_edit_can()) {
        return;
    }

    $dir = admin_D_edit_dir();
    $uri = admin_D_edit_uri();
    $css = $dir . '/css/admin_D_edit.css';
    $js = $dir . '/js/admin_D_edit.js';

    wp_enqueue_style('admin_D_edit', $uri . '/css/admin_D_edit.css', [], file_exists($css) ? filemtime($css) : '1');
    wp_enqueue_script('admin_D_edit', $uri . '/js/admin_D_edit.js', [], file_exists($js) ? filemtime($js) : '1', true);
}

function admin_D_edit_print_assets_once()
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $uri = esc_url(admin_D_edit_uri());
    $dir = admin_D_edit_dir();
    $css_ver = file_exists($dir . '/css/admin_D_edit.css') ? filemtime($dir . '/css/admin_D_edit.css') : '1';
    $js_ver = file_exists($dir . '/js/admin_D_edit.js') ? filemtime($dir . '/js/admin_D_edit.js') : '1';

    echo '<link rel="stylesheet" id="admin_D_edit-css" href="' . $uri . '/css/admin_D_edit.css?ver=' . esc_attr($css_ver) . '" />';
    echo '<script id="admin_D_edit-js" src="' . $uri . '/js/admin_D_edit.js?ver=' . esc_attr($js_ver) . '"></script>';
}

function admin_D_edit_footer_assets()
{
    if (!admin_D_edit_can()) {
        return;
    }
    if (wp_style_is('admin_D_edit', 'done') && wp_script_is('admin_D_edit', 'done')) {
        return;
    }

    $uri = esc_url(admin_D_edit_uri());
    $dir = admin_D_edit_dir();
    $css_ver = file_exists($dir . '/css/admin_D_edit.css') ? filemtime($dir . '/css/admin_D_edit.css') : '1';
    $js_ver = file_exists($dir . '/js/admin_D_edit.js') ? filemtime($dir . '/js/admin_D_edit.js') : '1';

    if (!wp_style_is('admin_D_edit', 'done')) {
        echo '<link rel="stylesheet" id="admin_D_edit-css" href="' . $uri . '/css/admin_D_edit.css?ver=' . esc_attr($css_ver) . '" />';
    }
    if (!wp_script_is('admin_D_edit', 'done')) {
        echo '<script id="admin_D_edit-js" src="' . $uri . '/js/admin_D_edit.js?ver=' . esc_attr($js_ver) . '"></script>';
    }
}

function admin_D_edit_shortcode($atts)
{
    $atts = shortcode_atts([
        'post_id'  => '',
        'fields'   => '',
        'name'     => '',
        'position' => 'right',
    ], $atts, 'admin_D_edit');

    $post_id = $atts['post_id'] === '' ? get_the_ID() : $atts['post_id'];
    if (is_numeric($post_id)) {
        $post_id = (int) $post_id;
    }

    ob_start();
    admin_D_edit([
        'post_id'  => $post_id,
        'fields'   => array_values(array_filter(array_map('trim', explode(',', (string) $atts['fields'])))),
        'name'     => $atts['name'],
        'position' => $atts['position'],
    ]);
    return ob_get_clean();
}

function admin_D_edit($config)
{
    $default = [
        'post_id'      => 'options',
        'fields'       => [],
        'position'     => 'right',
        'return'       => null,
        'name'         => '',
        'button_style' => '',
    ];
    $config = wp_parse_args($config, $default);

    if ($config['post_id'] === 'option') {
        $config['post_id'] = 'options';
    }

    if (empty($config['fields']) && function_exists('get_field_objects')) {
        $all_fields = get_field_objects($config['post_id']);
        if (is_array($all_fields)) {
            $config['fields'] = array_keys($all_fields);
        }
    }

    if ($config['return'] === null) {
        $config['return'] = count((array) $config['fields']) > 1;
    }

    $data = '';
    if (function_exists('get_field') && function_exists('get_fields')) {
        $data = $config['return']
            ? get_fields($config['post_id'])
            : (isset($config['fields'][0]) ? get_field($config['fields'][0], $config['post_id']) : '');
    }
    $return = $data ? $data : '';

    if (!admin_D_edit_can() || (isset($_GET['admin_D_edit']) && $_GET['admin_D_edit'] == 9)) {
        return $return;
    }

    if (!function_exists('acf_form') || !function_exists('acf_get_valid_post_id')) {
        return $return;
    }

    $fields_str = $config['name'] !== '' ? $config['name'] : implode('-', (array) $config['fields']);
    $id = preg_replace('/[^a-zA-Z0-9_-]/', '_', acf_get_valid_post_id($config['post_id']) . '-' . $fields_str) . '-' . substr(md5($fields_str), 0, 8);

    $position = 'top:12px;right:12px;left:auto;';
    if ($config['position'] === 'left') {
        $position = 'top:12px;left:12px;right:auto;';
    } elseif ($config['position'] === 'center') {
        $position = 'top:12px;left:50%;right:auto;transform:translateX(-50%);';
    }

    $button_style = $position . 'position:absolute;z-index:100000;display:inline-flex;align-items:center;visibility:visible;opacity:1;margin:0;padding:7px 15px;border:0;border-radius:12px;background:#7799CC;color:#fff;font-size:16px;line-height:1.2;cursor:pointer;pointer-events:auto;' . $config['button_style'];

    admin_D_edit_print_assets_once();

    echo '<button type="button" class="admin_D_edit position_' . esc_attr($config['position']) . '" data-modal="' . esc_attr($id) . '" style="' . esc_attr($button_style) . '">编辑' . esc_html($fields_str) . '</button>';

    $back_url = preg_replace('/\?v\d{4}=\d{4}/', '', admin_D_edit_current_url());
    $back_url .= (strpos($back_url, '?') === false ? '?' : '&') . 'v' . rand(1000, 9999) . '=' . rand(1000, 9999) . '#' . $id;

    echo '<div class="admin_D_edit__modal" id="' . esc_attr($id) . '" hidden role="dialog" aria-modal="true" aria-labelledby="' . esc_attr($id) . 'Label">';
    echo '<div class="admin_D_edit__dialog">';
    echo '<div class="admin_D_edit__header"><h2 class="admin_D_edit__title" id="' . esc_attr($id) . 'Label">' . esc_html($fields_str) . '</h2>';
    echo '<button type="button" class="admin_D_edit__close" aria-label="关闭">&times;</button></div>';
    echo '<div class="admin_D_edit__body">';

    // Unique form id: the homepage renders many acf_form() instances. The ACF
    // default id is always acf-form, so every modal shared one HTML id and
    // submit/validation could apply to the first form instead of the one edited.
    acf_form([
        'id'                => 'admin_D_edit-' . $id,
        'post_id'           => $config['post_id'],
        'fields'            => $config['fields'],
        'field_groups'      => [],
        'form'              => true,
        'submit_value'      => 'SAVE',
        'updated_message'   => 'Post Saved.',
        'html_after_fields' => '<input type="hidden" name="admin_D_edit-form" value="1"><input type="hidden" name="admin_D_edit-anchor" value="' . esc_url($back_url) . '">',
        'return'            => false,
        'kses'              => false,
    ]);

    echo '</div></div></div>';

    return $return;
}

function admin_D_edit_current_url()
{
    $pageURL = 'http';
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        $pageURL .= 's';
    }
    $pageURL .= '://';
    if (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] != '80' && $_SERVER['SERVER_PORT'] != '443') {
        $pageURL .= $_SERVER['SERVER_NAME'] . ':' . $_SERVER['SERVER_PORT'] . $_SERVER['REQUEST_URI'];
    } else {
        $pageURL .= $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
    }
    return $pageURL;
}
