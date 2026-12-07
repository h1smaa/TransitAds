<?php
namespace Tests\Feature;

use App\Models\{Campaign, Screen, User, Vehicle};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Hash, Storage};
use Tests\TestCase;

class TransitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function vehicleData(): array
    {
        return ['type'=>'taxi','make'=>'Kia','model'=>'Rio','route'=>'Москва','plate'=>'А001АА 77','status'=>'service'];
    }

    private function screen(): Screen
    {
        return Screen::create(['vehicle_id'=>Vehicle::create($this->vehicleData())->id, 'code'=>'TX-TEST',
            'status'=>'online','token_hash'=>hash('sha256','device-test')]);
    }

    private function campaignData(): array
    {
        return [
            'name'=>'Учебный показ','description'=>'Материал для проверки','transport'=>'taxi','status'=>'active',
            'starts_on'=>now()->subDay()->toDateString(),'ends_on'=>now()->addDay()->toDateString(),
            'days'=>range(1,7),'from_time'=>'00:00','to_time'=>'23:59',
        ];
    }

    public function test_registration_login_profile_and_access(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->post('/register', ['name'=>'Иван','email'=>'ivan@example.com','password'=>'test-pass-123',
            'password_confirmation'=>'test-pass-123','is_admin'=>true])->assertRedirect('/dashboard');
        $user = User::where('email','ivan@example.com')->firstOrFail();
        $this->assertFalse((bool) $user->is_admin);
        $this->assertTrue(Hash::check('test-pass-123',$user->password));
        $this->get('/dashboard')->assertOk();
        $this->get('/vehicles')->assertForbidden();
        $this->get('/monitoring')->assertForbidden();
        $this->patch('/profile',['name'=>'Иван Петров','email'=>$user->email])->assertSessionHasNoErrors();
        $this->patch('/profile/password',['current_password'=>'test-pass-123','password'=>'new-pass-123','password_confirmation'=>'new-pass-123'])->assertSessionHasNoErrors();
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login',['email'=>$user->email,'password'=>'new-pass-123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_crud_and_screen_configuration(): void
    {
        $this->actingAs($this->admin());
        $this->post('/vehicles',$this->vehicleData())->assertRedirect('/vehicles');
        $vehicle = Vehicle::firstOrFail();
        $this->patch('/vehicles/'.$vehicle->id,array_replace($this->vehicleData(), ['route'=>'Тверь']))->assertRedirect('/vehicles');
        $this->post('/screens',['vehicle_id'=>$vehicle->id,'code'=>'TX-01'])->assertRedirect('/screens');
        $screen = Screen::firstOrFail();
        $this->patch('/screens/'.$screen->id,['vehicle_id'=>$vehicle->id,'code'=>'TX-02'])->assertRedirect('/screens');
        $this->post('/screens/'.$screen->id.'/status',['status'=>'online'])->assertSessionHasNoErrors();
        $this->assertTrue($screen->refresh()->connected());
        $this->post('/screens/'.$screen->id.'/token')->assertSessionHas('device_token');
        $this->assertNotNull($screen->refresh()->token_hash);
        $this->get('/player/TX-02')->assertOk();
        $this->get('/monitoring')->assertOk();
        $this->get('/vehicles/new')->assertOk();
        $this->get('/screens')->assertOk();
        $this->delete('/vehicles/'.$vehicle->id)->assertSessionHasErrors('vehicle');
        $this->delete('/screens/'.$screen->id)->assertSessionHasNoErrors();
        $this->delete('/vehicles/'.$vehicle->id)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('vehicles', 0);
    }

    public function test_campaign_upload_crud_and_ownership(): void
    {
        Storage::fake('local');
        $screen = $this->screen();
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $this->get('/campaigns/new')->assertOk();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRyoAAAAASUVORK5CYII=');
        $this->post('/campaigns',$this->campaignData() + ['screen_ids'=>[$screen->id],
            'image'=>UploadedFile::fake()->createWithContent('image.png',$png)])->assertRedirect('/campaigns');
        $campaign = Campaign::firstOrFail();
        $this->assertSame(1,$campaign->screens()->count());
        $this->get('/campaigns')->assertOk();
        $this->get('/media/'.$campaign->id)->assertOk();
        $this->patch('/campaigns/'.$campaign->id,array_replace($this->campaignData(), ['status'=>'paused']))
            ->assertRedirect('/campaigns');
        $this->assertSame('paused',$campaign->refresh()->status);
        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get('/campaigns/'.$campaign->id.'/edit')->assertForbidden();
        $this->actingAs($stranger)->delete('/campaigns/'.$campaign->id)->assertForbidden();
        $this->actingAs($owner)->delete('/campaigns/'.$campaign->id)->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($campaign->image);
    }

    public function test_device_schedule_impressions_and_csv(): void
    {
        $this->travelTo(now()->setTime(12,0));
        $screen = $this->screen();
        $owner = User::factory()->create();
        $campaign = Campaign::create($this->campaignData() + ['user_id'=>$owner->id,'image'=>'demo/offer-1.svg']);
        $campaign->screens()->attach($screen);
        $base = '/api/devices/TX-TEST/';
        $this->getJson($base.'queue')->assertUnauthorized();
        $this->withToken('device-test')->postJson($base.'heartbeat')->assertJson(['online'=>true]);
        $campaign->update(['from_time'=>'13:00']);
        $this->getJson($base.'queue')->assertJsonCount(0,'items');
        $campaign->update(['from_time'=>'00:00','days'=>[now()->addDay()->dayOfWeekIso]]);
        $this->getJson($base.'queue')->assertJsonCount(0,'items');
        $campaign->update(['days'=>range(1,7)]);
        $receipt = $this->getJson($base.'queue')->assertOk()->assertJsonCount(1,'items')->json('items.0.receipt');
        $this->postJson($base.'impressions',['receipt'=>$receipt])->assertUnprocessable();
        $this->travel(9)->seconds();
        $this->postJson($base.'impressions',['receipt'=>$receipt])->assertNoContent();
        $this->postJson($base.'impressions',['receipt'=>$receipt])->assertNoContent();
        $this->assertDatabaseCount('impressions',1);
        $screen->update(['status'=>'offline']);
        $this->postJson($base.'heartbeat')->assertJson(['online'=>false]);
        $this->getJson($base.'queue')->assertJsonCount(0,'items');
        $this->actingAs($owner)->get('/analytics?kind=live')->assertOk()->assertSee('Всего 1');
        $export = $this->actingAs($owner)->get('/analytics/csv?kind=live')->assertDownload();
        $this->assertStringContainsString('Учебный показ', $export->streamedContent());
        $this->actingAs(User::factory()->create())->get('/analytics?kind=live')->assertOk()->assertSee('Всего 0');
    }

    public function test_demo_seed_creates_the_fleet_and_preserves_it_on_rerun(): void
    {
        $this->app->instance('env', 'local');
        config([
            'transit.demo' => true,
            'transit.admin_password' => 'test-admin-password',
            'transit.advertiser_password' => 'test-advertiser-password',
        ]);

        $this->seed();
        $this->seed();

        $this->assertSame(8, Vehicle::where('type', 'taxi')->count());
        $this->assertSame(4, Vehicle::where('type', 'bus')->count());
        $this->assertDatabaseCount('screens', 16);
        $this->assertDatabaseCount('campaigns', 6);
        $this->assertDatabaseCount('events', 16);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('impressions', ['demo' => true]);
    }
}
