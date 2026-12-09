<?php
/**
 * Comparison Table Widget
 *
 * "Us vs. them" or plan comparison table with ticks, crosses or text,
 * a highlighted column and a call-to-action. Stays readable on phones.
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
use Elementor\Repeater;
use Elementor\Widget_Base;

class Comparison_Table_Widget extends Widget_Base
{
    private const MAX_COLUMNS = 4;

    public function get_name(): string
    {
        return 'nfa-comparison-table';
    }

    public function get_title(): string
    {
        return esc_html__('Comparison Table', 'nebula-forge-addons-for-elementor');
    }

    public function get_icon(): string
    {
        return 'eicon-table';
    }

    public function get_categories(): array
    {
        return ['nebula-forge'];
    }

    public function get_keywords(): array
    {
        return ['comparison', 'compare', 'table', 'versus', 'vs', 'pricing', 'features', 'plans'];
    }

    public function get_style_depends(): array
    {
        return ['nebula-forge-modern'];
    }

    protected function register_controls(): void
    {
        $this->start_controls_section('section_columns', [
            'label' => esc_html__('Columns', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('feature_heading', [
            'label'   => esc_html__('First Column Heading', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::TEXT,
            'default' => esc_html__('What you get', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('columns', [
            'label'   => esc_html__('Number of Columns', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::SELECT,
            'default' => '3',
            'options' => ['2' => '2', '3' => '3', '4' => '4'],
        ]);

        $defaults = [
            1 => esc_html__('Us', 'nebula-forge-addons-for-elementor'),
            2 => esc_html__('Typical agency', 'nebula-forge-addons-for-elementor'),
            3 => esc_html__('DIY builder', 'nebula-forge-addons-for-elementor'),
            4 => esc_html__('Freelancer', 'nebula-forge-addons-for-elementor'),
        ];

        for ($i = 1; $i <= self::MAX_COLUMNS; $i++) {
            $condition = $i > 2 ? ['columns' => array_map('strval', range($i, self::MAX_COLUMNS))] : [];
            $this->add_control('col_' . $i . '_title', [
                /* translators: %d: column number */
                'label'     => sprintf(esc_html__('Column %d Title', 'nebula-forge-addons-for-elementor'), $i),
                'type'      => Controls_Manager::TEXT,
                'default'   => $defaults[$i],
                'separator' => 'before',
                'condition' => $condition,
            ]);
            $this->add_control('col_' . $i . '_note', [
                /* translators: %d: column number */
                'label'     => sprintf(esc_html__('Column %d Subtitle', 'nebula-forge-addons-for-elementor'), $i),
                'type'      => Controls_Manager::TEXT,
                'default'   => $i === 1 ? esc_html__('From $49/mo', 'nebula-forge-addons-for-elementor') : '',
                'condition' => $condition,
            ]);
        }

        $this->add_control('highlight', [
            'label'     => esc_html__('Highlighted Column', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::SELECT,
            'default'   => '1',
            'separator' => 'before',
            'options'   => [
                '0' => esc_html__('None', 'nebula-forge-addons-for-elementor'),
                '1' => '1', '2' => '2', '3' => '3', '4' => '4',
            ],
        ]);

        $this->add_control('badge', [
            'label'     => esc_html__('Highlight Badge', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::TEXT,
            'default'   => esc_html__('Best value', 'nebula-forge-addons-for-elementor'),
            'condition' => ['highlight!' => '0'],
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_rows', [
            'label' => esc_html__('Rows', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('values_help', [
            'type'            => Controls_Manager::RAW_HTML,
            'raw'             => esc_html__('In each cell type "yes" for a tick, "no" for a cross, "partial" for a dash, or any other text.', 'nebula-forge-addons-for-elementor'),
            'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
        ]);

        $repeater = new Repeater();
        $repeater->add_control('feature', [
            'label'       => esc_html__('Feature', 'nebula-forge-addons-for-elementor'),
            'type'        => Controls_Manager::TEXT,
            'label_block' => true,
        ]);
        $repeater->add_control('tip', [
            'label' => esc_html__('Short Explanation', 'nebula-forge-addons-for-elementor'),
            'type'  => Controls_Manager::TEXT,
        ]);
        for ($i = 1; $i <= self::MAX_COLUMNS; $i++) {
            $repeater->add_control('v' . $i, [
                /* translators: %d: column number */
                'label' => sprintf(esc_html__('Column %d', 'nebula-forge-addons-for-elementor'), $i),
                'type'  => Controls_Manager::TEXT,
            ]);
        }

        $this->add_control('rows', [
            'label'       => esc_html__('Rows', 'nebula-forge-addons-for-elementor'),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ feature }}}',
            'default'     => [
                ['feature' => esc_html__('Launch time', 'nebula-forge-addons-for-elementor'), 'v1' => esc_html__('2 weeks', 'nebula-forge-addons-for-elementor'), 'v2' => esc_html__('2–3 months', 'nebula-forge-addons-for-elementor'), 'v3' => esc_html__('Depends on you', 'nebula-forge-addons-for-elementor'), 'v4' => esc_html__('4–6 weeks', 'nebula-forge-addons-for-elementor')],
                ['feature' => esc_html__('Custom design', 'nebula-forge-addons-for-elementor'), 'v1' => 'yes', 'v2' => 'yes', 'v3' => 'no', 'v4' => 'partial'],
                ['feature' => esc_html__('SEO setup included', 'nebula-forge-addons-for-elementor'), 'tip' => esc_html__('Titles, schema, sitemap and speed', 'nebula-forge-addons-for-elementor'), 'v1' => 'yes', 'v2' => 'partial', 'v3' => 'no', 'v4' => 'no'],
                ['feature' => esc_html__('You own everything', 'nebula-forge-addons-for-elementor'), 'v1' => 'yes', 'v2' => 'partial', 'v3' => 'no', 'v4' => 'yes'],
                ['feature' => esc_html__('Monthly support', 'nebula-forge-addons-for-elementor'), 'v1' => 'yes', 'v2' => esc_html__('Extra cost', 'nebula-forge-addons-for-elementor'), 'v3' => 'no', 'v4' => 'partial'],
            ],
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_cta', [
            'label' => esc_html__('Button', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('cta_text', [
            'label'   => esc_html__('Button Text', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::TEXT,
            'default' => esc_html__('Get started', 'nebula-forge-addons-for-elementor'),
        ]);

        $this->add_control('cta_link', [
            'label'   => esc_html__('Button Link', 'nebula-forge-addons-for-elementor'),
            'type'    => Controls_Manager::URL,
            'default' => ['url' => '#'],
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_style', [
            'label' => esc_html__('Table', 'nebula-forge-addons-for-elementor'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('accent', [
            'label'     => esc_html__('Highlight Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#2146f3',
            'selectors' => ['{{WRAPPER}} .nfa-compare' => '--nfa-compare-accent: {{VALUE}};'],
        ]);

        $this->add_control('yes_color', [
            'label'     => esc_html__('Tick Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#16a34a',
            'selectors' => ['{{WRAPPER}} .nfa-compare' => '--nfa-compare-yes: {{VALUE}};'],
        ]);

        $this->add_control('no_color', [
            'label'     => esc_html__('Cross Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#9ca3af',
            'selectors' => ['{{WRAPPER}} .nfa-compare' => '--nfa-compare-no: {{VALUE}};'],
        ]);

        $this->add_control('border_color', [
            'label'     => esc_html__('Row Divider', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#e5e7eb',
            'selectors' => ['{{WRAPPER}} .nfa-compare' => '--nfa-compare-line: {{VALUE}};'],
        ]);

        $this->add_control('text_color', [
            'label'     => esc_html__('Text Color', 'nebula-forge-addons-for-elementor'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#131313',
            'selectors' => ['{{WRAPPER}} .nfa-compare' => 'color: {{VALUE}};'],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'head_typography',
            'label'    => esc_html__('Header Typography', 'nebula-forge-addons-for-elementor'),
            'selector' => '{{WRAPPER}} .nfa-compare thead th',
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'cell_typography',
            'label'    => esc_html__('Cell Typography', 'nebula-forge-addons-for-elementor'),
            'selector' => '{{WRAPPER}} .nfa-compare tbody th, {{WRAPPER}} .nfa-compare tbody td',
        ]);

        $this->end_controls_section();
    }

    /**
     * Render one cell value.
     */
    private function render_value(string $value): void
    {
        $key = strtolower(trim($value));

        if (in_array($key, ['yes', 'y', 'true', '✓', '✔'], true)) {
            echo '<span class="nfa-compare__mark nfa-compare__mark--yes"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M9.5 16.6 4.9 12l-1.4 1.4 6 6L21 7.9l-1.4-1.4z"/></svg><span class="screen-reader-text">' . esc_html__('Included', 'nebula-forge-addons-for-elementor') . '</span></span>';
            return;
        }

        if (in_array($key, ['no', 'n', 'false', '✗', '✕', 'x'], true)) {
            echo '<span class="nfa-compare__mark nfa-compare__mark--no"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.3 7.1 16.9 5.7 12 10.6 7.1 5.7 5.7 7.1l4.9 4.9-4.9 4.9 1.4 1.4 4.9-4.9 4.9 4.9 1.4-1.4-4.9-4.9z"/></svg><span class="screen-reader-text">' . esc_html__('Not included', 'nebula-forge-addons-for-elementor') . '</span></span>';
            return;
        }

        if (in_array($key, ['partial', 'some', '~', '-'], true)) {
            echo '<span class="nfa-compare__mark nfa-compare__mark--partial" aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__('Partly included', 'nebula-forge-addons-for-elementor') . '</span>';
            return;
        }

        echo '<span class="nfa-compare__text">' . esc_html($value) . '</span>';
    }

    protected function render(): void
    {
        $s         = $this->get_settings_for_display();
        $count     = max(2, min(self::MAX_COLUMNS, (int) ($s['columns'] ?? 3)));
        $highlight = (int) ($s['highlight'] ?? 0);
        $rows      = array_filter((array) ($s['rows'] ?? []), static function ($row) {
            return trim((string) ($row['feature'] ?? '')) !== '';
        });
        $link      = $s['cta_link'] ?? [];
        ?>
        <div class="nfa-compare nfa-compare--cols-<?php echo esc_attr((string) $count); ?>">
            <div class="nfa-compare__scroll">
                <table>
                    <thead>
                        <tr>
                            <th scope="col" class="nfa-compare__feature-head"><?php echo esc_html($s['feature_heading'] ?? ''); ?></th>
                            <?php for ($i = 1; $i <= $count; $i++) : ?>
                                <th scope="col" class="<?php echo $i === $highlight ? 'is-highlight' : ''; ?>">
                                    <?php if ($i === $highlight && !empty($s['badge'])) : ?>
                                        <span class="nfa-compare__badge"><?php echo esc_html($s['badge']); ?></span>
                                    <?php endif; ?>
                                    <span class="nfa-compare__col-title"><?php echo esc_html($s['col_' . $i . '_title'] ?? ''); ?></span>
                                    <?php if (!empty($s['col_' . $i . '_note'])) : ?>
                                        <span class="nfa-compare__col-note"><?php echo esc_html($s['col_' . $i . '_note']); ?></span>
                                    <?php endif; ?>
                                </th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row) : ?>
                            <tr>
                                <th scope="row">
                                    <?php echo esc_html($row['feature']); ?>
                                    <?php if (!empty($row['tip'])) : ?>
                                        <span class="nfa-compare__tip"><?php echo esc_html($row['tip']); ?></span>
                                    <?php endif; ?>
                                </th>
                                <?php for ($i = 1; $i <= $count; $i++) : ?>
                                    <td class="<?php echo $i === $highlight ? 'is-highlight' : ''; ?>" data-label="<?php echo esc_attr($s['col_' . $i . '_title'] ?? ''); ?>">
                                        <?php $this->render_value((string) ($row['v' . $i] ?? '')); ?>
                                    </td>
                                <?php endfor; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <?php if (!empty($s['cta_text']) && $highlight > 0 && $highlight <= $count) : ?>
                        <tfoot>
                            <tr>
                                <td></td>
                                <?php for ($i = 1; $i <= $count; $i++) : ?>
                                    <td class="<?php echo $i === $highlight ? 'is-highlight' : ''; ?>">
                                        <?php if ($i === $highlight) : ?>
                                            <?php
                                            $rel = array_filter([!empty($link['is_external']) ? 'noopener' : '', !empty($link['nofollow']) ? 'nofollow' : '']);
                                            ?>
                                            <a class="nfa-compare__cta" href="<?php echo esc_url($link['url'] ?? '#'); ?>"<?php echo !empty($link['is_external']) ? ' target="_blank"' : ''; ?><?php echo $rel ? ' rel="' . esc_attr(implode(' ', $rel)) . '"' : ''; ?>><?php echo esc_html($s['cta_text']); ?></a>
                                        <?php endif; ?>
                                    </td>
                                <?php endfor; ?>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
        <?php
    }
}
