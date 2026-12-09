<?php
/**
 * MCP Abilities
 *
 * Registers Nebula Forge abilities with the WordPress Abilities API
 * (WordPress 6.9+). Abilities are shown in the REST API and marked public for
 * MCP, so AI assistants connected through the WordPress MCP Adapter
 * (Claude, ChatGPT, Cursor and others) can read and triage form leads.
 * Every ability requires the manage_options capability.
 *
 * @package NebulaForgeAddon
 * @since   1.1.0
 */

namespace NebulaForgeAddon\Extensions;

use NebulaForgeAddon\Admin\Admin_Manager;
use NebulaForgeAddon\Admin\Widget_Registry;

if (!defined('ABSPATH')) {
    exit;
}

final class Mcp_Abilities
{
    public const CATEGORY = 'nebula-forge';

    /**
     * Wire up hooks when the Abilities API exists.
     */
    public static function init(): void
    {
        if (!function_exists('wp_register_ability')) {
            return;
        }

        add_action('wp_abilities_api_categories_init', [self::class, 'register_category']);
        add_action('wp_abilities_api_init', [self::class, 'register_abilities']);
    }

    /**
     * Whether the Abilities API is present.
     */
    public static function is_supported(): bool
    {
        return function_exists('wp_register_ability');
    }

    /**
     * Ability names this plugin registers.
     *
     * @return string[]
     */
    public static function ability_names(): array
    {
        return [
            'nebula-forge/list-submissions',
            'nebula-forge/get-submission',
            'nebula-forge/update-submission-status',
            'nebula-forge/analyze-submission',
            'nebula-forge/list-widgets',
        ];
    }

    public static function register_category(): void
    {
        wp_register_ability_category(self::CATEGORY, [
            'label'       => __('Nebula Forge', 'nebula-forge-addons-for-elementor'),
            'description' => __('Form leads and widgets from Nebula Forge Addons for Elementor.', 'nebula-forge-addons-for-elementor'),
        ]);
    }

    public static function can_manage(): bool
    {
        return current_user_can('manage_options');
    }

    /**
     * Shared meta: visible in REST and to the MCP Adapter.
     *
     * @param bool $readonly    Read-only ability.
     * @param bool $idempotent  Idempotent ability.
     * @return array<string, mixed>
     */
    private static function meta(bool $readonly, bool $idempotent = true): array
    {
        return [
            'show_in_rest' => true,
            'annotations'  => [
                'readonly'    => $readonly,
                'destructive' => false,
                'idempotent'  => $idempotent,
            ],
            'mcp'          => [
                'public' => true,
            ],
        ];
    }

    /**
     * Submission schema used in outputs.
     *
     * @return array<string, mixed>
     */
    private static function submission_schema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'id'         => ['type' => 'integer'],
                'form'       => ['type' => 'string'],
                'date'       => ['type' => 'string'],
                'status'     => ['type' => 'string'],
                'page_url'   => ['type' => 'string'],
                'fields'     => [
                    'type'  => 'array',
                    'items' => [
                        'type'       => 'object',
                        'properties' => [
                            'label' => ['type' => 'string'],
                            'value' => ['type' => 'string'],
                        ],
                    ],
                ],
                'ai_insight' => ['type' => ['object', 'null']],
            ],
        ];
    }

    public static function register_abilities(): void
    {
        wp_register_ability('nebula-forge/list-submissions', [
            'label'               => __('List form submissions', 'nebula-forge-addons-for-elementor'),
            'description'         => __('Lists recent Nebula Forge form submissions (leads), newest first, with their fields and AI priority when available. Filter by read status or form name.', 'nebula-forge-addons-for-elementor'),
            'category'            => self::CATEGORY,
            'input_schema'        => [
                'type'                 => 'object',
                'properties'           => [
                    'limit'  => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 10, 'description' => 'How many submissions to return (1-50).'],
                    'status' => ['type' => 'string', 'enum' => ['any', 'unread', 'read'], 'default' => 'any'],
                    'form'   => ['type' => 'string', 'description' => 'Only submissions from this form name.'],
                ],
                'additionalProperties' => false,
                'default'              => [],
            ],
            'output_schema'       => [
                'type'  => 'array',
                'items' => self::submission_schema(),
            ],
            'execute_callback'    => [self::class, 'list_submissions'],
            'permission_callback' => [self::class, 'can_manage'],
            'meta'                => self::meta(true),
        ]);

        wp_register_ability('nebula-forge/get-submission', [
            'label'               => __('Get a form submission', 'nebula-forge-addons-for-elementor'),
            'description'         => __('Returns one Nebula Forge form submission with all fields, the page it came from and its AI insight.', 'nebula-forge-addons-for-elementor'),
            'category'            => self::CATEGORY,
            'input_schema'        => [
                'type'                 => 'object',
                'properties'           => [
                    'id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Submission ID.'],
                ],
                'required'             => ['id'],
                'additionalProperties' => false,
            ],
            'output_schema'       => self::submission_schema(),
            'execute_callback'    => [self::class, 'get_submission'],
            'permission_callback' => [self::class, 'can_manage'],
            'meta'                => self::meta(true),
        ]);

        wp_register_ability('nebula-forge/update-submission-status', [
            'label'               => __('Mark a submission read or unread', 'nebula-forge-addons-for-elementor'),
            'description'         => __('Marks a Nebula Forge form submission as read or unread. Does not delete anything.', 'nebula-forge-addons-for-elementor'),
            'category'            => self::CATEGORY,
            'input_schema'        => [
                'type'                 => 'object',
                'properties'           => [
                    'id'     => ['type' => 'integer', 'minimum' => 1],
                    'status' => ['type' => 'string', 'enum' => ['read', 'unread']],
                ],
                'required'             => ['id', 'status'],
                'additionalProperties' => false,
            ],
            'output_schema'       => self::submission_schema(),
            'execute_callback'    => [self::class, 'update_submission_status'],
            'permission_callback' => [self::class, 'can_manage'],
            'meta'                => self::meta(false),
        ]);

        wp_register_ability('nebula-forge/analyze-submission', [
            'label'               => __('Analyze a submission with AI', 'nebula-forge-addons-for-elementor'),
            'description'         => __('Generates (or refreshes) the AI insight for a submission: summary, intent, priority and a suggested reply. Needs an AI provider connected in WordPress.', 'nebula-forge-addons-for-elementor'),
            'category'            => self::CATEGORY,
            'input_schema'        => [
                'type'                 => 'object',
                'properties'           => [
                    'id' => ['type' => 'integer', 'minimum' => 1],
                ],
                'required'             => ['id'],
                'additionalProperties' => false,
            ],
            'output_schema'       => self::submission_schema(),
            'execute_callback'    => [self::class, 'analyze_submission'],
            'permission_callback' => [self::class, 'can_manage'],
            'meta'                => self::meta(false, false),
        ]);

        wp_register_ability('nebula-forge/list-widgets', [
            'label'               => __('List Nebula Forge widgets', 'nebula-forge-addons-for-elementor'),
            'description'         => __('Lists every Nebula Forge Elementor widget with its description and whether it is enabled on this site.', 'nebula-forge-addons-for-elementor'),
            'category'            => self::CATEGORY,
            'input_schema'        => [
                'type'                 => 'object',
                'properties'           => (object) [],
                'additionalProperties' => false,
                'default'              => [],
            ],
            'output_schema'       => [
                'type'  => 'array',
                'items' => [
                    'type'       => 'object',
                    'properties' => [
                        'key'         => ['type' => 'string'],
                        'label'       => ['type' => 'string'],
                        'description' => ['type' => 'string'],
                        'enabled'     => ['type' => 'boolean'],
                    ],
                ],
            ],
            'execute_callback'    => [self::class, 'list_widgets'],
            'permission_callback' => [self::class, 'can_manage'],
            'meta'                => self::meta(true),
        ]);
    }

    /**
     * @param array<string, mixed> $input Input.
     * @return array<int, array<string, mixed>>
     */
    public static function list_submissions($input = []): array
    {
        $input  = is_array($input) ? $input : [];
        $limit  = max(1, min(50, (int) ($input['limit'] ?? 10)));
        $status = $input['status'] ?? 'any';

        $meta_query = [];
        if ($status === 'read' || $status === 'unread') {
            $meta_query[] = ['key' => '_nfa_form_status', 'value' => $status];
        }
        if (!empty($input['form'])) {
            $meta_query[] = ['key' => '_nfa_form_name', 'value' => sanitize_text_field($input['form'])];
        }

        $query = new \WP_Query([
            'post_type'      => Form_Handler::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'no_found_rows'  => true,
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small admin-only result set.
            'meta_query'     => $meta_query,
        ]);

        return array_map([self::class, 'format_submission'], $query->posts);
    }

    /**
     * @param array<string, mixed> $input Input.
     * @return array<string, mixed>|\WP_Error
     */
    public static function get_submission($input = [])
    {
        $post = self::find_submission($input);
        return is_wp_error($post) ? $post : self::format_submission($post);
    }

    /**
     * @param array<string, mixed> $input Input.
     * @return array<string, mixed>|\WP_Error
     */
    public static function update_submission_status($input = [])
    {
        $post = self::find_submission($input);
        if (is_wp_error($post)) {
            return $post;
        }

        $status = ($input['status'] ?? '') === 'unread' ? 'unread' : 'read';
        update_post_meta($post->ID, '_nfa_form_status', $status);

        return self::format_submission($post);
    }

    /**
     * @param array<string, mixed> $input Input.
     * @return array<string, mixed>|\WP_Error
     */
    public static function analyze_submission($input = [])
    {
        $post = self::find_submission($input);
        if (is_wp_error($post)) {
            return $post;
        }

        if (!Ai_Assistant::is_available()) {
            return new \WP_Error('nfa_ai_unavailable', __('No AI provider is connected. Connect one under Settings > Connectors (WordPress 7.0+).', 'nebula-forge-addons-for-elementor'));
        }

        if (Ai_Assistant::generate_lead_insight($post->ID) === null) {
            return new \WP_Error('nfa_ai_failed', __('The AI provider did not return an insight. Please try again.', 'nebula-forge-addons-for-elementor'));
        }

        return self::format_submission($post);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function list_widgets($input = []): array
    {
        $enabled = Admin_Manager::get_enabled_widgets();
        $out     = [];

        foreach (Widget_Registry::get_available_widgets() as $key => $widget) {
            $out[] = [
                'key'         => $key,
                'label'       => wp_strip_all_tags($widget['label']),
                'description' => wp_strip_all_tags($widget['description']),
                'enabled'     => in_array($key, $enabled, true),
            ];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $input Input with id.
     * @return \WP_Post|\WP_Error
     */
    private static function find_submission($input)
    {
        $id   = is_array($input) ? absint($input['id'] ?? 0) : 0;
        $post = $id ? get_post($id) : null;

        if (!$post || $post->post_type !== Form_Handler::POST_TYPE) {
            return new \WP_Error('nfa_not_found', __('Submission not found.', 'nebula-forge-addons-for-elementor'));
        }

        return $post;
    }

    /**
     * @return array<string, mixed>
     */
    private static function format_submission(\WP_Post $post): array
    {
        $fields = get_post_meta($post->ID, '_nfa_form_data', true);
        $clean  = [];
        if (is_array($fields)) {
            foreach ($fields as $field) {
                if (isset($field['label'], $field['value'])) {
                    $clean[] = ['label' => (string) $field['label'], 'value' => (string) $field['value']];
                }
            }
        }

        return [
            'id'         => $post->ID,
            'form'       => (string) get_post_meta($post->ID, '_nfa_form_name', true),
            'date'       => get_post_time('c', true, $post),
            'status'     => (string) (get_post_meta($post->ID, '_nfa_form_status', true) ?: 'unread'),
            'page_url'   => (string) get_post_meta($post->ID, '_nfa_form_page', true),
            'fields'     => $clean,
            'ai_insight' => Ai_Assistant::get_insight($post->ID),
        ];
    }
}
