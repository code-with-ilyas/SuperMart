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

    public function test_selected_dropdown_all_links_visible_without_scrolling(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        // Teen dropdowns: Products, Expenses, Reports.
        $this->assertSame(1, substr_count($layout, 'data-sidebar-dropdown="products"'));
        $this->assertSame(1, substr_count($layout, 'data-sidebar-dropdown="expenses"'));
        $this->assertSame(1, substr_count($layout, 'data-sidebar-dropdown="reports"'));

        // Sirf select kiye hue link wala dropdown server se khula aye.
        $this->assertStringContainsString('$openDropdown = match (true)', $layout);
        $this->assertStringContainsString("request()->routeIs('reports.sales', 'reports.stock', 'reports.profit') => 'reports'", $layout);
        $this->assertSame(3, substr_count($layout, 'dropdown-content{{ $openDropdown ==='));

        // Accordion: ek khule to baqi band, aur poora group screen par
        // fit ho taake links dekhne ke liye scroll na karna pare.
        $this->assertStringContainsString('const fitGroup = (group) => {', $layout);
        $this->assertStringContainsString("groups.forEach(other => setOpen(other, other === group && willOpen));", $layout);
        $this->assertStringContainsString("const activeGroup = nav.querySelector('a.active')?.closest('[data-sidebar-dropdown]');", $layout);
        $this->assertStringContainsString('requestAnimationFrame(() => fitGroup(activeGroup));', $layout);
        $this->assertStringContainsString('overflow-anchor: none', $layout);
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
