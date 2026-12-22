<?php

namespace Tests\Feature\AssetRouter;

use App\Http\Middleware\CheckIsInstalled;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class DefaultAssetRouterEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_asset_router_upload()
    {
        $user = User::factory()->create();

        $this->withoutMiddleware(CheckIsInstalled::class)
            ->actingAs($user)
            ->get('/')
            ->assertRedirect(route('asset-router.upload'));
    }

    public function test_guest_root_redirects_to_asset_router_upload()
    {
        $this->withoutMiddleware(CheckIsInstalled::class)
            ->get('/')
            ->assertRedirect(route('asset-router.upload'));
    }

    public function test_header_my_images_link_targets_asset_router_images()
    {
        $user = User::factory()->create();
        View::share('_group', $user->group);
        View::share('_is_notice', '');

        $response = $this->actingAs($user)->get(route('asset-router.upload'));

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '#aria-labelledby="user-menu-button".*?href="'.preg_quote(route('asset-router.images'), '#').'".*?>\s*我的图片\s*</a>#s',
            $response->getContent()
        );
    }

    public function test_legacy_images_route_remains_available()
    {
        $user = User::factory()->create();
        View::share('_group', $user->group);
        View::share('_is_notice', '');

        $this->assertSame(url('/images'), route('images'));
        $this->actingAs($user)->get(route('images'))->assertOk();
    }

    public function test_upload_page_includes_clipboard_image_upload_controls()
    {
        $user = User::factory()->create();
        View::share('_group', $user->group);
        View::share('_is_notice', '');

        $this->actingAs($user)
            ->get(route('asset-router.upload'))
            ->assertOk()
            ->assertSee('id="asset-router-clipboard-button"', false)
            ->assertSee('从粘贴板上传')
            ->assertSee("document.addEventListener('paste'", false)
            ->assertSee('navigator.clipboard.read', false);
    }
}
