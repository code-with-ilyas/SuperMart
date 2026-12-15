<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@php
    $authUser = auth()->user();
    $isSuperAdmin = $authUser && $authUser->isSuperAdmin();
    $layoutBrand = $isSuperAdmin
        ? \App\Models\SiteSetting::getPlatformBrand()
        : \App\Models\SiteSetting::brandContext($authUser?->tenant_id);
    $clientSettings = $isSuperAdmin ? [] : \App\Models\SiteSetting::getForTenant($authUser?->tenant_id);
    $activeTenant = $isSuperAdmin ? null : $authUser?->tenant;
@endphp
<head>
    <title>{{ $layoutBrand['full_name'] ?? 'SuperMart' }}</title>
    @if(!empty($layoutBrand['favicon_url']))
        <link rel="icon" type="image/png" href="{{ $layoutBrand['favicon_url'] }}">
    @endif
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    {{-- Bootstrap + FontAwesome are vendored locally (public/vendor) so the UI
         renders identically even when a shop's internet/CDN is unavailable. --}}
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/fonts-embedded.css') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .content-white :is(h1, h2, h3, h4):not([class*="text-"]) {
            color: #ffffff !important;
        }

        /* ============================================================ */
        /* BASE RESET                                                    */
        /* ============================================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --text-primary: #0f1e33;
            --text-secondary: #4b5b70;
            --text-muted: #8fa1b5;
            --accent: #10b981;
            --accent-dark: #059669;
            --accent-soft: #ecfdf5;
            --accent-blue: #2563eb;
            --accent-emerald-soft: #eff6ff;
            --navy: #0b1f3a;
            --navy-2: #0e2a4a;
            --border-color: #e3ebf2;
            --border-soft: #eef3f7;
            --bg-hover: #f4f8fb;
            --bg-app: #f6f8fb;
            --card-shadow: 0 6px 24px rgba(11, 31, 58, 0.05);
            --card-shadow-hover: 0 14px 34px rgba(11, 31, 58, 0.10);
        }

        body,
        html {
            margin: 0;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-app);
            height: 100dvh;
            overflow: hidden;
            color: var(--text-primary);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .app-layout {
            display: flex;
            height: 100dvh;
            min-height: 0;
        }

        /* ============================================================ */
        /* SIDEBAR — DEEP NAVY + EMERALD (#0B1F3A -> #0E2A4A)           */
        /* ============================================================ */
        .sidebar {
            width: 248px;
            background:
                radial-gradient(120% 60% at 0% 0%, rgba(16, 185, 129, 0.16) 0%, rgba(16, 185, 129, 0) 55%),
                linear-gradient(180deg, #0B1F3A 0%, #0c2442 55%, #0E2A4A 100%);
            color: #ffffff;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 6px 0 32px rgba(11, 31, 58, 0.22);
            border-right: 1px solid rgba(255, 255, 255, 0.07);
        }

        .sidebar-header {
            padding: 8px 14px 7px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.10);
            background: rgba(0, 0, 0, 0.14);
        }

        .sidebar-header img {
            width: 44px;
            height: 44px;
            object-fit: contain;
            border-radius: 10px;
            flex-shrink: 0;
            background: #ffffff;
            padding: 2px;
        }

        .sidebar-nav {
            flex: 1;
            min-height: 0;
            padding: 8px 10px 8px 10px;
            display: flex;
            flex-direction: column;
            gap: 0;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
        }

        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-track { background: transparent; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.18); border-radius: 10px; }
        .sidebar-nav::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.32); }

        .nav-section-label {
            color: #7dd3b8;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: 1.6px;
            text-transform: uppercase;
            padding: 6px 10px 1px 10px;
            margin-top: 1px;
            position: relative;
        }

        .nav-section-label::after {
            content: '';
            position: absolute;
            left: 12px;
            right: 12px;
            bottom: 0;
            height: 1px;
            background: linear-gradient(to right, rgba(255, 255, 255, 0.14), transparent);
        }

        .nav-section-label:first-child { padding-top: 2px; }
        .nav-section-label:first-child::after { display: none; }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 4.5px 10px;
            color: rgba(255, 255, 255, 0.78);
            text-decoration: none;
            border-radius: 9px;
            font-size: 12.5px;
            line-height: 1.25;
            font-weight: 500;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            white-space: nowrap;
            border: 1px solid transparent;
        }

        .sidebar-nav a .nav-icon {
            font-size: 14px;
            width: 24px;
            text-align: center;
            flex-shrink: 0;
            color: rgba(255, 255, 255, 0.65);
            transition: color 0.2s;
        }

        .sidebar-nav a .nav-label { flex: 1; font-weight: 500; }

        .sidebar-nav a .nav-badge {
            background: rgba(16, 185, 129, 0.22);
            color: #6ee7b7;
            font-size: 9px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 20px;
            letter-spacing: 0.5px;
            border: 1px solid rgba(16, 185, 129, 0.45);
        }

        .sidebar-nav a:hover {
            background: rgba(255, 255, 255, 0.07);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.07);
            transform: translateX(2px);
        }

        .sidebar-nav a:hover .nav-icon { color: #34d399; }

        .sidebar-nav a.active {
            background: linear-gradient(90deg, #10b981 0%, #0ea271 60%, rgba(16, 185, 129, 0.55) 100%);
            color: #ffffff;
            border-color: rgba(16, 185, 129, 0.55);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.35);
            font-weight: 600;
        }

        .sidebar-nav a.active .nav-icon { color: #ffffff; }
        .sidebar-nav a.active .nav-badge { background: rgba(255,255,255,0.22); color: #ffffff; border-color: rgba(255,255,255,0.35); }

        .dropdown-btn {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            padding: 4.5px 10px;
            background: transparent;
            border: 1px solid transparent;
            color: rgba(255, 255, 255, 0.78);
            font-weight: 500;
            font-size: 12.5px;
            border-radius: 9px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            font-family: inherit;
            gap: 11px;
        }

        .dropdown-btn .dropdown-icon { font-size: 14px; width: 24px; text-align: center; flex-shrink: 0; color: rgba(255, 255, 255, 0.65); }
        .dropdown-btn .dropdown-label { flex: 1; text-align: left; font-weight: 500; }
        .dropdown-btn .arrow { font-size: 10px; color: rgba(255, 255, 255, 0.5); transition: transform 0.3s ease; flex-shrink: 0; }
        .dropdown-btn .arrow.rotated { transform: rotate(180deg); }

        .dropdown-btn:hover,
        .dropdown-btn.dropdown-open {
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.08);
        }

        .dropdown-btn:hover .dropdown-icon,
        .dropdown-btn.dropdown-open .dropdown-icon { color: #34d399; }

        .dropdown-content {
            display: none;
            flex-direction: column;
            padding: 4px 0 4px 10px;
            margin: 2px 0 4px 12px;
            gap: 2px;
            border-left: 1.5px solid rgba(255, 255, 255, 0.16);
        }

        .dropdown-content.open { display: flex; animation: slideDown 0.22s ease-out; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }

        .dropdown-content a {
            padding: 4.5px 10px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.72);
            border-radius: 8px;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 9px;
            white-space: nowrap;
            border: 1px solid transparent;
            font-weight: 500;
        }

        .dropdown-content a .sub-icon { font-size: 12px; width: 18px; text-align: center; flex-shrink: 0; opacity: 0.75; }
        .dropdown-content a:hover { background: rgba(255, 255, 255, 0.08); color: #ffffff; transform: translateX(2px); }
        .dropdown-content a.active {
            background: linear-gradient(90deg, #10b981 0%, rgba(16, 185, 129, 0.55) 100%);
            color: #ffffff;
            border-color: rgba(16, 185, 129, 0.45);
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.30);
            font-weight: 600;
        }

        .dropdown-content a .expiry-badge {
            margin-left: auto;
            background: #E11D2E;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 20px;
        }

        .nav-divider { height: 1px; background: linear-gradient(to right, rgba(255, 255, 255, 0.14), transparent); margin: 6px 12px; }

        .sidebar-footer {
            padding: 7px 12px 8px 12px;
            border-top: 1px solid rgba(255, 255, 255, 0.10);
            background: rgba(0, 0, 0, 0.16);
        }

        .logout-btn {
            width: 100%;
            background: rgba(225, 29, 46, 0.16);
            border: 1px solid rgba(225, 29, 46, 0.40);
            color: #ffffff;
            padding: 7px 12px;
            border-radius: 9px;
            cursor: pointer;
            font-size: 12.5px;
            font-weight: 600;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: #E11D2E;
            border-color: #E11D2E;
            box-shadow: 0 4px 12px rgba(225, 29, 46, 0.35);
        }

        .logout-btn svg { width: 16px; height: 16px; stroke: #ffffff; }

        .sidebar-footer .version-info {
            color: rgba(255, 255, 255, 0.45);
            font-size: 10px;
            text-align: center;
            margin-top: 5px;
            letter-spacing: 0.4px;
            font-weight: 500;
        }

        /* ============================================================ */
        /* MAIN CONTENT                                                  */
        /* ============================================================ */
        .main-content {
            flex: 1;
            margin-left: 248px;
            padding: 12px 16px 14px 16px;
            background:
                radial-gradient(90% 320px at 100% 0%, rgba(16, 185, 129, 0.06) 0%, rgba(16, 185, 129, 0) 60%),
                var(--bg-app);
            height: 100dvh;
            min-height: 0;
            min-width: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: margin-left 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            color: var(--text-primary);
        }

        /* ============================================================ */
        /* TOPBAR                                                        */
        /* ============================================================ */
        .topbar {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 14px;
            box-shadow: var(--card-shadow);
            padding: 6px 14px;
            margin-bottom: 10px;
            flex-shrink: 0;
        }

        /* ============================================================ */
        /* COMPONENTS — CARDS / BUTTONS / TABLES / FORMS                 */
        /* ============================================================ */
        .card {
            border: 1px solid var(--border-color) !important;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, var(--navy) 0%, var(--navy-2) 100%);
            color: #ffffff;
            border-bottom: 1px solid rgba(16, 185, 129, 0.35);
        }

        .card-header :is(h1, h2, h3, h4, h5, h6) { color: #ffffff; }

        .btn {
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.18s ease;
        }

        .btn:active { transform: translateY(1px) scale(0.99); }

        .btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-color: #059669;
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.28);
        }

        .btn-primary:hover, .btn-primary:focus {
            background: linear-gradient(135deg, #0ea271 0%, #047857 100%);
            border-color: #047857;
            box-shadow: 0 10px 22px rgba(16, 185, 129, 0.34);
        }

        .btn-navy {
            background: linear-gradient(135deg, var(--navy) 0%, var(--navy-2) 100%);
            border: 1px solid var(--navy-2);
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(11, 31, 58, 0.22);
        }

        .btn-navy:hover { color: #ffffff; box-shadow: 0 10px 22px rgba(11, 31, 58, 0.28); }

        .btn-danger {
            background: linear-gradient(135deg, #f43f5e 0%, #e11d48 100%);
            border-color: #e11d48;
        }

        .table { --bs-table-bg: transparent; }

        .table thead th {
            background: #f1f5f9;
            color: var(--navy);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            border-bottom: 1px solid var(--border-color);
            padding-top: 12px;
            padding-bottom: 12px;
        }

        .table tbody td { border-bottom: 1px solid var(--border-soft); vertical-align: middle; }
        .table-hover tbody tr:hover { background: #f4fbf7; }

        .form-control, .form-select {
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 0.55rem 0.8rem;
            color: var(--text-primary);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.18);
        }

        .form-check-input:checked {
            background-color: var(--accent);
            border-color: var(--accent);
        }

        .form-check-input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.18);
        }

        .alert { border-radius: 12px; border: none; box-shadow: var(--card-shadow); }

        .badge { border-radius: 999px; font-weight: 600; }

        .page-hero {
            background:
                radial-gradient(80% 160% at 100% 0%, rgba(16, 185, 129, 0.28) 0%, rgba(16, 185, 129, 0) 55%),
                linear-gradient(135deg, var(--navy) 0%, var(--navy-2) 100%);
            border-radius: 18px;
            box-shadow: 0 14px 34px rgba(11, 31, 58, 0.18);
        }

        .stat-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 18px;
            box-shadow: var(--card-shadow);
            transition: all 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--card-shadow-hover);
        }

        .stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .menu-toggle {
            display: none;
            background: #ffffff;
            border: 1px solid var(--border-color);
            font-size: 22px;
            color: var(--text-primary);
            padding: 10px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
        }

        .menu-toggle:hover {
            background: var(--bg-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
        }

        /* ============================================================ */
        /* FIXED-HEIGHT SHELL — the page itself never scrolls.           */
        /* Sidebar + topbar stay put; only table/list regions scroll     */
        /* internally (with sticky headers).                             */
        /* ============================================================ */
        .page-content {
            flex: 1;
            min-height: 0;
            min-width: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .page-content > * {
            flex: 1;
            min-height: 0;
            min-width: 0;
        }

        .page-content > *:not(.flex) {
            display: flex;
            flex-direction: column;
        }

        .page-content > * > * { flex-shrink: 0; min-width: 0; }

        /* Flex items get blockified — keep style/script/template invisible */
        .page-content style,
        .page-content script,
        .page-content template { display: none !important; }

        /* Height chain through Bootstrap rows/columns */
        .page-content .row { min-height: 0; }

        .page-content .grid > * {
            min-height: 0;
            min-width: 0;
        }

        /* Long root-level forms (e.g. admin settings) scroll internally */
        .page-content > * > form {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
        }

        /* Cards holding a bare table scroll the table area internally */
        .page-content > * > .bg-white:has(> table) {
            flex: 1;
            min-height: 0;
            overflow: auto;
        }
        @media (min-width: 992px) {
            .page-content > * > .row,
            .page-content .row:has(> [class*="col-"] > .card) { flex-wrap: nowrap; }
        }
        @media (max-width: 991.98px) {
            /* Stacked columns on small screens: the content region scrolls
               internally (body/sidebar/topbar still fixed). */
            .page-content > * { overflow-y: auto; scrollbar-width: thin; }
        }
        .page-content > * > .row:last-child { flex: 1; min-height: 0; }
        .page-content .row:has(.table-responsive) { flex: 1; min-height: 0; }
        .page-content .row > [class*="col-"] {
            display: flex;
            flex-direction: column;
            min-height: 0;
            min-width: 0;
        }

        /* Cards become height-bounded flex columns; bodies/tables scroll inside */
        .page-content .card {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .page-content .card-header,
        .page-content .card-footer { flex-shrink: 0; }

        .page-content .card-body {
            overflow: auto;
            min-height: 0;
            scrollbar-width: thin;
        }

        .page-content .card-body:has(> .table-responsive) {
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .page-content .table-responsive {
            flex: 1;
            min-height: 0;
            overflow: auto;
            scrollbar-width: thin;
        }

        /* Tailwind-style table cards (bg-white wrapper + overflow-x-auto) */
        .page-content .bg-white:has(.overflow-x-auto) {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .page-content .bg-white:has(.overflow-x-auto) > div:has(> .overflow-x-auto) {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
        }

        .page-content .overflow-x-auto {
            flex: 1;
            min-height: 0;
            overflow: auto;
            scrollbar-width: thin;
        }

        /* The main table/list/form card fills the remaining height */
        .page-content > * > .card:has(.table-responsive),
        .page-content > * > .bg-white:has(.overflow-x-auto),
        .page-content > * > .card:last-child,
        .page-content > * > .bg-white:last-child:has(> form) {
            flex: 1;
            min-height: 0;
        }

        /* Tailwind form cards: the form scrolls internally when squeezed */
        .page-content > * > .bg-white:has(> form) {
            display: flex;
            flex-direction: column;
        }

        .page-content > * > .bg-white > form {
            flex: 1;
            min-height: 0;
            overflow: auto;
            scrollbar-width: thin;
        }

        .page-content .row > [class*="col-"] > .card:last-child {
            flex: 1;
            min-height: 0;
        }

        /* Sticky table headers inside scrolling regions */
        .page-content table thead th {
            position: sticky;
            top: 0;
            z-index: 4;
            background: #eef3f7;
            box-shadow: inset 0 -1px 0 var(--border-color);
        }

        /* Thin, unobtrusive scrollbars for internal regions */
        .page-content ::-webkit-scrollbar { width: 6px; height: 6px; }
        .page-content ::-webkit-scrollbar-track { background: transparent; }
        .page-content ::-webkit-scrollbar-thumb { background: #c3d2e0; border-radius: 10px; }
        .page-content ::-webkit-scrollbar-thumb:hover { background: #9db4c8; }

        /* ============================================================ */
        /* COMPACT DENSITY — screens fit the viewport                    */
        /* ============================================================ */
        .page-content .py-10, .page-content .py-8 { padding-top: .6rem !important; padding-bottom: .6rem !important; }
        .page-content .py-6, .page-content .py-5 { padding-top: .5rem !important; padding-bottom: .5rem !important; }
        .page-content .py-4 { padding-top: .45rem !important; padding-bottom: .45rem !important; }
        .page-content .p-6 { padding: .8rem !important; }
        .page-content .p-5 { padding: .7rem !important; }
        .page-content .p-4 { padding: .65rem !important; }
        .page-content .mb-8 { margin-bottom: .7rem !important; }
        .page-content .mb-6 { margin-bottom: .55rem !important; }
        .page-content .mb-5, .page-content .mb-4 { margin-bottom: .5rem !important; }
        .page-content .mb-3 { margin-bottom: .4rem !important; }
        .page-content .mt-6, .page-content .mt-5, .page-content .mt-4 { margin-top: .5rem !important; }
        .page-content .gap-8 { gap: .8rem !important; }
        .page-content .gap-5 { gap: .7rem !important; }
        .page-content .gap-4 { gap: .6rem !important; }
        .page-content .g-4 { --bs-gutter-x: 1rem; --bs-gutter-y: .6rem; }
        .page-content .g-3 { --bs-gutter-x: .8rem; --bs-gutter-y: .5rem; }

        .page-content h1 { font-size: 1.25rem !important; }
        .page-content h2 { font-size: 1.1rem !important; }
        .page-content h3 { font-size: 1rem !important; }

        .page-content .card-body { padding: .7rem .9rem; }
        .page-content .card-header { padding: .5rem .9rem; }

        .page-content table td { padding-top: .32rem !important; padding-bottom: .32rem !important; font-size: .8rem; }
        .page-content table th { padding-top: .4rem !important; padding-bottom: .4rem !important; font-size: .68rem; }

        .page-content .form-control,
        .page-content .form-select { padding: .34rem .6rem; font-size: .85rem; }
        .page-content .form-label { margin-bottom: .2rem; font-size: .8rem; font-weight: 600; }
        .page-content .form-text { font-size: .72rem; }

        .page-content .btn { padding: .34rem .75rem; font-size: .84rem; }
        .page-content .btn-sm { padding: .22rem .55rem; font-size: .76rem; }

        .page-content .stat-card { padding: .65rem .85rem !important; border-radius: 14px; }
        .page-content .stat-icon { width: 32px; height: 32px; font-size: 14px; border-radius: 9px; }
        .page-content .page-hero { padding: .5rem 1rem !important; border-radius: 14px; }
        .page-content .stat-card p:last-of-type { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }

        .page-content .alert { padding: .5rem .8rem; margin-bottom: .5rem; }
        .page-content .pagination { margin-bottom: 0; }
        .page-content .page-link { padding: .24rem .55rem; font-size: .8rem; }

        /* Chart containers stay compact so dashboards fit */
        .page-content .relative.h-72 { height: 4.25rem !important; }
        .page-content .stat-card p { line-height: 1.3; }
        .page-content .stat-card h4 { font-size: .62rem; }
        .page-content canvas { max-height: 100%; }

        /* ============================================================ */
        /* THEME NORMALIZATION — navy + emerald everywhere               */
        /* ============================================================ */
        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-color: #059669;
        }
        .btn-success:hover, .btn-success:focus { background: linear-gradient(135deg, #0ea271 0%, #047857 100%); border-color: #047857; }

        .btn-info {
            background: linear-gradient(135deg, var(--navy) 0%, var(--navy-2) 100%);
            border-color: var(--navy-2);
            color: #ffffff;
        }
        .btn-info:hover, .btn-info:focus { background: linear-gradient(135deg, var(--navy-2) 0%, #14365e 100%); border-color: #14365e; color: #ffffff; }

        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            border-color: #d97706;
            color: #ffffff;
        }
        .btn-warning:hover, .btn-warning:focus { background: linear-gradient(135deg, #d97706 0%, #b45309 100%); border-color: #b45309; color: #ffffff; }

        .btn-secondary { background: #64748b; border-color: #64748b; }
        .btn-secondary:hover, .btn-secondary:focus { background: #475569; border-color: #475569; }

        .btn-outline-primary { color: var(--navy); border-color: var(--navy); }
        .btn-outline-primary:hover { background: var(--navy); border-color: var(--navy); color: #ffffff; }
        .btn-outline-success { color: #059669; border-color: #059669; }
        .btn-outline-success:hover { background: #059669; border-color: #059669; color: #ffffff; }
        .btn-outline-info { color: var(--navy-2); border-color: var(--navy-2); }
        .btn-outline-info:hover { background: var(--navy-2); border-color: var(--navy-2); color: #ffffff; }
        .btn-outline-warning { color: #b45309; border-color: #d97706; }
        .btn-outline-warning:hover { background: #d97706; border-color: #d97706; color: #ffffff; }
        .btn-outline-secondary { color: #475569; border-color: #94a3b8; }
        .btn-outline-secondary:hover { background: #64748b; border-color: #64748b; color: #ffffff; }
        .btn-outline-danger { color: #e11d48; border-color: #e11d48; }
        .btn-outline-danger:hover { background: #e11d48; border-color: #e11d48; color: #ffffff; }

        .page-content .bg-primary { background-color: var(--navy) !important; }
        .page-content .bg-success { background-color: #059669 !important; }
        .page-content .bg-info { background-color: #0d9488 !important; }
        .page-content .bg-warning { background-color: #f59e0b !important; }
        .page-content .bg-danger { background-color: #e11d48 !important; }
        .page-content .bg-secondary { background-color: #64748b !important; }
        .page-content .text-primary { color: var(--navy) !important; }
        .page-content .text-success { color: #059669 !important; }
        .page-content .text-info { color: #0d9488 !important; }
        .page-content .text-warning { color: #d97706 !important; }
        .page-content .text-danger { color: #dc2626 !important; }
        .page-content .border-primary { border-color: var(--navy) !important; }
        .page-content .border-success { border-color: #059669 !important; }
        .page-content .border-info { border-color: #0d9488 !important; }
        .page-content .border-warning { border-color: #f59e0b !important; }

        .alert-primary { background: #eef3f7; color: var(--navy); }
        .alert-success { background: #ecfdf5; color: #065f46; }
        .alert-info { background: #f0fdfa; color: #115e59; }
        .alert-warning { background: #fffbeb; color: #92400e; }
        .alert-danger { background: #fef2f2; color: #991b1b; }
        .alert-secondary { background: #f1f5f9; color: #334155; }

        .page-item.active .page-link { background: #059669; border-color: #059669; color: #ffffff; }
        .page-link { color: var(--navy); }
        .page-link:hover { color: #047857; background: #ecfdf5; }

        .nav-tabs .nav-link { color: var(--text-secondary); }
        .nav-tabs .nav-link.active { color: #047857; border-color: var(--border-color) var(--border-color) #ffffff; }
        .nav-pills .nav-link.active { background: #059669; }

        .progress-bar { background: linear-gradient(90deg, #10b981, #059669); }
        .list-group-item.active { background: var(--navy); border-color: var(--navy); }
        .dropdown-item:active { background: #059669; }

        .table-primary { --bs-table-bg: #eef3f7; --bs-table-color: var(--navy); }
        .table-success { --bs-table-bg: #ecfdf5; }
        .table-info { --bs-table-bg: #f0fdfa; }
        .table-warning { --bs-table-bg: #fffbeb; }
        .table-danger { --bs-table-bg: #fef2f2; }

        /* Leftover Tailwind blue accents map onto the theme */
        .page-content .text-emerald-600, .page-content .text-emerald-700 { color: #059669 !important; }
        .page-content .bg-emerald-50, .page-content .bg-emerald-100 { background-color: #ecfdf5 !important; }
        .page-content .border-emerald-100, .page-content .border-emerald-200 { border-color: #a7e8cd !important; }
        .page-content .hover\:bg-emerald-50:hover { background-color: #ecfdf5 !important; }

        /* Short screens: tighten the sidebar so every item stays visible */
        @media (max-height: 820px) {
            .sidebar-nav a, .dropdown-btn { padding-top: 3.5px; padding-bottom: 3.5px; }
            .nav-section-label { padding-top: 4px; }
            .sidebar-header { padding: 6px 14px 5px 14px; }
            .sidebar-footer .version-info { display: none; }
            .sidebar-footer { padding: 6px 12px 7px 12px; }
        }

        /* ============================================================ */
        /* MOBILE                                                        */
        /* ============================================================ */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1000;
                width: 288px;
                border-radius: 0 20px 20px 0;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .menu-toggle {
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }

            .main-content {
                margin-left: 0;
                padding: 10px 12px 12px 12px;
            }

            .sidebar-overlay {
                display: none;
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, 0.3);
                z-index: 999;
                backdrop-filter: blur(6px);
                animation: fadeIn 0.3s ease;
            }

            .sidebar-overlay.show {
                display: block;
            }

            @keyframes fadeIn {
                from {
                    opacity: 0;
                }

                to {
                    opacity: 1;
                }
            }

            .dropdown-content {
                padding-left: 12px;
            }
        }
    </style>
</head>

<body class="font-sans antialiased">
    <div class="app-layout">
        <!-- Overlay for mobile -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

        {{-- Sidebar --}}
        <aside class="sidebar" id="sidebar">
            <!-- Header -->
            <div class="sidebar-header">
                @include('partials.logo', [
                    'brand' => $layoutBrand,
                    'size' => 34,
                    'textColor' => '#ffffff',
                    'accentColor' => '#4ade80',
                    'subColor' => 'rgba(255,255,255,0.68)',
                ])
            </div>

            <!-- Navigation -->
            <nav class="sidebar-nav">

                @php $user = auth()->user(); @endphp

                @if($isSuperAdmin)
                    <div class="nav-section-label">SaaS Platform</div>

                    <a href="{{ route('home') }}">
                        <span class="nav-icon"><i class="fas fa-globe"></i></span>
                        <span class="nav-label">Home Page</span>
                    </a>

                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-shield-alt"></i></span>
                        <span class="nav-label">Super Admin</span>
                    </a>

                    <a href="{{ route('admin.tenants.index') }}" class="{{ request()->routeIs('admin.tenants.*') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-building"></i></span>
                        <span class="nav-label">Clients &amp; Subscriptions</span>
                    </a>

                    <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-palette"></i></span>
                        <span class="nav-label">Home Page Settings</span>
                    </a>
                @else
                {{-- ============================================================ --}}
                {{-- TENANT NAV — links follow the user's role permissions          --}}
                {{-- ============================================================ --}}
                @php
                    $can = fn (string $module) => $user->hasPermission($module);
                    $mod = fn (string $module) => ! $activeTenant || $activeTenant->hasModule($module);
                    $showTransactions = ($can('purchases') && $mod('supplier_purchases')) || ($can('reports') && $mod('trading_report')) || ($can('pos') && $mod('sale_returns'));
                    $showInventory = ($can('products') && $mod('products')) || ($can('stocks') && ($mod('stocks') || $mod('stock_outs') || $mod('stock_adjustments') || $mod('low_stock') || $mod('short_expiry')));
                    $showFinance = ($can('expenses') && ($mod('expenses') || $mod('recurring_expenses'))) || ($can('reports') && $mod('expenses'));
                    $showAnalytics = $can('reports') && $mod('reports');
                    $showMartRecords = $can('reports') && ($mod('mart_records') || $mod('stock_reports'));
                    $showRelations = ($can('customers') && $mod('customers')) || ($can('suppliers') && $mod('suppliers')) || $can('team');
                @endphp

                <div class="nav-section-label">Main</div>

                <a href="{{ url('/?client=' . ($activeTenant?->slug ?? '')) }}">
                    <span class="nav-icon"><i class="fas fa-globe"></i></span>
                    <span class="nav-label">Home Page</span>
                </a>

                @if($can('dashboard'))
                <a href="{{ url('/dashboard') }}" class="{{ request()->is('dashboard') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-chart-pie"></i></span>
                    <span class="nav-label">Dashboard</span>
                </a>
                @endif

                @if($can('pos') && $mod('pos'))
                <a href="{{ route('pos.index') }}" class="{{ request()->routeIs('pos.*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-cash-register"></i></span>
                    <span class="nav-label">Point of Sale</span>
                    <span class="nav-badge">POS</span>
                </a>
                @endif

                @if($showRelations)
                <div class="nav-section-label">Relations</div>

                @if($can('customers') && $mod('customers'))
                <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') && ! request()->routeIs('customers.ledger*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-users"></i></span>
                    <span class="nav-label">Customers</span>
                </a>
                <a href="{{ route('customer-ledger.index') }}" class="{{ request()->routeIs('customer-ledger.*', 'customers.ledger*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-book-open"></i></span>
                    <span class="nav-label">Customer Ledger</span>
                </a>
                @endif

                @if($can('suppliers') && $mod('suppliers'))
                <a href="{{ route('suppliers.index') }}" class="{{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-truck"></i></span>
                    <span class="nav-label">Suppliers</span>
                </a>
                @endif

                @if($can('team'))
                <a href="{{ route('team.index') }}" class="{{ request()->routeIs('team.*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-user-shield"></i></span>
                    <span class="nav-label">Staff, Roles &amp; Branches</span>
                </a>
                @endif
                @endif

                @if($showTransactions)
                <div class="nav-section-label">Transactions</div>

                @if($can('purchases') && $mod('supplier_purchases'))
                <a href="{{ route('supplier-purchases.index') }}" class="{{ request()->routeIs('supplier-purchases.*') ? 'active' : '' }}">
                    <span class="nav-icon">🧾</span>
                    <span class="nav-label">Supplier Purchases</span>
                </a>
                <a href="{{ route('supplier-payments.index') }}" class="{{ request()->routeIs('supplier-payments.*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-money-check-alt"></i></span>
                    <span class="nav-label">Supplier Payments</span>
                </a>
                <a href="{{ route('purchase-returns.index') }}" class="{{ request()->routeIs('purchase-returns.*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-undo-alt"></i></span>
                    <span class="nav-label">Purchase Returns</span>
                </a>
                @endif

                @if($can('reports') && $mod('trading_report'))
                <a href="{{ route('trading-report') }}" class="{{ request()->routeIs('trading-report') ? 'active' : '' }}">
                    <span class="nav-icon">📊</span>
                    <span class="nav-label">Purchase &amp; Sales Report</span>
                </a>
                @endif

                @if($can('pos') && $mod('sale_returns'))
                <a href="{{ route('sale-returns.index') }}" class="{{ request()->routeIs('sale-returns.*') ? 'active' : '' }}">
                    <span class="nav-icon">🔄</span>
                    <span class="nav-label">Sale Returns</span>
                </a>
                @endif

                <div class="nav-divider"></div>
                @endif

                @if($showInventory)
                <div class="nav-section-label">Inventory</div>

                <div x-data="{ open: {{ request()->is('product-categories*') || request()->is('product-units*') || request()->is('products*') || request()->is('stocks*') || request()->routeIs('stock_outs.*') || request()->routeIs('stock_adjustments.*') || request()->routeIs('low_stock.*') || request()->routeIs('short-expiry.*') ? 'true' : 'false' }} }" class="relative">
                    <button @click="open = !open" class="dropdown-btn" :class="{'dropdown-open': open}">
                        <span class="dropdown-icon">🏢</span>
                        <span class="dropdown-label">Products Management</span>
                        <span class="arrow" :class="{'rotated': open}">▾</span>
                    </button>
                    <div class="dropdown-content" :class="{'open': open}">
                        @if($can('products') && $mod('products'))
                        <a href="{{ url('/product-categories') }}" class="{{ request()->is('product-categories*') ? 'active' : '' }}">
                            <span class="sub-icon">🏷️</span> Categories
                        </a>
                        <a href="{{ url('/product-units') }}" class="{{ request()->is('product-units*') ? 'active' : '' }}">
                            <span class="sub-icon">⚖️</span> Units
                        </a>
                        <a href="{{ url('/products') }}" class="{{ request()->is('products*') ? 'active' : '' }}">
                            <span class="sub-icon">🗂️</span> Products
                        </a>
                        @endif
                        @if($can('stocks') && $mod('stocks'))
                        <a href="{{ url('/stocks') }}" class="{{ request()->is('stocks*') ? 'active' : '' }}">
                            <span class="sub-icon">📦</span> Stocks
                        </a>
                        @endif
                        @if($can('stocks') && $mod('stock_outs'))
                        <a href="{{ route('stock_outs.index') }}" class="{{ request()->routeIs('stock_outs.*') ? 'active' : '' }}">
                            <span class="sub-icon">📤</span> Stock Out
                        </a>
                        @endif
                        @if($can('stocks') && $mod('stock_adjustments'))
                        <a href="{{ route('stock_adjustments.index') }}" class="{{ request()->routeIs('stock_adjustments.*') ? 'active' : '' }}">
                            <span class="sub-icon">🛠️</span> Stock Adjustment
                        </a>
                        @endif
                        @if($can('stocks') && $mod('low_stock'))
                        <a href="{{ route('low_stock.index') }}" class="{{ request()->routeIs('low_stock.*') ? 'active' : '' }}">
                            <span class="sub-icon">⚠️</span> Low Stock Alerts
                        </a>
                        @endif
                        @if($can('stocks') && $mod('short_expiry'))
                        <a href="{{ route('short-expiry.index') }}" class="{{ request()->routeIs('short-expiry.*') ? 'active' : '' }}">
                            <span class="sub-icon">⏰</span> Short Expiry
                            @php
                                $shortExpiryCount = \App\Models\StockBatch::active()->expiringWithin(30)->count();
                            @endphp
                            @if($shortExpiryCount > 0)
                                <span class="expiry-badge">{{ $shortExpiryCount }}</span>
                            @endif
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                @if($showFinance)
                <div class="nav-section-label">Finance</div>

                <div x-data="{ open: {{ request()->routeIs('expense-categories.*') || request()->routeIs('expenses.*') || request()->routeIs('reports.expenses') || request()->routeIs('recurring-expenses.*') ? 'true' : 'false' }} }" class="relative">
                    <button @click="open = !open" class="dropdown-btn" :class="{'dropdown-open': open}">
                        <span class="dropdown-icon">🧾</span>
                        <span class="dropdown-label">Expenses</span>
                        <span class="arrow" :class="{'rotated': open}">▾</span>
                    </button>
                    <div class="dropdown-content" :class="{'open': open}">
                        @if($can('expenses') && $mod('expenses'))
                        <a href="{{ route('expense-categories.index') }}" class="{{ request()->routeIs('expense-categories.*') ? 'active' : '' }}">
                            <span class="sub-icon">📂</span> Expense Categories
                        </a>
                        <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                            <span class="sub-icon">💸</span> Expenses
                        </a>
                        @endif
                        @if($can('reports') && $mod('expenses'))
                        <a href="{{ route('reports.expenses') }}" class="{{ request()->routeIs('reports.expenses') ? 'active' : '' }}">
                            <span class="sub-icon">📊</span> Expense Reports
                        </a>
                        @endif
                        @if($can('expenses') && $mod('recurring_expenses'))
                        <a href="{{ route('recurring-expenses.index') }}" class="{{ request()->routeIs('recurring-expenses.*') ? 'active' : '' }}">
                            <span class="sub-icon">🔄</span> Recurring Expenses
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                @if($showAnalytics)
                <div class="nav-section-label">Analytics</div>

                <div x-data="{ open: {{ request()->routeIs('reports.sales') || request()->routeIs('reports.stock') || request()->routeIs('reports.profit') ? 'true' : 'false' }} }" class="relative">
                    <button @click="open = !open" class="dropdown-btn" :class="{'dropdown-open': open}">
                        <span class="dropdown-icon">📈</span>
                        <span class="dropdown-label">Reports</span>
                        <span class="arrow" :class="{'rotated': open}">▾</span>
                    </button>
                    <div class="dropdown-content" :class="{'open': open}">
                        <a href="{{ route('reports.sales') }}" class="{{ request()->routeIs('reports.sales') ? 'active' : '' }}">
                            <span class="sub-icon">📚</span> Sales Report
                        </a>
                        <a href="{{ route('reports.stock') }}" class="{{ request()->routeIs('reports.stock') ? 'active' : '' }}">
                            <span class="sub-icon">📝</span> Stock Report
                        </a>
                        <a href="{{ route('reports.profit') }}" class="{{ request()->routeIs('reports.profit') ? 'active' : '' }}">
                            <span class="sub-icon">💰</span> Profit Report
                        </a>
                    </div>
                </div>
                @endif

                @if($showMartRecords)
                <div class="nav-section-label">Mart Records</div>

                @if($mod('mart_records'))
                <a href="{{ route('mart-records.index') }}" class="{{ request()->routeIs('mart-records.*') ? 'active' : '' }}">
                    <span class="nav-icon">📊</span>
                    <span class="nav-label">Monthly Records</span>
                </a>
                @endif

                @if($mod('stock_reports'))
                <a href="{{ route('stock-reports.index') }}" class="{{ request()->routeIs('stock-reports.*') ? 'active' : '' }}">
                    <span class="nav-icon">📊</span>
                    <span class="nav-label">Stock Reports</span>
                </a>
                @endif
                @endif

                @endif

            </nav>

            <!-- Footer / Logout -->
            <div class="sidebar-footer">

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4m-6-7l6-6m0 0l-6-6m6 6H3" />
                        </svg>
                        <span>Log Out</span>
                    </button>
                </form>
                <div class="version-info">v2.0 • {{ $layoutBrand['full_name'] ?? 'SuperMart' }}</div>
            </div>
        </aside>

        {{-- Main Content --}}
        <main class="main-content">
            {{-- Top Header Bar with Right Profile Dropdown --}}
            <header class="topbar d-flex justify-content-between align-items-center" style="gap: 12px;">
                <div class="d-flex align-items-center gap-3">
                    <button class="menu-toggle mb-0" onclick="toggleSidebar()">
                        ☰ <span style="font-size:12px; font-weight:500;">Menu</span>
                    </button>
                    <div class="d-none d-sm-flex align-items-center gap-2">
                        <span class="badge px-3 py-2 rounded-pill fw-semibold"
                              style="background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%); color: #ffffff; border: 1px solid rgba(16,185,129,0.4); font-size: 12px;">
                            @if($isSuperAdmin)
                                🛡️ {{ $layoutBrand['full_name'] }} • SaaS Control
                            @else
                                🏬 {{ $layoutBrand['full_name'] }}
                                @if(auth()->user()->branch)
                                    • {{ auth()->user()->branch->name }}
                                @endif
                            @endif
                        </span>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <div class="position-relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open"
                                class="btn d-flex align-items-center gap-2 p-1 pe-3 bg-white border shadow-sm"
                                style="border-radius: 999px; border-color: #e2e8f0 !important;">
                            @if(auth()->user()->avatarUrl())
                                <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->name }}"
                                     style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover;">
                            @else
                                <div class="d-flex align-items-center justify-content-center fw-bold text-white"
                                     style="width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #10b981 0%, #0E2A4A 130%); font-size: 13px;">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="text-start d-none d-sm-block lh-sm">
                                <div class="fw-bold" style="font-size: 12px; color: #0B1F3A;">{{ auth()->user()->name }}</div>
                                <div style="font-size: 10px; color: #059669; font-weight: 700; text-transform: uppercase;">
                                    {{ $isSuperAdmin ? 'Super Admin' : auth()->user()->roleLabel() }}
                                </div>
                            </div>
                            <i class="fas fa-chevron-down text-muted" style="font-size: 10px;"></i>
                        </button>

                        <div x-show="open" x-transition
                             class="position-absolute end-0 mt-2 bg-white border rounded-4 shadow-lg py-2"
                             style="width: 220px; z-index: 1050; border-color: #e2e8f0 !important; display: none;">
                            <div class="px-3 py-2 border-bottom mb-1">
                                <div class="fw-bold text-truncate" style="font-size: 13px; color: #0B1F3A;">{{ auth()->user()->name }}</div>
                                <div class="text-muted text-truncate" style="font-size: 11px;">{{ auth()->user()->email }}</div>
                            </div>
                            <a href="{{ $isSuperAdmin ? route('home') : url('/?client=' . (auth()->user()->tenant?->slug ?? '')) }}"
                               class="d-flex align-items-center gap-2 px-3 py-2 text-decoration-none"
                               style="font-size: 13px; color: #0B1F3A;">
                                <i class="fas fa-globe" style="color: #10b981;"></i>
                                <span>Home Page</span>
                            </a>
                            <a href="{{ route('profile.edit') }}"
                               class="d-flex align-items-center gap-2 px-3 py-2 text-decoration-none"
                               style="font-size: 13px; color: #0B1F3A;">
                                <i class="fas fa-user-circle" style="color: #0E2A4A;"></i>
                                <span>My Profile</span>
                            </a>
                            @if($isSuperAdmin)
                                <a href="{{ route('admin.settings.index') }}"
                                   class="d-flex align-items-center gap-2 px-3 py-2 text-decoration-none"
                                   style="font-size: 13px; color: #0B1F3A;">
                                    <i class="fas fa-palette" style="color: #10b981;"></i>
                                    <span>CMS &amp; Branding</span>
                                </a>
                            @endif
                            <div class="border-top mt-1 pt-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                            class="btn btn-link w-100 text-start d-flex align-items-center gap-2 px-3 py-2 text-decoration-none"
                                            style="font-size: 13px; color: #E11D2E; font-weight: 600;">
                                        <i class="fas fa-sign-out-alt"></i>
                                        <span>Log Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="page-content">
                @yield('content')
                {{ $slot ?? '' }}
            </div>
        </main>
    </div>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    {{-- Alpine is provided by the Vite bundle (resources/js/app.js); no CDN copy needed. --}}

    <script>
        // Keep the active menu item visible when a submenu makes the nav taller
        document.addEventListener('DOMContentLoaded', function () {
            const active = document.querySelector('.sidebar-nav a.active');
            if (active) active.scrollIntoView({ block: 'nearest' });
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
            document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('sidebarOverlay');
                if (sidebar.classList.contains('show')) {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                    document.body.style.overflow = '';
                }
            }
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('sidebarOverlay');
                if (sidebar.classList.contains('show')) {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                    document.body.style.overflow = '';
                }
            }
        });
    </script>
</body>

</html>