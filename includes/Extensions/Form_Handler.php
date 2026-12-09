<?php
/**
 * Form Handler — Processes AJAX form submissions.
 *
 * Handles validation, database storage, and email notifications
 * for the Advanced Form widget.
 *
 * @package NebulaForgeAddon
 * @since   0.7.0
 */

namespace NebulaForgeAddon\Extensions;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Form_Handler
 *
 * @package NebulaForgeAddon\Extensions
 * @since   0.7.0
 */
final class Form_Handler
{
    /**
     * Custom post type slug for submissions.
     */
    public const POST_TYPE = 'nfa_submission';

    /**
     * Whether the handler has been initialised.
     */
    private static bool $initialized = false;

    /**
     * Boot hooks.
     */
    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        add_action('init', [self::class, 'register_post_type']);
        add_action('wp_ajax_nfa_form_submit', [self::class, 'handle_submission']);
        add_action('wp_ajax_nopriv_nfa_form_submit', [self::class, 'handle_submission']);
    }

    /**
     * Register hidden CPT for form submissions.
     */
    public static function register_post_type(): void
    {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name'          => __('Form Submissions', 'nebula-forge-addons-for-elementor'),
                'singular_name' => __('Submission', 'nebula-forge-addons-for-elementor'),
            ],
            'public'              => false,
            'show_ui'             => false,
            'show_in_menu'        => false,
            'show_in_admin_bar'   => false,
            'exclude_from_search' => true,
            'capability_type'     => 'post',
            'supports'            => ['title'],
        ]);
    }

    /**
     * Handle form AJAX submission.
     */
    public static function handle_submission(): void
    {
        // Verify nonce.
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'nfa_form_submit')) {
            wp_send_json_error(['message' => __('Security check failed. Please refresh and try again.', 'nebula-forge-addons-for-elementor')], 403);
        }

        // Rate-limiting via transient.
        $ip = self::get_client_ip();
        $rate_key = 'nfa_form_rate_' . md5($ip);
        $rate = (int) get_transient($rate_key);

        if ($rate >= 5) {
            wp_send_json_error(['message' => __('Too many submissions. Please try again later.', 'nebula-forge-addons-for-elementor')], 429);
        }

        set_transient($rate_key, $rate + 1, 60);

        // Honeypot: bots fill hidden fields, humans do not.
        if (!empty($_POST['nfa_hp'])) {
            wp_send_json_success(['message' => __('Submission received.', 'nebula-forge-addons-for-elementor'), 'id' => 0]);
        }

        // SECURITY: never trust delivery settings sent by the browser. Load the
        // widget settings from the saved Elementor document instead, so the
        // endpoint cannot be abused as an open mail relay.
        $doc_id    = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        $widget_id = isset($_POST['widget_id']) ? sanitize_key(wp_unslash($_POST['widget_id'])) : '';
        $settings  = self::get_widget_settings($doc_id, $widget_id);

        if (null === $settings) {
            wp_send_json_error(['message' => __('This form is no longer available. Please refresh the page.', 'nebula-forge-addons-for-elementor')], 400);
        }

        $form_name     = sanitize_text_field((string) ($settings['form_name'] ?? 'Form'));
        $action_save   = ($settings['action_save'] ?? '') === 'yes';
        $action_email  = ($settings['action_email'] ?? '') === 'yes';
        $email_to      = self::sanitize_email_list((string) ($settings['email_to'] ?? ''));
        $email_subject = sanitize_text_field((string) ($settings['email_subject'] ?? ''));
        $email_from    = self::strip_header_chars(sanitize_text_field((string) ($settings['email_from_name'] ?? get_option('blogname'))));
        $reply_to_key  = sanitize_text_field((string) ($settings['email_reply_to'] ?? ''));

        if ($email_subject === '') {
            /* translators: %s: form name */
            $email_subject = sprintf(__('New Form Submission: %s', 'nebula-forge-addons-for-elementor'), '{form_name}');
        }

        // Parse form fields.
        $raw_fields = isset($_POST['fields']) ? wp_unslash($_POST['fields']) : '[]';
        $fields = json_decode($raw_fields, true);

        if (!is_array($fields) || empty($fields)) {
            wp_send_json_error(['message' => __('No form data received.', 'nebula-forge-addons-for-elementor')], 400);
        }

        // Sanitize field data.
        $sanitized = [];
        $reply_to_email = '';

        $fields = array_slice($fields, 0, 50);

        foreach ($fields as $field) {
            if (!is_array($field)) {
                continue;
            }
            $label = mb_substr(sanitize_text_field((string) ($field['label'] ?? '')), 0, 200);
            $value = '';

            if (is_array($field['value'] ?? null)) {
                $value = implode(', ', array_map('sanitize_text_field', array_map('strval', array_filter($field['value'], 'is_scalar'))));
            } else {
                $value = sanitize_textarea_field(is_scalar($field['value'] ?? '') ? (string) ($field['value'] ?? '') : '');
            }
            $value = mb_substr($value, 0, 5000);

            $sanitized[] = [
                'label' => $label,
                'value' => $value,
            ];

            // Match reply-to field.
            if ($reply_to_key && strtolower($label) === strtolower($reply_to_key) && is_email($value)) {
                $reply_to_email = $value;
            }
        }

        // Save to database.
        $post_id = 0;
        if ($action_save) {
            $post_id = wp_insert_post([
                'post_type'   => self::POST_TYPE,
                'post_status' => 'publish',
                'post_title'  => $form_name . ' — ' . current_time('Y-m-d H:i'),
            ]);

            if ($post_id && !is_wp_error($post_id)) {
                update_post_meta($post_id, '_nfa_form_name', $form_name);
                update_post_meta($post_id, '_nfa_form_data', $sanitized);
                update_post_meta($post_id, '_nfa_form_ip', $ip);
                update_post_meta($post_id, '_nfa_form_ua', sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? '')));
                update_post_meta($post_id, '_nfa_form_page', sanitize_url(wp_unslash($_POST['page_url'] ?? '')));
                update_post_meta($post_id, '_nfa_form_status', 'unread');

                /**
                 * Fires after a form submission is stored.
                 *
                 * @since 1.1.0
                 *
                 * @param int $post_id Submission post ID.
                 */
                do_action('nfa_submission_saved', (int) $post_id);
            }
        }

        // Send email.
        if ($action_email && $email_to) {
            $subject = self::strip_header_chars(str_replace('{form_name}', $form_name, $email_subject));

            $body = sprintf(
                /* translators: %s: form name */
                __('New submission from: %s', 'nebula-forge-addons-for-elementor'),
                $form_name
            ) . "\n\n";

            foreach ($sanitized as $f) {
                $body .= $f['label'] . ': ' . $f['value'] . "\n";
            }

            $body .= "\n---\n";
            $body .= sprintf(
                /* translators: %s: date/time */
                __('Submitted at: %s', 'nebula-forge-addons-for-elementor'),
                current_time('Y-m-d H:i:s')
            );

            $headers = ['Content-Type: text/plain; charset=UTF-8'];
            if ($email_from) {
                $headers[] = 'From: ' . $email_from . ' <' . sanitize_email(get_option('admin_email')) . '>';
            }
            if ($reply_to_email) {
                $headers[] = 'Reply-To: ' . $reply_to_email;
            }

            wp_mail($email_to, $subject, $body, $headers);
        }

        /**
         * Fires after a Nebula Forge form submission has been processed.
         *
         * @since 1.0.0
         * @param array  $sanitized Sanitized field label/value pairs.
         * @param string $form_name Form name.
         * @param int    $post_id   Stored submission ID (0 when not stored).
         */
        do_action('nfa_form_submitted', $sanitized, $form_name, $post_id);

        wp_send_json_success([
            'message' => __('Submission received.', 'nebula-forge-addons-for-elementor'),
            'id'      => $post_id,
        ]);
    }

    /**
     * Load the saved settings (defaults merged) of an Advanced Form widget.
     *
     * @return array|null Settings, or null when the widget cannot be found.
     */
    private static function get_widget_settings(int $doc_id, string $widget_id): ?array
    {
        if (!$doc_id || $widget_id === '' || !class_exists('\\Elementor\\Plugin')) {
            return null;
        }

        $post = get_post($doc_id);
        if (!$post || ($post->post_status !== 'publish' && !current_user_can('edit_post', $doc_id))) {
            return null;
        }

        $document = \Elementor\Plugin::$instance->documents->get($doc_id);
        if (!$document) {
            return null;
        }

        $data = self::find_element((array) $document->get_elements_data(), $widget_id);
        if (!$data || ($data['widgetType'] ?? '') !== 'nfa-advanced-form') {
            return null;
        }

        $element = \Elementor\Plugin::$instance->elements_manager->create_element_instance($data);
        if (!$element) {
            return null;
        }

        $settings = $element->get_settings_for_display();
        return is_array($settings) ? $settings : null;
    }

    /**
     * Recursively locate an element by ID in Elementor data.
     */
    private static function find_element(array $elements, string $id): ?array
    {
        foreach ($elements as $element) {
            if (!is_array($element)) {
                continue;
            }
            if (($element['id'] ?? '') === $id) {
                return $element;
            }
            if (!empty($element['elements']) && is_array($element['elements'])) {
                $found = self::find_element($element['elements'], $id);
                if ($found) {
                    return $found;
                }
            }
        }
        return null;
    }

    /**
     * Sanitize a comma-separated list of email addresses.
     */
    private static function sanitize_email_list(string $list): string
    {
        $emails = array_filter(array_map('sanitize_email', array_map('trim', explode(',', $list))), 'is_email');
        return implode(',', array_slice(array_unique($emails), 0, 10));
    }

    /**
     * Remove characters that could be used for mail header injection.
     */
    private static function strip_header_chars(string $value): string
    {
        return trim(str_replace(["\r", "\n", "%0a", "%0d", '<', '>'], '', $value));
    }

    /**
     * Get the client IP address.
     */
    private static function get_client_ip(): string
    {
        // Only trust REMOTE_ADDR to prevent IP spoofing via proxy headers.
        // If behind a trusted reverse proxy (e.g. Cloudflare), filter in your
        // server config or WordPress constants instead.
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';

        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }

        return '0.0.0.0';
    }
}
