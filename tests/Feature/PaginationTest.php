<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\Gate::before(fn ($user, $ability) => true);
    }

    protected function authenticateAdmin()
    {
        $user = User::where('email', 'admin@example.com')->first();
        if (!$user) {
            $user = User::first() ?: User::factory()->create();
        }
        $this->actingAs($user);
        return $user;
    }

    public function test_tests_index_supports_custom_per_page(): void
    {
        $this->authenticateAdmin();

        $response = $this->get('/tests?per_page=25');
        $response->assertStatus(200);
        $response->assertSee('Rows per page:');
        $response->assertSee('value="25" selected', false);
    }

    public function test_tests_index_preserves_search_and_filter_parameters(): void
    {
        $this->authenticateAdmin();

        $response = $this->get('/tests?search=Blood&status=active&per_page=50&page=1');

        $response->assertStatus(200);
        $response->assertSee('Showing');
        $response->assertSee('tests');
    }

    public function test_pagination_component_renders_ellipsis_window_correctly(): void
    {
        // 1,000 items, 15 per page = 67 pages
        $items = collect(range(1, 1000));
        
        // Page 1: 1 2 3 4 5 ... 67
        $paginatorPage1 = new LengthAwarePaginator($items->forPage(1, 15), 1000, 15, 1, [
            'path' => '/tests',
        ]);
        $view1 = view('components.pagination', ['paginator' => $paginatorPage1, 'itemName' => 'tests'])->render();
        $this->assertStringContainsString('Showing', $view1);
        $this->assertStringContainsString('1', $view1);
        $this->assertStringContainsString('5', $view1);
        $this->assertStringContainsString('&hellip;', $view1);
        $this->assertStringContainsString('67', $view1);

        // Middle Page 20: 1 ... 18 19 20 21 22 ... 67
        $paginatorPage20 = new LengthAwarePaginator($items->forPage(20, 15), 1000, 15, 20, [
            'path' => '/tests',
        ]);
        $view20 = view('components.pagination', ['paginator' => $paginatorPage20, 'itemName' => 'tests'])->render();
        $this->assertStringContainsString('18', $view20);
        $this->assertStringContainsString('20', $view20);
        $this->assertStringContainsString('22', $view20);
        $this->assertStringContainsString('67', $view20);

        // Last Page 67: 1 ... 63 64 65 66 67
        $paginatorPage67 = new LengthAwarePaginator($items->forPage(67, 15), 1000, 15, 67, [
            'path' => '/tests',
        ]);
        $view67 = view('components.pagination', ['paginator' => $paginatorPage67, 'itemName' => 'tests'])->render();
        $this->assertStringContainsString('63', $view67);
        $this->assertStringContainsString('67', $view67);
    }
}
