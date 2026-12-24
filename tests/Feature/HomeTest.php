<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_asset_version_changes_only_when_the_file_contents_change(): void
    {
        $this->app->usePublicPath(sys_get_temp_dir());
        $file = 'versioned-asset-'.uniqid().'.css';
        file_put_contents(public_path($file), 'a { color: red; }');
        $original = versioned_asset($file);
        touch(public_path($file), time() + 60);
        $redeployed = versioned_asset($file);
        file_put_contents(public_path($file), 'a { color: blue; }');
        $edited = versioned_asset($file);
        unlink(public_path($file));

        $this->assertStringStartsWith(asset($file).'?v=', $original);
        $this->assertSame($original, $redeployed);
        $this->assertNotSame($original, $edited);
    }

    public function test_asset_url_has_no_version_for_a_missing_file(): void
    {
        $this->assertSame(asset('missing.css'), versioned_asset('missing.css'));
    }
}
