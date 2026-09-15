<?php

namespace Tests;

use App\Models\EventType;
use App\Models\User;
use Database\Seeders\EventTypeSeeder;
use Database\Seeders\WhatsAppTemplateSeeder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        if (Schema::hasTable('event_types') && EventType::query()->doesntExist()) {
            $this->seed(EventTypeSeeder::class);
        }

        if (Schema::hasTable('whatsapp_templates') && \App\Models\WhatsAppTemplate::query()->doesntExist()) {
            $this->seed(WhatsAppTemplateSeeder::class);
        }
    }

    public function actingAs(Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);

        if ($user instanceof User && $user->isPlatformStaff()) {
            session(['auth.admin_mfa_confirmed_at' => now()->getTimestamp()]);
        }

        return $this;
    }

    protected function withVerifiedPhone(User $user): User
    {
        if ($user->hasVerifiedPhone()) {
            return $user;
        }

        $user->forceFill([
            'phone' => '+2557'.str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
            'phone_verified_at' => now(),
        ])->save();

        return $user->fresh();
    }

    protected function fakeBeemSms(): void
    {
        $this->resetHttpClient();

        config([
            'beem.api_key' => 'test-key',
            'beem.secret_key' => 'test-secret',
            'beem.sender_id' => 'Linkadi',
            'beem.base_url' => 'https://apisms.beem.africa/v1',
            'beem.link_base_url' => 'https://www.linkadi.co.tz',
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), '/send')) {
                return Http::response(['successful' => true, 'request_id' => 'otp-test'], 200);
            }

            return Http::response(['unexpected' => $request->url()], 500);
        });
    }

    protected function fakeBeemSmsFailure(): void
    {
        $this->resetHttpClient();

        config([
            'beem.api_key' => 'test-key',
            'beem.secret_key' => 'test-secret',
            'beem.sender_id' => 'Linkadi',
            'beem.base_url' => 'https://apisms.beem.africa/v1',
            'beem.link_base_url' => 'https://www.linkadi.co.tz',
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), '/send')) {
                return Http::response(['message' => 'Insufficient credit'], 400);
            }

            return Http::response(['unexpected' => $request->url()], 500);
        });
    }

    protected function resetHttpClient(): void
    {
        $this->app->forgetInstance(\Illuminate\Http\Client\Factory::class);
        Http::clearResolvedInstances();
    }
}
