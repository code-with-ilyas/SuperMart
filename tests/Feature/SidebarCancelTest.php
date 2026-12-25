<?php

namespace Tests\Feature;

use Tests\TestCase;

class SidebarCancelTest extends TestCase
{
    public function test_sidebar_scroll_position_is_remembered(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        $this->assertStringContainsString('id="sidebarNav"', $layout);
        $this->assertStringContainsString("sessionStorage.getItem(KEY)", $layout);
        $this->assertStringContainsString("sessionStorage.setItem(KEY, String(nav.scrollTop))", $layout);
        $this->assertStringContainsString('nav.scrollTop = parseInt(saved, 10)', $layout);
    }

    public function test_sidebar_dropdowns_open_by_default_without_scroll_jump(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        // Products Management, Expenses aur Reports — teeno default open,
        // saaray links pehle se nazar ayen (server-rendered open class).
        $this->assertSame(3, substr_count($layout, 'x-data="{ open: true }"'));
        $this->assertSame(3, substr_count($layout, 'class="dropdown-content open"'));
        $this->assertSame(3, substr_count($layout, 'data-sidebar-dropdown>'));
        // Dropdown click par sidebar scroll wahin rahe, top par jump na ho.
        $this->assertStringContainsString('overflow-anchor: none', $layout);
        $this->assertStringContainsString("nav.querySelectorAll('[data-sidebar-dropdown] .dropdown-btn')", $layout);
        $this->assertStringContainsString('const top = nav.scrollTop;', $layout);
        $this->assertStringContainsString('nav.scrollTop = top;', $layout);
    }

    public function test_every_create_form_has_a_cancel_button(): void
    {
        $forms = [
            'customers/create.blade.php' => 'customers.index',
            'expense-categories/create.blade.php' => 'expense-categories.index',
            'expenses/create.blade.php' => 'expenses.index',
            'mart-records/create.blade.php' => 'mart-records.index',
            'product_categories/create.blade.php' => 'product-categories.index',
            'product_units/create.blade.php' => 'product-units.index',
            'products/create.blade.php' => 'products.index',
            'recurring-expenses/create.blade.php' => 'recurring-expenses.index',
            'sale-returns/create.blade.php' => 'sale-returns.index',
            'stock-reports/create.blade.php' => 'stock-reports.index',
            'stock_adjustments/create.blade.php' => 'stock_adjustments.index',
            'stock_outs/create.blade.php' => 'stock_outs.index',
            'stocks/create.blade.php' => 'stocks.index',
            'supplier_purchases/create.blade.php' => 'supplier-purchases.index',
            'suppliers/create.blade.php' => 'suppliers.index',
        ];

        foreach ($forms as $view => $route) {
            $contents = file_get_contents(resource_path('views/'.$view));
            $this->assertMatchesRegularExpression('/>\s*Cancel\s*</', $contents, "$view mein Cancel button nahi hai");
            $this->assertStringContainsString("route('$route')", $contents, "$view ka Cancel $route par nahi jata");
        }
    }
}
