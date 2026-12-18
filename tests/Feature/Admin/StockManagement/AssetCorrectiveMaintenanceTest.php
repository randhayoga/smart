<?php

namespace Tests\Feature\Admin\StockManagement;

use App\Enums\AssetCorrectiveMaintenanceSource;
use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetCorrectiveMaintenance;
use App\Models\Inventory\AssetLifecycle;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Model as InventoryModel;
use App\Models\Master\Brand;
use App\Models\Master\Category;
use App\Models\Master\Location;
use App\Models\Master\Organizer;
use App\Models\Master\Type;
use App\Models\Master\Uom;
use App\Models\User;
use App\Services\Inventory\AssetCorrectiveMaintenanceQueryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssetCorrectiveMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $viewOnlyUser;
    protected User $regularUser;
    protected Asset $asset;
    protected Organizer $ictOrganizer;
    protected Organizer $cfsOrganizer;

    protected function setUp(): void
    {
        parent::setUp();

        $maintainPerm = Permission::firstOrCreate(
            ['name' => 'inventory.maintenance'],
            ['label' => 'Record and Manage Asset Maintenance History', 'group' => 'inventory']
        );
        $viewPerm = Permission::firstOrCreate(
            ['name' => 'inventory.view'],
            ['label' => 'View Inventory', 'group' => 'inventory']
        );

        $adminRole = Role::firstOrCreate(['name' => 'admin_cfs'], ['label' => 'Admin CFS']);
        $adminRole->permissions()->syncWithoutDetaching([$maintainPerm->id, $viewPerm->id]);

        $viewerRole = Role::firstOrCreate(['name' => 'viewer_test'], ['label' => 'Viewer']);
        $viewerRole->permissions()->syncWithoutDetaching([$viewPerm->id]);

        $this->adminUser = User::factory()->create(['employee_id' => '306117', 'employee_name' => 'Tech Closer']);
        $this->adminUser->assignRole('admin_cfs');

        $this->viewOnlyUser = User::factory()->create(['employee_id' => '998877', 'employee_name' => 'Viewer Only']);
        $this->viewOnlyUser->assignRole('viewer_test');

        $this->regularUser = User::factory()->create(['employee_id' => '245382', 'employee_name' => 'Requester User']);

        $this->ictOrganizer = Organizer::firstOrCreate(['name' => 'ICT']);
        $this->cfsOrganizer = Organizer::firstOrCreate(['name' => 'CFS']);
        $category = Category::firstOrCreate(['name' => 'Computer'], ['code' => 'COMP']);
        $type = Type::firstOrCreate(['name' => 'Laptop', 'category_id' => $category->id], ['code' => 'LP']);
        $brand = Brand::firstOrCreate(['name' => 'Lenovo']);
        $uom = Uom::firstOrCreate(['name' => 'Unit']);
        $location = Location::firstOrCreate(['name' => 'Server Room'], ['full_name' => 'Server Room HQ']);

        $model = InventoryModel::create([
            'number' => 'MDL-TEST-001',
            'name' => 'ThinkPad P1',
            'type_id' => $type->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
            'is_consumable' => false,
        ]);

        $lot = Lot::create([
            'number' => 'LOT-2026-999',
            'model_id' => $model->id,
            'organizer_id' => $this->ictOrganizer->id,
            'condition' => 'bagus',
            'classification' => 'aset',
            'borrowing_type' => 'st',
            'burden' => 'corporate',
            'purchase_grant_date' => now(),
        ]);

        $this->asset = Asset::create([
            'number' => 'AST-TEST-00001',
            'lot_id' => $lot->id,
            'location_id' => $location->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
            'classification' => 'aset',
            'borrowing_type' => 'st',
            'burden' => 'corporate',
        ]);
    }

    protected function setUpFakeTicketingConnection(): void
    {
        config([
            'database.ticketing_enabled' => true,
            'services.ticketing.url' => 'https://tisu.example.com',
            'database.connections.ticketing' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        DB::purge('ticketing');

        $schema = Schema::connection('ticketing');
        $schema->create('divisions', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->timestamp('deleted_at')->nullable();
        });
        $schema->create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('division_id');
            $table->string('code');
            $table->string('name');
            $table->timestamp('deleted_at')->nullable();
        });
        $schema->create('category_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('name');
            $table->timestamp('deleted_at')->nullable();
        });
        $schema->create('tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('division_id');
            $table->string('code', 50);
            $table->string('subject');
            $table->text('description')->nullable();
            $table->string('created_by');
            $table->timestamp('deleted_at')->nullable();
        });
        $schema->create('ticket_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('asset_id')->nullable();
            $table->unsignedBigInteger('asset_maintenance_cost')->default(0);
            $table->text('action_description');
            $table->string('created_by');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
        $schema->create('ticket_statuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedInteger('status_id');
            $table->timestamp('deleted_at')->nullable();
        });
        $schema->create('ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('category_id');
            $table->timestamp('deleted_at')->nullable();
        });
        $schema->create('ticket_category_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('category_detail_id');
            $table->timestamp('deleted_at')->nullable();
        });
        $schema->create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->string('mime_type')->nullable();
            $table->string('url');
            $table->string('name');
            $table->timestamp('deleted_at')->nullable();
        });

        $conn = DB::connection('ticketing');
        $conn->table('divisions')->insert([
            ['id' => 2, 'code' => 'IT', 'name' => 'IT Support', 'deleted_at' => null],
            ['id' => 3, 'code' => 'FCT', 'name' => 'Facility', 'deleted_at' => null],
        ]);
        $conn->table('categories')->insert([
            ['id' => 1, 'division_id' => 2, 'code' => '5MMR', 'name' => 'Hardware', 'deleted_at' => null],
            ['id' => 4, 'division_id' => 2, 'code' => 'IR7Q', 'name' => 'Software', 'deleted_at' => null],
            ['id' => 5, 'division_id' => 3, 'code' => 'DSPN', 'name' => 'Dispenser', 'deleted_at' => null],
            ['id' => 99, 'division_id' => 2, 'code' => 'DEL', 'name' => 'Deleted Cat', 'deleted_at' => now()],
        ]);
        $conn->table('category_details')->insert([
            ['id' => 8, 'category_id' => 1, 'name' => 'Troubleshoot dan Perbaikan Hardware', 'deleted_at' => null],
            ['id' => 10, 'category_id' => 4, 'name' => 'Troubleshoot Software', 'deleted_at' => null],
            ['id' => 7, 'category_id' => 1, 'name' => 'Deleted Detail', 'deleted_at' => now()],
            ['id' => 20, 'category_id' => 5, 'name' => 'Perbaikan Dispenser', 'deleted_at' => null],
        ]);
    }

    public function test_permission_enforcement_allows_viewers_on_index_but_blocks_unauthorized_users(): void
    {
        config(['app.disable_test_admin_bypass' => true]);

        // Regular user without inventory.view or inventory.maintenance is blocked on both
        $this->actingAs($this->regularUser)
            ->getJson(route('smart.inventory.assets.corrective-maintenances.index', $this->asset->id))
            ->assertForbidden();

        $this->actingAs($this->regularUser)
            ->postJson(route('smart.inventory.assets.corrective-maintenances.store', $this->asset->id), [
                'maintained_at' => now()->format('Y-m-d'),
                'cost' => 50000,
                'subject_problem' => 'Issue',
                'action_solution' => 'Fixed',
                'condition' => 'tidak_berubah',
            ])
            ->assertForbidden();

        // View-only user can read history, but cannot submit
        $this->actingAs($this->viewOnlyUser)
            ->getJson(route('smart.inventory.assets.corrective-maintenances.index', $this->asset->id))
            ->assertOk();

        $this->actingAs($this->viewOnlyUser)
            ->postJson(route('smart.inventory.assets.corrective-maintenances.store', $this->asset->id), [
                'maintained_at' => now()->format('Y-m-d'),
                'cost' => 50000,
                'subject_problem' => 'Issue',
                'action_solution' => 'Fixed',
                'condition' => 'tidak_berubah',
            ])
            ->assertForbidden();
    }

    public function test_admin_submitting_corrective_maintenance_forces_smart_source_and_logs_lifecycle(): void
    {
        $payload = [
            'source' => 'tisu', // Attempted override should be ignored server-side
            'code' => 'SMART-REF-001',
            'user_id' => $this->regularUser->id,
            'maintained_at' => '2026-11-04',
            'cost' => 150000,
            'subject_problem' => 'Pembersihan kipas dan pengecekan baterai',
            'action_solution' => 'Kipas dibersihkan dan thermal paste diganti baru',
            'condition' => 'tidak_berubah',
        ];

        $initialConditionCount = AssetLifecycle::where('asset_id', $this->asset->id)
            ->where('action_type', 'perubahan_kondisi')
            ->count();

        $response = $this->actingAs($this->adminUser)->postJson(
            route('smart.inventory.assets.corrective-maintenances.store', $this->asset->id),
            $payload
        );

        $response->assertStatus(201);
        $response->assertJson([
            'message' => 'Riwayat perawatan berhasil disimpan.',
            'asset_condition' => 'bagus',
            'maintenance' => [
                'source' => 'smart',
                'code' => 'SMART-REF-001',
                'cost' => 150000,
            ],
        ]);

        $this->assertDatabaseHas('asset_corrective_maintenances', [
            'asset_id' => $this->asset->id,
            'maintained_by' => $this->adminUser->id,
            'user_id' => $this->regularUser->id,
            'source' => AssetCorrectiveMaintenanceSource::SMART->value,
            'code' => 'SMART-REF-001',
            'cost' => 150000,
            'subject_problem' => 'Pembersihan kipas dan pengecekan baterai',
        ]);

        $this->assertEquals('bagus', $this->asset->fresh()->condition);
        $this->assertEquals(
            $initialConditionCount,
            AssetLifecycle::where('asset_id', $this->asset->id)->where('action_type', 'perubahan_kondisi')->count()
        );
        $this->assertDatabaseHas('asset_lifecycles', [
            'asset_id' => $this->asset->id,
            'action_type' => 'perawatan_korektif',
            'actor_id' => $this->adminUser->id,
            'note' => null,
        ]);

        $lifecycle = AssetLifecycle::where('asset_id', $this->asset->id)
            ->where('action_type', 'perawatan_korektif')
            ->latest('id')
            ->first();
        $this->assertNotNull($lifecycle);
        $this->assertArrayNotHasKey('proof_url', $lifecycle->previous_state ?? []);
    }

    public function test_condition_updates_and_consolidates_note_when_changing_from_rusak_to_bagus(): void
    {
        $this->asset->update(['condition' => 'rusak']);

        $response = $this->actingAs($this->adminUser)->postJson(
            route('smart.inventory.assets.corrective-maintenances.store', $this->asset->id),
            [
                'code' => 'REF-888',
                'user_id' => $this->regularUser->id,
                'maintained_at' => '2026-11-04',
                'cost' => 450000,
                'subject_problem' => 'Keyboard beberapa tombol tidak responsif',
                'action_solution' => 'Penggantian modul keyboard baru',
                'condition' => 'bagus',
            ]
        );

        $response->assertStatus(201);
        $this->assertEquals('bagus', $this->asset->fresh()->condition);

        $this->assertDatabaseMissing('asset_lifecycles', [
            'asset_id' => $this->asset->id,
            'action_type' => 'perubahan_kondisi',
            'condition' => 'bagus',
        ]);

        $lifecycle = AssetLifecycle::where('asset_id', $this->asset->id)
            ->where('action_type', 'perawatan_korektif')
            ->latest('id')
            ->first();
        $this->assertNotNull($lifecycle);
        $this->assertSame('Kondisi setelah perawatan berubah dari Rusak menjadi Bagus.', $lifecycle->note);
        $this->assertArrayNotHasKey('proof_url', $lifecycle->previous_state ?? []);
    }

    public function test_inertia_store_redirect_does_not_flash_duplicate_success_toast(): void
    {
        $response = $this->actingAs($this->adminUser)->post(
            route('smart.inventory.assets.corrective-maintenances.store', $this->asset->id),
            [
                'user_id' => $this->regularUser->id,
                'maintained_at' => '2026-11-04',
                'cost' => 0,
                'subject_problem' => 'Issue',
                'action_solution' => 'Fixed',
                'condition' => 'tidak_berubah',
            ]
        );

        $response->assertRedirect();
        $response->assertSessionMissing('success');
    }

    public function test_before_and_after_attachments_can_be_uploaded_and_returned_uniformly(): void
    {
        Storage::fake('local');

        $beforeFile = UploadedFile::fake()->create('before_damage.pdf', 300, 'application/pdf');
        $afterFile = UploadedFile::fake()->create('after_repaired.pdf', 300, 'application/pdf');

        $response = $this->actingAs($this->adminUser)->postJson(
            route('smart.inventory.assets.corrective-maintenances.store', $this->asset->id),
            [
                'user_id' => $this->regularUser->id,
                'maintained_at' => '2026-11-04',
                'cost' => 200000,
                'subject_problem' => 'Ganti baterai CMOS',
                'action_solution' => 'Baterai CMOS baru dipasang',
                'condition' => 'tidak_berubah',
                'attachment_problem' => $beforeFile,
                'attachment_solution' => $afterFile,
            ]
        );

        $response->assertStatus(201);
        $maintenance = AssetCorrectiveMaintenance::where('asset_id', $this->asset->id)->latest('id')->first();
        $this->assertNotNull($maintenance->attachment_problem_url);
        $this->assertNotNull($maintenance->attachment_solution_url);
        Storage::disk('local')->assertExists($maintenance->attachment_problem_url);
        Storage::disk('local')->assertExists($maintenance->attachment_solution_url);

        $response->assertJsonPath('maintenance.problem_attachments.0.url', '/media/' . ltrim($maintenance->attachment_problem_url, '/'));
        $response->assertJsonPath('maintenance.solution_attachments.0.url', '/media/' . ltrim($maintenance->attachment_solution_url, '/'));
    }

    public function test_soft_deleted_and_legacy_ams_records_behave_properly(): void
    {
        AssetCorrectiveMaintenance::create([
            'asset_id' => $this->asset->id,
            'maintained_by' => null,
            'user_id' => null,
            'source' => 'ams',
            'code' => 'AMS-2021-01',
            'subject_problem' => 'Legacy AMS problem',
            'action_solution' => 'Legacy AMS solution',
            'cost' => 100000,
            'maintained_at' => '2021-05-10',
        ]);

        $deleted = AssetCorrectiveMaintenance::create([
            'asset_id' => $this->asset->id,
            'maintained_by' => $this->adminUser->id,
            'source' => 'smart',
            'subject_problem' => 'Soft deleted',
            'action_solution' => 'Should not show',
            'cost' => 0,
            'maintained_at' => '2026-11-10',
        ]);
        $deleted->delete();

        $response = $this->actingAs($this->adminUser)->getJson(
            route('smart.inventory.assets.corrective-maintenances.index', $this->asset->id)
        );

        $response->assertOk();
        $maintenances = $response->json('maintenances');
        $this->assertCount(1, $maintenances);
        $this->assertEquals('ams', $maintenances[0]['source']);
        $this->assertEquals('-', $maintenances[0]['maintainer_name']);
        $this->assertEquals(1, app(AssetCorrectiveMaintenanceQueryService::class)->countForAsset($this->asset));
    }

    public function test_categories_are_scoped_by_asset_organizer_and_validated_on_store(): void
    {
        $this->setUpFakeTicketingConnection();

        // ICT asset gets IT Support categories only (excludes Facility id=5 and soft-deleted id=99 / detail id=7)
        $ictRes = $this->actingAs($this->adminUser)->getJson(
            route('smart.inventory.assets.corrective-maintenances.index', $this->asset->id)
        );
        $ictRes->assertOk();
        $ictCats = $ictRes->json('categories');
        $this->assertCount(2, $ictCats);
        $this->assertSame([1, 4], array_column($ictCats, 'id'));
        $this->assertSame([8], array_column($ictCats[0]['details'], 'id')); // Excludes deleted detail id=7

        // CFS asset gets Facility categories only
        $cfsLot = Lot::create([
            'number' => 'LOT-CFS-01',
            'model_id' => $this->asset->lot->model_id,
            'organizer_id' => $this->cfsOrganizer->id,
            'condition' => 'bagus',
            'classification' => 'aset',
            'borrowing_type' => 'lt',
            'burden' => 'corporate',
            'purchase_grant_date' => now(),
        ]);
        $cfsAsset = Asset::create([
            'number' => 'AST-CFS-CAT-1',
            'lot_id' => $cfsLot->id,
            'location_id' => $this->asset->location_id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
            'classification' => 'aset',
            'borrowing_type' => 'lt',
            'burden' => 'corporate',
        ]);

        $cfsRes = $this->actingAs($this->adminUser)->getJson(
            route('smart.inventory.assets.corrective-maintenances.index', $cfsAsset->id)
        );
        $cfsRes->assertOk();
        $this->assertSame([5], array_column($cfsRes->json('categories'), 'id'));

        // Reject cross-organizer category_id (Facility category=5 submitted for ICT asset)
        $this->actingAs($this->adminUser)->postJson(
            route('smart.inventory.assets.corrective-maintenances.store', $this->asset->id),
            [
                'category_id' => 5,
                'category_detail_id' => 20,
                'maintained_at' => '2026-12-01',
                'cost' => 0,
                'subject_problem' => 'Test',
                'action_solution' => 'Test',
                'condition' => 'tidak_berubah',
            ]
        )->assertStatus(422)->assertJsonValidationErrors(['category_id']);

        // Reject mismatched category_detail_id (detail=10 belongs to Software=4, not Hardware=1)
        $this->actingAs($this->adminUser)->postJson(
            route('smart.inventory.assets.corrective-maintenances.store', $this->asset->id),
            [
                'category_id' => 1,
                'category_detail_id' => 10,
                'maintained_at' => '2026-12-01',
                'cost' => 0,
                'subject_problem' => 'Test',
                'action_solution' => 'Test',
                'condition' => 'tidak_berubah',
            ]
        )->assertStatus(422)->assertJsonValidationErrors(['category_detail_id']);

        // Valid ICT category + detail saves cleanly and resolves names
        $validRes = $this->actingAs($this->adminUser)->postJson(
            route('smart.inventory.assets.corrective-maintenances.store', $this->asset->id),
            [
                'category_id' => 1,
                'category_detail_id' => 8,
                'maintained_at' => '2026-12-01',
                'cost' => 100000,
                'subject_problem' => 'RAM error',
                'action_solution' => 'Replaced RAM stick',
                'condition' => 'tidak_berubah',
            ]
        );
        $validRes->assertStatus(201);
        $validRes->assertJsonPath('maintenance.category', 'Hardware');
        $validRes->assertJsonPath('maintenance.category_detail', 'Troubleshoot dan Perbaikan Hardware');
    }

    public function test_federated_tisu_fetch_merges_closed_deduplicated_records_and_resolves_metadata(): void
    {
        $this->setUpFakeTicketingConnection();

        $conn = DB::connection('ticketing');
        $assetId = $this->asset->id;

        // Ticket 101: Closed ticket with 2 duplicate ticket_details/categories, padded nchar code, attachment, unknown requester employee_id
        $conn->table('tickets')->insert([
            'id' => 101,
            'division_id' => 2,
            'code' => '0089-1126                                         ',
            'subject' => 'Permintaan penggantian baterai',
            'description' => '<p>Ignored HTML description</p>',
            'created_by' => '265668', // Absent from USER_HRIS
            'deleted_at' => null,
        ]);
        $conn->table('ticket_statuses')->insert(['ticket_id' => 101, 'status_id' => 5, 'deleted_at' => null]);
        $conn->table('ticket_details')->insert([
            [
                'id' => 501,
                'ticket_id' => 101,
                'asset_id' => $assetId,
                'asset_maintenance_cost' => 650000,
                'action_description' => 'Penggantian baterai baru',
                'created_by' => '306117',
                'created_at' => '2026-11-25 13:04:54',
                'deleted_at' => null,
            ],
            [
                'id' => 502, // Duplicate Close click
                'ticket_id' => 101,
                'asset_id' => $assetId,
                'asset_maintenance_cost' => 650000,
                'action_description' => 'Penggantian baterai baru',
                'created_by' => '306117',
                'created_at' => '2026-11-25 13:04:55',
                'deleted_at' => null,
            ],
        ]);
        $conn->table('ticket_categories')->insert([
            ['ticket_id' => 101, 'category_id' => 1, 'deleted_at' => null],
            ['ticket_id' => 101, 'category_id' => 1, 'deleted_at' => null],
        ]);
        $conn->table('ticket_category_details')->insert([
            ['ticket_id' => 101, 'category_detail_id' => 8, 'deleted_at' => null],
            ['ticket_id' => 101, 'category_detail_id' => 8, 'deleted_at' => null],
        ]);
        $conn->table('ticket_attachments')->insert([
            'ticket_id' => 101,
            'mime_type' => 'image/png',
            'url' => 'storage/public/attachments/battery.png',
            'name' => 'battery.png',
            'deleted_at' => null,
        ]);

        // Ticket 102: Open (non-closed, status_id=3) -> must be excluded
        $conn->table('tickets')->insert([
            'id' => 102,
            'division_id' => 2,
            'code' => '0090-1126',
            'subject' => 'Still in progress',
            'created_by' => '245382',
            'deleted_at' => null,
        ]);
        $conn->table('ticket_statuses')->insert(['ticket_id' => 102, 'status_id' => 3, 'deleted_at' => null]);
        $conn->table('ticket_details')->insert([
            'id' => 503,
            'ticket_id' => 102,
            'asset_id' => $assetId,
            'asset_maintenance_cost' => 0,
            'action_description' => 'WIP',
            'created_by' => '306117',
            'created_at' => '2026-11-26 10:00:00',
            'deleted_at' => null,
        ]);

        // Ticket 103: Closed ticket with asset_id = 0 -> must be excluded
        $conn->table('tickets')->insert([
            'id' => 103,
            'division_id' => 2,
            'code' => '0091-1126',
            'subject' => 'No asset linked',
            'created_by' => '245382',
            'deleted_at' => null,
        ]);
        $conn->table('ticket_statuses')->insert(['ticket_id' => 103, 'status_id' => 5, 'deleted_at' => null]);
        $conn->table('ticket_details')->insert([
            'id' => 504,
            'ticket_id' => 103,
            'asset_id' => 0,
            'asset_maintenance_cost' => 0,
            'action_description' => 'General IT support',
            'created_by' => '306117',
            'created_at' => '2026-11-26 11:00:00',
            'deleted_at' => null,
        ]);

        // Local SMART record (newer date)
        AssetCorrectiveMaintenance::create([
            'asset_id' => $assetId,
            'maintained_by' => $this->adminUser->id,
            'user_id' => $this->regularUser->id,
            'category_id' => 4,
            'category_detail_id' => 10,
            'source' => 'smart',
            'code' => 'SMART-NEW',
            'subject_problem' => 'Software crash',
            'action_solution' => 'Reinstalled app',
            'cost' => 0,
            'maintained_at' => '2026-12-01',
        ]);

        $response = $this->actingAs($this->adminUser)->getJson(
            route('smart.inventory.assets.corrective-maintenances.index', $assetId)
        );
        $response->assertOk();

        $maintenances = $response->json('maintenances');
        $this->assertCount(2, $maintenances);
        $this->assertEquals('smart', $maintenances[0]['source']);
        $this->assertEquals('Software', $maintenances[0]['category']);
        $this->assertEquals('Troubleshoot Software', $maintenances[0]['category_detail']);

        $tisu = $maintenances[1];
        $this->assertEquals('tisu', $tisu['source']);
        $this->assertEquals('0089-1126', $tisu['code']);
        $this->assertEquals('Permintaan penggantian baterai', $tisu['subject_problem']);
        $this->assertEquals('Penggantian baterai baru', $tisu['action_solution']);
        $this->assertEquals(650000, $tisu['cost']);
        $this->assertEquals('Hardware', $tisu['category']);
        $this->assertEquals('Troubleshoot dan Perbaikan Hardware', $tisu['category_detail']);
        $this->assertEquals('Tech Closer', $tisu['maintainer_name']);
        $this->assertEquals('306117', $tisu['maintainer_employee_id']);
        $this->assertEquals('-', $tisu['user_name']);
        $this->assertEquals('265668', $tisu['user_employee_id']);
        $this->assertEquals('https://tisu.example.com/storage/public/attachments/battery.png', $tisu['problem_attachments'][0]['url']);
        $this->assertSame([], $tisu['solution_attachments']);

        // Count matches deduplicated history (1 SMART + 1 distinct closed TiSu ticket)
        $this->assertEquals(2, app(AssetCorrectiveMaintenanceQueryService::class)->countForAsset($this->asset));

        // Disabling ticketing gracefully returns local-only rows
        config(['database.ticketing_enabled' => false]);
        $this->assertEquals(1, app(AssetCorrectiveMaintenanceQueryService::class)->countForAsset($this->asset));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('disallowedStatusesProvider')]
    public function test_cannot_submit_corrective_maintenance_for_disallowed_asset_statuses(string $status): void
    {
        $this->asset->update(['status' => $status]);

        $response = $this->actingAs($this->adminUser)->postJson(
            route('smart.inventory.assets.corrective-maintenances.store', $this->asset->id),
            [
                'user_id' => $this->regularUser->id,
                'maintained_at' => '2026-11-04',
                'cost' => 150000,
                'subject_problem' => 'Kipas berisik',
                'action_solution' => 'Bersihkan kipas',
                'condition' => 'tidak_berubah',
            ]
        );

        $response->assertStatus(422)->assertJsonValidationErrors(['asset']);
    }

    public static function disallowedStatusesProvider(): array
    {
        return [
            'dihapus' => ['dihapus'],
            'belum_diverifikasi' => ['belum_diverifikasi'],
            'verifikasi_ditolak' => ['verifikasi_ditolak'],
            'lisensi_kedaluwarsa' => ['lisensi_kedaluwarsa'],
            'Comma-separated with disallowed status' => ['dihapus, pending_dm'],
        ];
    }

    public function test_organizer_marking_total_damage_notifies_all_admins_of_that_organizer(): void
    {
        $perm = Permission::firstOrCreate(['name' => 'inventory.maintenance'], ['label' => 'Maintain', 'group' => 'inventory']);
        $orgRole = Role::firstOrCreate(['name' => 'organizer_cfs'], ['label' => 'Organizer CFS']);
        $orgRole->permissions()->syncWithoutDetaching([$perm->id]);

        $organizerUser = User::factory()->create(['employee_name' => 'Budi Organizer']);
        $organizerUser->assignRole($orgRole);

        $adminIctRole = Role::firstOrCreate(['name' => 'admin_ict'], ['label' => 'Admin ICT']);
        $adminIct = User::factory()->create();
        $adminIct->assignRole($adminIctRole);

        $lot = Lot::create([
            'number' => 'LOT-2026-CFS',
            'model_id' => $this->asset->lot->model_id,
            'organizer_id' => $this->cfsOrganizer->id,
            'condition' => 'bagus',
            'classification' => 'aset',
            'borrowing_type' => 'lt',
            'burden' => 'corporate',
            'purchase_grant_date' => now(),
        ]);

        $cfsAsset = Asset::create([
            'number' => 'AST-CFS-99999',
            'lot_id' => $lot->id,
            'location_id' => $this->asset->location_id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'rusak',
            'classification' => 'aset',
            'borrowing_type' => 'lt',
            'burden' => 'corporate',
        ]);

        $response = $this->actingAs($organizerUser)->postJson(
            route('smart.inventory.assets.corrective-maintenances.store', $cfsAsset->id),
            [
                'user_id' => $organizerUser->id,
                'maintained_at' => '2026-11-17',
                'cost' => 0,
                'subject_problem' => 'Unit rusak berat',
                'action_solution' => 'Tandai untuk penghapusan',
                'condition' => 'ditandai_rusak_total',
            ]
        );

        $response->assertStatus(201);
        $this->assertEquals('ditandai_rusak_total', $cfsAsset->fresh()->condition);

        $this->adminUser->refresh();
        $notif = $this->adminUser->notifications()->first();
        $this->assertNotNull($notif);
        $this->assertEquals('/smart/stock-management/non-consumables?search=' . urlencode('AST-CFS-99999'), $notif->data['url']);
        $this->assertSame(0, $adminIct->notifications()->count());
    }

    public function test_index_scope_and_include_users_flags_return_minimal_payloads(): void
    {
        $this->setUpFakeTicketingConnection();

        $historyRes = $this->actingAs($this->adminUser)->getJson(
            route('smart.inventory.assets.corrective-maintenances.index', $this->asset->id) . '?scope=history'
        );
        $historyRes->assertOk()
            ->assertJsonStructure(['maintenances'])
            ->assertJsonMissingPath('users')
            ->assertJsonMissingPath('categories');

        $formOptsNoUsers = $this->actingAs($this->adminUser)->getJson(
            route('smart.inventory.assets.corrective-maintenances.index', $this->asset->id) . '?scope=form_options&include_users=0'
        );
        $formOptsNoUsers->assertOk()
            ->assertJsonStructure(['categories'])
            ->assertJsonMissingPath('maintenances')
            ->assertJsonMissingPath('users');

        $formOptsWithUsers = $this->actingAs($this->adminUser)->getJson(
            route('smart.inventory.assets.corrective-maintenances.index', $this->asset->id) . '?scope=form_options&include_users=1'
        );
        $formOptsWithUsers->assertOk()
            ->assertJsonStructure(['users', 'categories'])
            ->assertJsonMissingPath('maintenances');
    }
}
