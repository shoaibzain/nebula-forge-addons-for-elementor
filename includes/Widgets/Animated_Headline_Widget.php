<?php
/**
 * Animated Headline Widget
 *
 * Headline with rotating words (typing, slide or fade) or a hand-drawn
 * highlight. The full sentence stays in the HTML for search engines and
 * screen readers.
 *
 * @package NebulaForgeAddon
 * @since   1.1.0
 */

namespace NebulaForgeAddon\Widgets;

if (!defined('ABSPATH')) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

class Animated_Headline_Widget extends Widget_Base
{
    public function get_name(): string
    {
        return 'nfa-animated-headline';
    }

    public function get_title(): string
    {
        return esc_html__('Animated Headline', 'nebula-forge-addons-for-elementor');
    }

    public function get_icon(): string
    {
        return 'eicon-animated-headline';
    }

    public function get_categories(): array
    {
        return ['nebula-forge'];
    }

    public function get_keywords(): array
    {
        return ['headline', 'heading', 'animated', 'typing', 'rotating', 'highlight', 'title'];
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
            'label' => esc_html__('Headline', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('effect', [
            'label'   => esc_html__('Effect', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'typing',
            'options' => [
                'typing'    => esc_html__('Typing', 'nebula-forge-addons-for-elementor'),
                'slide'     => esc_html__('Slide up', 'nebula-forge-addons-for-elementor'),
                'fade'      => esc_html__('Fade', 'nebula-forge-addons-for-elementor'),
                'highlight' => esc_html__('Marker highlight (no rotation)', 'nebula-forge-addons-for-elementor'),
                'underline' => esc_html__('Hand-drawn underline (no rotation)', 'nebula-forge-addons-for-elementor'),
            ],
        ]);

        $this->add_control('before', [
            'label'       => esc_html__('Before Text', 'nebula-forge-addons-for-elementor'),
            'type'        => Controls_Manager::TEXT,
            'default'     => esc_html__('Websites that', 'nebula-forge-addons-for-elementor'),
            'label_block' => true,
            'dynamic'     => ['active' => true],
        ]);

        $this->add_control('words', [
            'label'       => esc_html__('Animated Words', 'nebula-forge-addons-for-elementor'),
            'type'        => Controls_Manager::TEXTAREA,
            'default'     => "win customers\nbuild trust\ngrow sales",
            'description' => esc_html__('One per line. Highlight and underline effects use the first line.', 'nebula-forge-addons-for-elementor'),
            'rows'        => 4,
        ]);

        $this->add_control('after', [
            'label'       => esc_html__('After Text', 'nebula-forge-addons-for-elementor'),
            'type'        => Controls_Manager::TEXT,
            'default'     => '',
            'label_block' => true,
            'dynamic'     => ['active' => true],
        ]);

        $this->add_control('tag', [
            'label'   => esc_html__('HTML Tag', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'h2',
            'options' => ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'div' => 'div', 'p' => 'p'],
        ]);

        $this->add_control('delay', [
            'label'     => esc_html__('Time per Word (ms)', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::NUMBER,
            'min'       => 1000,
            'max'       => 10000,
            'step'      => 100,
            'default'   => 2500,
            'condition' => ['effect' => ['typing', 'slide', 'fade']],
        ]);

        $this->add_responsive_control('align', [
            'label'     => esc_html__('Alignment', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::CHOOSE,
            'options'   => [
                'left'   => ['title' => esc_html__('Left', 'nebula-forge-addons-for-elementor'), 'icon' => 'eicon-text-align-left'],
                'center' => ['title' => esc_html__('Center', 'nebula-forge-addons-for-elementor'), 'icon' => 'eicon-text-align-center'],
                'right'  => ['title' => esc_html__('Right', 'nebula-forge-addons-for-elementor'), 'icon' => 'eicon-text-align-right'],
            ],
            'selectors' => ['{{WRAPPER}} .nfa-headline' => 'text-align: {{VALUE}};'],
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_style', [
            'label' => esc_html__('Headline', 'nebula-forge-addons-for-elementor'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('color', [
            'label'     => esc_html__('Text Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#131313',
            'selectors' => ['{{WRAPPER}} .nfa-headline' => 'color: {{VALUE}};'],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'typography',
            'selector' => '{{WRAPPER}} .nfa-headline',
        ]);

        $this->add_control('word_heading', [
            'label'     => esc_html__('Animated Words', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::HEADING,
            'separator' => 'before',
        ]);

        $this->add_control('word_color', [
            'label'     => esc_html__('Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#2146f3',
            'selectors' => ['{{WRAPPER}} .nfa-headline__dynamic' => 'color: {{VALUE}};'],
        ]);

        $this->add_control('mark_color', [
            'label'     => esc_html__('Highlight / Underline Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#ffd84d',
            'selectors' => ['{{WRAPPER}} .nfa-headline' => '--nfa-mark: {{VALUE}};'],
            'condition' => ['effect' => ['highlight', 'underline', 'typing']],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'word_typography',
            'selector' => '{{WRAPPER}} .nfa-headline__dynamic',
        ]);

        $this->end_controls_section();
    }

    protected function render(): void
    {
        $s       = $this->get_settings_for_display();
        $effect  = in_array($s['effect'] ?? '', ['typing', 'slide', 'fade', 'highlight', 'underline'], true) ? $s['effect'] : 'typing';
        $tag     = in_array($s['tag'] ?? 'h2', ['h1', 'h2', 'h3', 'h4', 'div', 'p'], true) ? $s['tag'] : 'h2';
        $words   = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($s['words'] ?? '')))));
        $first   = $words[0] ?? '';
        $rotates = in_array($effect, ['typing', 'slide', 'fade'], true) && count($words) > 1;
        $delay   = max(1000, min(10000, (int) ($s['delay'] ?? 2500)));

        $data = $rotates ? wp_json_encode(['words' => $words, 'effect' => $effect, 'delay' => $delay]) : '';
        ?>
        <<?php echo esc_attr($tag); ?> class="nfa-headline nfa-headline--<?php echo esc_attr($effect); ?>"<?php echo $data ? ' data-nfa-headline="' . esc_attr($data) . '"' : ''; ?>>
            <?php if (!empty($s['before'])) : ?>
                <span class="nfa-headline__plain"><?php echo esc_html($s['before']); ?></span>
            <?php endif; ?>
            <?php if ($first !== '') : ?>
                <span class="nfa-headline__dynamic-wrap">
                    <?php if ($rotates) : ?>
                        <span class="screen-reader-text"><?php echo esc_html(implode(', ', $words)); ?></span>
                    <?php endif; ?>
                    <span class="nfa-headline__dynamic"<?php echo $rotates ? ' aria-hidden="true"' : ''; ?>><?php echo esc_html($first); ?></span>
                    <?php if ($effect === 'underline') : ?>
                        <svg class="nfa-headline__scribble" viewBox="0 0 500 40" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M6 28c60-14 150-22 236-18 70 3 140 8 250 3" fill="none" stroke="currentColor" stroke-width="7" stroke-linecap="round"/></svg>
                    <?php endif; ?>
                </span>
            <?php endif; ?>
            <?php if (!empty($s['after'])) : ?>
                <span class="nfa-headline__plain"><?php echo esc_html($s['after']); ?></span>
            <?php endif; ?>
        </<?php echo esc_attr($tag); ?>>
        <?php
    }
}
