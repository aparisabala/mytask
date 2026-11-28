<?php

namespace Tests\Feature\Site;

use App\Http\Middleware\SetBootConfig;
use Illuminate\Http\Request;
use Tests\SiteTestCase;

/** The Anchor Plan name, logo and icons on every page, and the brand the admin panel gets from SetBootConfig. */
class BrandTest extends SiteTestCase
{
    public function test_name_logo_and_icons(): void
    {
        foreach (['public/images/brand/anchor-plan-mark.svg', 'public/images/brand/anchor-plan-logo.svg', 'public/images/brand/anchor-plan-mark-512.png',
            'public/favicon.ico', 'public/apple-touch-icon.png', 'public/site.webmanifest'] as $f) {
            $this->assertFileExists(base_path($f));
        }
        $this->assertSame("\x00\x00\x01\x00", substr((string) file_get_contents(public_path('favicon.ico')), 0, 4), 'favicon.ico is an icon file');

        $this->get(url('/'))->assertOk()->assertSee('<title>Anchor Plan · Your 36-month way out of debt</title>', false)
            ->assertSee('images/brand/anchor-plan-mark.svg')->assertSee('site.webmanifest')->assertSee('og:image', false)
            ->assertDontSee('Steady Ground');
        $this->get(route('site.login'))->assertOk()->assertSee('Log in · Anchor Plan')->assertSee('anchor-plan-mark.svg');
        $this->signIn();
        $this->get(route('site.money'))->assertOk()->assertSee('Money · Anchor Plan')->assertSee('class="brand"', false);
        $this->assertStringStartsWith('-- Anchor Plan: your data', $this->get(route('site.backup'))->streamedContent());
        $this->get(route('site.export', 'entries'))->assertHeader('content-disposition', 'attachment; filename=anchor-plan-income-expenses-'.date('Y-m-d').'.csv');
    }

    public function test_admin_brand_from_set_boot_config(): void
    {
        \Illuminate\Support\Facades\DB::table('app_data')->insert(['created_at' => now(), 'updated_at' => now()]);
        (new SetBootConfig)->handle(Request::create('/admin/login'), fn () => response('ok'));
        $this->assertSame('Anchor Plan', config('i.service_name'));
        $this->assertSame('anchorplan.com', config('i.service_domain'));
        $this->assertSame('hello@anchorplan.com', config('i.service_email'));
        $this->assertStringEndsWith('images/brand/anchor-plan-logo.svg', config('i.logo'));
        $this->assertStringEndsWith('images/brand/anchor-plan-mark-64.png', config('i.favicon'));
        $this->assertSame('uploads/app/domain.com/dyn/images/', imagePaths()['dyn_image'], 'admin uploads stay where they are');
    }
}
