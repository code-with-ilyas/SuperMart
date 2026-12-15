<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    public const HIDE_FLAG = '__none__';

    public const CLEARABLE_KEYS = [
        'platform_accent',
        'platform_tagline',
        'platform_logo',
        'platform_favicon',
        'brand_accent',
        'brand_tagline',
        'brand_logo',
        'brand_favicon',
        'hero_image',
        'showcase_1_image',
        'showcase_2_image',
        'showcase_3_image',
        'sidebar_card_image',
    ];

    public const DEFAULT_SETTINGS = [
        // Section 0: Super Admin Internal Workspace ONLY
        'platform_name'    => 'SuperMart',
        'platform_accent'  => 'SaaS',
        'platform_tagline' => 'Multi-Tenant Control Center',
        'platform_logo'    => '',
        'platform_favicon' => '',

        // Section 1: Public / Client Identity & Global Contact Sync
        'brand_name'       => 'ICC 2',
        'brand_accent'     => 'Mart',
        'brand_tagline'    => 'Smart Retail POS & Inventory ERP',
        'brand_logo'       => 'assets/images/ilyas.jpeg',
        'brand_favicon'    => 'assets/images/ilyas.jpeg',
        'support_email'    => 'info@icc2mart.com',
        'support_phone'    => '+92 300 0000000',
        'support_address'  => 'Main Commercial Market, Pakistan',

        // Section 2: Hero
        'hero_badge'       => 'WHITE-LABEL RETAIL & POS CLOUD',
        'hero_title'       => 'Run Your Entire Supermarket, POS & Inventory From One Command Center',
        'hero_subtitle'    => 'Real-time billing, batch expiry tracking, supplier purchases, profit & loss reports, and multi-branch control built for modern retail.',
        'hero_image'       => 'images/hero-erp.jpg',
        'stat_1_value'     => '99.9%',
        'stat_1_label'     => 'POS Uptime',
        'stat_2_value'     => '10x',
        'stat_2_label'     => 'Faster Checkout',
        'stat_3_value'     => '24/7',
        'stat_3_label'     => 'Live Stock Sync',
        'tile_1_title'     => 'Barcode POS',
        'tile_1_sub'       => 'Instant thermal receipts',
        'tile_2_title'     => 'Expiry Alerts',
        'tile_2_sub'       => 'Batch-level tracking',

        // Section 3: 3 Showcase Cards
        'showcase_1_image' => 'images/showcase-warehouse.jpg',
        'showcase_1_badge' => 'INVENTORY',
        'showcase_1_title' => 'Smart Stock & Batch Control',
        'showcase_1_desc'  => 'Track every SKU, batch expiry, low-stock threshold, and stock adjustment in real time.',

        'showcase_2_image' => 'images/showcase-dispatch.jpg',
        'showcase_2_badge' => 'BILLING',
        'showcase_2_title' => 'Lightning-Fast Counter POS',
        'showcase_2_desc'  => 'Scan barcodes, hold draft bills, process sale returns, and print 80mm thermal receipts.',

        'showcase_3_image' => 'images/showcase-ledger.jpg',
        'showcase_3_badge' => 'ACCOUNTING',
        'showcase_3_title' => 'Supplier & Profit Ledgers',
        'showcase_3_desc'  => 'Manage supplier purchases, recurring expenses, and daily net profit reports effortlessly.',

        // Section 4: Headings, Plans & Footer
        'preview_heading'  => 'Built for High-Volume Supermarkets',
        'modules_heading'  => 'Complete Retail ERP Modules',
        'plans_heading'    => 'Flexible Branch & SaaS Plans',
        'single_plan_desc' => 'Ideal for single-store supermarkets with full POS, inventory, and expense reporting.',
        'multi_plan_desc'  => 'Built for growing retail chains with centralized analytics and multi-branch isolation.',
        'footer_heading'   => 'Ready to Digitize Your Mart?',

        // Section 5: Client Dashboard Sidebar Bottom Card
        'sidebar_card_title' => 'Need Support?',
        'sidebar_card_sub'   => 'Contact our retail ERP desk anytime.',
        'sidebar_card_image' => '',

        // Section 6: Custom Dynamic Sections (JSON)
        'custom_sections'  => '[]',
    ];

    protected $fillable = ['tenant_id', 'key', 'value'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public static function getForTenant(?int $tenantId = null): array
    {
        $settings = self::DEFAULT_SETTINGS;

        if (! Schema::hasTable('site_settings')) {
            return $settings;
        }

        // 1. Global defaults (tenant_id = null)
        $globalRows = self::query()->whereNull('tenant_id')->pluck('value', 'key')->all();
        foreach ($globalRows as $key => $val) {
            $settings[$key] = ($val === self::HIDE_FLAG) ? '' : ($val ?? '');
        }

        // 2. Client-specific overrides
        if ($tenantId) {
            $tenantRows = self::query()->where('tenant_id', $tenantId)->pluck('value', 'key')->all();
            foreach ($tenantRows as $key => $val) {
                if ($val === self::HIDE_FLAG) {
                    $settings[$key] = '';
                } elseif ($val !== null && $val !== '') {
                    $settings[$key] = $val;
                } elseif (in_array($key, self::CLEARABLE_KEYS, true)) {
                    $settings[$key] = '';
                }
            }
        }

        return $settings;
    }

    public static function setForTenant(?int $tenantId, array $values): void
    {
        foreach ($values as $key => $value) {
            $storedValue = $value;
            if (($value === null || $value === '') && in_array($key, self::CLEARABLE_KEYS, true)) {
                $storedValue = self::HIDE_FLAG;
            }

            if ($tenantId === null) {
                $existing = self::query()->whereNull('tenant_id')->where('key', $key)->first();
                if ($existing) {
                    $existing->update(['value' => $storedValue]);
                } else {
                    self::create(['tenant_id' => null, 'key' => $key, 'value' => $storedValue]);
                }
            } else {
                self::updateOrCreate(
                    ['tenant_id' => $tenantId, 'key' => $key],
                    ['value' => $storedValue]
                );
            }
        }
    }

    /**
     * Strictly reads tenant_id = null ONLY for Super Admin internal workspace.
     */
    public static function getPlatformBrand(): array
    {
        $all = self::getForTenant(null);
        $name = trim((string) ($all['platform_name'] ?? 'SuperMart'));
        $accent = trim((string) ($all['platform_accent'] ?? ''));
        $fullName = $accent !== '' ? "{$name} {$accent}" : $name;

        $logoRel = trim((string) ($all['platform_logo'] ?? ''));
        $favRel  = trim((string) ($all['platform_favicon'] ?? ''));

        $words = preg_split('/\s+/', $fullName) ?: ['S'];
        $initials = strtoupper(collect($words)->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));

        return [
            'name'        => $name,
            'accent'      => $accent,
            'full_name'   => $fullName,
            'upper_name'  => strtoupper($fullName),
            'tagline'     => (string) ($all['platform_tagline'] ?? ''),
            'initials'    => $initials ?: 'SM',
            'logo_url'    => $logoRel !== '' ? asset($logoRel) : null,
            'favicon_url' => $favRel !== '' ? asset($favRel) : null,
        ];
    }

    /**
     * Unified white-label brand & contact snapshot for public/client ERP.
     */
    public static function brandContext(?int $tenantId = null): array
    {
        if ($tenantId === null && auth()->check() && ! auth()->user()->isSuperAdmin()) {
            $tenantId = auth()->user()->tenant_id;
        }
        if ($tenantId === null && request()->attributes->has('active_tenant')) {
            $tenantId = request()->attributes->get('active_tenant')?->id;
        }

        $all = self::getForTenant($tenantId);

        $name   = trim((string) ($all['brand_name'] ?? 'ICC 2'));
        $accent = trim((string) ($all['brand_accent'] ?? ''));
        $tagline  = trim((string) ($all['brand_tagline'] ?? ''));

        $logoRel = trim((string) ($all['brand_logo'] ?? ''));
        $favRel  = trim((string) ($all['brand_favicon'] ?? ''));

        $phone   = trim((string) ($all['support_phone'] ?? ''));
        $email   = trim((string) ($all['support_email'] ?? ''));
        $address = trim((string) ($all['support_address'] ?? ''));

        // A known tenant must always be branded with its OWN account identity.
        // Never leak the global/default brand (e.g. "ICC 2") or global contact
        // details into a tenant workspace or its print pages.
        if ($tenantId) {
            $tenant = Tenant::find($tenantId);
            $rows = Schema::hasTable('site_settings')
                ? self::query()->where('tenant_id', $tenantId)->pluck('value', 'key')->all()
                : [];

            $rowValue = function (string $key) use ($rows): ?string {
                if (! array_key_exists($key, $rows)) {
                    return null;
                }

                return $rows[$key] === self::HIDE_FLAG ? '' : trim((string) ($rows[$key] ?? ''));
            };

            $tenantBrandName = $rowValue('brand_name');
            $name = ($tenantBrandName !== null && $tenantBrandName !== '')
                ? $tenantBrandName
                : trim((string) ($tenant?->name ?? $name));

            // Only a tenant-level accent may extend the tenant's own name.
            $accent = $rowValue('brand_accent') ?? '';

            // Only a tenant-level tagline may appear on tenant pages/invoices;
            // never leak the global/default tagline into a tenant workspace.
            $tagline = $rowValue('brand_tagline') ?? '';

            $logoRel = $rowValue('brand_logo') ?? '';
            $favRel  = $rowValue('brand_favicon') ?? '';

            $tenantPhone = $rowValue('support_phone');
            $phone = ($tenantPhone !== null && $tenantPhone !== '')
                ? $tenantPhone
                : trim((string) ($tenant?->phone ?? ''));

            $tenantEmail = $rowValue('support_email');
            $email = ($tenantEmail !== null && $tenantEmail !== '')
                ? $tenantEmail
                : trim((string) ($tenant?->email ?? ''));

            $address = $rowValue('support_address') ?? '';
        }

        $fullName = $accent !== '' ? "{$name} {$accent}" : $name;

        $logoPath = ($logoRel !== '' && file_exists(public_path($logoRel))) ? public_path($logoRel) : null;
        $logoUrl  = $logoRel !== '' ? asset($logoRel) : null;
        $favUrl   = $favRel !== '' ? asset($favRel) : null;

        $phoneDigits = preg_replace('/\D+/', '', $phone) ?: '';

        $words = preg_split('/\s+/', $fullName) ?: ['S'];
        $initials = strtoupper(collect($words)->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));

        return [
            'tenant_id'     => $tenantId,
            'name'          => $name,
            'accent'        => $accent,
            'full_name'     => $fullName,
            'upper_name'    => strtoupper($fullName),
            'tagline'       => $tagline,
            'upper_tagline' => strtoupper($tagline),
            'initials'      => $initials ?: 'SM',
            'logo_url'      => $logoUrl,
            'logo_path'     => $logoPath,
            'favicon_url'   => $favUrl,
            'phone'         => $phone,
            'phone_digits'  => $phoneDigits,
            'email'         => $email,
            'address'       => $address,
            'footer_title'  => $fullName . ' POS',
        ];
    }

    public static function customSectionsFrom(array $settings): array
    {
        $raw = $settings['custom_sections'] ?? '[]';
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
