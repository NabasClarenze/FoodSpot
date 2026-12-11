<?php

namespace Tests\Feature;

use App\Models\Activity;
use Database\Seeders\StakeholderAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FoodSpotTest extends TestCase
{
    use RefreshDatabase;

    public function test_foodspot_pages_are_served(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Find your next')
            ->assertSee('foodspot-chat-launcher')
            ->assertDontSee('href="http://localhost/admin"');
        $this->get('/admin')
            ->assertOk()
            ->assertSee('FOODSPOT SYSTEM ADMIN')
            ->assertSee('FoodSpot review desk.')
            ->assertSee('AT A GLANCE')
            ->assertSee('admin-welcome')
            ->assertSee('ACCOUNT DIRECTORY')
            ->assertSee('accounts-panel')
            ->assertSee('foodspot-chat-launcher');
        $userPage = $this->get('/user')
            ->assertOk()
            ->assertSee('A place for')
            ->assertSee('WELCOME BACK')
            ->assertSee('Food Vendor')
            ->assertDontSee('role-shortcuts')
            ->assertDontSee('Choose the account type you selected')
            ->assertSee('foodspot-chat-launcher')
            ->assertDontSee('href="http://localhost/admin"');
        $pageContent = $userPage->getContent();
        $loginFormStart = strpos($pageContent, 'id="user-login-form"');
        $registrationFormStart = strpos($pageContent, 'id="user-register-form"');
        $this->assertNotFalse($loginFormStart);
        $this->assertNotFalse($registrationFormStart);
        $loginForm = substr($pageContent, $loginFormStart, $registrationFormStart - $loginFormStart);
        $this->assertStringNotContainsString('name="role"', $loginForm);
        $this->assertSame(2, substr_count($pageContent, 'class="password-toggle"'));
        $this->assertSame(2, substr_count($pageContent, 'aria-label="Show password"'));
        $this->get('/vendor')->assertRedirect('/user');
        $vendorId = DB::table('vendors')->insertGetId([
            'business_name' => 'Vendor Test',
            'category' => 'Filipino',
            'location' => 'Cebu City',
        ]);
        $this->withSession(['vendor_id' => $vendorId])
            ->get('/vendor')
            ->assertOk()
            ->assertSee('FOOD VENDOR PORTAL')
            ->assertDontSee('Submit a report')
            ->assertDontSee('vendor-report-form', false)
            ->assertSee('Your menu items')
            ->assertSee('assets/vendor.js?v=20261204')
            ->assertSee('foodspot-chat-launcher');
        $this->withSession(['vendor_id' => null])
            ->get('/dashboard')
            ->assertRedirect('/user');
        $this->get('/dashboard')->assertRedirect('/user');
        $this->withSession(['vendor_id' => $vendorId])
            ->get('/dashboard')
            ->assertRedirect('/vendor');
        $this->withSession(['admin_id' => 7])
            ->get('/dashboard')
            ->assertRedirect('/admin');
    }

    public function test_stakeholder_dashboards_open_at_the_dashboard_route(): void
    {
        foreach ([
            'customer' => 'Favorite vendors',
            'community' => 'Your vendor reports',
            'development' => 'FoodSpot activity',
            'adviser' => 'Project progress',
        ] as $role => $panelTitle) {
            $userId = DB::table('user_accounts')->insertGetId([
                'email' => "{$role}@example.com",
                'password_hash' => Hash::make('stakeholder-password'),
                'display_name' => ucfirst($role).' User',
                'role' => $role,
            ]);

            $this->withSession([
                'user_id' => $userId,
                'user_role' => $role,
                'csrf_token' => 'dashboard-test-token',
            ])->get('/dashboard')
                ->assertOk()
                ->assertSee('user-dashboard')
                ->assertSee($panelTitle)
                ->assertSee('foodspot-chat-launcher')
                ->assertDontSee('Find your next');

            $this->getJson('/api?action=user-self')
                ->assertOk()
                ->assertJsonPath('user.role', $role);
        }

        $customerDashboard = $this->withSession([
            'user_id' => DB::table('user_accounts')->where('email', 'customer@example.com')->value('id'),
            'user_role' => 'customer',
        ])->get('/dashboard')
            ->assertOk()
            ->assertSee('href="#dashboard-vendor-explorer"', false)
            ->assertSee('id="dashboard-vendor-explorer"', false)
            ->assertSee('id="complaint-panel"', false)
            ->assertSee('id="vendor-grid"', false)
            ->assertSee('assets/app.js?v=20261202-1800');
        $customerHtml = $customerDashboard->getContent();
        $this->assertLessThan(
            strpos($customerHtml, '<section class="vendor-section hidden" id="complaint-panel">'),
            strpos($customerHtml, '<section class="explore-section hidden" id="dashboard-vendor-explorer">'),
        );
    }

    public function test_development_accounts_can_sign_in_and_view_private_safe_activity_records(): void
    {
        $developmentId = DB::table('user_accounts')->insertGetId([
            'email' => 'development-login@example.com',
            'password_hash' => Hash::make('development-password'),
            'display_name' => 'Private Development Name',
            'role' => 'development',
        ]);
        $customerId = DB::table('user_accounts')->insertGetId([
            'email' => 'private-customer@example.com',
            'password_hash' => Hash::make('customer-password'),
            'display_name' => 'Private Customer Name',
            'role' => 'customer',
        ]);
        $vendorId = DB::table('vendors')->insertGetId([
            'email' => 'private-vendor@example.com',
            'password_hash' => Hash::make('vendor-password'),
            'business_name' => 'Garden Table',
            'category' => 'Vegetarian',
            'location' => 'Cebu City',
            'status' => 'pending',
        ]);
        DB::table('products')->insert([
            'vendor_id' => $vendorId,
            'name' => 'Garden Bowl',
            'description' => 'Fresh vegetables',
            'price' => 120,
            'status' => 'pending',
        ]);
        DB::table('community_reports')->insert([
            [
                'vendor_id' => $vendorId,
                'reported_user_id' => null,
                'reporter_name' => 'Private Reporter Name',
                'reporter_email' => 'private-reporter@example.com',
                'message' => 'Private report description',
                'status' => 'open',
                'moderation_status' => 'pending',
                'created_at' => now()->subMinute(),
            ],
            [
                'vendor_id' => null,
                'reported_user_id' => $customerId,
                'reporter_name' => 'Another Private Reporter',
                'reporter_email' => 'another-private-reporter@example.com',
                'message' => 'Another private report description',
                'status' => 'open',
                'moderation_status' => 'under_investigation',
                'created_at' => now(),
            ],
        ]);

        $this->withSession(['csrf_token' => 'development-login-token'])
            ->postJson('/api?action=account-login', [
                'csrf_token' => 'development-login-token',
                'email' => 'development-login@example.com',
                'password' => 'development-password',
            ])
            ->assertOk()
            ->assertJsonPath('role', 'development');

        $response = $this->getJson('/api?action=development-dashboard')
            ->assertOk()
            ->assertJsonPath('metrics.vendors', 1)
            ->assertJsonPath('metrics.pending_vendors', 1)
            ->assertJsonPath('metrics.products', 1)
            ->assertJsonPath('metrics.reports', 2)
            ->assertJsonPath('metrics.open_reports', 2)
            ->assertJsonPath('metrics.accounts', 2)
            ->assertJsonPath('records.vendors.0.business_name', 'Garden Table')
            ->assertJsonPath('records.pending_vendors.0.business_name', 'Garden Table')
            ->assertJsonPath('records.products.0.name', 'Garden Bowl')
            ->assertJsonPath('records.reports.0.target_type', 'account')
            ->assertJsonPath('records.unresolved_reports.0.target_type', 'account')
            ->assertJsonFragment(['role' => 'development']);

        $responseBody = json_encode($response->json());
        foreach ([
            'Private Development Name',
            'development-login@example.com',
            'Private Customer Name',
            'private-customer@example.com',
            'private-vendor@example.com',
            'Private Reporter Name',
            'private-reporter@example.com',
            'Private report description',
        ] as $privateValue) {
            $this->assertStringNotContainsString($privateValue, $responseBody);
        }
    }

    public function test_admin_navigation_is_only_visible_to_admin_sessions(): void
    {
        $adminId = DB::table('admins')->insertGetId([
            'email' => 'activity-admin@example.com',
            'password_hash' => Hash::make('admin-password'),
        ]);
        $this->withSession(['admin_id' => $adminId])
            ->get('/')
            ->assertOk()
            ->assertSee('Admin portal');
    }

    public function test_admin_activity_route_is_private_and_returns_recent_activity(): void
    {
        $adminId = DB::table('admins')->insertGetId([
            'email' => 'activity-viewer@example.com',
            'password_hash' => Hash::make('admin-password'),
        ]);
        Activity::query()->create([
            'actor_type' => 'customer',
            'actor_id' => 12,
            'actor_name' => 'FoodSpot Customer',
            'action' => 'favorite.saved',
            'description' => 'A vendor was added to favorites: Luna Table.',
            'subject_type' => 'vendor',
            'subject_id' => 4,
            'created_at' => now(),
        ]);

        $this->getJson('/admin/activities')
            ->assertUnauthorized()
            ->assertJson(['error' => 'Admin sign-in is required.']);

        $this->withSession(['admin_id' => $adminId])
            ->getJson('/admin/activities')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('activities.0.action', 'favorite.saved')
            ->assertJsonPath('activities.0.actor_name', 'FoodSpot Customer');
    }

    public function test_foodspot_mutations_are_audited_without_storing_private_report_text(): void
    {
        $vendorId = DB::table('vendors')->insertGetId([
            'business_name' => 'Luna Table',
            'category' => 'Filipino',
            'location' => 'Cebu City',
            'status' => 'verified',
        ]);
        $userId = DB::table('user_accounts')->insertGetId([
            'email' => 'community@example.com',
            'password_hash' => Hash::make('stakeholder-password'),
            'display_name' => 'Community Member',
            'role' => 'community',
        ]);
        $adminId = DB::table('admins')->insertGetId([
            'email' => 'admin@example.com',
            'password_hash' => Hash::make('administrator-password'),
        ]);

        $this->withSession([
            'user_id' => $userId,
            'user_role' => 'community',
            'csrf_token' => 'activity-test-token',
        ])->postJson('/api?action=community-report', [
            'csrf_token' => 'activity-test-token',
            'vendor_id' => $vendorId,
            'reporter_name' => 'Community Member',
            'reporter_email' => 'community@example.com',
            'message' => 'Private report details must not appear in audit logs.',
        ])->assertOk();

        $reportActivity = Activity::query()->where('action', 'report.submitted')->firstOrFail();
        $this->assertSame('A community report was submitted for Luna Table.', $reportActivity->description);
        $this->assertSame(['vendor_id' => $vendorId], $reportActivity->metadata);
        $this->assertStringNotContainsString('Private report details', json_encode($reportActivity->toArray()));
        $this->assertStringNotContainsString('community@example.com', json_encode($reportActivity->toArray()));

        $reportId = DB::table('community_reports')->value('id');
        $this->withSession(['admin_id' => $adminId, 'csrf_token' => 'admin-activity-token'])
            ->postJson('/api?action=admin-review-report', [
                'csrf_token' => 'admin-activity-token',
                'id' => $reportId,
                'status' => 'resolved',
                'reason' => 'The report was reviewed and resolved.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('activities', [
            'action' => 'report.reviewed',
            'actor_type' => 'admin',
            'subject_type' => 'report',
            'subject_id' => $reportId,
            'description' => 'An administrator marked a community report resolved.',
        ]);
    }

    public function test_api_returns_a_session_csrf_token(): void
    {
        $this->getJson('/api?action=csrf')
            ->assertOk()
            ->assertJsonStructure(['csrf_token', 'authenticated', 'role']);
    }

    public function test_foodspot_chat_uses_only_public_verified_vendor_data(): void
    {
        config(['services.groq.api_key' => 'test-groq-key']);
        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Luna Table is in Cebu City.']]],
            ]),
        ]);

        $vendorId = DB::table('vendors')->insertGetId([
            'email' => 'private-vendor@example.com',
            'password_hash' => 'must-not-be-shared',
            'business_name' => 'Luna Table',
            'category' => 'Filipino',
            'location' => 'Cebu City',
            'address' => '14 Mango Avenue',
            'opening_hours' => 'Daily, 10 AM–9 PM',
            'status' => 'verified',
        ]);
        DB::table('products')->insert([
            'vendor_id' => $vendorId,
            'name' => 'Pancit Special',
            'description' => 'House noodles',
            'price' => 145,
            'status' => 'verified',
        ]);
        DB::table('products')->insert([
            'vendor_id' => $vendorId,
            'name' => 'Unapproved secret dish',
            'description' => 'Not public',
            'price' => 999,
            'status' => 'pending',
        ]);
        DB::table('vendors')->insert([
            'business_name' => 'Unapproved Vendor',
            'category' => 'Hidden',
            'location' => 'Private',
            'status' => 'pending',
        ]);

        $this->withSession(['csrf_token' => 'chat-test-token'])
            ->postJson('/api?action=foodspot-chat', [
                'csrf_token' => 'chat-test-token',
                'messages' => [['role' => 'user', 'content' => 'Where is Luna Table?']],
            ])
            ->assertOk()
            ->assertJson(['reply' => 'Luna Table is in Cebu City.']);

        Http::assertSent(function (ClientRequest $request): bool {
            $context = $request['messages'][0]['content'];

            return $request->url() === 'https://api.groq.com/openai/v1/chat/completions'
                && $request['model'] === 'openai/gpt-oss-120b'
                && $request->hasHeader('Authorization', 'Bearer test-groq-key')
                && str_contains($context, 'Luna Table')
                && str_contains($context, 'Pancit Special')
                && ! str_contains($context, 'private-vendor@example.com')
                && ! str_contains($context, 'must-not-be-shared')
                && ! str_contains($context, 'Unapproved secret dish')
                && ! str_contains($context, 'Unapproved Vendor');
        });
    }

    public function test_foodspot_chat_requires_a_server_api_key(): void
    {
        config(['services.groq.api_key' => null]);

        $this->withSession(['csrf_token' => 'chat-test-token'])
            ->postJson('/api?action=foodspot-chat', [
                'csrf_token' => 'chat-test-token',
                'messages' => [['role' => 'user', 'content' => 'Find me a vendor.']],
            ])
            ->assertServiceUnavailable()
            ->assertJsonStructure(['error']);

        Http::assertNothingSent();
    }

    public function test_foodspot_chat_explains_provider_authentication_and_quota_errors(): void
    {
        config(['services.groq.api_key' => 'test-groq-key']);
        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'Unauthorized']], 401)
                ->push(['error' => ['message' => 'Rate limit']], 429),
        ]);
        $this->withSession(['csrf_token' => 'chat-test-token']);

        $message = ['messages' => [['role' => 'user', 'content' => 'Suggest a verified vendor.']]];

        $this->postJson('/api?action=foodspot-chat', ['csrf_token' => 'chat-test-token', ...$message])
            ->assertStatus(502)
            ->assertJsonPath('error', 'Groq rejected the API key. Replace GROQ_API_KEY in .env with a new valid key, then restart Laravel.');

        $this->postJson('/api?action=foodspot-chat', ['csrf_token' => 'chat-test-token', ...$message])
            ->assertServiceUnavailable()
            ->assertJsonPath('error', 'Groq is rate-limiting requests or the account has reached its usage limit. Check the Groq account and try again later.');
    }

    public function test_foodspot_chat_explains_retired_model_errors(): void
    {
        config(['services.groq.api_key' => 'test-groq-key']);
        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => Http::response([
                'error' => ['message' => 'model not found'],
            ], 404),
        ]);

        $this->withSession(['csrf_token' => 'chat-test-token'])
            ->postJson('/api?action=foodspot-chat', [
                'csrf_token' => 'chat-test-token',
                'messages' => [['role' => 'user', 'content' => 'hi']],
            ])
            ->assertStatus(502)
            ->assertJsonPath('error', 'Groq does not recognize the configured model. Set GROQ_MODEL to an active model such as openai/gpt-oss-120b, then clear the Laravel config cache and restart the server.');
    }

    public function test_user_registration_requires_custom_csrf_and_hashes_passwords(): void
    {
        $this->postJson('/api?action=user-register', [
            'email' => 'customer@example.com',
            'display_name' => 'FoodSpot Customer',
            'role' => 'customer',
            'password' => 'a-strong-password',
        ])->assertStatus(419);

        $this->withSession(['csrf_token' => 'test-csrf-token'])
            ->postJson('/api?action=user-register', [
                'csrf_token' => 'test-csrf-token',
                'email' => 'customer@example.com',
                'display_name' => 'FoodSpot Customer',
                'role' => 'customer',
                'password' => 'a-strong-password',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $user = DB::table('user_accounts')->where('email', 'customer@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('a-strong-password', $user->password_hash));

        $this->postJson('/api?action=account-login', [
            'csrf_token' => 'test-csrf-token',
            'email' => 'customer@example.com',
            'password' => 'a-strong-password',
        ])
            ->assertOk()
            ->assertJsonPath('role', 'customer');
    }

    public function test_admin_api_requires_an_admin_session(): void
    {
        $this->getJson('/api?action=admin-overview')
            ->assertUnauthorized()
            ->assertJson(['error' => 'Admin sign-in is required.']);

        $this->getJson('/api?action=admin-accounts')
            ->assertUnauthorized()
            ->assertJson(['error' => 'Admin sign-in is required.']);
    }

    public function test_account_and_store_moderation_preserves_separate_access_and_recovery(): void
    {
        $adminId = DB::table('admins')->insertGetId([
            'email' => 'moderation-admin@example.com',
            'password_hash' => Hash::make('administrator-password'),
        ]);
        $userId = DB::table('user_accounts')->insertGetId([
            'email' => 'moderated-user@example.com',
            'password_hash' => Hash::make('customer-password'),
            'display_name' => 'Moderated User',
            'role' => 'customer',
        ]);
        $vendorId = DB::table('vendors')->insertGetId([
            'email' => 'moderated-vendor@example.com',
            'password_hash' => Hash::make('vendor-password'),
            'business_name' => 'Moderated Kitchen',
            'category' => 'Filipino',
            'location' => 'Cebu City',
            'status' => 'pending',
        ]);
        $adminSession = ['admin_id' => $adminId, 'csrf_token' => 'moderation-test-token'];

        $this->withSession($adminSession)->postJson('/api?action=admin-account-moderate', [
            'csrf_token' => 'moderation-test-token',
            'type' => 'user',
            'id' => $userId,
            'action' => 'disable',
            'reason' => 'Repeated abuse of platform rules.',
        ])->assertOk()->assertJsonPath('status', 'disabled');
        $this->assertDatabaseHas('user_accounts', ['id' => $userId, 'account_status' => 'disabled']);
        $this->assertDatabaseHas('account_notifications', [
            'recipient_type' => 'user',
            'recipient_id' => $userId,
            'title' => 'FoodSpot account update',
        ]);
        $this->withSession($adminSession)
            ->getJson('/api?action=admin-accounts&type=customer&status=disabled')
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('accounts.0.id', $userId);
        $this->withSession(['csrf_token' => 'blocked-login-token'])
            ->postJson('/api?action=account-login', [
                'csrf_token' => 'blocked-login-token',
                'email' => 'moderated-user@example.com',
                'password' => 'customer-password',
            ])->assertStatus(423);

        $this->withSession($adminSession)->postJson('/api?action=admin-account-moderate', [
            'csrf_token' => 'moderation-test-token',
            'type' => 'admin',
            'id' => $adminId,
            'action' => 'ban',
            'reason' => 'Must remain protected.',
        ])->assertForbidden();
        $this->assertDatabaseHas('admins', ['id' => $adminId]);

        $this->withSession($adminSession)->postJson('/api?action=admin-account-moderate', [
            'csrf_token' => 'moderation-test-token',
            'type' => 'user',
            'id' => $userId,
            'action' => 'enable',
            'reason' => 'Restriction reviewed.',
        ])->assertOk()->assertJsonPath('status', 'active');
        $this->withSession($adminSession)->postJson('/api?action=admin-account-moderate', [
            'csrf_token' => 'moderation-test-token',
            'type' => 'user',
            'id' => $userId,
            'action' => 'warn',
            'reason' => 'Please follow the community guidelines.',
        ])->assertOk()->assertJsonPath('status', 'active');
        $this->withSession($adminSession)->postJson('/api?action=admin-account-moderate', [
            'csrf_token' => 'moderation-test-token',
            'type' => 'user',
            'id' => $userId,
            'action' => 'ban',
            'reason' => 'Repeated serious violations.',
        ])->assertOk()->assertJsonPath('status', 'banned');
        $this->withSession(['csrf_token' => 'banned-login-token'])
            ->postJson('/api?action=account-login', [
                'csrf_token' => 'banned-login-token',
                'email' => 'moderated-user@example.com',
                'password' => 'customer-password',
            ])->assertStatus(423);
        $this->withSession($adminSession)->postJson('/api?action=admin-account-moderate', [
            'csrf_token' => 'moderation-test-token',
            'type' => 'user',
            'id' => $userId,
            'action' => 'unban',
            'reason' => 'Appeal accepted.',
        ])->assertOk()->assertJsonPath('status', 'active');

        $this->withSession($adminSession)->getJson("/api?action=admin-account-details&type=user&id={$userId}")
            ->assertOk()
            ->assertJsonPath('account.display_name', 'Moderated User')
            ->assertJsonCount(5, 'history');
        $this->withSession($adminSession)->postJson('/api?action=admin-account-save', [
            'csrf_token' => 'moderation-test-token',
            'type' => 'user',
            'id' => $userId,
            'email' => 'edited-user@example.com',
            'display_name' => 'Edited User',
            'reason' => 'Correcting the registered name.',
        ])->assertOk();
        $this->assertDatabaseHas('user_accounts', [
            'id' => $userId,
            'email' => 'edited-user@example.com',
            'display_name' => 'Edited User',
        ]);
        $this->withSession($adminSession)->postJson('/api?action=admin-account-moderate', [
            'csrf_token' => 'moderation-test-token',
            'type' => 'user',
            'id' => $userId,
            'action' => 'archive',
            'reason' => 'Account owner requested removal.',
        ])->assertOk()->assertJsonPath('status', 'archived');
        $this->assertNotNull(DB::table('user_accounts')->where('id', $userId)->value('deleted_at'));
        $this->withSession($adminSession)->postJson('/api?action=admin-account-moderate', [
            'csrf_token' => 'moderation-test-token',
            'type' => 'user',
            'id' => $userId,
            'action' => 'restore',
            'reason' => 'Account recovery approved.',
        ])->assertOk();
        $this->assertNull(DB::table('user_accounts')->where('id', $userId)->value('deleted_at'));

        $this->withSession($adminSession)->getJson("/api?action=admin-account-details&type=vendor&id={$vendorId}")
            ->assertOk()
            ->assertJsonPath('account.business_name', 'Moderated Kitchen');
        $this->withSession($adminSession)->postJson('/api?action=admin-store-moderate', [
            'csrf_token' => 'moderation-test-token',
            'id' => $vendorId,
            'action' => 'approve',
            'reason' => 'Registration verified.',
        ])->assertOk()->assertJsonPath('status', 'verified');
        $this->withSession($adminSession)->postJson('/api?action=admin-store-moderate', [
            'csrf_token' => 'moderation-test-token',
            'id' => $vendorId,
            'action' => 'reject',
            'reason' => 'Required business details were missing.',
        ])->assertOk()->assertJsonPath('status', 'rejected');
        $this->withSession($adminSession)->postJson('/api?action=admin-store-moderate', [
            'csrf_token' => 'moderation-test-token',
            'id' => $vendorId,
            'action' => 'approve',
            'reason' => 'Updated application approved.',
        ])->assertOk();
        $this->withSession($adminSession)->postJson('/api?action=admin-store-moderate', [
            'csrf_token' => 'moderation-test-token',
            'id' => $vendorId,
            'action' => 'disable',
            'reason' => 'Store review required.',
        ])->assertOk()->assertJsonPath('status', 'disabled');
        $this->assertDatabaseHas('vendors', [
            'id' => $vendorId,
            'account_status' => 'active',
        ]);
        $this->assertNotNull(DB::table('vendors')->where('id', $vendorId)->value('store_disabled_at'));

        $vendorLogin = $this->withSession(['csrf_token' => 'vendor-login-token'])
            ->postJson('/api?action=vendor-login', [
                'csrf_token' => 'vendor-login-token',
                'email' => 'moderated-vendor@example.com',
                'password' => 'vendor-password',
            ])->assertOk();
        $this->getJson('/api?action=vendor-self')->assertOk();
        $this->withSession(['csrf_token' => $vendorLogin->json('csrf_token')])
            ->postJson('/api?action=vendor-save-profile', [
                'csrf_token' => $vendorLogin->json('csrf_token'),
                'business_name' => 'Moderated Kitchen',
                'category' => 'Filipino',
                'location' => 'Cebu City',
            ])->assertForbidden();

        $this->withSession($adminSession)->postJson('/api?action=admin-store-moderate', [
            'csrf_token' => 'moderation-test-token',
            'id' => $vendorId,
            'action' => 'reactivate',
            'reason' => 'Store review completed.',
        ])->assertOk();
        $this->assertDatabaseHas('vendors', [
            'id' => $vendorId,
            'account_status' => 'active',
            'store_disabled_at' => null,
        ]);
        $this->withSession($adminSession)->postJson('/api?action=admin-store-moderate', [
            'csrf_token' => 'moderation-test-token',
            'id' => $vendorId,
            'action' => 'delete',
            'reason' => 'Duplicate store listing.',
        ])->assertOk()->assertJsonPath('status', 'archived');
        $this->assertDatabaseHas('vendors', ['id' => $vendorId, 'account_status' => 'active']);
        $this->withSession($adminSession)->getJson('/api?action=admin-vendors')
            ->assertOk()->assertJsonCount(0, 'vendors');
        $this->withSession($adminSession)->getJson('/api?action=admin-accounts&type=vendor&status=archived')
            ->assertOk()->assertJsonPath('pagination.total', 1);
        $this->withSession($adminSession)->postJson('/api?action=admin-store-moderate', [
            'csrf_token' => 'moderation-test-token',
            'id' => $vendorId,
            'action' => 'restore',
            'reason' => 'Archive was accidental.',
        ])->assertOk();
        $this->assertNull(DB::table('vendors')->where('id', $vendorId)->value('store_deleted_at'));
    }

    public function test_report_triage_and_internal_notes_are_private_from_reporters(): void
    {
        $adminId = DB::table('admins')->insertGetId([
            'email' => 'reports-admin@example.com',
            'password_hash' => Hash::make('administrator-password'),
        ]);
        $reporterId = DB::table('user_accounts')->insertGetId([
            'email' => 'reporter@example.com',
            'password_hash' => Hash::make('customer-password'),
            'display_name' => 'Report Author',
            'role' => 'community',
        ]);
        $targetId = DB::table('user_accounts')->insertGetId([
            'email' => 'reported@example.com',
            'password_hash' => Hash::make('customer-password'),
            'display_name' => 'Reported Account',
            'role' => 'customer',
        ]);

        $this->withSession([
            'user_id' => $reporterId,
            'user_role' => 'community',
            'csrf_token' => 'report-submit-token',
        ])->postJson('/api?action=community-report', [
            'csrf_token' => 'report-submit-token',
            'reported_account_email' => 'reported@example.com',
            'message' => 'A detailed account report.',
        ])->assertOk();
        $reportId = (int) DB::table('community_reports')->value('id');
        $this->assertDatabaseHas('community_reports', [
            'id' => $reportId,
            'reported_user_id' => $targetId,
            'reporter_user_id' => $reporterId,
            'moderation_status' => 'pending',
        ]);

        $adminSession = ['admin_id' => $adminId, 'csrf_token' => 'report-admin-token'];
        $this->withSession($adminSession)->postJson('/api?action=admin-report-note', [
            'csrf_token' => 'report-admin-token',
            'id' => $reportId,
            'note' => 'Internal review note.',
        ])->assertOk();
        $this->withSession($adminSession)->postJson('/api?action=admin-review-report', [
            'csrf_token' => 'report-admin-token',
            'id' => $reportId,
            'status' => 'under_investigation',
            'reason' => 'Review has started.',
        ])->assertOk();
        foreach ([
            ['dismissed', 'Evidence did not establish a violation.'],
            ['resolved', 'The reported issue was reviewed.'],
        ] as [$status, $reason]) {
            $this->withSession($adminSession)->postJson('/api?action=admin-review-report', [
                'csrf_token' => 'report-admin-token',
                'id' => $reportId,
                'status' => $status,
                'reason' => $reason,
            ])->assertOk();
        }

        $this->withSession([
            'user_id' => $reporterId,
            'user_role' => 'community',
        ])->getJson('/api?action=community-own-reports')
            ->assertOk()
            ->assertJsonPath('reports.0.status', 'resolved')
            ->assertJsonMissingPath('reports.0.notes')
            ->assertDontSee('Internal review note.');
        $notificationId = DB::table('account_notifications')
            ->where('recipient_type', 'user')->where('recipient_id', $reporterId)->value('id');
        $this->withSession([
            'user_id' => $reporterId,
            'user_role' => 'community',
            'csrf_token' => 'notification-read-token',
        ])->postJson('/api?action=notifications-read', [
            'csrf_token' => 'notification-read-token',
            'id' => $notificationId,
        ])->assertOk();
        $this->assertNotNull(DB::table('account_notifications')->where('id', $notificationId)->value('read_at'));
        $this->withSession(['admin_id' => $adminId])
            ->getJson('/api?action=admin-reports')
            ->assertOk()
            ->assertJsonPath('reports.0.notes.0.note', 'Internal review note.');
    }

    public function test_report_evidence_is_stored_privately_and_requires_admin_access(): void
    {
        Storage::fake('local');
        $adminId = DB::table('admins')->insertGetId([
            'email' => 'evidence-admin@example.com',
            'password_hash' => Hash::make('administrator-password'),
        ]);
        $vendorId = DB::table('vendors')->insertGetId([
            'business_name' => 'Evidence Kitchen',
            'category' => 'Filipino',
            'location' => 'Cebu City',
            'status' => 'verified',
        ]);

        $this->withSession(['csrf_token' => 'evidence-report-token'])
            ->call('POST', '/api?action=community-report', [
                'csrf_token' => 'evidence-report-token',
                'vendor_id' => $vendorId,
                'reporter_name' => 'Guest Reporter',
                'reporter_email' => 'guest@example.com',
                'message' => 'A report with private evidence.',
            ], [], [
                'evidence' => UploadedFile::fake()->create('proof.pdf', 5, 'application/pdf'),
            ])->assertOk();
        $reportId = (int) DB::table('community_reports')->value('id');
        $path = DB::table('community_reports')->where('id', $reportId)->value('evidence_path');
        $this->assertIsString($path);
        Storage::disk('local')->assertExists($path);

        $this->getJson("/admin/reports/{$reportId}/evidence")->assertUnauthorized();
        $this->withSession(['admin_id' => $adminId])
            ->get("/admin/reports/{$reportId}/evidence")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_expired_suspension_is_restored_and_logged(): void
    {
        $adminId = DB::table('admins')->insertGetId([
            'email' => 'suspension-admin@example.com',
            'password_hash' => Hash::make('administrator-password'),
        ]);
        $userId = DB::table('user_accounts')->insertGetId([
            'email' => 'suspended-user@example.com',
            'password_hash' => Hash::make('customer-password'),
            'display_name' => 'Suspended User',
            'role' => 'customer',
        ]);
        $start = now()->subHour()->format('Y-m-d\TH:i');
        $end = now()->addHour()->format('Y-m-d\TH:i');
        $this->withSession(['admin_id' => $adminId, 'csrf_token' => 'suspension-token'])
            ->postJson('/api?action=admin-account-moderate', [
                'csrf_token' => 'suspension-token',
                'type' => 'user',
                'id' => $userId,
                'action' => 'suspend',
                'reason' => 'Temporary suspension for investigation.',
                'suspended_from' => $start,
                'suspended_until' => $end,
            ])->assertOk()->assertJsonPath('status', 'suspended');

        $this->travel(2)->hours();
        try {
            $this->withSession(['admin_id' => $adminId])
                ->getJson('/api?action=admin-overview')->assertOk();
            $this->assertDatabaseHas('user_accounts', ['id' => $userId, 'account_status' => 'active']);
            $this->assertDatabaseHas('activities', [
                'action' => 'account.suspension_expired',
                'subject_type' => 'user',
                'subject_id' => $userId,
            ]);
            $this->assertDatabaseHas('account_notifications', [
                'recipient_type' => 'user',
                'recipient_id' => $userId,
                'title' => 'Account suspension ended',
            ]);
        } finally {
            $this->travelBack();
        }
    }

    public function test_admin_overview_counts_are_database_backed_and_account_list_excludes_passwords(): void
    {
        $adminId = DB::table('admins')->insertGetId([
            'email' => 'overview-admin@example.com',
            'password_hash' => Hash::make('administrator-password'),
        ]);
        $pendingVendorId = DB::table('vendors')->insertGetId([
            'email' => 'pending-vendor@example.com',
            'password_hash' => Hash::make('vendor-password'),
            'business_name' => 'Pending Kitchen',
            'category' => 'Filipino',
            'location' => 'Cebu City',
            'status' => 'pending',
        ]);
        $verifiedVendorId = DB::table('vendors')->insertGetId([
            'business_name' => 'Verified Kitchen',
            'category' => 'Filipino',
            'location' => 'Cebu City',
            'status' => 'verified',
        ]);
        DB::table('products')->insert([
            ['vendor_id' => $pendingVendorId, 'name' => 'Pending Dish', 'price' => 100, 'status' => 'pending'],
            ['vendor_id' => $verifiedVendorId, 'name' => 'Approved Dish', 'price' => 120, 'status' => 'verified'],
        ]);
        DB::table('community_reports')->insert([
            ['vendor_id' => $verifiedVendorId, 'message' => 'Needs review', 'status' => 'open', 'moderation_status' => 'pending'],
            ['vendor_id' => $verifiedVendorId, 'message' => 'Reviewed report', 'status' => 'reviewed', 'moderation_status' => 'under_investigation'],
            ['vendor_id' => $verifiedVendorId, 'message' => 'Resolved report', 'status' => 'resolved', 'moderation_status' => 'resolved'],
        ]);
        DB::table('user_accounts')->insert([
            'email' => 'customer@example.com',
            'password_hash' => Hash::make('customer-password'),
            'display_name' => 'FoodSpot Customer',
            'role' => 'customer',
        ]);

        $this->withSession(['admin_id' => $adminId])
            ->getJson('/api?action=admin-overview')
            ->assertOk()
            ->assertJsonPath('metrics.vendors', 2)
            ->assertJsonPath('metrics.pending_vendors', 1)
            ->assertJsonPath('metrics.products', 2)
            ->assertJsonPath('metrics.pending_products', 1)
            ->assertJsonPath('metrics.reports', 3)
            ->assertJsonPath('metrics.open_reports', 2)
            ->assertJsonPath('metrics.accounts', 3);

        $this->withSession(['admin_id' => $adminId])
            ->getJson('/api?action=admin-accounts&type=vendor&status=pending&q=Pending&sort=alphabetical')
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('accounts.0.email', 'pending-vendor@example.com');
        $this->withSession(['admin_id' => $adminId])
            ->getJson('/api?action=admin-accounts&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('pagination.total', 3)
            ->assertJsonPath('pagination.page', 2)
            ->assertJsonCount(1, 'accounts');

        foreach ([
            ['admin-review-vendor', $pendingVendorId, 'verified'],
            ['admin-review-product', DB::table('products')->where('name', 'Pending Dish')->value('id'), 'verified'],
            ['admin-review-report', DB::table('community_reports')->where('message', 'Needs review')->value('id'), 'resolved'],
        ] as [$action, $id, $status]) {
            $this->withSession(['admin_id' => $adminId, 'csrf_token' => 'overview-test-token'])
                ->postJson("/api?action={$action}", [
                    'csrf_token' => 'overview-test-token',
                    'id' => $id,
                    'status' => $status,
                    'reason' => 'Reviewed by the administrator.',
                ])
                ->assertOk();
        }

        $this->withSession(['admin_id' => $adminId])
            ->getJson('/api?action=admin-overview')
            ->assertOk()
            ->assertJsonPath('metrics.pending_vendors', 0)
            ->assertJsonPath('metrics.pending_products', 0)
            ->assertJsonPath('metrics.open_reports', 1);

        $accountsResponse = $this->getJson('/api?action=admin-accounts')
            ->assertOk()
            ->assertJsonCount(3, 'accounts')
            ->assertJsonFragment(['email' => 'pending-vendor@example.com', 'account_type' => 'vendor'])
            ->assertJsonFragment(['email' => 'customer@example.com', 'display_name' => 'FoodSpot Customer']);
        $accountPayload = json_encode($accountsResponse->json('accounts'));
        $this->assertStringNotContainsString('password_hash', $accountPayload);
        $this->assertSame(1, collect($accountsResponse->json('accounts'))->where('account_type', 'admin')->count());
        $this->assertSame(1, collect($accountsResponse->json('accounts'))->where('account_type', 'vendor')->count());
        $this->assertSame(1, collect($accountsResponse->json('accounts'))->where('account_type', 'user')->count());
    }

    public function test_admin_can_edit_products_from_the_product_directory(): void
    {
        $adminId = DB::table('admins')->insertGetId([
            'email' => 'product-editor@example.com',
            'password_hash' => Hash::make('admin-password'),
        ]);
        $vendorId = DB::table('vendors')->insertGetId([
            'email' => 'product-owner@example.com',
            'password_hash' => Hash::make('vendor-password'),
            'business_name' => 'Garden Table',
            'category' => 'Vegetarian',
            'location' => 'Cebu City',
            'status' => 'verified',
        ]);
        $productId = DB::table('products')->insertGetId([
            'vendor_id' => $vendorId,
            'name' => 'Garden Bowl',
            'description' => 'Original details',
            'price' => 120,
            'status' => 'verified',
        ]);
        $adminSession = ['admin_id' => $adminId, 'csrf_token' => 'product-edit-token'];

        $this->withSession($adminSession)
            ->getJson('/api?action=admin-vendors')
            ->assertOk()
            ->assertJsonPath('vendors.0.email', 'product-owner@example.com')
            ->assertJsonPath('vendors.0.category', 'Vegetarian');
        $this->withSession($adminSession)
            ->getJson('/api?action=admin-products')
            ->assertOk()
            ->assertJsonPath('products.0.category', 'Vegetarian')
            ->assertJsonPath('products.0.business_name', 'Garden Table');

        $this->withSession($adminSession)
            ->postJson('/api?action=admin-product-save', [
                'csrf_token' => 'product-edit-token',
                'id' => $productId,
                'name' => 'Updated Garden Bowl',
                'description' => 'Updated details',
                'price' => 145,
                'reason' => 'Corrected product information.',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'pending');

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'name' => 'Updated Garden Bowl',
            'description' => 'Updated details',
            'price' => 145,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('account_notifications', [
            'recipient_type' => 'vendor',
            'recipient_id' => $vendorId,
            'title' => 'Menu item update',
        ]);
        $this->withSession(['admin_id' => $adminId])
            ->getJson('/api?action=admin-overview')
            ->assertOk()
            ->assertJsonPath('metrics.pending_products', 1);
    }

    public function test_login_attempts_are_rate_limited_per_account_and_ip(): void
    {
        $credentials = [
            'csrf_token' => 'test-csrf-token',
            'email' => 'unknown-login-throttle@example.com',
            'password' => 'incorrect-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withSession(['csrf_token' => 'test-csrf-token'])
                ->postJson('/api?action=account-login', $credentials)
                ->assertUnauthorized();
        }

        $this->withSession(['csrf_token' => 'test-csrf-token'])
            ->postJson('/api?action=account-login', $credentials)
            ->assertTooManyRequests()
            ->assertJson(['error' => 'Too many sign-in attempts. Please wait before trying again.']);
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        DB::table('admins')->insert([
            'email' => 'logout-admin@example.com',
            'password_hash' => Hash::make('admin-secret-password'),
        ]);

        $login = $this->withSession(['csrf_token' => 'logout-test-token'])
            ->postJson('/api?action=account-login', [
                'csrf_token' => 'logout-test-token',
                'email' => 'logout-admin@example.com',
                'password' => 'admin-secret-password',
            ])
            ->assertOk();

        $this->getJson('/api?action=admin-overview')->assertOk();

        $this->postJson('/api?action=logout', [
            'csrf_token' => $login->json('csrf_token'),
        ])->assertOk();

        $this->getJson('/api?action=admin-overview')
            ->assertUnauthorized()
            ->assertJson(['error' => 'Admin sign-in is required.']);
    }

    public function test_admin_can_sign_in_from_the_shared_account_form(): void
    {
        DB::table('admins')->insert([
            'email' => 'admin@example.com',
            'password_hash' => Hash::make('admin-secret-password'),
        ]);

        $this->withSession(['csrf_token' => 'test-csrf-token'])
            ->postJson('/api?action=account-login', [
                'csrf_token' => 'test-csrf-token',
                'email' => 'admin@example.com',
                'password' => 'admin-secret-password',
            ])
            ->assertOk()
            ->assertJsonPath('role', 'admin')
            ->assertJsonStructure(['ok', 'csrf_token']);

        $this->getJson('/api?action=admin-overview')
            ->assertOk()
            ->assertJsonPath('database', 'connected');
    }

    public function test_vendor_registration_and_sign_in_preserve_the_vendor_session(): void
    {
        $this->withSession(['csrf_token' => 'test-csrf-token'])
            ->postJson('/api?action=vendor-register', [
                'csrf_token' => 'test-csrf-token',
                'email' => 'vendor@example.com',
                'password' => 'a-strong-password',
                'business_name' => 'Local Kitchen',
                'category' => 'Filipino',
                'location' => 'Cebu City',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->withSession(['csrf_token' => 'test-csrf-token'])
            ->postJson('/api?action=account-login', [
                'csrf_token' => 'test-csrf-token',
                'email' => 'vendor@example.com',
                'password' => 'a-strong-password',
            ])
            ->assertOk()
            ->assertJsonPath('role', 'vendor')
            ->assertJsonStructure(['ok', 'csrf_token']);

        $this->getJson('/api?action=vendor-self')
            ->assertOk()
            ->assertJsonPath('vendor.business_name', 'Local Kitchen');
    }

    public function test_first_admin_can_be_created_once(): void
    {
        $this->get('/setup-admin')->assertOk()->assertSee('ONE-TIME SETUP');

        $this->post('/setup-admin', [
            'email' => 'admin@example.com',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect('/setup-admin');

        $this->assertDatabaseHas('admins', ['email' => 'admin@example.com']);
        $this->get('/setup-admin')->assertOk()->assertSee('ACCOUNT CREATED');
        $this->get('/setup-admin')->assertOk()->assertSee('Admin already exists.');
    }

    public function test_password_reset_request_and_reset_flow(): void
    {
        config(['app.url' => 'https://foodspot.example']);
        Mail::shouldReceive('raw')->once()->withArgs(function ($body, $callback): bool {
            return str_contains($body, 'https://foodspot.example/reset-password/')
                && ! str_contains($body, 'attacker.example');
        });

        $userId = DB::table('user_accounts')->insertGetId([
            'email' => 'reset@example.com',
            'password_hash' => Hash::make('old-password'),
            'display_name' => 'Reset User',
            'role' => 'customer',
        ]);

        $this->withHeaders(['Host' => 'attacker.example'])
            ->withSession(['csrf_token' => 'reset-request-token'])
            ->postJson('/api?action=forgot-password', [
                'csrf_token' => 'reset-request-token',
                'email' => 'reset@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $reset = DB::table('password_reset_tokens')
            ->where('email', 'reset@example.com')
            ->first();
        $this->assertNotNull($reset);
        $this->assertSame('user', $reset->account_type);
        $this->assertSame($userId, (int) $reset->account_id);

        DB::table('password_reset_tokens')->where('email', 'reset@example.com')->delete();
        $plainToken = 'test-reset-token';
        $resetRecord = [
            'email' => 'reset@example.com',
            'account_type' => 'user',
            'account_id' => $userId,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('password_reset_tokens', 'token')) {
            $resetRecord['token'] = hash('sha256', $plainToken);
        }
        DB::table('password_reset_tokens')->insert($resetRecord);

        $this->withSession(['csrf_token' => 'reset-confirm-token'])
            ->postJson('/api?action=reset-password', [
                'csrf_token' => 'reset-confirm-token',
                'token' => $plainToken,
                'password' => 'new-secure-password',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $newHash = DB::table('user_accounts')->where('id', $userId)->value('password_hash');
        $this->assertTrue(Hash::check('new-secure-password', $newHash));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'reset@example.com']);
    }

    public function test_stakeholder_accounts_share_the_admin_password_hash(): void
    {
        DB::table('admins')->insert([
            'email' => 'admin@gmail.com',
            'password_hash' => Hash::make('admin-secret-password'),
        ]);

        $this->seed(StakeholderAccountsSeeder::class);

        $adminPasswordHash = DB::table('admins')->where('email', 'admin@gmail.com')->value('password_hash');

        foreach (['customer', 'community', 'development', 'adviser'] as $role) {
            $user = DB::table('user_accounts')->where('role', $role)->first();
            $this->assertNotNull($user);
            $this->assertSame($adminPasswordHash, $user->password_hash);
        }

        $vendor = DB::table('vendors')->where('email', 'vendor@foodspot.test')->first();
        $this->assertNotNull($vendor);
        $this->assertSame($adminPasswordHash, $vendor->password_hash);
        $this->assertSame('pending', $vendor->status);
    }
}
