<?php

declare(strict_types=1);

namespace Cyberways\MagentoEosAudit;

/**
 * 100% read-only Magento 2 / Adobe Commerce End-of-Support & Migration Readiness Scanner.
 *
 * Zero external dependencies. Never modifies files, never writes to the database,
 * never prints credentials, and never makes outbound network requests.
 */
class AuditRunner
{
    public const VERSION = '1.0.0';

    /**
     * Verified Adobe Commerce & Magento Open Source Lifecycle Matrix (Dec 15, 2026).
     *
     * @var array<string, array<string, string|null>>
     */
    private static $magentoLifecycle = [
        '2.4.4' => [
            'regular_eos'  => '2025-04-30',
            'extended_eos' => '2026-04-30',
            'status'       => 'Critical EOL: Both regular and extended support have ended.',
        ],
        '2.4.5' => [
            'regular_eos'  => '2025-08-12',
            'extended_eos' => '2027-05-31',
            'status'       => 'Critical Risk: Open Source unsupported; Adobe Commerce security-only ends May 31, 2027.',
        ],
        '2.4.6' => [
            'regular_eos'  => '2026-08-11',
            'extended_eos' => '2027-08-31',
            'status'       => 'High Risk: Magento Open Source unsupported NOW; Adobe Commerce extended ends Aug 31, 2027.',
        ],
        '2.4.7' => [
            'regular_eos'  => '2027-05-31',
            'extended_eos' => '2028-05-31',
            'status'       => 'Active Decision Window: Regular & Open Source EOS is May 31, 2027 (PHP 8.3 EOL Dec 31, 2027).',
        ],
        '2.4.8' => [
            'regular_eos'  => '2028-05-31',
            'extended_eos' => null,
            'status'       => 'Short Runway: Regular support ends May 31, 2028 (supports PHP 8.3/8.4).',
        ],
        '2.4.9' => [
            'regular_eos'  => '2029-05-31',
            'extended_eos' => null,
            'status'       => 'Current Target Release: Regular support runs through May 31, 2029 (requires PHP 8.5).',
        ],
    ];

    /**
     * Verified PHP Security Support Cutoffs (php.net).
     *
     * @var array<string, string>
     */
    private static $phpLifecycle = [
        '7.4' => '2022-11-28',
        '8.0' => '2023-11-26',
        '8.1' => '2025-12-31',
        '8.2' => '2026-12-31',
        '8.3' => '2027-12-31',
        '8.4' => '2028-12-31',
        '8.5' => '2029-12-31',
    ];

    /**
     * Execute a read-only audit against a Magento 2 root directory.
     *
     * @param string $magentoRoot Path to Magento installation root.
     * @param bool   $withDb      Whether to run read-only PDO SELECT COUNT(*) queries using app/etc/env.php.
     * @return array<string, mixed>
     */
    public function run(string $magentoRoot, bool $withDb = false): array
    {
        $root = rtrim($magentoRoot, "/\\");
        $today = gmdate('Y-m-d');

        $composerInfo = $this->inspectComposer($root);
        $moduleInfo   = $this->inspectModules($root);
        $envInfo      = $this->inspectEnv($root);
        $phpInfo      = $this->inspectPhp(PHP_VERSION, $today);
        $lifecycle    = $this->evaluateMagentoLifecycle(
            $composerInfo['version'],
            $composerInfo['edition'],
            $today
        );

        $dbMetrics = [
            'queried'         => false,
            'error'           => null,
            'db_engine'       => null,
            'db_eol_risk'     => false,
            'products_total'  => null,
            'product_types'   => [],
            'categories'      => null,
            'orders'          => null,
            'customers'       => null,
            'url_rewrites'    => null,
            'websites'        => null,
            'store_views'     => null,
        ];

        if ($withDb) {
            $dbMetrics = $this->inspectDatabase($root);
        }

        return $this->assembleReport(
            $today,
            $composerInfo,
            $lifecycle,
            $phpInfo,
            $envInfo,
            $moduleInfo,
            $dbMetrics,
            false
        );
    }

    /**
     * Build a realistic sample audit report for CI smoke tests and evaluation without a live Magento install.
     *
     * @return array<string, mixed>
     */
    public function runDemo(): array
    {
        $today = gmdate('Y-m-d');

        $composerInfo = [
            'edition'          => 'Magento Open Source',
            'package'          => 'magento/product-community-edition',
            'version'          => '2.4.7-p3',
            'source'           => 'demo-fixture',
            'composer_packages'=> 118,
        ];

        $lifecycle = $this->evaluateMagentoLifecycle($composerInfo['version'], $composerInfo['edition'], $today);
        $phpInfo   = $this->inspectPhp('8.2.26', $today);

        $envInfo = [
            'env_found'       => true,
            'cache_backend'   => 'Redis',
            'session_save'    => 'redis',
            'queue_amqp'      => true,
            'crypt_key_set'   => true,
        ];

        $sampleModules = [
            'Magento_Catalog', 'Magento_Checkout', 'Magento_Sales', 'Magento_Customer',
            'Amasty_Shopby', 'Amasty_SeoToolkit', 'Mageplaza_Blog', 'Aheadworks_Sarp2',
            'Algolia_AlgoliaSearch', 'Bss_B2bRegistration', 'Celigo_Magento2NetSuiteConnector',
            'Hyva_Theme', 'StripeIntegration_Payments', 'Klaviyo_Reclaim',
        ];
        $moduleInfo = $this->classifyModules($sampleModules, ['Magento_Newsletter']);

        $dbMetrics = [
            'queried'        => true,
            'error'          => null,
            'db_engine'      => '8.0.39-MySQL',
            'db_eol_risk'    => true,
            'products_total' => 4850,
            'product_types'  => [
                'simple'       => 4120,
                'configurable' => 640,
                'bundle'       => 90,
            ],
            'categories'     => 142,
            'orders'         => 36400,
            'customers'      => 21800,
            'url_rewrites'   => 18940,
            'websites'       => 2,
            'store_views'    => 3,
        ];

        return $this->assembleReport(
            $today,
            $composerInfo,
            $lifecycle,
            $phpInfo,
            $envInfo,
            $moduleInfo,
            $dbMetrics,
            true
        );
    }

    /**
     * Assemble the unified report, readiness score, risk list, and pre-filled Cyberways TCO URL.
     *
     * @param string               $today
     * @param array<string, mixed> $composerInfo
     * @param array<string, mixed> $lifecycle
     * @param array<string, mixed> $phpInfo
     * @param array<string, mixed> $envInfo
     * @param array<string, mixed> $moduleInfo
     * @param array<string, mixed> $dbMetrics
     * @param bool                 $isDemo
     * @return array<string, mixed>
     */
    private function assembleReport(
        string $today,
        array $composerInfo,
        array $lifecycle,
        array $phpInfo,
        array $envInfo,
        array $moduleInfo,
        array $dbMetrics,
        bool $isDemo
    ): array {
        $score = 100;
        $risks = [];

        // 1. Magento EOS risk.
        if ($lifecycle['severity'] === 'critical') {
            $score -= 28;
            $risks[] = [
                'severity' => 'critical',
                'title'    => 'Magento Version Past Regular / Open Source End of Support',
                'detail'   => $lifecycle['status'] . ' Official Open Source patches have stopped; checkout is exposed under PCI DSS v4.0.1 Req. 6.3.3.',
            ];
        } elseif ($lifecycle['severity'] === 'high') {
            $score -= 18;
            $risks[] = [
                'severity' => 'high',
                'title'    => 'Magento 2.4.7 End of Support Approaching (May 31, 2027)',
                'detail'   => $lifecycle['status'] . ' Plan Q1 2027 discovery to decide between a direct 2.4.9 jump (PHP 8.5) or migrating to Shopify before the Q2 agency bottleneck.',
            ];
        } elseif ($lifecycle['severity'] === 'medium') {
            $score -= 8;
            $risks[] = [
                'severity' => 'medium',
                'title'    => 'Short Support Runway Remaining',
                'detail'   => $lifecycle['status'],
            ];
        }

        // 2. PHP runtime EOL risk.
        if ($phpInfo['eol_status'] === 'expired') {
            $score -= 20;
            $risks[] = [
                'severity' => 'critical',
                'title'    => 'PHP ' . $phpInfo['minor'] . ' Security Support Has Ended (' . $phpInfo['eol_date'] . ')',
                'detail'   => 'Running an unsupported PHP branch creates immediate PCI DSS v4.0.1 compliance exposure, even on paid Adobe Commerce extended support.',
            ];
        } elseif ($phpInfo['eol_status'] === 'expiring_soon') {
            $score -= 12;
            $risks[] = [
                'severity' => 'high',
                'title'    => 'PHP ' . $phpInfo['minor'] . ' Security Support Ends ' . $phpInfo['eol_date'],
                'detail'   => 'Because PHP security support expires within 12 months (and Adobe Commerce extended support excludes third-party runtimes), server/PHP upgrades are mandatory.',
            ];
        }

        // 3. MySQL 8.0 EOL risk (when --with-db used).
        if (!empty($dbMetrics['db_eol_risk'])) {
            $score -= 10;
            $risks[] = [
                'severity' => 'high',
                'title'    => 'Database Engine EOL Exposure (' . (string) $dbMetrics['db_engine'] . ')',
                'detail'   => 'MySQL 8.0 reached End of Life on April 30, 2026. Staying on Magento requires migrating the database stack to MariaDB or MySQL 8.4 LTS.',
            ];
        }

        // 4. Third-party module complexity & flags.
        $complexCount = (int) $moduleInfo['counts']['complex'];
        if ($complexCount >= 5) {
            $score -= 14;
        } elseif ($complexCount >= 2) {
            $score -= 8;
        }

        if (!empty($moduleInfo['flags']['b2b'])) {
            $risks[] = [
                'severity' => 'medium',
                'title'    => 'B2B / Wholesale Modules Detected',
                'detail'   => 'Shopify Advanced ($299/mo US annual) now supports up to 3 native B2B catalogs; unlimited company catalogs, deposits, and custom net terms require Shopify Plus ($2,300/mo 3-yr term).',
            ];
        }

        if (!empty($moduleInfo['flags']['erp'])) {
            $score -= 8;
            $risks[] = [
                'severity' => 'high',
                'title'    => 'ERP / Middleware Connector Detected (NetSuite, Odoo, or 3PL)',
                'detail'   => 'Compare native connectors ($6K-$15K setup) vs. Celigo iPaaS ($12K-$35K setup + $7.8K+/yr) and validate tax/payout reconciliation in staging before DNS cutover.',
            ];
        }

        if (!empty($moduleInfo['flags']['subscriptions'])) {
            $score -= 8;
            $risks[] = [
                'severity' => 'high',
                'title'    => 'Recurring Subscription Module Detected',
                'detail'   => 'Plan payment vault portability (e.g., Stripe customer tokens) and a Shopify subscription app before cutover to prevent subscriber churn.',
            ];
        }

        // 5. url_rewrite 301 redirect parity risk.
        if ($dbMetrics['queried'] && is_int($dbMetrics['url_rewrites']) && $dbMetrics['url_rewrites'] > 0) {
            if ($dbMetrics['url_rewrites'] > 5000) {
                $score -= 8;
            }
            $risks[] = [
                'severity' => 'high',
                'title'    => number_format($dbMetrics['url_rewrites']) . ' Rows in url_rewrite Table (301 SEO Parity Required)',
                'detail'   => 'Export active product and category paths from url_rewrite to map every legacy .html URL 1-to-1 to Shopify /products/ and /collections/ before launch to prevent a 20%-40% organic traffic drop.',
            ];
        } else {
            $risks[] = [
                'severity' => 'medium',
                'title'    => 'Run With --with-db to Quantify SKU, Order & url_rewrite Counts',
                'detail'   => 'File-only mode completed cleanly. Re-run with --with-db (read-only SELECT COUNT(*) queries) to measure exact catalog size and 301 redirect volume.',
            ];
        }

        // 6. Customer password reminder.
        if ($dbMetrics['queried'] && is_int($dbMetrics['customers']) && $dbMetrics['customers'] > 0) {
            $risks[] = [
                'severity' => 'info',
                'title'    => number_format($dbMetrics['customers']) . ' Customer Accounts Require Post-Launch Activation',
                'detail'   => 'Customer records and historical orders migrate intact, but Magento password hashes cannot transfer to Shopify. Plan a branded one-time account activation email campaign.',
            ];
        }

        $score = max(15, min(100, $score));
        if ($score >= 75) {
            $band = 'Low Risk / Manageable Scope';
        } elseif ($score >= 50) {
            $band = 'Elevated Risk / Action Required in Q1 2027';
        } else {
            $band = 'Critical Urgency / Immediate Upgrade or Replatform';
        }

        // Build zero-PII pre-filled Cyberways 3-Year TCO URL using cw_* prefixed query params.
        $skusEstimate   = is_int($dbMetrics['products_total']) ? $dbMetrics['products_total'] : 2500;
        $ordersEstimate = is_int($dbMetrics['orders']) ? $dbMetrics['orders'] : 25000;
        $appsEstimate   = max(1, min(15, $complexCount > 0 ? $complexCount : (int) ceil($moduleInfo['counts']['third_party_enabled'] / 6)));
        $isAdobePaid    = (stripos((string) $composerInfo['edition'], 'Adobe Commerce') !== false);
        $recPlan        = ($isAdobePaid || $skusEstimate > 12000 || $ordersEstimate > 60000 || !empty($moduleInfo['flags']['b2b']))
            ? (($isAdobePaid || $skusEstimate > 15000) ? 'plus' : 'advanced')
            : 'advanced';

        $tcoQuery = http_build_query([
            'cw_platform' => 'magento',
            'cw_plan'     => $recPlan,
            'cw_skus'     => max(100, min(50000, $skusEstimate)),
            'cw_orders'   => max(0, min(250000, $ordersEstimate)),
            'cw_apps'     => $appsEstimate,
            'cw_seo'      => 1,
            'cw_b2b'      => !empty($moduleInfo['flags']['b2b']) ? 1 : 0,
        ]);

        $tcoUrl = 'https://cyberways.online/calculators/magento-woocommerce-to-shopify-calculator/?' . $tcoQuery;

        return [
            'tool'             => 'cyberways/magento2-eos-audit',
            'tool_version'     => self::VERSION,
            'generated_at'     => gmdate('Y-m-d H:i:s') . ' UTC',
            'audit_date'       => $today,
            'demo_mode'        => $isDemo,
            'magento'          => $composerInfo,
            'lifecycle'        => $lifecycle,
            'php'              => $phpInfo,
            'environment'      => $envInfo,
            'modules'          => $moduleInfo,
            'database'         => $dbMetrics,
            'assessment'       => [
                'score'            => $score,
                'band'             => $band,
                'recommended_plan' => $recPlan,
                'risks'            => $risks,
            ],
            'tco_url'          => $tcoUrl,
            'guide_url'        => 'https://cyberways.online/magento-2-4-7-end-of-support-upgrade-vs-shopify/',
            'services_url'     => 'https://cyberways.online/shopify-migration-services/',
        ];
    }

    /**
     * Read Magento edition and exact version from composer.lock or composer.json.
     *
     * @param string $root
     * @return array<string, mixed>
     */
    private function inspectComposer(string $root): array
    {
        $result = [
            'edition'           => 'Unknown',
            'package'           => null,
            'version'           => 'Unknown',
            'source'            => 'not-found',
            'composer_packages' => 0,
        ];

        $targets = [
            'magento/magento-cloud-metapackage'   => 'Adobe Commerce Cloud',
            'magento/product-enterprise-edition'  => 'Adobe Commerce (On-Prem)',
            'magento/product-community-edition'   => 'Magento Open Source',
            'mage-os/product-community-edition'   => 'Mage-OS',
        ];

        $lockFile = $root . DIRECTORY_SEPARATOR . 'composer.lock';
        if (is_file($lockFile) && is_readable($lockFile)) {
            $data = json_decode((string) file_get_contents($lockFile), true);
            if (is_array($data) && isset($data['packages']) && is_array($data['packages'])) {
                $result['composer_packages'] = count($data['packages']);
                foreach ($data['packages'] as $pkg) {
                    if (!is_array($pkg) || empty($pkg['name'])) {
                        continue;
                    }
                    $name = strtolower((string) $pkg['name']);
                    if (isset($targets[$name])) {
                        $result['edition'] = $targets[$name];
                        $result['package'] = $name;
                        $result['version'] = ltrim((string) ($pkg['version'] ?? 'Unknown'), 'v');
                        $result['source']  = 'composer.lock';
                        return $result;
                    }
                }
            }
        }

        $jsonFile = $root . DIRECTORY_SEPARATOR . 'composer.json';
        if (is_file($jsonFile) && is_readable($jsonFile)) {
            $data = json_decode((string) file_get_contents($jsonFile), true);
            if (is_array($data) && isset($data['require']) && is_array($data['require'])) {
                $result['composer_packages'] = count($data['require']);
                foreach ($targets as $pkgName => $editionLabel) {
                    if (isset($data['require'][$pkgName])) {
                        $result['edition'] = $editionLabel;
                        $result['package'] = $pkgName;
                        $result['version'] = ltrim((string) $data['require'][$pkgName], '^~v');
                        $result['source']  = 'composer.json';
                        return $result;
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Evaluate Magento release branch against verified Adobe Lifecycle Policy dates.
     *
     * @param string $version
     * @param string $edition
     * @param string $today
     * @return array<string, mixed>
     */
    private function evaluateMagentoLifecycle(string $version, string $edition, string $today): array
    {
        $branch = 'unknown';
        if (preg_match('/(\d+\.\d+\.\d+)/', $version, $m)) {
            $branch = $m[1];
        }

        if (isset(self::$magentoLifecycle[$branch])) {
            $meta       = self::$magentoLifecycle[$branch];
            $regularEos = (string) $meta['regular_eos'];
            $daysLeft   = $this->daysBetween($today, $regularEos);

            $severity = 'low';
            if ($daysLeft < 0) {
                $severity = 'critical';
            } elseif ($daysLeft <= 210) {
                $severity = 'high';
            } elseif ($daysLeft <= 540) {
                $severity = 'medium';
            }

            $isOpenSource = (stripos($edition, 'Open Source') !== false || stripos($edition, 'Mage-OS') !== false);

            return [
                'branch'            => $branch,
                'regular_eos'       => $regularEos,
                'extended_eos'      => $isOpenSource ? 'None (Open Source)' : ($meta['extended_eos'] ?? 'Not announced'),
                'days_to_regular'   => $daysLeft,
                'severity'          => $severity,
                'status'            => (string) $meta['status'],
            ];
        }

        if ($branch !== 'unknown' && version_compare($branch, '2.4.4', '<')) {
            return [
                'branch'          => $branch,
                'regular_eos'     => 'Ended',
                'extended_eos'    => 'Ended',
                'days_to_regular' => -999,
                'severity'        => 'critical',
                'status'          => 'Critical EOL: Magento ' . $branch . ' is past all official Adobe security support.',
            ];
        }

        return [
            'branch'          => $branch,
            'regular_eos'     => 'Unknown',
            'extended_eos'    => 'Unknown',
            'days_to_regular' => null,
            'severity'        => 'medium',
            'status'          => 'Could not map version "' . $version . '" to a published 2.4.x lifecycle branch.',
        ];
    }

    /**
     * Evaluate active PHP runtime against php.net security support dates.
     *
     * @param string $phpVersion
     * @param string $today
     * @return array<string, mixed>
     */
    private function inspectPhp(string $phpVersion, string $today): array
    {
        $parts  = explode('.', $phpVersion);
        $minor  = (isset($parts[0], $parts[1])) ? $parts[0] . '.' . $parts[1] : $phpVersion;
        $eol    = self::$phpLifecycle[$minor] ?? null;
        $days   = ($eol !== null) ? $this->daysBetween($today, $eol) : null;
        $status = 'supported';

        if ($days !== null) {
            if ($days < 0) {
                $status = 'expired';
            } elseif ($days <= 370) {
                $status = 'expiring_soon';
            }
        }

        return [
            'full_version' => $phpVersion,
            'minor'        => $minor,
            'eol_date'     => $eol ?? 'Unknown',
            'days_left'    => $days,
            'eol_status'   => $status,
        ];
    }

    /**
     * Read non-sensitive operational flags from app/etc/env.php (never exposes credentials).
     *
     * @param string $root
     * @return array<string, mixed>
     */
    private function inspectEnv(string $root): array
    {
        $info = [
            'env_found'     => false,
            'cache_backend' => 'Default / File',
            'session_save'  => 'files',
            'queue_amqp'    => false,
            'crypt_key_set' => false,
        ];

        $envFile = $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'etc' . DIRECTORY_SEPARATOR . 'env.php';
        if (!is_file($envFile) || !is_readable($envFile)) {
            return $info;
        }

        $env = @include $envFile;
        if (!is_array($env)) {
            return $info;
        }

        $info['env_found']     = true;
        $info['crypt_key_set'] = !empty($env['crypt']['key']);
        $info['session_save']  = isset($env['session']['save']) ? (string) $env['session']['save'] : 'files';
        $info['queue_amqp']    = !empty($env['queue']['amqp']);

        $cacheBackend = $env['cache']['frontend']['default']['backend'] ?? '';
        if (is_string($cacheBackend) && stripos($cacheBackend, 'redis') !== false) {
            $info['cache_backend'] = 'Redis / Valkey';
        }

        return $info;
    }

    /**
     * Read app/etc/config.php to inventory core vs. third-party Magento modules.
     *
     * @param string $root
     * @return array<string, mixed>
     */
    private function inspectModules(string $root): array
    {
        $configFile = $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'etc' . DIRECTORY_SEPARATOR . 'config.php';
        if (!is_file($configFile) || !is_readable($configFile)) {
            return $this->classifyModules([], []);
        }

        $cfg = @include $configFile;
        if (!is_array($cfg) || empty($cfg['modules']) || !is_array($cfg['modules'])) {
            return $this->classifyModules([], []);
        }

        $enabled  = [];
        $disabled = [];
        foreach ($cfg['modules'] as $modName => $flag) {
            if ((int) $flag === 1) {
                $enabled[] = (string) $modName;
            } else {
                $disabled[] = (string) $modName;
            }
        }

        return $this->classifyModules($enabled, $disabled);
    }

    /**
     * Classify enabled Magento modules into core vs. third-party migration risk categories.
     *
     * @param array<int, string> $enabledModules
     * @param array<int, string> $disabledModules
     * @return array<string, mixed>
     */
    private function classifyModules(array $enabledModules, array $disabledModules): array
    {
        $rules = [
            [
                'keywords' => ['netsuite', 'celigo', 'odoo', 'sap', 'erp', 'acumatica', 'brightpearl', 'cin7', 'shipstation', '3pl'],
                'bucket'   => 'complex',
                'flag'     => 'erp',
                'note'     => 'ERP / 3PL sync: compare native connector vs. Celigo iPaaS on Shopify.',
            ],
            [
                'keywords' => ['b2b', 'wholesale', 'company', 'negotiablequote', 'requisitionlist', 'sharedcatalog', 'tierprice', 'creditlimit'],
                'bucket'   => 'complex',
                'flag'     => 'b2b',
                'note'     => 'B2B logic: verify Shopify Advanced (3 catalogs) vs. Shopify Plus (unlimited catalogs).',
            ],
            [
                'keywords' => ['sarp', 'subscription', 'recurring', 'subscribe', 'paradox'],
                'bucket'   => 'complex',
                'flag'     => 'subscriptions',
                'note'     => 'Recurring billing: requires payment token transfer + Recharge/Skio/Appstle.',
            ],
            [
                'keywords' => ['hyva', 'scandipwa', 'pwa', 'venia', 'pagebuilder'],
                'bucket'   => 'complex',
                'flag'     => 'frontend',
                'note'     => 'Custom storefront / theme stack: rebuild cleanly on Shopify OS 2.0 theme.',
            ],
            [
                'keywords' => ['amasty', 'mageplaza', 'aheadworks', 'mirasvit', 'bss_', 'weltpixel', 'swissup', 'mageworx'],
                'bucket'   => 'complex',
                'flag'     => 'vendor_suite',
                'note'     => 'Third-party Magento vendor extension: audit for native Shopify feature parity before adding paid apps.',
            ],
            [
                'keywords' => ['algolia', 'klevu', 'searchspring', 'klaviyo', 'yotpo', 'reviews', 'stripe', 'adyen', 'braintree', 'paypal', 'avalara', 'taxjar'],
                'bucket'   => 'native',
                'flag'     => 'saas_ecosystem',
                'note'     => 'Direct official Shopify app/integration available; reconnect credentials post-cutover.',
            ],
        ];

        $coreCount = 0;
        $vendors   = [];
        $items     = [];
        $flags     = [];
        $counts    = [
            'core_enabled'        => 0,
            'third_party_enabled' => 0,
            'disabled_total'      => count($disabledModules),
            'complex'             => 0,
            'native'              => 0,
            'review'              => 0,
        ];

        foreach ($enabledModules as $mod) {
            if (
                strpos($mod, 'Magento_') === 0 ||
                strpos($mod, 'Adobe_') === 0 ||
                strpos($mod, 'Vertex_') === 0 ||
                strpos($mod, 'Temando_') === 0 ||
                strpos($mod, 'Amazon_') === 0
            ) {
                $coreCount++;
                continue;
            }

            $counts['third_party_enabled']++;
            $vendor = explode('_', $mod)[0] ?? 'Other';
            $vendors[$vendor] = ($vendors[$vendor] ?? 0) + 1;

            $lower  = strtolower($mod);
            $bucket = 'review';
            $note   = 'Custom or niche module: confirm during discovery whether still needed or retired on Shopify.';

            foreach ($rules as $rule) {
                foreach ($rule['keywords'] as $kw) {
                    if (strpos($lower, $kw) !== false) {
                        $bucket = $rule['bucket'];
                        $note   = $rule['note'];
                        $flags[$rule['flag']] = true;
                        break 2;
                    }
                }
            }

            $counts[$bucket]++;
            $items[] = [
                'module' => $mod,
                'vendor' => $vendor,
                'bucket' => $bucket,
                'note'   => $note,
            ];
        }

        $counts['core_enabled'] = $coreCount;
        arsort($vendors);

        return [
            'counts'      => $counts,
            'flags'       => $flags,
            'top_vendors' => array_slice($vendors, 0, 10, true),
            'items'       => $items,
        ];
    }

    /**
     * Optional strictly read-only database inspection via PDO SELECT COUNT(*) queries.
     *
     * @param string $root
     * @return array<string, mixed>
     */
    private function inspectDatabase(string $root): array
    {
        $metrics = [
            'queried'        => false,
            'error'          => null,
            'db_engine'      => null,
            'db_eol_risk'    => false,
            'products_total' => null,
            'product_types'  => [],
            'categories'     => null,
            'orders'         => null,
            'customers'      => null,
            'url_rewrites'   => null,
            'websites'       => null,
            'store_views'    => null,
        ];

        if (!extension_loaded('pdo_mysql')) {
            $metrics['error'] = 'PHP pdo_mysql extension is not loaded.';
            return $metrics;
        }

        $envFile = $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'etc' . DIRECTORY_SEPARATOR . 'env.php';
        if (!is_file($envFile) || !is_readable($envFile)) {
            $metrics['error'] = 'app/etc/env.php not found or unreadable.';
            return $metrics;
        }

        $env = @include $envFile;
        $conn = $env['db']['connection']['default'] ?? null;
        if (!is_array($conn) || empty($conn['dbname'])) {
            $metrics['error'] = 'Default DB connection not configured in app/etc/env.php.';
            return $metrics;
        }

        $host   = (string) ($conn['host'] ?? '127.0.0.1');
        $port   = null;
        if (strpos($host, ':') !== false) {
            [$host, $port] = explode(':', $host, 2);
        }
        $dbname = (string) $conn['dbname'];
        $user   = (string) ($conn['username'] ?? '');
        $pass   = (string) ($conn['password'] ?? '');
        $prefix = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($env['db']['table_prefix'] ?? ''));

        $dsn = 'mysql:host=' . $host . ($port ? ';port=' . (int) $port : '') . ';dbname=' . $dbname . ';charset=utf8mb4';

        try {
            $pdo = new \PDO($dsn, $user, $pass, [
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_TIMEOUT            => 5,
            ]);

            $ver = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $metrics['db_engine']   = $ver;
            $metrics['db_eol_risk'] = (stripos($ver, 'mariadb') === false && preg_match('/^(5\.|8\.0\.)/', $ver) === 1);

            $countTable = static function (\PDO $db, string $table) use ($prefix): ?int {
                try {
                    return (int) $db->query('SELECT COUNT(*) FROM `' . $prefix . $table . '`')->fetchColumn();
                } catch (\Throwable $e) {
                    return null;
                }
            };

            $metrics['products_total'] = $countTable($pdo, 'catalog_product_entity');
            $metrics['categories']     = $countTable($pdo, 'catalog_category_entity');
            $metrics['orders']         = $countTable($pdo, 'sales_order');
            $metrics['customers']      = $countTable($pdo, 'customer_entity');
            $metrics['url_rewrites']   = $countTable($pdo, 'url_rewrite');
            $metrics['websites']       = $countTable($pdo, 'store_website');
            $metrics['store_views']    = $countTable($pdo, 'store');

            try {
                $stmt = $pdo->query('SELECT type_id, COUNT(*) AS cnt FROM `' . $prefix . 'catalog_product_entity` GROUP BY type_id');
                if ($stmt) {
                    foreach ($stmt->fetchAll() as $row) {
                        $metrics['product_types'][(string) $row['type_id']] = (int) $row['cnt'];
                    }
                }
            } catch (\Throwable $e) {
                // Non-fatal.
            }

            $metrics['queried'] = true;
        } catch (\Throwable $e) {
            $metrics['error'] = 'Database connection failed: ' . $e->getMessage();
        }

        return $metrics;
    }

    /**
     * Compute signed days between two YYYY-MM-DD dates (positive = future).
     *
     * @param string $fromYmd
     * @param string $toYmd
     * @return int
     */
    private function daysBetween(string $fromYmd, string $toYmd): int
    {
        $from = strtotime($fromYmd . ' 00:00:00 UTC');
        $to   = strtotime($toYmd . ' 00:00:00 UTC');
        if ($from === false || $to === false) {
            return 0;
        }
        return (int) round(($to - $from) / 86400);
    }
}
