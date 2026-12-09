<?php
/**
 * AI Chat Assistant Widget
 *
 * A chat window (inline or floating bubble) that answers visitor questions
 * using the site's own content and the business knowledge saved under
 * Nebula Forge > AI & MCP.
 *
 * @package NebulaForgeAddon
 * @since   1.1.0
 */

namespace NebulaForgeAddon\Widgets;

if (!defined('ABSPATH')) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;
use NebulaForgeAddon\Admin\Admin_Manager;
use NebulaForgeAddon\Extensions\Ai_Assistant;

class Ai_Chat_Widget extends Widget_Base
{
    public function get_name(): string
    {
        return 'nfa-ai-chat';
    }

    public function get_title(): string
    {
        return esc_html__('AI Chat Assistant', 'nebula-forge-addons-for-elementor');
    }

    public function get_icon(): string
    {
        return 'eicon-commenting-o';
    }

    public function get_categories(): array
    {
        return ['nebula-forge'];
    }

    public function get_keywords(): array
    {
        return ['ai', 'chat', 'chatbot', 'assistant', 'support', 'faq', 'claude', 'gpt'];
    }

    public function get_style_depends(): array
    {
        return ['nebula-forge-modern'];
    }

    public function get_script_depends(): array
    {
        return ['nebula-forge-modern'];
    }

    protected function register_controls(): void
    {
        $this->start_controls_section('section_content', [
            'label' => esc_html__('Assistant', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('ai_notice', [
            'type'            => Controls_Manager::RAW_HTML,
            'raw'             => esc_html__('Answers come from your published pages and the business knowledge under Nebula Forge > AI & MCP. Connect an AI provider in Settings > Connectors (WordPress 7.0+).', 'nebula-forge-addons-for-elementor'),
            'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
        ]);

        $this->add_control('display', [
            'label'   => esc_html__('Display', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'inline',
            'options' => [
                'inline'   => esc_html__('Inline chat window', 'nebula-forge-addons-for-elementor'),
                'floating' => esc_html__('Floating bubble', 'nebula-forge-addons-for-elementor'),
            ],
        ]);

        $this->add_control('position', [
            'label'     => esc_html__('Bubble Position', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::SELECT,
            'default'   => 'right',
            'options'   => [
                'right' => esc_html__('Bottom right', 'nebula-forge-addons-for-elementor'),
                'left'  => esc_html__('Bottom left', 'nebula-forge-addons-for-elementor'),
            ],
            'condition' => ['display' => 'floating'],
        ]);

        $this->add_control('bubble_label', [
            'label'     => esc_html__('Bubble Label', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::TEXT,
            'default'   => esc_html__('Questions? Ask us', 'nebula-forge-addons-for-elementor'),
            'condition' => ['display' => 'floating'],
        ]);

        $this->add_control('title', [
            'label'   => esc_html__('Header Title', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::TEXT,
            'default' => esc_html__('Ask us anything', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('subtitle', [
            'label'   => esc_html__('Header Subtitle', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::TEXT,
            'default' => esc_html__('Usually replies in a few seconds', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('greeting', [
            'label'   => esc_html__('Welcome Message', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::TEXTAREA,
            'default' => esc_html__('Hi there! I can help with our services, prices, opening hours and bookings. What would you like to know?', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('placeholder', [
            'label'   => esc_html__('Input Placeholder', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::TEXT,
            'default' => esc_html__('Type your question…', 'nebula-forge-addons-for-elementor'),
        ]);

        $repeater = new Repeater();
        $repeater->add_control('question', [
            'label'       => esc_html__('Question', 'nebula-forge-addons-for-elementor'),
            'type'        => Controls_Manager::TEXT,
            'label_block' => true,
        ]);

        $this->add_control('suggestions', [
            'label'       => esc_html__('Suggested Questions', 'nebula-forge-addons-for-elementor'),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ question }}}',
            'default'     => [
                ['question' => esc_html__('What services do you offer?', 'nebula-forge-addons-for-elementor')],
                ['question' => esc_html__('How much does it cost?', 'nebula-forge-addons-for-elementor')],
                ['question' => esc_html__('How can I contact you?', 'nebula-forge-addons-for-elementor')],
            ],
        ]);

        $this->add_control('fallback_text', [
            'label'       => esc_html__('Offline Message', 'nebula-forge-addons-for-elementor'),
            'type'        => Controls_Manager::TEXTAREA,
            'default'     => esc_html__('Our assistant is offline right now. Please use the contact form and we will get back to you soon.', 'nebula-forge-addons-for-elementor'),
            'description' => esc_html__('Shown when no AI provider is connected or the assistant is turned off.', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('disclaimer', [
            'label'   => esc_html__('Footer Note', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::TEXT,
            'default' => esc_html__('AI answers can be wrong. Please check important details with us.', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->end_controls_section();

        /* ── Style ─────────────────────────────────────── */
        $this->start_controls_section('section_style', [
            'label' => esc_html__('Chat Window', 'nebula-forge-addons-for-elementor'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('accent', [
            'label'     => esc_html__('Accent Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#2146f3',
            'selectors' => ['{{WRAPPER}} .nfa-ai-chat' => '--nfa-chat-accent: {{VALUE}};'],
        ]);

        $this->add_control('surface', [
            'label'     => esc_html__('Window Background', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#ffffff',
            'selectors' => ['{{WRAPPER}} .nfa-ai-chat' => '--nfa-chat-surface: {{VALUE}};'],
        ]);

        $this->add_control('bot_bubble', [
            'label'     => esc_html__('Assistant Bubble', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#f1f3f8',
            'selectors' => ['{{WRAPPER}} .nfa-ai-chat' => '--nfa-chat-bot: {{VALUE}};'],
        ]);

        $this->add_control('text_color', [
            'label'     => esc_html__('Text Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#131313',
            'selectors' => ['{{WRAPPER}} .nfa-ai-chat' => '--nfa-chat-text: {{VALUE}};'],
        ]);

        $this->add_responsive_control('height', [
            'label'      => esc_html__('Message Area Height', 'nebula-forge-addons-for-elementor'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px', 'vh'],
            'range'      => ['px' => ['min' => 200, 'max' => 800], 'vh' => ['min' => 20, 'max' => 80]],
            'default'    => ['size' => 360, 'unit' => 'px'],
            'selectors'  => ['{{WRAPPER}} .nfa-ai-chat__log' => 'height: {{SIZE}}{{UNIT}};'],
        ]);

        $this->add_responsive_control('radius', [
            'label'      => esc_html__('Corner Radius', 'nebula-forge-addons-for-elementor'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => ['px' => ['min' => 0, 'max' => 32]],
            'default'    => ['size' => 18, 'unit' => 'px'],
            'selectors'  => ['{{WRAPPER}} .nfa-ai-chat' => '--nfa-chat-radius: {{SIZE}}{{UNIT}};'],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'message_typography',
            'label'    => esc_html__('Message Typography', 'nebula-forge-addons-for-elementor'),
            'selector' => '{{WRAPPER}} .nfa-ai-chat__msg',
        ]);

        $this->add_group_control(Group_Control_Box_Shadow::get_type(), [
            'name'     => 'window_shadow',
            'selector' => '{{WRAPPER}} .nfa-ai-chat__window',
        ]);

        $this->end_controls_section();
    }

    protected function render(): void
    {
        $s        = $this->get_settings_for_display();
        $display  = ($s['display'] ?? 'inline') === 'floating' ? 'floating' : 'inline';
        $position = ($s['position'] ?? 'right') === 'left' ? 'left' : 'right';
        $id       = 'nfa-ai-chat-' . $this->get_id();

        $enabled_ext = in_array('ai_assistant', Admin_Manager::get_enabled_extensions(), true);
        $settings    = Ai_Assistant::get_settings();
        $online      = $enabled_ext && !empty($settings['chat_enabled']) && Ai_Assistant::is_available();

        $suggestions = [];
        foreach ((array) ($s['suggestions'] ?? []) as $item) {
            if (!empty($item['question'])) {
                $suggestions[] = $item['question'];
            }
        }

        $config = [
            'endpoint' => esc_url_raw(rest_url(Ai_Assistant::REST_NAMESPACE . '/chat')),
            'online'   => $online,
            'offline'  => (string) ($s['fallback_text'] ?? ''),
            'error'    => __('Sorry, something went wrong. Please try again.', 'nebula-forge-addons-for-elementor'),
            'thinking' => __('Typing…', 'nebula-forge-addons-for-elementor'),
        ];

        $classes = 'nfa-ai-chat nfa-ai-chat--' . $display;
        if ($display === 'floating') {
            $classes .= ' nfa-ai-chat--' . $position;
        }
        ?>
        <div class="<?php echo esc_attr($classes); ?>" data-nfa-ai-chat="<?php echo esc_attr(wp_json_encode($config)); ?>">
            <?php if ($display === 'floating') : ?>
                <button type="button" class="nfa-ai-chat__launcher" aria-expanded="false" aria-controls="<?php echo esc_attr($id); ?>">
                    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M4 4h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-5 4v-4H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm3 6.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm5 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm5 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z" transform="translate(0 1.5)"/></svg>
                    <?php if (!empty($s['bubble_label'])) : ?>
                        <span><?php echo esc_html($s['bubble_label']); ?></span>
                    <?php endif; ?>
                </button>
            <?php endif; ?>

            <section id="<?php echo esc_attr($id); ?>" class="nfa-ai-chat__window" aria-label="<?php echo esc_attr($s['title'] ?: __('Chat', 'nebula-forge-addons-for-elementor')); ?>" <?php echo $display === 'floating' ? 'hidden' : ''; ?>>
                <header class="nfa-ai-chat__header">
                    <span class="nfa-ai-chat__avatar" aria-hidden="true"><?php echo esc_html(mb_substr((string) $settings['assistant_name'], 0, 1)); ?></span>
                    <span class="nfa-ai-chat__heading">
                        <strong><?php echo esc_html($s['title'] ?? ''); ?></strong>
                        <?php if (!empty($s['subtitle'])) : ?>
                            <small><span class="nfa-ai-chat__dot<?php echo $online ? ' is-online' : ''; ?>"></span><?php echo esc_html($s['subtitle']); ?></small>
                        <?php endif; ?>
                    </span>
                    <?php if ($display === 'floating') : ?>
                        <button type="button" class="nfa-ai-chat__close" aria-label="<?php esc_attr_e('Close chat', 'nebula-forge-addons-for-elementor'); ?>">&times;</button>
                    <?php endif; ?>
                </header>

                <div class="nfa-ai-chat__log" role="log" aria-live="polite">
                    <?php if (!empty($s['greeting'])) : ?>
                        <div class="nfa-ai-chat__msg nfa-ai-chat__msg--bot"><?php echo esc_html($s['greeting']); ?></div>
                    <?php endif; ?>
                    <?php if (!$online) : ?>
                        <div class="nfa-ai-chat__msg nfa-ai-chat__msg--bot nfa-ai-chat__msg--notice"><?php echo esc_html($s['fallback_text'] ?? ''); ?></div>
                    <?php endif; ?>
                </div>

                <?php if ($online && $suggestions) : ?>
                    <div class="nfa-ai-chat__suggestions">
                        <?php foreach ($suggestions as $q) : ?>
                            <button type="button" class="nfa-ai-chat__chip"><?php echo esc_html($q); ?></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form class="nfa-ai-chat__form">
                    <label class="screen-reader-text" for="<?php echo esc_attr($id); ?>-input"><?php esc_html_e('Your message', 'nebula-forge-addons-for-elementor'); ?></label>
                    <input id="<?php echo esc_attr($id); ?>-input" type="text" maxlength="1000" autocomplete="off" placeholder="<?php echo esc_attr($s['placeholder'] ?? ''); ?>" <?php disabled(!$online); ?> />
                    <button type="submit" aria-label="<?php esc_attr_e('Send', 'nebula-forge-addons-for-elementor'); ?>" <?php disabled(!$online); ?>>
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M3.4 20.4 21 12 3.4 3.6 3.4 10l12.6 2-12.6 2z"/></svg>
                    </button>
                </form>

                <?php if (!empty($s['disclaimer'])) : ?>
                    <p class="nfa-ai-chat__note"><?php echo esc_html($s['disclaimer']); ?></p>
                <?php endif; ?>
            </section>
        </div>
        <?php
    }
}
