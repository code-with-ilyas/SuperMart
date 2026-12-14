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

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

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
            --text-primary: #111827;
            --text-secondary: #4b5563;
            --text-muted: #9ca3af;
            --accent-blue: #2563eb;
            --accent-blue-soft: #eff6ff;
            --border-color: #e5e7eb;
            --border-soft: #f3f4f6;
            --bg-hover: #f9fafb;
        }

        body,
        html {
            margin: 0;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #ffffff;
            height: 100%;
            color: var(--text-primary);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .app-layout {
            display: flex;
            min-height: 100vh;
        }

        /* ============================================================ */
        /* SIDEBAR — EXECUTIVE CORPORATE NAVY (#0A2540 -> #123A62)       */
        /* ============================================================ */
        .sidebar {
            width: 268px;
            background: linear-gradient(180deg, #0A2540 0%, #0d2f52 65%, #123A62 100%);
            color: #ffffff;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 4px 0 28px rgba(10, 37, 64, 0.16);
            border-right: 1px solid rgba(255, 255, 255, 0.08);
        }

        .sidebar-header {
            padding: 18px 18px 16px 18px;
            display: flex;
            align-items: center;
            gap: 12px;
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
            padding: 14px 12px 12px 12px;
            display: flex;
            flex-direction: column;
            gap: 3px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-track { background: transparent; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.18); border-radius: 10px; }
        .sidebar-nav::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.32); }

        .nav-section-label {
            color: #93c5fd;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 14px 12px 6px 12px;
            margin-top: 2px;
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
            gap: 11px;
            padding: 10px 12px;
            color: rgba(255, 255, 255, 0.78);
            text-decoration: none;
            border-radius: 10px;
            font-size: 13.5px;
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
            background: rgba(0, 166, 81, 0.22);
            color: #6ee7b7;
            font-size: 9px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 20px;
            letter-spacing: 0.5px;
            border: 1px solid rgba(0, 166, 81, 0.45);
        }

        .sidebar-nav a:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.08);
        }

        .sidebar-nav a:hover .nav-icon { color: #4ade80; }

        .sidebar-nav a.active {
            background: linear-gradient(90deg, rgba(0, 166, 81, 0.24) 0%, rgba(0, 166, 81, 0.08) 100%);
            color: #ffffff;
            border-color: rgba(0, 166, 81, 0.38);
            box-shadow: inset 3px 0 0 #00A651, 0 4px 12px rgba(0, 0, 0, 0.14);
            font-weight: 600;
        }

        .sidebar-nav a.active .nav-icon { color: #4ade80; }
        .sidebar-nav a.active .nav-badge { background: #00A651; color: #ffffff; border-color: #00A651; }

        .dropdown-btn {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            padding: 10px 12px;
            background: transparent;
            border: 1px solid transparent;
            color: rgba(255, 255, 255, 0.78);
            font-weight: 500;
            font-size: 13.5px;
            border-radius: 10px;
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
        .dropdown-btn.dropdown-open .dropdown-icon { color: #4ade80; }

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
            padding: 8px 12px;
            font-size: 12.5px;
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
        .dropdown-content a:hover { background: rgba(255, 255, 255, 0.08); color: #ffffff; }
        .dropdown-content a.active {
            background: rgba(0, 166, 81, 0.20);
            color: #ffffff;
            border-color: rgba(0, 166, 81, 0.35);
            box-shadow: inset 2px 0 0 #00A651;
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
            padding: 14px 16px 16px 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.10);
            background: rgba(0, 0, 0, 0.16);
        }

        .logout-btn {
            width: 100%;
            background: rgba(225, 29, 46, 0.16);
            border: 1px solid rgba(225, 29, 46, 0.40);
            color: #ffffff;
            padding: 9px 14px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 13px;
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
            margin-top: 8px;
            letter-spacing: 0.4px;
            font-weight: 500;
        }

        /* ============================================================ */
        /* MAIN CONTENT                                                  */
        /* ============================================================ */
        .main-content {
            flex: 1;
            margin-left: 268px;
            padding: 28px 32px 32px 32px;
            background: #ffffff;
            min-height: 100vh;
            transition: margin-left 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            color: var(--text-primary);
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
                padding: 16px 16px 20px 16px;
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
                    'size' => 40,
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
                <!-- ============================================================ -->
                <!-- MAIN — Both Admin & Cashier                                   -->
                <!-- ============================================================ -->
                <div class="nav-section-label">Main</div>

                <a href="{{ url('/?client=' . ($activeTenant?->slug ?? '')) }}">
                    <span class="nav-icon"><i class="fas fa-globe"></i></span>
                    <span class="nav-label">Home Page</span>
                </a>

                <a href="{{ url('/dashboard') }}" class="{{ request()->is('dashboard') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-chart-pie"></i></span>
                    <span class="nav-label">Dashboard</span>
                </a>

                @if(!$activeTenant || $activeTenant->hasModule('pos'))
                <a href="{{ route('pos.index') }}" class="{{ request()->routeIs('pos.*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-cash-register"></i></span>
                    <span class="nav-label">Point of Sale</span>
                    <span class="nav-badge">POS</span>
                </a>
                @endif

                <!-- ============================================================ -->
                <!-- RELATIONS — Both can view                                      -->
                <!-- ============================================================ -->
                <div class="nav-section-label">Relations</div>

                @if(!$activeTenant || $activeTenant->hasModule('customers'))
                <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-users"></i></span>
                    <span class="nav-label">Customers</span>
                </a>
                @endif

                @if($user->isAdmin() && (!$activeTenant || $activeTenant->hasModule('suppliers')))
                <a href="{{ route('suppliers.index') }}" class="{{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-truck"></i></span>
                    <span class="nav-label">Suppliers</span>
                </a>
                @endif

                @if($user->isAdmin())
                <a href="{{ route('team.index') }}" class="{{ request()->routeIs('team.*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-user-shield"></i></span>
                    <span class="nav-label">Staff &amp; Branches</span>
                </a>
                @endif

                {{-- ============================================================ --}}
                {{-- ADMIN-ONLY MENU BELOW                                          --}}
                {{-- ============================================================ --}}
                @if($user->isAdmin())

                <!-- ============================================================ -->
                <!-- TRANSACTIONS                                                   -->
                <!-- ============================================================ -->
                <div class="nav-section-label">Transactions</div>

                @if(!$activeTenant || $activeTenant->hasModule('supplier_purchases'))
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

                @if(!$activeTenant || $activeTenant->hasModule('trading_report'))
                <a href="{{ route('trading-report') }}" class="{{ request()->routeIs('trading-report') ? 'active' : '' }}">
                    <span class="nav-icon">📊</span>
                    <span class="nav-label">Purchase &amp; Sales Report</span>
                </a>
                @endif

                @if(!$activeTenant || $activeTenant->hasModule('sale_returns'))
                <a href="{{ route('sale-returns.index') }}" class="{{ request()->routeIs('sale-returns.*') ? 'active' : '' }}">
                    <span class="nav-icon">🔄</span>
                    <span class="nav-label">Sale Returns</span>
                </a>
                @endif

                <div class="nav-divider"></div>

                <!-- ============================================================ -->
                <!-- INVENTORY                                                      -->
                <!-- ============================================================ -->
                <div class="nav-section-label">Inventory</div>

                <div x-data="{ open: {{ request()->is('product-categories*') || request()->is('product-units*') || request()->is('products*') || request()->is('stocks*') || request()->routeIs('stock_outs.*') || request()->routeIs('stock_adjustments.*') || request()->routeIs('low_stock.*') || request()->routeIs('short-expiry.*') ? 'true' : 'false' }} }" class="relative">
                    <button @click="open = !open" class="dropdown-btn" :class="{'dropdown-open': open}">
                        <span class="dropdown-icon">🏢</span>
                        <span class="dropdown-label">Products Management</span>
                        <span class="arrow" :class="{'rotated': open}">▾</span>
                    </button>
                    <div class="dropdown-content" :class="{'open': open}">
                        @if(!$activeTenant || $activeTenant->hasModule('products'))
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
                        @if(!$activeTenant || $activeTenant->hasModule('stocks'))
                        <a href="{{ url('/stocks') }}" class="{{ request()->is('stocks*') ? 'active' : '' }}">
                            <span class="sub-icon">📦</span> Stocks
                        </a>
                        @endif
                        @if(!$activeTenant || $activeTenant->hasModule('stock_outs'))
                        <a href="{{ route('stock_outs.index') }}" class="{{ request()->routeIs('stock_outs.*') ? 'active' : '' }}">
                            <span class="sub-icon">📤</span> Stock Out
                        </a>
                        @endif
                        @if(!$activeTenant || $activeTenant->hasModule('stock_adjustments'))
                        <a href="{{ route('stock_adjustments.index') }}" class="{{ request()->routeIs('stock_adjustments.*') ? 'active' : '' }}">
                            <span class="sub-icon">🛠️</span> Stock Adjustment
                        </a>
                        @endif
                        @if(!$activeTenant || $activeTenant->hasModule('low_stock'))
                        <a href="{{ route('low_stock.index') }}" class="{{ request()->routeIs('low_stock.*') ? 'active' : '' }}">
                            <span class="sub-icon">⚠️</span> Low Stock Alerts
                        </a>
                        @endif
                        @if(!$activeTenant || $activeTenant->hasModule('short_expiry'))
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

                <!-- ============================================================ -->
                <!-- FINANCE                                                        -->
                <!-- ============================================================ -->
                @if(!$activeTenant || $activeTenant->hasModule('expenses') || $activeTenant->hasModule('recurring_expenses'))
                <div class="nav-section-label">Finance</div>

                <div x-data="{ open: {{ request()->routeIs('expense-categories.*') || request()->routeIs('expenses.*') || request()->routeIs('reports.expenses') || request()->routeIs('recurring-expenses.*') ? 'true' : 'false' }} }" class="relative">
                    <button @click="open = !open" class="dropdown-btn" :class="{'dropdown-open': open}">
                        <span class="dropdown-icon">🧾</span>
                        <span class="dropdown-label">Expenses</span>
                        <span class="arrow" :class="{'rotated': open}">▾</span>
                    </button>
                    <div class="dropdown-content" :class="{'open': open}">
                        @if(!$activeTenant || $activeTenant->hasModule('expenses'))
                        <a href="{{ route('expense-categories.index') }}" class="{{ request()->routeIs('expense-categories.*') ? 'active' : '' }}">
                            <span class="sub-icon">📂</span> Expense Categories
                        </a>
                        <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                            <span class="sub-icon">💸</span> Expenses
                        </a>
                        <a href="{{ route('reports.expenses') }}" class="{{ request()->routeIs('reports.expenses') ? 'active' : '' }}">
                            <span class="sub-icon">📊</span> Expense Reports
                        </a>
                        @endif
                        @if(!$activeTenant || $activeTenant->hasModule('recurring_expenses'))
                        <a href="{{ route('recurring-expenses.index') }}" class="{{ request()->routeIs('recurring-expenses.*') ? 'active' : '' }}">
                            <span class="sub-icon">🔄</span> Recurring Expenses
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- ============================================================ -->
                <!-- ANALYTICS                                                      -->
                <!-- ============================================================ -->
                @if(!$activeTenant || $activeTenant->hasModule('reports'))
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

                <!-- ============================================================ -->
                <!-- MART RECORDS                                                   -->
                <!-- ============================================================ -->
                @if(!$activeTenant || $activeTenant->hasModule('mart_records') || $activeTenant->hasModule('stock_reports'))
                <div class="nav-section-label">Mart Records</div>

                @if(!$activeTenant || $activeTenant->hasModule('mart_records'))
                <a href="{{ route('mart-records.index') }}" class="{{ request()->routeIs('mart-records.*') ? 'active' : '' }}">
                    <span class="nav-icon">📊</span>
                    <span class="nav-label">Monthly Records</span>
                </a>
                @endif

                @if(!$activeTenant || $activeTenant->hasModule('stock_reports'))
                <a href="{{ route('stock-reports.index') }}" class="{{ request()->routeIs('stock-reports.*') ? 'active' : '' }}">
                    <span class="nav-icon">📊</span>
                    <span class="nav-label">Stock Reports</span>
                </a>
                @endif
                @endif

                @endif
                {{-- ============================================================ --}}
                {{-- END ADMIN-ONLY                                                 --}}
                {{-- ============================================================ --}}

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
            <header class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom" style="gap: 12px;">
                <div class="d-flex align-items-center gap-3">
                    <button class="menu-toggle mb-0" onclick="toggleSidebar()">
                        ☰ <span style="font-size:12px; font-weight:500;">Menu</span>
                    </button>
                    <div class="d-none d-sm-flex align-items-center gap-2">
                        <span class="badge px-3 py-2 rounded-pill fw-semibold"
                              style="background: #F1F5F9; color: #0A2540; border: 1px solid #e2e8f0; font-size: 12px;">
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
                                     style="width: 34px; height: 34px; border-radius: 50%; background: #0A2540; font-size: 13px;">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="text-start d-none d-sm-block lh-sm">
                                <div class="fw-bold" style="font-size: 12px; color: #0A2540;">{{ auth()->user()->name }}</div>
                                <div style="font-size: 10px; color: #00A651; font-weight: 700; text-transform: uppercase;">
                                    {{ $isSuperAdmin ? 'Super Admin' : auth()->user()->role }}
                                </div>
                            </div>
                            <i class="fas fa-chevron-down text-muted" style="font-size: 10px;"></i>
                        </button>

                        <div x-show="open" x-transition
                             class="position-absolute end-0 mt-2 bg-white border rounded-4 shadow-lg py-2"
                             style="width: 220px; z-index: 1050; border-color: #e2e8f0 !important; display: none;">
                            <div class="px-3 py-2 border-bottom mb-1">
                                <div class="fw-bold text-truncate" style="font-size: 13px; color: #0A2540;">{{ auth()->user()->name }}</div>
                                <div class="text-muted text-truncate" style="font-size: 11px;">{{ auth()->user()->email }}</div>
                            </div>
                            <a href="{{ $isSuperAdmin ? route('home') : url('/?client=' . (auth()->user()->tenant?->slug ?? '')) }}"
                               class="d-flex align-items-center gap-2 px-3 py-2 text-decoration-none"
                               style="font-size: 13px; color: #0A2540;">
                                <i class="fas fa-globe" style="color: #00A651;"></i>
                                <span>Home Page</span>
                            </a>
                            <a href="{{ route('profile.edit') }}"
                               class="d-flex align-items-center gap-2 px-3 py-2 text-decoration-none"
                               style="font-size: 13px; color: #0A2540;">
                                <i class="fas fa-user-circle" style="color: #123A62;"></i>
                                <span>My Profile</span>
                            </a>
                            @if($isSuperAdmin)
                                <a href="{{ route('admin.settings.index') }}"
                                   class="d-flex align-items-center gap-2 px-3 py-2 text-decoration-none"
                                   style="font-size: 13px; color: #0A2540;">
                                    <i class="fas fa-palette" style="color: #00A651;"></i>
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

            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

    <script>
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