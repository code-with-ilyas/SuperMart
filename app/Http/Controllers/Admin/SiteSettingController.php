<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SiteSettingController extends Controller
{
    protected array $imageKeys = [
        'platform_logo',
        'platform_favicon',
        'brand_logo',
        'brand_favicon',
        'hero_image',
        'showcase_1_image',
        'showcase_2_image',
        'showcase_3_image',
        'sidebar_card_image',
    ];

    protected array $textKeys = [
        'platform_name',
        'platform_accent',
        'platform_tagline',
        'brand_name',
        'brand_accent',
        'brand_tagline',
        'support_email',
        'support_phone',
        'support_address',
        'hero_badge',
        'hero_title',
        'hero_subtitle',
        'stat_1_value',
        'stat_1_label',
        'stat_2_value',
        'stat_2_label',
        'stat_3_value',
        'stat_3_label',
        'tile_1_title',
        'tile_1_sub',
        'tile_2_title',
        'tile_2_sub',
        'showcase_1_badge',
        'showcase_1_title',
        'showcase_1_desc',
        'showcase_2_badge',
        'showcase_2_title',
        'showcase_2_desc',
        'showcase_3_badge',
        'showcase_3_title',
        'showcase_3_desc',
        'preview_heading',
        'modules_heading',
        'plans_heading',
        'single_plan_desc',
        'multi_plan_desc',
        'footer_heading',
        'sidebar_card_title',
        'sidebar_card_sub',
    ];

    public function index(Request $request)
    {
        $tenants = Tenant::withCount(['branches', 'users'])->orderBy('name')->get();
        $tenantId = $request->filled('tenant_id') ? (int) $request->query('tenant_id') : null;
        $selectedTenant = $tenantId ? $tenants->firstWhere('id', $tenantId) : null;
        if ($tenantId && ! $selectedTenant) {
            $tenantId = null;
        }

        $settings = SiteSetting::getForTenant($tenantId);
        $customSections = SiteSetting::customSectionsFrom($settings);

        return view('admin.settings.index', compact(
            'tenants',
            'tenantId',
            'selectedTenant',
            'settings',
            'customSections'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $tenantId = $request->filled('tenant_id') ? (int) $request->input('tenant_id') : null;
        $folder = $tenantId ? "tenant-{$tenantId}" : 'global';
        $uploadDir = public_path("uploads/cms/{$folder}");

        $fileRules = [];
        foreach ($this->imageKeys as $key) {
            $fileRules[$key] = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg,ico', 'max:4096'];
        }
        $request->validate($fileRules);

        $current = SiteSetting::getForTenant($tenantId);
        $updates = [];

        foreach ($this->textKeys as $key) {
            if ($tenantId !== null && str_starts_with($key, 'platform_')) {
                continue; // Section 0 is strictly Global (tenant_id = null)
            }
            if ($request->has($key)) {
                $updates[$key] = (string) ($request->input($key) ?? '');
            }
        }

        foreach ($this->imageKeys as $key) {
            if ($tenantId !== null && str_starts_with($key, 'platform_')) {
                continue;
            }

            $oldPath = (string) ($current[$key] ?? '');

            if ($request->boolean("clear_{$key}")) {
                $this->deleteCmsAsset($oldPath);
                $updates[$key] = '';
                continue;
            }

            if ($request->hasFile($key)) {
                File::ensureDirectoryExists($uploadDir);
                $file = $request->file($key);
                $ext = $file->getClientOriginalExtension() ?: 'png';
                $filename = $key . '-' . time() . '-' . Str::random(5) . '.' . $ext;
                $file->move($uploadDir, $filename);

                $this->deleteCmsAsset($oldPath);
                $updates[$key] = "uploads/cms/{$folder}/{$filename}";
            }
        }

        // Section 6: Custom Dynamic Sections
        $sectionsJson = $request->input('custom_sections_json');
        if ($sectionsJson !== null) {
            $sections = json_decode($sectionsJson, true);
            if (! is_array($sections)) {
                $sections = [];
            }

            foreach ($sections as $idx => &$section) {
                $images = is_array($section['images'] ?? null) ? $section['images'] : [];
                $uploaded = $request->file("custom_section_images.{$idx}");
                if (is_array($uploaded)) {
                    File::ensureDirectoryExists($uploadDir);
                    foreach ($uploaded as $file) {
                        if ($file && $file->isValid()) {
                            $ext = $file->getClientOriginalExtension() ?: 'png';
                            $filename = 'sec-' . $idx . '-' . time() . '-' . Str::random(5) . '.' . $ext;
                            $file->move($uploadDir, $filename);
                            $images[] = "uploads/cms/{$folder}/{$filename}";
                        }
                    }
                }
                $section['images'] = array_values(array_filter($images));
            }
            unset($section);

            $updates['custom_sections'] = json_encode(array_values($sections));
        }

        SiteSetting::setForTenant($tenantId, $updates);

        return redirect()
            ->route('admin.settings.index', $tenantId ? ['tenant_id' => $tenantId] : [])
            ->with('success', 'CMS & Branding settings saved successfully.');
    }

    protected function deleteCmsAsset(string $relativePath): void
    {
        if ($relativePath === '' || ! str_starts_with($relativePath, 'uploads/cms/')) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
