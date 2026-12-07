<?php

declare(strict_types=1);

/**
 * Just enough WordPress and WooCommerce to run the engine and the admin code
 * without a site. Every stub here is a function the plugin actually calls, and
 * nothing more: if a test starts needing a stub that does not exist, that is a
 * sign the code under test grew a new dependency worth looking at.
 */

define('ABSPATH', __DIR__ . '/');
define('WCSR_VERSION', 'test');
define('WCSR_URL', 'https://example.test/wp-content/plugins/wc-shipping-rules/');
define('WCSR_PATH', dirname(__DIR__) . '/');

/** @var array<int, array<string, mixed>> */
$GLOBALS['wcsr_options'] = [];

/** @var array<int, array{0: string, 1: string, 2: string}> */
$GLOBALS['wcsr_settings_errors'] = [];

/** @var array<string, array<string, mixed>> */
$GLOBALS['wcsr_registered_settings'] = [];

/** @var array<string, string> */
$GLOBALS['wcsr_method_settings'] = [];

/** @var array<int, array<int, int>> */
$GLOBALS['wcsr_ancestors'] = [];

/** @var array<int, array<string, mixed>> */
$GLOBALS['wcsr_zones'] = [];

function __(string $text, string $domain = 'default'): string
{
    return $text;
}

function esc_html__(string $text, string $domain = 'default'): string
{
    return $text;
}

function esc_html(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES);
}

function esc_attr(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES);
}

function esc_url(string $url): string
{
    return $url;
}

function admin_url(string $path = ''): string
{
    return 'https://example.test/wp-admin/' . ltrim($path, '/');
}

function sanitize_text_field(string $value): string
{
    return trim(strip_tags($value));
}

function sanitize_key(string $value): string
{
    return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', $value) ?? '');
}

function wp_unslash($value)
{
    return $value;
}

function absint($value): int
{
    return abs((int) $value);
}

function get_option(string $name, $default = false)
{
    return $GLOBALS['wcsr_options'][$name] ?? $default;
}

function update_option(string $name, $value): bool
{
    $GLOBALS['wcsr_options'][$name] = $value;

    return true;
}

function delete_option(string $name): bool
{
    unset($GLOBALS['wcsr_options'][$name]);

    return true;
}

function register_setting(string $group, string $option, array $args = []): void
{
    $GLOBALS['wcsr_registered_settings'][$option] = ['group' => $group] + $args;
}

function add_settings_error(string $setting, string $code, string $message, string $type = 'error'): void
{
    $GLOBALS['wcsr_settings_errors'][] = [$setting, $code, $message];
}

function add_action(string $hook, $callback, int $priority = 10, int $acceptedArgs = 1): bool
{
    $GLOBALS['wcsr_hooks'][] = $hook;

    return true;
}

function add_filter(string $hook, $callback, int $priority = 10, int $acceptedArgs = 1): bool
{
    $GLOBALS['wcsr_hooks'][] = $hook;

    return true;
}

function current_user_can(string $capability): bool
{
    return ($GLOBALS['wcsr_can_manage'] ?? true) === true;
}

function wp_die(string $message): void
{
    throw new RuntimeException('wp_die: ' . $message);
}

function wp_verify_nonce(string $nonce, string $action = '-1'): bool
{
    return $nonce === 'test-nonce';
}

function wp_nonce_field(string $action = '-1', string $name = '_wpnonce', bool $referer = true): void
{
    echo '<input type="hidden" name="' . $name . '" value="test-nonce">';
}

function settings_fields(string $group): void
{
    echo '<input type="hidden" name="option_page" value="' . $group . '">';
}

function submit_button(string $text = 'Save Changes', string $type = 'primary', string $name = 'submit', bool $wrap = true): void
{
    echo '<button class="button button-' . $type . '">' . $text . '</button>';
}

function checked($checked, $current = true, bool $echo = true): string
{
    $result = (string) $checked === (string) $current ? ' checked="checked"' : '';

    if ($echo) {
        echo $result;
    }

    return $result;
}

function selected($selected, $current = true, bool $echo = true): string
{
    $result = (string) $selected === (string) $current ? ' selected="selected"' : '';

    if ($echo) {
        echo $result;
    }

    return $result;
}

function wp_enqueue_style(string $handle, string $src = '', array $deps = [], $version = false): void
{
    $GLOBALS['wcsr_enqueued'][] = $handle;
}

function wp_enqueue_script(string $handle, string $src = '', array $deps = [], $version = false, bool $footer = false): void
{
    $GLOBALS['wcsr_enqueued'][] = $handle;
}

function get_ancestors(int $objectId, string $objectType = '', string $resourceType = 'taxonomy'): array
{
    return $GLOBALS['wcsr_ancestors'][$objectId] ?? [];
}

function get_terms(array $args = [])
{
    return $GLOBALS['wcsr_terms'] ?? [];
}

function wc_get_price_decimals(): int
{
    return (int) ($GLOBALS['wcsr_decimals'] ?? 2);
}

/**
 * The parts of WC_Shipping_Method the plugin uses.
 */
class WC_Shipping_Method
{
    public string $id = '';

    public int $instance_id = 0;

    public string $method_title = '';

    public string $method_description = '';

    public array $supports = [];

    public string $title = '';

    public array $form_fields = [];

    public array $settings = [];

    public array $rates = [];

    public string $tax_status = 'taxable';

    public function __construct($instance_id = 0)
    {
        $this->instance_id = (int) $instance_id;
    }

    public function init_settings(): void
    {
        $this->settings = $GLOBALS['wcsr_method_settings'];
    }

    public function get_option(string $key, $default = '')
    {
        return $this->settings[$key] ?? $default;
    }

    public function get_rate_id(): string
    {
        return $this->id . ':' . $this->instance_id;
    }

    public function add_rate(array $args): void
    {
        $this->rates[] = $args;
    }

    public function process_admin_options(): bool
    {
        return true;
    }

    public function is_taxable(): bool
    {
        return true;
    }
}

class WC_Shipping_Zone
{
    public function __construct(private int $zoneId = 0)
    {
    }

    public function get_id(): int
    {
        return $this->zoneId;
    }
}

class WC_Shipping_Zones
{
    public static function get_zones(): array
    {
        return $GLOBALS['wcsr_zones'];
    }

    public static function get_zone_by(string $by = 'zone_id', $id = 0)
    {
        if ($by === 'instance_id') {
            $zoneId = $GLOBALS['wcsr_instance_zones'][(int) $id] ?? false;

            return $zoneId === false ? false : new WC_Shipping_Zone((int) $zoneId);
        }

        return new WC_Shipping_Zone((int) $id);
    }
}
