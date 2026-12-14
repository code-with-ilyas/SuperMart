<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $clientSlug = trim((string) $request->query('client', ''));
        $tenant = $clientSlug !== '' ? Tenant::where('slug', $clientSlug)->first() : null;

        if ($tenant) {
            $request->attributes->set('active_tenant', $tenant);
        }

        $settings = SiteSetting::getForTenant($tenant?->id);
        $brand = SiteSetting::brandContext($tenant?->id);
        $customSections = SiteSetting::customSectionsFrom($settings);
        $modules = Tenant::AVAILABLE_MODULES;

        return view('home', compact(
            'tenant',
            'settings',
            'brand',
            'customSections',
            'modules',
            'clientSlug'
        ));
    }
}
