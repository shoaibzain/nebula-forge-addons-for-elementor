<?php
/**
 * Marquee Ticker Widget
 *
 * Endless scrolling strip of text, icons or logos. Pure CSS animation,
 * pauses on hover and stops for visitors who prefer reduced motion.
 *
 * @package NebulaForgeAddon
 * @since   1.1.0
 */

namespace NebulaForgeAddon\Widgets;

if (!defined('ABSPATH')) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Widget_Base;

class Marquee_Widget extends Widget_Base
{
    public function get_name(): string
    {
        return 'nfa-marquee';
    }

    public function get_title(): string
    {
        return esc_html__('Marquee Ticker', 'nebula-forge-addons-for-elementor');
    }

    public function get_icon(): string
    {
        return 'eicon-slider-push';
    }

    public function get_categories(): array
    {
        return ['nebula-forge'];
    }

    public function get_keywords(): array
    {
        return ['marquee', 'ticker', 'scrolling', 'logos', 'banner', 'announcement', 'infinite'];
    }

    public function get_style_depends(): array
    {
        return ['nebula-forge-modern'];
    }

    protected function register_controls(): void
    {
        $this->start_controls_section('section_items', [
            'label' => esc_html__('Items', 'nebula-forge-addons-for-elementor'),
        ]);

        $repeater = new Repeater();
        $repeater->add_control('type', [
            'label'   => esc_html__('Type', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'text',
            'options' => [
                'text'  => esc_html__('Text', 'nebula-forge-addons-for-elementor'),
                'image' => esc_html__('Image / Logo', 'nebula-forge-addons-for-elementor'),
            ],
        ]);
        $repeater->add_control('text', [
            'label'       => esc_html__('Text', 'nebula-forge-addons-for-elementor'),
            'type'        => Controls_Manager::TEXT,
            'label_block' => true,
            'default'     => esc_html__('Free delivery over $50', 'nebula-forge-addons-for-elementor'),
            'condition'   => ['type' => 'text'],
        ]);
        $repeater->add_control('icon', [
            'label'     => esc_html__('Icon', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::ICONS,
            'condition' => ['type' => 'text'],
        ]);
        $repeater->add_control('image', [
            'label'     => esc_html__('Image', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::MEDIA,
            'default'   => ['url' => Utils::get_placeholder_image_src()],
            'condition' => ['type' => 'image'],
        ]);
        $repeater->add_control('alt', [
            'label'     => esc_html__('Alt Text', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::TEXT,
            'condition' => ['type' => 'image'],
        ]);
        $repeater->add_control('link', [
            'label' => esc_html__('Link', 'nebula-forge-addons-for-elementor'),
            'type'  => Controls_Manager::URL,
        ]);

        $this->add_control('items', [
            'label'       => esc_html__('Items', 'nebula-forge-addons-for-elementor'),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ type === "image" ? (alt || "Image") : text }}}',
            'default'     => [
                ['type' => 'text', 'text' => esc_html__('Free delivery over $50', 'nebula-forge-addons-for-elementor')],
                ['type' => 'text', 'text' => esc_html__('4.9★ from 1,200+ reviews', 'nebula-forge-addons-for-elementor')],
                ['type' => 'text', 'text' => esc_html__('30-day money-back guarantee', 'nebula-forge-addons-for-elementor')],
                ['type' => 'text', 'text' => esc_html__('Support 7 days a week', 'nebula-forge-addons-for-elementor')],
            ],
        ]);

        $this->add_control('separator', [
            'label'   => esc_html__('Separator', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::TEXT,
            'default' => '✦',
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_motion', [
            'label' => esc_html__('Motion', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('direction', [
            'label'   => esc_html__('Direction', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'left',
            'options' => [
                'left'  => esc_html__('Right to left', 'nebula-forge-addons-for-elementor'),
                'right' => esc_html__('Left to right', 'nebula-forge-addons-for-elementor'),
            ],
        ]);

        $this->add_control('duration', [
            'label'     => esc_html__('Loop Duration (seconds)', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::SLIDER,
            'range'     => ['px' => ['min' => 5, 'max' => 120]],
            'default'   => ['size' => 30],
            'selectors' => ['{{WRAPPER}} .nfa-marquee' => '--nfa-marquee-duration: {{SIZE}}s;'],
        ]);

        $this->add_control('pause_hover', [
            'label'        => esc_html__('Pause on Hover', 'nebula-forge-addons-for-elementor'),
            'type'         => Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
        ]);

        $this->add_control('fade_edges', [
            'label'        => esc_html__('Fade Edges', 'nebula-forge-addons-for-elementor'),
            'type'         => Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_style', [
            'label' => esc_html__('Strip', 'nebula-forge-addons-for-elementor'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_group_control(Group_Control_Background::get_type(), [
            'name'     => 'background',
            'types'    => ['classic', 'gradient'],
            'selector' => '{{WRAPPER}} .nfa-marquee',
        ]);

        $this->add_control('text_color', [
            'label'     => esc_html__('Text Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#131313',
            'selectors' => ['{{WRAPPER}} .nfa-marquee' => 'color: {{VALUE}};'],
        ]);

        $this->add_control('separator_color', [
            'label'     => esc_html__('Separator Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#2146f3',
            'selectors' => ['{{WRAPPER}} .nfa-marquee__sep' => 'color: {{VALUE}};'],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'typography',
            'selector' => '{{WRAPPER}} .nfa-marquee__item',
        ]);

        $this->add_responsive_control('gap', [
            'label'     => esc_html__('Item Spacing', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::SLIDER,
            'range'     => ['px' => ['min' => 8, 'max' => 120]],
            'default'   => ['size' => 32, 'unit' => 'px'],
            'selectors' => ['{{WRAPPER}} .nfa-marquee' => '--nfa-marquee-gap: {{SIZE}}{{UNIT}};'],
        ]);

        $this->add_responsive_control('padding', [
            'label'      => esc_html__('Padding', 'nebula-forge-addons-for-elementor'),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em'],
            'default'    => ['top' => 16, 'right' => 0, 'bottom' => 16, 'left' => 0, 'unit' => 'px', 'isLinked' => false],
            'selectors'  => ['{{WRAPPER}} .nfa-marquee' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);

        $this->add_responsive_control('logo_height', [
            'label'     => esc_html__('Image Height', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::SLIDER,
            'range'     => ['px' => ['min' => 16, 'max' => 160]],
            'default'   => ['size' => 40, 'unit' => 'px'],
            'selectors' => ['{{WRAPPER}} .nfa-marquee__item img' => 'height: {{SIZE}}{{UNIT}};'],
        ]);

        $this->add_control('grayscale', [
            'label'        => esc_html__('Grayscale Images', 'nebula-forge-addons-for-elementor'),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'prefix_class' => 'nfa-marquee-gray-',
        ]);

        $this->end_controls_section();
    }

    /**
     * Render one copy of the item list.
     *
     * @param array<int, array<string, mixed>> $items     Items.
     * @param string                           $separator Separator.
     * @param bool                             $clone     Whether this is the hidden duplicate copy.
     */
    private function render_items(array $items, string $separator, bool $clone = false): void
    {
        foreach ($items as $item) {
            $link    = $item['link'] ?? [];
            $has_url = !empty($link['url']);
            echo '<li class="nfa-marquee__item">';

            if ($has_url) {
                $rel = [];
                if (!empty($link['is_external'])) {
                    $rel[] = 'noopener';
                }
                if (!empty($link['nofollow'])) {
                    $rel[] = 'nofollow';
                }
                printf(
                    '<a href="%s"%s%s%s>',
                    esc_url($link['url']),
                    !empty($link['is_external']) ? ' target="_blank"' : '',
                    $rel ? ' rel="' . esc_attr(implode(' ', $rel)) . '"' : '',
                    $clone ? ' tabindex="-1"' : ''
                );
            }

            if (($item['type'] ?? 'text') === 'image') {
                $url = $item['image']['url'] ?? '';
                if ($url) {
                    printf('<img src="%s" alt="%s" loading="lazy" decoding="async" />', esc_url($url), esc_attr($item['alt'] ?? ''));
                }
            } else {
                if (!empty($item['icon']['value'])) {
                    echo '<span class="nfa-marquee__icon">';
                    Icons_Manager::render_icon($item['icon'], ['aria-hidden' => 'true']);
                    echo '</span>';
                }
                echo '<span>' . esc_html($item['text'] ?? '') . '</span>';
            }

            if ($has_url) {
                echo '</a>';
            }
            echo '</li>';

            if ($separator !== '') {
                echo '<li class="nfa-marquee__sep" aria-hidden="true">' . esc_html($separator) . '</li>';
            }
        }
    }

    protected function render(): void
    {
        $s     = $this->get_settings_for_display();
        $items = array_values(array_filter((array) ($s['items'] ?? []), static function ($item) {
            return ($item['type'] ?? 'text') === 'image' ? !empty($item['image']['url']) : trim((string) ($item['text'] ?? '')) !== '';
        }));

        if (!$items) {
            return;
        }

        $classes = ['nfa-marquee', 'nfa-marquee--' . (($s['direction'] ?? 'left') === 'right' ? 'right' : 'left')];
        if (($s['pause_hover'] ?? '') === 'yes') {
            $classes[] = 'nfa-marquee--pause';
        }
        if (($s['fade_edges'] ?? '') === 'yes') {
            $classes[] = 'nfa-marquee--fade';
        }
        $separator = (string) ($s['separator'] ?? '');
        ?>
        <div class="<?php echo esc_attr(implode(' ', $classes)); ?>">
            <div class="nfa-marquee__track">
                <ul class="nfa-marquee__list">
                    <?php $this->render_items($items, $separator); ?>
                </ul>
                <ul class="nfa-marquee__list" aria-hidden="true">
                    <?php $this->render_items($items, $separator, true); ?>
                </ul>
            </div>
        </div>
        <?php
    }
}
