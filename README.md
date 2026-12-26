# Magento 2 EOS & Migration Readiness Audit CLI

A **zero-dependency, 100% read-only PHP CLI diagnostic** for Magento 2 / Adobe Commerce stores preparing for the **May 31, 2027 Magento 2.4.7 End of Support** deadline.

Run one command from SSH to verify your exact Magento version, PHP 8.2/8.3 EOL exposure, MySQL 8.0 compliance risk, third-party module complexity, and `url_rewrite` 301 redirect footprint—then generate a CFO-ready Markdown/JSON brief or pre-filled 3-year Upgrade vs. Shopify TCO link.

---

## Why This Tool Exists

Regular & Open Source support for **Magento 2.4.7 ends on May 31, 2027** (and Magento 2.4.6 Open Source is already unsupported as of August 11, 2026). Even for paid Adobe Commerce licenses with 1-year extended support, **PHP 8.3 security fixes end December 31, 2027**—five months *before* extended support ends—creating PCI DSS v4.0.1 exposure.

Before committing $18K–$55K+ to a Magento 2.4.9 / PHP 8.5 upgrade or scoping a Shopify migration, CTOs and agencies need hard store metrics in 10 seconds—not guesswork.

---

## Key Features

- **100% Read-Only & Safe on Production:** Never modifies files, never writes to the database, never prints credentials or PII, and makes zero outbound network calls.
- **Exact Lifecycle & Compliance Check:** Maps your installed `composer.lock` / `composer.json` version against Adobe's verified December 2026 Software Lifecycle Policy (`2.4.4` through `2.4.9`) and `php.net` security cutoffs.
- **Third-Party Module Complexity Classifier:** Scans `app/etc/config.php` to separate core vs. third-party modules and flags high-impact upgrade/migration drivers (B2B/Wholesale, NetSuite/Odoo/3PL ERP connectors, Subscriptions, Hyvä/PWA, Amasty/Mageplaza/Aheadworks stacks).
- **Optional Read-Only DB Footprint (`--with-db`):** Runs strictly `SELECT COUNT(*)` and `SELECT VERSION()` queries via PDO to measure active SKUs, historical orders, customer accounts, `url_rewrite` rows (301 SEO redirect volume), and MySQL 8.0 EOL exposure.
- **Multiple Formats:** Crisp ANSI terminal report, CFO-ready Markdown (`--format=markdown`), or CI-friendly JSON (`--format=json`).

---

## Quick Start

### Option 1: Install via Composer (Recommended)

```bash
composer global require cyberways/magento2-eos-audit
cyberways-m2-audit /var/www/html
```

### Option 2: Run Directly From Clone (Zero Composer Dependencies)

```bash
git clone https://github.com/cyberways-online/magento2-eos-audit.git
php magento2-eos-audit/bin/cyberways-m2-audit /var/www/html
```

### Common Commands

```bash
# 1. File-only audit (zero database access required)
cyberways-m2-audit /var/www/html

# 2. Full audit including read-only SKU, order, customer & url_rewrite counts
cyberways-m2-audit --with-db /var/www/html

# 3. Export a clean CFO / Agency RFP Markdown brief
cyberways-m2-audit --with-db --format=markdown --output=magento-eos-brief.md /var/www/html

# 4. Export structured JSON for automation
cyberways-m2-audit --with-db --format=json /var/www/html

# 5. Preview output immediately without a Magento server
cyberways-m2-audit --demo
```

---

## Verified Adobe Lifecycle Reference (Dec 2026)

| Release | Regular & Open Source EOS | Adobe Commerce Extended | 2027 Engineering Status |
| :--- | :--- | :--- | :--- |
| **2.4.5** | Ended Aug 12, 2025 | Security-only ends May 31, 2027 | Critical Risk (Cloud cut-off Jun 1, 2027) |
| **2.4.6** | Ended Aug 11, 2026 | Aug 31, 2027 (+ Sec-only May 2028) | Unsupported on Open Source NOW |
| **2.4.7** | **May 31, 2027** | May 31, 2028 (Core only) | Active Q1–Q2 Decision Window |
| **2.4.8** | May 31, 2028 | Not announced | Short 1-year runway (PHP 8.3/8.4) |
| **2.4.9** | May 31, 2029 | Not announced | Current Upgrade Target (Requires PHP 8.5) |

---

## Companion Resources (Free)

- **Interactive 3-Year TCO Calculator (Magento / WooCommerce → Shopify):**  
  https://cyberways.online/calculators/magento-woocommerce-to-shopify-calculator/
- **Magento 2.4.7 End of Support Written Guide (Upgrade vs. Shopify TCO Math):**  
  https://cyberways.online/magento-2-4-7-end-of-support-upgrade-vs-shopify/
- **Fixed-Scope Shopify Migration Audit & Services (Official Shopify Partner):**  
  https://cyberways.online/shopify-migration-services/

---

## License

MIT License — built and maintained by **[Cyberways](https://cyberways.online)** (`dev@cyberways.online`).
