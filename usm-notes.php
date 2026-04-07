<?php
/**
 * Plugin Name: USM Notes
 * Description: Plugin educațional pentru adăugarea de notițe cu priorități și dată de reamintire.
 * Version: 1.0
 * Author: Crudu Denis
 */

if (!defined('ABSPATH'))
    exit;
add_action('init', 'usm_register_cpt_and_tax');
function usm_register_cpt_and_tax()
{
    register_post_type('usm_notes_cpt', [
        'labels' => ['name' => 'Notițe', 'singular_name' => 'Notiță'],
        'public' => true,
        'has_archive' => true,
        'menu_icon' => 'dashicons-welcome-write-paper',
        'supports' => ['title', 'editor', 'author', 'thumbnail']
    ]);

    register_taxonomy('usm_priority', 'usm_notes_cpt', [
        'labels' => ['name' => 'Priorități', 'singular_name' => 'Prioritate'],
        'hierarchical' => true,
        'public' => true,
        'show_admin_column' => true,
    ]);
}

add_action('add_meta_boxes', function () {
    add_meta_box('usm_metabox_date', 'Detalii Reamintire', 'usm_html_metabox', 'usm_notes_cpt', 'side');
});

function usm_html_metabox($post)
{
    wp_nonce_field('usm_action_save', 'usm_nonce_name');
    $val = get_post_meta($post->ID, '_usm_date', true);
    echo '<input type="date" name="usm_input_date" value="' . esc_attr($val) . '" required style="width:100%">';
}

add_action('save_post', 'usm_save_meta_logic');
function usm_save_meta_logic($post_id)
{
    if (!isset($_POST['usm_nonce_name']) || !wp_verify_nonce($_POST['usm_nonce_name'], 'usm_action_save'))
        return;

    if (!empty($_POST['usm_input_date'])) {
        if ($_POST['usm_input_date'] < date('Y-m-d')) {
            set_transient('usm_date_error', 'Data de reamintire nu poate fi în trecut.', 45);
            return;
        }
        update_post_meta($post_id, '_usm_date', sanitize_text_field($_POST['usm_input_date']));
    }
}

add_action('admin_notices', function () {
    if ($message = get_transient('usm_date_error')) {
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($message) . '</p></div>';
        delete_transient('usm_date_error');
    }
});

add_filter('manage_usm_notes_cpt_posts_columns', function ($columns) {
    $columns['usm_due_date'] = 'Dată Reamintire';
    return $columns;
});

add_action('manage_usm_notes_cpt_posts_custom_column', function ($column, $post_id) {
    if ($column === 'usm_due_date') {
        $date = get_post_meta($post_id, '_usm_date', true);
        echo $date ? esc_html($date) : '-';
    }
}, 10, 2);

add_shortcode('usm_notes', 'usm_shortcode_func');
function usm_shortcode_func($atts)
{
    $atts = shortcode_atts(['priority' => '', 'before_date' => ''], $atts);
    $args = ['post_type' => 'usm_notes_cpt', 'posts_per_page' => -1];

    if ($atts['priority']) {
        $args['tax_query'] = [
            [
                'taxonomy' => 'usm_priority',
                'field' => 'slug',
                'terms' => $atts['priority']
            ]
        ];
    }

    if ($atts['before_date']) {
        $args['meta_query'] = [
            [
                'key' => '_usm_date',
                'value' => $atts['before_date'],
                'compare' => '<',
                'type' => 'DATE'
            ]
        ];
    }

    $query = new WP_Query($args);

    if (!$query->have_posts()) {
        return "Nu există notițe cu parametrii specificați.";
    }

    $output = '<div class="usm-list">';
    while ($query->have_posts()) {
        $query->the_post();
        $date = get_post_meta(get_the_ID(), '_usm_date', true);
        $output .= '<div class="usm-item" style="border:1px solid #ddd; padding:10px; margin-bottom:10px;">
                        <h3>' . get_the_title() . '</h3>
                        <p>' . get_the_excerpt() . '</p>
                        <strong>Dată: </strong><span>' . esc_html($date) . '</span>
                    </div>';
    }
    $output .= '</div>';

    wp_reset_postdata();

    return $output;
}
