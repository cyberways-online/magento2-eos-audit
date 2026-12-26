# Security Policy

## Read-Only Guarantee

`cyberways/magento2-eos-audit` is engineered to be **100% read-only**:

- Makes **zero** outbound HTTP requests and sends **zero** telemetry.
- Never modifies Magento files, configurations, or database records.
- Never prints or exports database credentials, crypt keys, customer emails, or order details.
- When `--with-db` is explicitly passed, it executes only aggregate `SELECT COUNT(*)` and `SELECT VERSION()` queries.

## Reporting a Vulnerability

If you discover a security issue, please email **support@cyberways.online** (or **dev@cyberways.online**) with reproduction details. We acknowledge reports within 2 business days.
