<?php
/**
 * AI & MCP admin page.
 *
 * @package NebulaForgeAddon
 * @since   1.1.0
 */

namespace NebulaForgeAddon\Admin;

use NebulaForgeAddon\Extensions\Ai_Assistant;
use NebulaForgeAddon\Extensions\Form_Handler;
use NebulaForgeAddon\Extensions\Mcp_Abilities;

if (!defined('ABSPATH')) {
    exit;
}

final class Ai_Page
{
    private const GROUP = 'nfa_ai_settings_group';

    public static function register_settings(): void
    {
        register_setting(self::GROUP, Ai_Assistant::OPTION, [
            'type'              => 'array',
            'sanitize_callback' => static function ($input) {
                return Ai_Assistant::sanitize_settings(is_array($input) ? $input : []);
            },
            'default'           => Ai_Assistant::defaults(),
            'show_in_rest'      => false,
        ]);
    }

    /**
     * Analyze a single submission on demand (from the Submissions screen).
     */
    public static function handle_analyze(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', 'nebula-forge-addons-for-elementor'));
        }

        $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
        check_admin_referer('nfa_ai_analyze_' . $id);

        $ok = $id && get_post_type($id) === Form_Handler::POST_TYPE && Ai_Assistant::generate_lead_insight($id) !== null;

        wp_safe_redirect(add_query_arg([
            'page'       => Admin_Manager::MENU_SLUG_SUBMISSIONS,
            'view'       => $id,
            'nfa_ai'     => $ok ? 'done' : 'failed',
        ], admin_url('admin.php')));
        exit;
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'nebula-forge-addons-for-elementor'));
        }

        $settings      = Ai_Assistant::get_settings();
        $has_client    = Ai_Assistant::has_ai_client();
        $available     = $has_client && Ai_Assistant::is_available();
        $extensions    = Admin_Manager::get_enabled_extensions();
        $ai_on         = in_array('ai_assistant', $extensions, true);
        $mcp_on        = in_array('mcp_abilities', $extensions, true);
        $abilities_ok  = Mcp_Abilities::is_supported();
        $connectors    = admin_url('options-connectors.php');
        $name          = Ai_Assistant::OPTION;
        ?>
        <div class="wrap nf-admin-wrap">
            <div class="nf-admin-header nf-admin-header--compact">
                <div class="nf-admin-header__content">
                    <h1>
                        <span class="dashicons dashicons-format-chat"></span>
                        <?php esc_html_e('AI & MCP', 'nebula-forge-addons-for-elementor'); ?>
                    </h1>
                    <p class="nf-admin-header__tagline">
                        <?php esc_html_e('Answer visitor questions around the clock, see which leads matter most, and let your AI tools work with your site.', 'nebula-forge-addons-for-elementor'); ?>
                    </p>
                </div>
            </div>

            <?php Ui_Helper::render_tabs(Admin_Manager::MENU_SLUG_AI); ?>

            <div class="nf-admin-content">
                <div class="nf-card">
                    <h3 class="nf-card__title">
                        <span class="dashicons dashicons-admin-plugins"></span>
                        <?php esc_html_e('Status', 'nebula-forge-addons-for-elementor'); ?>
                    </h3>
                    <ul class="nfa-ai-status">
                        <li class="<?php echo esc_attr($available ? 'is-ok' : 'is-warn'); ?>">
                            <strong><?php esc_html_e('AI provider', 'nebula-forge-addons-for-elementor'); ?>:</strong>
                            <?php
                            if ($available) {
                                esc_html_e('Connected. The chat assistant and lead insights are ready.', 'nebula-forge-addons-for-elementor');
                            } elseif ($has_client) {
                                printf(
                                    /* translators: %s: link to the Connectors screen */
                                    esc_html__('Not connected yet. Add an API key for Anthropic (Claude), OpenAI or Google under %s.', 'nebula-forge-addons-for-elementor'),
                                    '<a href="' . esc_url($connectors) . '">' . esc_html__('Settings > Connectors', 'nebula-forge-addons-for-elementor') . '</a>'
                                );
                            } else {
                                esc_html_e('AI features need WordPress 7.0 or newer. Everything else in Nebula Forge keeps working.', 'nebula-forge-addons-for-elementor');
                            }
                            ?>
                        </li>
                        <li class="<?php echo esc_attr($ai_on ? 'is-ok' : 'is-off'); ?>">
                            <strong><?php esc_html_e('AI Assistant extension', 'nebula-forge-addons-for-elementor'); ?>:</strong>
                            <?php $ai_on ? esc_html_e('On', 'nebula-forge-addons-for-elementor') : esc_html_e('Off (turn it on under Settings > Extensions)', 'nebula-forge-addons-for-elementor'); ?>
                        </li>
                        <li class="<?php echo esc_attr($mcp_on && $abilities_ok ? 'is-ok' : 'is-off'); ?>">
                            <strong><?php esc_html_e('MCP abilities', 'nebula-forge-addons-for-elementor'); ?>:</strong>
                            <?php
                            if (!$abilities_ok) {
                                esc_html_e('Need WordPress 6.9 or newer.', 'nebula-forge-addons-for-elementor');
                            } elseif ($mcp_on) {
                                esc_html_e('On. 5 abilities registered.', 'nebula-forge-addons-for-elementor');
                            } else {
                                esc_html_e('Off (turn it on under Settings > Extensions)', 'nebula-forge-addons-for-elementor');
                            }
                            ?>
                        </li>
                    </ul>
                    <p class="description"><?php esc_html_e('Nebula Forge never stores AI API keys. WordPress keeps the connection, and you can switch providers at any time without changing your pages.', 'nebula-forge-addons-for-elementor'); ?></p>
                </div>

                <form method="post" action="options.php" class="nf-card">
                    <?php settings_fields(self::GROUP); ?>
                    <h3 class="nf-card__title">
                        <span class="dashicons dashicons-admin-generic"></span>
                        <?php esc_html_e('Chat Assistant', 'nebula-forge-addons-for-elementor'); ?>
                    </h3>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><?php esc_html_e('Enable chat', 'nebula-forge-addons-for-elementor'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr($name); ?>[chat_enabled]" value="1" <?php checked(!empty($settings['chat_enabled'])); ?> />
                                    <?php esc_html_e('Let visitors chat with the AI Chat Assistant widget', 'nebula-forge-addons-for-elementor'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="nfa-ai-name"><?php esc_html_e('Assistant name', 'nebula-forge-addons-for-elementor'); ?></label></th>
                            <td><input type="text" id="nfa-ai-name" class="regular-text" name="<?php echo esc_attr($name); ?>[assistant_name]" value="<?php echo esc_attr($settings['assistant_name']); ?>" /></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="nfa-ai-knowledge"><?php esc_html_e('Business knowledge', 'nebula-forge-addons-for-elementor'); ?></label></th>
                            <td>
                                <textarea id="nfa-ai-knowledge" class="large-text" rows="10" name="<?php echo esc_attr($name); ?>[knowledge]" placeholder="<?php esc_attr_e("We are a family-run bakery in Leeds.\nOpening hours: Tue–Sat 8am–5pm, closed Sun–Mon.\nWe deliver within 5 miles for £3.\nCustom cakes need 72 hours' notice.\nPhone: 0113 000 0000", 'nebula-forge-addons-for-elementor'); ?>"><?php echo esc_textarea($settings['knowledge']); ?></textarea>
                                <p class="description"><?php esc_html_e('Facts the assistant may use: services, prices, opening hours, delivery areas, policies, contact details. It answers only from this text and your published pages, and says so when it does not know.', 'nebula-forge-addons-for-elementor'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Use site content', 'nebula-forge-addons-for-elementor'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr($name); ?>[search_content]" value="1" <?php checked(!empty($settings['search_content'])); ?> />
                                    <?php esc_html_e('Search published pages and posts for each question and link to the best match', 'nebula-forge-addons-for-elementor'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="nfa-ai-rate"><?php esc_html_e('Messages per visitor per hour', 'nebula-forge-addons-for-elementor'); ?></label></th>
                            <td>
                                <input type="number" id="nfa-ai-rate" min="1" max="200" class="small-text" name="<?php echo esc_attr($name); ?>[rate_limit]" value="<?php echo esc_attr((string) $settings['rate_limit']); ?>" />
                                <p class="description"><?php esc_html_e('Protects your AI bill from abuse. 20 is plenty for real visitors.', 'nebula-forge-addons-for-elementor'); ?></p>
                            </td>
                        </tr>
                    </table>

                    <h3 class="nf-card__title">
                        <span class="dashicons dashicons-flag"></span>
                        <?php esc_html_e('Lead Insights', 'nebula-forge-addons-for-elementor'); ?>
                    </h3>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><?php esc_html_e('Analyze new submissions', 'nebula-forge-addons-for-elementor'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr($name); ?>[lead_insights]" value="1" <?php checked(!empty($settings['lead_insights'])); ?> />
                                    <?php esc_html_e('Add a one-line summary, intent, priority and a suggested reply to every new form submission', 'nebula-forge-addons-for-elementor'); ?>
                                </label>
                                <p class="description"><?php esc_html_e('Runs in the background after the visitor submits, so forms stay fast. Spam is marked low priority.', 'nebula-forge-addons-for-elementor'); ?></p>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button(); ?>
                </form>

                <div class="nf-card">
                    <h3 class="nf-card__title">
                        <span class="dashicons dashicons-networking"></span>
                        <?php esc_html_e('Connect Claude, ChatGPT or Cursor (MCP)', 'nebula-forge-addons-for-elementor'); ?>
                    </h3>
                    <p><?php esc_html_e('With MCP, your AI assistant can answer questions like "Which leads came in this week and which are urgent?" straight from your site.', 'nebula-forge-addons-for-elementor'); ?></p>
                    <ol>
                        <li><?php esc_html_e('Install and activate the official "MCP Adapter" plugin from the WordPress project.', 'nebula-forge-addons-for-elementor'); ?></li>
                        <li><?php esc_html_e('Create an Application Password for an administrator under Users > Profile.', 'nebula-forge-addons-for-elementor'); ?></li>
                        <li><?php esc_html_e('Add your site as an MCP server in your AI app using the MCP Adapter instructions.', 'nebula-forge-addons-for-elementor'); ?></li>
                    </ol>
                    <p><strong><?php esc_html_e('Abilities provided:', 'nebula-forge-addons-for-elementor'); ?></strong></p>
                    <ul class="nfa-ai-abilities">
                        <?php foreach (Mcp_Abilities::ability_names() as $ability) : ?>
                            <li><code><?php echo esc_html($ability); ?></code></li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="description"><?php esc_html_e('Every ability requires an administrator account. Nothing can be deleted through MCP.', 'nebula-forge-addons-for-elementor'); ?></p>
                </div>
            </div>
        </div>
        <?php
    }
}
