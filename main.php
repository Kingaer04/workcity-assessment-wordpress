<?php
/**
 * Plugin Name: Client Projects Manager
 * Plugin URI: https://github.com/Kingaer04/client-projects-manager
 * Description: A comprehensive plugin to manage client projects with custom post types, meta fields, shortcodes, and REST API support.
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: client-projects
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CPM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CPM_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('CPM_VERSION', '1.0.0');

/**
 * Main Plugin Class
 */
class ClientProjectsManager {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function init() {
        $this->register_post_type();
        $this->add_meta_boxes();
        $this->register_shortcodes();
        $this->register_rest_routes();
        
        // Save post meta
        add_action('save_post', array($this, 'save_project_meta'));
        
        // AJAX handlers
        add_action('wp_ajax_filter_projects', array($this, 'ajax_filter_projects'));
        add_action('wp_ajax_nopriv_filter_projects', array($this, 'ajax_filter_projects'));
    }
    
    /**
     * Register Custom Post Type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => _x('Client Projects', 'Post type general name', 'client-projects'),
            'singular_name'         => _x('Client Project', 'Post type singular name', 'client-projects'),
            'menu_name'             => _x('Client Projects', 'Admin Menu text', 'client-projects'),
            'name_admin_bar'        => _x('Client Project', 'Add New on Toolbar', 'client-projects'),
            'add_new'               => __('Add New', 'client-projects'),
            'add_new_item'          => __('Add New Client Project', 'client-projects'),
            'new_item'              => __('New Client Project', 'client-projects'),
            'edit_item'             => __('Edit Client Project', 'client-projects'),
            'view_item'             => __('View Client Project', 'client-projects'),
            'all_items'             => __('All Client Projects', 'client-projects'),
            'search_items'          => __('Search Client Projects', 'client-projects'),
            'parent_item_colon'     => __('Parent Client Projects:', 'client-projects'),
            'not_found'             => __('No client projects found.', 'client-projects'),
            'not_found_in_trash'    => __('No client projects found in Trash.', 'client-projects'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'client-projects'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => null,
            'menu_icon'          => 'dashicons-portfolio',
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest'       => true,
            'rest_base'          => 'client-projects',
        );
        
        register_post_type('client_project', $args);
    }
    
    /**
     * Add Meta Boxes
     */
    public function add_meta_boxes() {
        add_action('add_meta_boxes', array($this, 'add_project_meta_box'));
    }
    
    public function add_project_meta_box() {
        add_meta_box(
            'project_details',
            __('Project Details', 'client-projects'),
            array($this, 'project_meta_box_callback'),
            'client_project',
            'normal',
            'high'
        );
    }
    
    /**
     * Meta Box Callback
     */
    public function project_meta_box_callback($post) {
        // Add nonce field
        wp_nonce_field('save_project_meta', 'project_meta_nonce');
        
        // Get current values
        $client_name = get_post_meta($post->ID, '_client_name', true);
        $status = get_post_meta($post->ID, '_project_status', true);
        $deadline = get_post_meta($post->ID, '_project_deadline', true);
        
        // Status options
        $status_options = array(
            'planning'    => __('Planning', 'client-projects'),
            'in_progress' => __('In Progress', 'client-projects'),
            'review'      => __('Under Review', 'client-projects'),
            'completed'   => __('Completed', 'client-projects'),
            'on_hold'     => __('On Hold', 'client-projects'),
        );
        
        echo '<table class="form-table">';
        
        // Client Name
        echo '<tr>';
        echo '<th><label for="client_name">' . __('Client Name', 'client-projects') . '</label></th>';
        echo '<td><input type="text" id="client_name" name="client_name" value="' . esc_attr($client_name) . '" class="regular-text" /></td>';
        echo '</tr>';
        
        // Project Status
        echo '<tr>';
        echo '<th><label for="project_status">' . __('Project Status', 'client-projects') . '</label></th>';
        echo '<td><select id="project_status" name="project_status">';
        foreach ($status_options as $value => $label) {
            echo '<option value="' . esc_attr($value) . '"' . selected($status, $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select></td>';
        echo '</tr>';
        
        // Project Deadline
        echo '<tr>';
        echo '<th><label for="project_deadline">' . __('Project Deadline', 'client-projects') . '</label></th>';
        echo '<td><input type="date" id="project_deadline" name="project_deadline" value="' . esc_attr($deadline) . '" /></td>';
        echo '</tr>';
        
        echo '</table>';
    }
    
    /**
     * Save Project Meta
     */
    public function save_project_meta($post_id) {
        // Check if nonce is valid
        if (!isset($_POST['project_meta_nonce']) || !wp_verify_nonce($_POST['project_meta_nonce'], 'save_project_meta')) {
            return;
        }
        
        // Check if user has permission
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save meta fields
        if (isset($_POST['client_name'])) {
            update_post_meta($post_id, '_client_name', sanitize_text_field($_POST['client_name']));
        }
        
        if (isset($_POST['project_status'])) {
            update_post_meta($post_id, '_project_status', sanitize_text_field($_POST['project_status']));
        }
        
        if (isset($_POST['project_deadline'])) {
            update_post_meta($post_id, '_project_deadline', sanitize_text_field($_POST['project_deadline']));
        }
    }
    
    /**
     * Register Shortcodes
     */
    public function register_shortcodes() {
        add_shortcode('client_projects', array($this, 'display_projects_shortcode'));
    }
    
    /**
     * Display Projects Shortcode
     */
    public function display_projects_shortcode($atts) {
        $atts = shortcode_atts(array(
            'limit' => 10,
            'status' => '',
            'client' => '',
            'show_filters' => 'true',
            'layout' => 'grid' // grid or list
        ), $atts, 'client_projects');
        
        $args = array(
            'post_type' => 'client_project',
            'posts_per_page' => intval($atts['limit']),
            'post_status' => 'publish'
        );
        
        // Add meta query for status filter
        if (!empty($atts['status'])) {
            $args['meta_query'] = array(
                array(
                    'key' => '_project_status',
                    'value' => sanitize_text_field($atts['status']),
                    'compare' => '='
                )
            );
        }
        
        // Add meta query for client filter
        if (!empty($atts['client'])) {
            if (!isset($args['meta_query'])) {
                $args['meta_query'] = array();
            }
            $args['meta_query'][] = array(
                'key' => '_client_name',
                'value' => sanitize_text_field($atts['client']),
                'compare' => 'LIKE'
            );
        }
        
        $projects = new WP_Query($args);
        
        ob_start();
        
        echo '<div class="client-projects-container">';
        
        // Show filters if enabled
        if ($atts['show_filters'] === 'true') {
            $this->render_project_filters();
        }
        
        echo '<div class="projects-grid layout-' . esc_attr($atts['layout']) . '" id="projects-container">';
        
        if ($projects->have_posts()) {
            while ($projects->have_posts()) {
                $projects->the_post();
                $this->render_project_card(get_the_ID());
            }
        } else {
            echo '<p>' . __('No projects found.', 'client-projects') . '</p>';
        }
        
        echo '</div></div>';
        
        wp_reset_postdata();
        
        return ob_get_clean();
    }
    
    /**
     * Render Project Filters
     */
    private function render_project_filters() {
        $status_options = array(
            '' => __('All Statuses', 'client-projects'),
            'planning' => __('Planning', 'client-projects'),
            'in_progress' => __('In Progress', 'client-projects'),
            'review' => __('Under Review', 'client-projects'),
            'completed' => __('Completed', 'client-projects'),
            'on_hold' => __('On Hold', 'client-projects'),
        );
        
        echo '<div class="project-filters">';
        echo '<select id="status-filter">';
        foreach ($status_options as $value => $label) {
            echo '<option value="' . esc_attr($value) . '">' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<input type="text" id="client-filter" placeholder="' . __('Filter by client name', 'client-projects') . '" />';
        echo '<button id="apply-filters">' . __('Apply Filters', 'client-projects') . '</button>';
        echo '</div>';
    }
    
    /**
     * Render Project Card
     */
    private function render_project_card($project_id) {
        $client_name = get_post_meta($project_id, '_client_name', true);
        $status = get_post_meta($project_id, '_project_status', true);
        $deadline = get_post_meta($project_id, '_project_deadline', true);
        
        $status_labels = array(
            'planning' => __('Planning', 'client-projects'),
            'in_progress' => __('In Progress', 'client-projects'),
            'review' => __('Under Review', 'client-projects'),
            'completed' => __('Completed', 'client-projects'),
            'on_hold' => __('On Hold', 'client-projects'),
        );
        
        echo '<div class="project-card status-' . esc_attr($status) . '">';
        
        if (has_post_thumbnail($project_id)) {
            echo '<div class="project-thumbnail">';
            echo get_the_post_thumbnail($project_id, 'medium');
            echo '</div>';
        }
        
        echo '<div class="project-content">';
        echo '<h3><a href="' . get_permalink($project_id) . '">' . get_the_title($project_id) . '</a></h3>';
        
        if ($client_name) {
            echo '<p class="client-name"><strong>' . __('Client:', 'client-projects') . '</strong> ' . esc_html($client_name) . '</p>';
        }
        
        if ($status) {
            echo '<p class="project-status"><strong>' . __('Status:', 'client-projects') . '</strong> <span class="status-badge status-' . esc_attr($status) . '">' . esc_html($status_labels[$status] ?? $status) . '</span></p>';
        }
        
        if ($deadline) {
            echo '<p class="project-deadline"><strong>' . __('Deadline:', 'client-projects') . '</strong> ' . esc_html(date_i18n(get_option('date_format'), strtotime($deadline))) . '</p>';
        }
        
        echo '<div class="project-excerpt">' . get_the_excerpt($project_id) . '</div>';
        echo '</div></div>';
    }
    
    /**
     * AJAX Filter Projects
     */
    public function ajax_filter_projects() {
        check_ajax_referer('project_filters', 'nonce');
        
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
        $client = isset($_POST['client']) ? sanitize_text_field($_POST['client']) : '';
        
        $args = array(
            'post_type' => 'client_project',
            'posts_per_page' => 10,
            'post_status' => 'publish'
        );
        
        $meta_query = array();
        
        if (!empty($status)) {
            $meta_query[] = array(
                'key' => '_project_status',
                'value' => $status,
                'compare' => '='
            );
        }
        
        if (!empty($client)) {
            $meta_query[] = array(
                'key' => '_client_name',
                'value' => $client,
                'compare' => 'LIKE'
            );
        }
        
        if (!empty($meta_query)) {
            $args['meta_query'] = $meta_query;
        }
        
        $projects = new WP_Query($args);
        
        ob_start();
        
        if ($projects->have_posts()) {
            while ($projects->have_posts()) {
                $projects->the_post();
                $this->render_project_card(get_the_ID());
            }
        } else {
            echo '<p>' . __('No projects found.', 'client-projects') . '</p>';
        }
        
        wp_reset_postdata();
        
        wp_send_json_success(ob_get_clean());
    }
    
    /**
     * Register REST API Routes
     */
    public function register_rest_routes() {
        add_action('rest_api_init', array($this, 'register_api_routes'));
    }
    
    public function register_api_routes() {
        register_rest_route('client-projects/v1', '/projects', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_projects_api'),
            'permission_callback' => '__return_true',
        ));
        
        register_rest_route('client-projects/v1', '/projects/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_project_api'),
            'permission_callback' => '__return_true',
        ));
    }
    
    /**
     * Get Projects API
     */
    public function get_projects_api($request) {
        $params = $request->get_params();
        
        $args = array(
            'post_type' => 'client_project',
            'posts_per_page' => isset($params['per_page']) ? intval($params['per_page']) : 10,
            'post_status' => 'publish'
        );
        
        if (isset($params['status']) && !empty($params['status'])) {
            $args['meta_query'] = array(
                array(
                    'key' => '_project_status',
                    'value' => sanitize_text_field($params['status']),
                    'compare' => '='
                )
            );
        }
        
        $projects = new WP_Query($args);
        $data = array();
        
        if ($projects->have_posts()) {
            while ($projects->have_posts()) {
                $projects->the_post();
                $project_id = get_the_ID();
                
                $data[] = array(
                    'id' => $project_id,
                    'title' => get_the_title(),
                    'description' => get_the_content(),
                    'excerpt' => get_the_excerpt(),
                    'client_name' => get_post_meta($project_id, '_client_name', true),
                    'status' => get_post_meta($project_id, '_project_status', true),
                    'deadline' => get_post_meta($project_id, '_project_deadline', true),
                    'permalink' => get_permalink($project_id),
                    'featured_image' => get_the_post_thumbnail_url($project_id, 'medium'),
                );
            }
        }
        
        wp_reset_postdata();
        
        return new WP_REST_Response($data, 200);
    }
    
    /**
     * Get Single Project API
     */
    public function get_project_api($request) {
        $project_id = $request['id'];
        $project = get_post($project_id);
        
        if (!$project || $project->post_type !== 'client_project') {
            return new WP_Error('not_found', 'Project not found', array('status' => 404));
        }
        
        $data = array(
            'id' => $project_id,
            'title' => get_the_title($project_id),
            'description' => get_post_field('post_content', $project_id),
            'excerpt' => get_the_excerpt($project_id),
            'client_name' => get_post_meta($project_id, '_client_name', true),
            'status' => get_post_meta($project_id, '_project_status', true),
            'deadline' => get_post_meta($project_id, '_project_deadline', true),
            'permalink' => get_permalink($project_id),
            'featured_image' => get_the_post_thumbnail_url($project_id, 'large'),
        );
        
        return new WP_REST_Response($data, 200);
    }
    
    /**
     * Enqueue Scripts and Styles
     */
    public function enqueue_scripts() {
        wp_enqueue_style('client-projects-style', CPM_PLUGIN_URL . 'assets/css/style.css', array(), CPM_VERSION);
        wp_enqueue_script('client-projects-script', CPM_PLUGIN_URL . 'assets/js/script.js', array('jquery'), CPM_VERSION, true);
        
        wp_localize_script('client-projects-script', 'clientProjects', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('project_filters'),
        ));
    }
    
    public function admin_enqueue_scripts($hook) {
        global $post_type;
        
        if ($post_type === 'client_project') {
            wp_enqueue_style('client-projects-admin', CPM_PLUGIN_URL . 'assets/css/admin.css', array(), CPM_VERSION);
        }
    }
    
    /**
     * Plugin Activation
     */
    public function activate() {
        $this->register_post_type();
        flush_rewrite_rules();
    }
    
    /**
     * Plugin Deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
}

// Initialize the plugin
new ClientProjectsManager();
