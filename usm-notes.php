<?php
/**
 * Plugin Name: USM Notes
 * Description: Plugin educațional pentru adăugarea de notițe cu priorități și dată de reamintire.
 * Version: 1.0.0
 * Author: Crudu Denis
 */

if (!defined('ABSPATH')) {
    exit;
}

function usmn_register_post_type()
{
    $labels = array(
        'name' => _x('Notițe', 'post type general name', 'usm-notes'),
        'singular_name' => _x('Notiță', 'post type singular name', 'usm-notes'),
        'menu_name' => _x('Notițe', 'admin menu', 'usm-notes'),
        'name_admin_bar' => _x('Notiță', 'add new on admin bar', 'usm-notes'),
        'add_new' => _x('Adaugă nouă', 'notiță', 'usm-notes'),
        'add_new_item' => __('Adaugă o Notiță nouă', 'usm-notes'),
        'new_item' => __('Notiță nouă', 'usm-notes'),
        'edit_item' => __('Editează Notița', 'usm-notes'),
        'view_item' => __('Vezi Notița', 'usm-notes'),
        'all_items' => __('Toate Notițele', 'usm-notes'),
        'search_items' => __('Caută Notițe', 'usm-notes'),
        'parent_item_colon' => __('Notițe părinte:', 'usm-notes'),
        'not_found' => __('Nu au fost găsite notițe.', 'usm-notes'),
        'not_found_in_trash' => __('Nu au fost găsite notițe în coșul de gunoi.', 'usm-notes')
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'usm-notes'),
        'capability_type' => 'post',
        'has_archive' => true,
        'hierarchical' => false,
        'menu_position' => null,
        'menu_icon' => 'dashicons-welcome-write-blog',
        'supports' => array('title', 'editor', 'author', 'thumbnail')
    );

    register_post_type('usmn_note', $args);
}
add_action('init', 'usmn_register_post_type');

function usmn_register_taxonomy()
{
    $labels = array(
        'name' => _x('Priorități', 'taxonomy general name', 'usm-notes'),
        'singular_name' => _x('Prioritate', 'taxonomy singular name', 'usm-notes'),
        'search_items' => __('Caută Priorități', 'usm-notes'),
        'all_items' => __('Toate Prioritățile', 'usm-notes'),
        'parent_item' => __('Prioritate Părinte', 'usm-notes'),
        'parent_item_colon' => __('Prioritate Părinte:', 'usm-notes'),
        'edit_item' => __('Editează Prioritatea', 'usm-notes'),
        'update_item' => __('Actualizează Prioritatea', 'usm-notes'),
        'add_new_item' => __('Adaugă o Prioritate nouă', 'usm-notes'),
        'new_item_name' => __('Numele noii priorități', 'usm-notes'),
        'menu_name' => __('Prioritate', 'usm-notes'),
    );

    $args = array(
        'hierarchical' => true,
        'labels' => $labels,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'prioritate'),
    );

    register_taxonomy('usmn_priority', array('usmn_note'), $args);
}
add_action('init', 'usmn_register_taxonomy');


function usmn_add_meta_box()
{
    add_meta_box(
        'usmn_due_date_meta_box',
        __('Dată de reamintire (Due Date)', 'usm-notes'),
        'usmn_due_date_meta_box_callback',
        'usmn_note',
        'side',
        'high'
    );
}
add_action('add_meta_boxes', 'usmn_add_meta_box');

function usmn_due_date_meta_box_callback($post)
{
    wp_nonce_field('usmn_save_due_date_data', 'usmn_due_date_meta_box_nonce');

    $value = get_post_meta($post->ID, '_usmn_due_date', true);

    echo '<label for="usmn_due_date_field">' . __('Selectează data:', 'usm-notes') . '</label> ';
    echo '<input type="date" id="usmn_due_date_field" name="usmn_due_date_field" value="' . esc_attr($value) . '" required />';
}

function usmn_save_due_date_meta_box_data($post_id)
{
    if (!isset($_POST['usmn_due_date_meta_box_nonce'])) {
        return;
    }
    if (!wp_verify_nonce($_POST['usmn_due_date_meta_box_nonce'], 'usmn_save_due_date_data')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (isset($_POST['post_type']) && 'usmn_note' == $_POST['post_type']) {
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
    }

    if (!isset($_POST['usmn_due_date_field'])) {
        return;
    }

    $due_date = sanitize_text_field($_POST['usmn_due_date_field']);


    if (empty($due_date)) {
        set_transient('usmn_error_empty_date_' . $post_id, true, 45);
        return;
    }

    $today = strtotime(date('Y-m-d'));
    $selected_date_time = strtotime($due_date);

    if ($selected_date_time < $today) {
        set_transient('usmn_error_past_date_' . $post_id, true, 45);
        return;
    }

    update_post_meta($post_id, '_usmn_due_date', $due_date);
}
add_action('save_post', 'usmn_save_due_date_meta_box_data');

function usmn_admin_notices()
{
    $screen = get_current_screen();
    if ($screen && $screen->id === 'usmn_note') {
        global $post;
        if (isset($post->ID)) {
            if (get_transient('usmn_error_empty_date_' . $post->ID)) {
?>
                <div class="notice notice-error is-dismissible">
                    <p><?php _e('Eroare la salvare: Câmpul „Dată de reamintire” este obligatoriu!', 'usm-notes'); ?></p>
                </div>
                <?php
                delete_transient('usmn_error_empty_date_' . $post->ID);
            }
            if (get_transient('usmn_error_past_date_' . $post->ID)) {
?>
                <div class="notice notice-error is-dismissible">
                    <p><?php _e('Eroare la salvare: Data de reamintire nu poate fi în trecut!', 'usm-notes'); ?></p>
                </div>
                <?php
                delete_transient('usmn_error_past_date_' . $post->ID);
            }
        }
    }
}
add_action('admin_notices', 'usmn_admin_notices');

add_filter('manage_usmn_note_posts_columns', 'usmn_set_custom_edit_usmn_note_columns');
function usmn_set_custom_edit_usmn_note_columns($columns)
{
    $new_columns = array();
    foreach ($columns as $key => $title) {
        $new_columns[$key] = $title;
        if ($key === 'title') {
            $new_columns['due_date'] = __('Data Reamintire', 'usm-notes');
        }
    }
    return $new_columns;
}

add_action('manage_usmn_note_posts_custom_column', 'usmn_custom_usmn_note_column', 10, 2);
function usmn_custom_usmn_note_column($column, $post_id)
{
    if ($column === 'due_date') {
        $due_date = get_post_meta($post_id, '_usmn_due_date', true);
        if ($due_date) {
            echo esc_html(date_i18n(get_option('date_format'), strtotime($due_date)));
        }
        else {
            echo '—';
        }
    }
}


function usmn_notes_shortcode($atts)
{
    $atts = shortcode_atts(
        array(
        'priority' => '',
        'before_date' => '',
    ),
        $atts, 'usm_notes'
    );

    $args = array(
        'post_type' => 'usmn_note',
        'posts_per_page' => -1,
        'post_status' => 'publish',
    );

    $meta_query = array();
    $tax_query = array();

    if (!empty($atts['priority'])) {
        $tax_query[] = array(
            'taxonomy' => 'usmn_priority',
            'field' => 'name',
            'terms' => sanitize_text_field($atts['priority']),
        );
    }

    if (!empty($atts['before_date'])) {
        $before_date = sanitize_text_field($atts['before_date']);
        $meta_query[] = array(
            'key' => '_usmn_due_date',
            'value' => $before_date,
            'compare' => '<',
            'type' => 'DATE'
        );
    }

    if (!empty($tax_query)) {
        $args['tax_query'] = $tax_query;
    }

    if (!empty($meta_query)) {
        $args['meta_query'] = $meta_query;
    }

    $query = new WP_Query($args);

    ob_start();

    echo '<style>
        .usmn-notes-list { list-style: none; padding: 0; margin: 0; }
        .usmn-note-item { border: 1px solid #ddd; padding: 15px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); background-color: #f9f9f9; }
        .usmn-note-title { margin-top: 0; margin-bottom: 10px; font-size: 1.5em; color: #333; }
        .usmn-note-meta { font-size: 0.9em; color: #666; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .usmn-note-priority { font-weight: bold; background: #e0e0e0; padding: 3px 8px; border-radius: 4px; margin-right: 10px; }
        .usmn-note-due-date { color: #d32f2f; font-weight: bold; }
        .usmn-note-content { line-height: 1.6; color: #444; }
    </style>';

    if ($query->have_posts()) {
        echo '<ul class="usmn-notes-list">';
        while ($query->have_posts()) {
            $query->the_post();

            $due_date = get_post_meta(get_the_ID(), '_usmn_due_date', true);
            $terms = get_the_terms(get_the_ID(), 'usmn_priority');
            $term_names = array();
            if ($terms && !is_wp_error($terms)) {
                foreach ($terms as $term) {
                    $term_names[] = $term->name;
                }
            }
            $priority_display = !empty($term_names) ? implode(', ', $term_names) : 'N/A';
            $due_date_display = !empty($due_date) ? date_i18n(get_option('date_format'), strtotime($due_date)) : 'N/A';

            echo '<li class="usmn-note-item">';
            echo '<h3 class="usmn-note-title">' . get_the_title() . '</h3>';
            echo '<div class="usmn-note-meta">';
            echo '<span class="usmn-note-priority">Prioritate: ' . esc_html($priority_display) . '</span>';
            echo '<span class="usmn-note-due-date">Due Date: ' . esc_html($due_date_display) . '</span>';
            echo '</div>';
            echo '<div class="usmn-note-content">' . apply_filters('the_content', get_the_content()) . '</div>';
            echo '</li>';
        }
        echo '</ul>';
        wp_reset_postdata();
    }
    else {
        echo '<p>' . __('Nu există notițe cu parametrii specificați', 'usm-notes') . '</p>';
    }

    return ob_get_clean();
}
add_shortcode('usm_notes', 'usmn_notes_shortcode');
