# WordPress Plugin Audit Report

**Plugin:** Jacklabs Checkout Fee Manager for WooCommerce  
**Version audited:** 1.0.0  
**Date:** 2026-07-20  
**Scope:** Full source audit per `temp.md` (syntax/runtime, security, performance)  
**Status:** **COMPLETED**

## Executive Summary

The plugin is a well-structured WooCommerce fee engine (custom tables, rule matcher, admin CRUD, REST, blocks helpers). PHP syntax was clean across **all 45 PHP files** before and after changes.

Audit found **no SQL injection** in reviewed queries (custom table names + `$wpdb->prepare` / `$wpdb->insert|update|delete`), **no dangerous primitives** (`eval`, `unserialize` of user input, shell exec), and solid admin/AJAX capability + nonce patterns for management actions.

Real issues fixed focused on:

1. **Central rule sanitization** so REST and import cannot bypass form sanitization (stored XSS / dirty data).
2. **DOM XSS** risk in blocks progress UI + unescaped fee names in progress messages.
3. **Missing analytics retention cron** despite UI setting.
4. **Checkout performance** from re-matching all rules for every payment gateway.
5. **Import upload hardening** and **webhook URL safety**.

Business logic and public APIs were preserved. No schema migrations.

## Critical Issues

None remaining after fixes.

## Syntax Issues

| Item | Result |
|------|--------|
| `php -l` on all plugin PHP files | **PASS** (0 errors) |
| Undefined fatal patterns in static review | None identified |
| Deprecated PHP syntax (target PHP 7.4+) | None found |

## Security Issues

### Fixed

| ID | Severity | Issue | Fix |
|----|----------|-------|-----|
| SEC-01 | HIGH | REST/import saved rules without the form sanitization path | `CFM_Rule_Repository::sanitize_rule_data()` always runs in `save()` |
| SEC-02 | HIGH | Progress message injected via `innerHTML`; fee names unescaped | Safe DOM build in `blocks-integration.js`; `esc_html()` on fee names in `get_progress()` |
| SEC-03 | MEDIUM | Import lacked upload/size/type checks | `is_uploaded_file`, 2MB limit, `.json`/`.csv` only, 500-row cap |
| SEC-04 | MEDIUM | Webhook could target local/private URLs | http(s) only, block localhost/private IPs, `sslverify` true |
| SEC-05 | LOW | WC notices used raw message text | `wp_strip_all_tags` + type allowlist |
| SEC-06 | LOW | REST analytics dates not format-validated | `Y-m-d` regex validation |

### Reviewed OK (no change required)

- **Admin posts / AJAX:** nonce + `CFM_Capabilities` (or `manage_woocommerce`) on rules, settings, import/export, demo data, order recalculate, simulator, analytics.
- **Formula engine:** RPN evaluator with character allowlist — not `eval()`.
- **SQL:** prepared statements; IN-lists for demo delete use `absint` IDs only.
- **Output:** admin templates and optional fee UI generally use `esc_html` / `esc_attr` / `esc_url` / `wp_kses_post`.
- **Uninstall:** gated by `delete_data_on_uninstall`.
- **Direct file access:** `defined( 'ABSPATH' )` guards; index.php silence files present.

### Remaining / accepted

| ID | Severity | Notes |
|----|----------|-------|
| REM-01 | MEDIUM | Public `cfm/v1/fees` and `optional-fees` use `__return_true` for guest cart/session UX. Session-scoped; impact is fee selection only. |
| REM-02 | LOW | Webhook SSRF: private IP check is host-literal only (no DNS resolve). |

## Performance Issues

### Fixed

| ID | Severity | Issue | Fix |
|----|----------|-------|-----|
| PERF-01 | HIGH | Payment method fee hints: full rule match × N gateways on checkout | Skip if no `payment_method` conditions; request cache; reuse base context |
| PERF-02 | HIGH | Retention setting unused; logs/stats never purged | Daily `cfm_cleanup_logs` + `CFM_Fee_Log::purge_old()` |
| PERF-03 | MEDIUM | Analytics AJAX N+1 rule name loads | Unique ID map before enrichment |

### Remaining / accepted

| ID | Severity | Notes |
|----|----------|-------|
| REM-03 | MEDIUM | Conflict detector is O(n²) on rules list page — fine for normal rule counts. |
| REM-04 | LOW | Cart context rebuilt on fee calc for correctness; enabled rules already request-cached. |

### Already good

- Frontend assets limited to cart/checkout (`is_cart()` / `is_checkout()`).
- Admin assets gated to CFM screens (+ order screens for meta box).
- Enabled rules cached per request in repository.
- Fee apply re-entrancy guard (`static $running`).
- Webhooks non-blocking (`blocking => false`) and high-volume `rule_matched` off by default.

## Database Optimizations

- Custom tables `wp_cfm_rules`, `wp_cfm_fee_logs`, `wp_cfm_fee_stats` with relevant indexes.
- Stats use upsert-style bump by day/rule/payment/country/currency.
- **New:** retention purge deletes old logs (`created_at`) and stats (`stat_date`) based on settings (min 30 days).
- No schema change performed.

## WordPress Compatibility

- Bootstraps on `plugins_loaded` after WooCommerce check.
- Capabilities on administrator / shop_manager.
- Activation creates tables + caps; deactivation clears rewrite rules and cleanup cron.
- Text domain loaded correctly.
- Options use autoload appropriately for small settings blob.

## WooCommerce Compatibility

- Declares HPOS and cart/checkout blocks compatibility via `FeaturesUtil`.
- Fees applied via `woocommerce_cart_calculate_fees`.
- Order persistence on classic + Store API checkout hooks.
- Order admin meta box supports classic + HPOS screens.
- Uses WC CRUD (`wc_get_order`, cart fees API) rather than raw order postmeta queries for core flows.

## Files Modified

1. `includes/Models/class-cfm-rule-repository.php` — central sanitization on save  
2. `includes/Models/class-cfm-fee-log.php` — `purge_old()` retention  
3. `includes/class-cfm-installer.php` — schedule cleanup cron  
4. `includes/class-cfm-plugin.php` — register cron callback; ensure schedule  
5. `includes/Engine/class-cfm-rule-matcher.php` — escape progress fee names  
6. `includes/Frontend/class-cfm-checkout.php` — payment hints performance  
7. `includes/Frontend/class-cfm-messages.php` — safer WC notices  
8. `includes/Admin/class-cfm-admin-import-export.php` — upload validation  
9. `includes/Admin/class-cfm-admin-analytics.php` — reduce N+1  
10. `includes/Admin/class-cfm-admin-settings.php` — retention min + webhook URL normalize  
11. `includes/API/class-cfm-webhooks.php` — SSRF/URL guards  
12. `includes/API/class-cfm-rest-api.php` — analytics date validation  
13. `assets/js/blocks-integration.js` — DOM XSS fix  
14. `templates/admin/import-export.php` — clearer import errors  

## Tests Performed

| Test | Result |
|------|--------|
| PHP syntax (`php -l` all 45 files) | **PASS** |
| Static security pattern search (`$_GET/POST`, `$wpdb`, REST, AJAX, dangerous funcs) | **PASS** (reviewed) |
| PHPCS / PHPStan / Psalm | **NOT_RUN** (not configured in workspace) |
| Composer / npm audit | **NOT_RUN** (no lock/deps tooling present) |
| Live WordPress load / admin / checkout | **NOT_RUN** — no WP/Woo runtime in this environment |

### BLOCKED (environment)

| Area | Reason | Needed to verify further |
|------|--------|---------------------------|
| Cart fee application | No WooCommerce runtime | WP + WC install, sample rules, cart/checkout |
| HPOS order recalculate | No admin/order UI | WC with HPOS enabled |
| Cron purge | No WP-Cron | Activate plugin, run `wp cron event run cfm_cleanup_logs` |
| REST guest fees | No HTTP stack | Request `GET /wp-json/cfm/v1/fees` with session |

## Remaining Risks

1. Public cart REST endpoints remain intentionally open (session-only state).  
2. Webhook destination DNS rebinding is only partially mitigated.  
3. Conflict detection cost grows with large enabled rule sets.  
4. Runtime regressions cannot be fully ruled out without a live WooCommerce site.

## Recommended Improvements

1. Move cart fee exposure to a WooCommerce Store API extension package for first-class Blocks integration.  
2. Add PHPUnit/integration tests for matcher, calculator, formula, and waiver flows.  
3. Add PHPCS (WPCS) to CI.  
4. Optional: batch-load rule names in analytics with a single `WHERE id IN (...)` SQL query.  
5. Optional: resolve webhook host DNS and reject private resolved IPs.  
6. Document REST public vs authenticated endpoints for agency implementers.

## Definition of Done Checklist

| Criterion | Status |
|-----------|--------|
| PHP syntax PASS | Yes |
| Known fatals 0 | Yes (static) |
| Critical security 0 | Yes |
| High security 0 | Yes |
| Critical performance 0 | Yes |
| 100% PHP files scanned | Yes |
| AJAX / REST / SQL / inputs / permissions reviewed | Yes |

**Final status: COMPLETED** (within source-code and environment limits; runtime WC tests blocked as noted).
