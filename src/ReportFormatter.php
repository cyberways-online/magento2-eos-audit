<?php

declare(strict_types=1);

namespace Cyberways\MagentoEosAudit;

/**
 * Formats audit output as ANSI Terminal text, CFO-ready Markdown, or structured JSON.
 */
class ReportFormatter
{
    /**
     * Render formatted JSON output.
     *
     * @param array<string, mixed> $report
     * @return string
     */
    public static function toJson(array $report): string
    {
        return (string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }

    /**
     * Render clean Markdown executive report for CFO/CTO planning or agency RFPs.
     *
     * @param array<string, mixed> $report
     * @return string
     */
    public static function toMarkdown(array $report): string
    {
        $m   = $report['magento'];
        $lc  = $report['lifecycle'];
        $php = $report['php'];
        $mod = $report['modules'];
        $db  = $report['database'];
        $as  = $report['assessment'];

        $lines = [];
        $lines[] = '# Magento 2 EOS & Migration Readiness Audit Report';
        $lines[] = '';
        $lines[] = '- **Generated:** ' . $report['generated_at'] . (!empty($report['demo_mode']) ? ' *(Demo Fixture)*' : '');
        $lines[] = '- **Readiness Score:** **' . $as['score'] . '/100** (' . $as['band'] . ')';
        $lines[] = '- **Detected Stack:** ' . $m['edition'] . ' `' . $m['version'] . '` | PHP `' . $php['full_version'] . '`';
        $lines[] = '- **Regular / Open Source EOS:** `' . $lc['regular_eos'] . '` | **Extended Support:** `' . $lc['extended_eos'] . '`';
        $lines[] = '- **PHP Security EOL:** `' . $php['eol_date'] . '`';
        $lines[] = '';
        $lines[] = '## 1. Risk & Compliance Findings';
        foreach ($as['risks'] as $risk) {
            $lines[] = '- **[' . strtoupper((string) $risk['severity']) . '] ' . $risk['title'] . ':** ' . $risk['detail'];
        }
        $lines[] = '';
        $lines[] = '## 2. Third-Party Module Footprint';
        $lines[] = '- **Enabled Core Modules:** ' . $mod['counts']['core_enabled'];
        $lines[] = '- **Enabled Third-Party Modules:** ' . $mod['counts']['third_party_enabled'];
        $lines[] = '- **Complex / Migration-Sensitive Modules:** ' . $mod['counts']['complex'];
        $lines[] = '- **Native SaaS Replacements:** ' . $mod['counts']['native'];
        $lines[] = '- **Disabled Modules:** ' . $mod['counts']['disabled_total'];
        if (!empty($mod['top_vendors'])) {
            $lines[] = '';
            $lines[] = '**Top Third-Party Vendors:** ' . implode(', ', array_map(
                static function ($k, $v) {
                    return $k . ' (' . $v . ')';
                },
                array_keys($mod['top_vendors']),
                array_values($mod['top_vendors'])
            ));
        }
        $lines[] = '';
        $lines[] = '## 3. Catalog, Order & 301 Redirect Footprint';
        if (!empty($db['queried'])) {
            $lines[] = '- **Database Engine:** `' . (string) $db['db_engine'] . '`';
            $lines[] = '- **Total Active Products:** ' . number_format((int) $db['products_total']);
            $lines[] = '- **Categories:** ' . number_format((int) $db['categories']);
            $lines[] = '- **Historical Orders:** ' . number_format((int) $db['orders']);
            $lines[] = '- **Customer Accounts:** ' . number_format((int) $db['customers']);
            $lines[] = '- **`url_rewrite` Rows (301 Redirect Scope):** ' . number_format((int) $db['url_rewrites']);
            $lines[] = '- **Websites / Store Views:** ' . (int) $db['websites'] . ' / ' . (int) $db['store_views'];
        } else {
            $lines[] = '- *File-only audit mode.* Re-run with `--with-db` for read-only SKU, order, customer, and `url_rewrite` row counts.';
        }
        $lines[] = '';
        $lines[] = '## 4. Pre-Filled 3-Year TCO Model (Upgrade vs. Shopify)';
        $lines[] = 'Compare staying on Magento 2.4.9 vs. migrating to Shopify (' . ucfirst((string) $as['recommended_plan']) . ') with your aggregate counts pre-loaded (zero PII):';
        $lines[] = '';
        $lines[] = '- **Interactive Calculator:** ' . $report['tco_url'];
        $lines[] = '- **Magento 2.4.7 EOS Guide:** ' . $report['guide_url'];
        $lines[] = '';

        return implode("\n", $lines);
    }

    /**
     * Render a crisp ANSI terminal summary.
     *
     * @param array<string, mixed> $report
     * @param bool                 $useColor
     * @return string
     */
    public static function toTerminal(array $report, bool $useColor = true): string
    {
        $c = static function (string $code, string $text) use ($useColor): string {
            return $useColor ? "\033[" . $code . "m" . $text . "\033[0m" : $text;
        };

        $m   = $report['magento'];
        $lc  = $report['lifecycle'];
        $php = $report['php'];
        $mod = $report['modules'];
        $db  = $report['database'];
        $as  = $report['assessment'];

        $out = [];
        $out[] = '';
        $out[] = $c('1;36', '========================================================================');
        $out[] = $c('1;37', '  CYBERWAYS MAGENTO 2 EOS & MIGRATION READINESS AUDIT  (v' . $report['tool_version'] . ')');
        $out[] = $c('1;36', '========================================================================');
        if (!empty($report['demo_mode'])) {
            $out[] = $c('1;33', '  [DEMO MODE] Showing realistic Magento 2.4.7 mid-market store fixture.');
        }
        $out[] = '';
        $out[] = $c('1;37', '  STACK & LIFECYCLE SUMMARY');
        $out[] = '  Edition / Version : ' . $c('1;36', $m['edition'] . ' ' . $m['version']) . ' (source: ' . $m['source'] . ')';
        $out[] = '  Regular / OS EOS  : ' . $c($lc['severity'] === 'critical' ? '1;31' : '1;33', (string) $lc['regular_eos']) . '  |  Extended: ' . $lc['extended_eos'];
        $out[] = '  PHP Runtime       : ' . $php['full_version'] . '  (Security EOL: ' . $c($php['eol_status'] === 'supported' ? '1;32' : '1;31', (string) $php['eol_date']) . ')';
        $out[] = '  Readiness Score   : ' . $c($as['score'] >= 75 ? '1;32' : ($as['score'] >= 50 ? '1;33' : '1;31'), $as['score'] . '/100') . '  —  ' . $as['band'];
        $out[] = '';

        $out[] = $c('1;37', '  MODULE & DATA FOOTPRINT');
        $out[] = '  Modules Enabled   : ' . $mod['counts']['core_enabled'] . ' core  |  ' . $mod['counts']['third_party_enabled'] . ' third-party (' . $mod['counts']['complex'] . ' complex, ' . $mod['counts']['native'] . ' native SaaS)';
        if (!empty($db['queried'])) {
            $out[] = '  Database Engine   : ' . $db['db_engine'];
            $out[] = '  Catalog / Orders  : ' . number_format((int) $db['products_total']) . ' SKUs  |  ' . number_format((int) $db['orders']) . ' orders  |  ' . number_format((int) $db['customers']) . ' customers';
            $out[] = '  301 SEO Scope     : ' . $c('1;33', number_format((int) $db['url_rewrites']) . ' rows') . ' in url_rewrite  |  ' . (int) $db['websites'] . ' websites / ' . (int) $db['store_views'] . ' store views';
        } elseif (!empty($db['error'])) {
            $out[] = '  Database Audit    : ' . $c('1;31', (string) $db['error']);
        } else {
            $out[] = '  Database Audit    : Skipped (pass --with-db for read-only SKU, order & url_rewrite counts)';
        }
        $out[] = '';

        $out[] = $c('1;37', '  KEY FINDINGS & COMPLIANCE RISKS');
        foreach ($as['risks'] as $risk) {
            $sev   = strtoupper((string) $risk['severity']);
            $color = $sev === 'CRITICAL' ? '1;31' : ($sev === 'HIGH' ? '1;33' : ($sev === 'MEDIUM' ? '0;33' : '1;36'));
            $out[] = '  ' . $c($color, '[' . $sev . ']') . ' ' . $c('1;37', (string) $risk['title']);
            $out[] = '      ' . wordwrap((string) $risk['detail'], 74, "\n      ");
        }
        $out[] = '';
        $out[] = $c('1;36', '  PRE-FILLED 3-YEAR TCO CALCULATOR (ZERO PII — AGGREGATE COUNTS ONLY)');
        $out[] = '  ' . $report['tco_url'];
        $out[] = '';

        return implode("\n", $out);
    }
}
