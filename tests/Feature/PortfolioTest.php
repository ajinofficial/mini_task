<?php
namespace Tests\Feature;
use App\Models\{User,Project,Category,Service,Setting,ContactMessage};
use Database\Seeders\PortfolioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Storage,Hash};
use Tests\TestCase;
class PortfolioTest extends TestCase
{
    use RefreshDatabase;
    public function test_removed_legacy_routes_return_404(): void {
        foreach (['/store','/overview','/orders','/products','/customers','/api/customers/orders','/api/products/low-stock'] as $path) $this->get($path)->assertNotFound();
        foreach (['/orders','/products','/customers','/api/orders'] as $path) $this->postJson($path,[])->assertNotFound();
    }
    private function admin(): User { $user=User::factory()->create();$user->forceFill(['role'=>'admin'])->save();return $user; }
    private function image(string $name='image.png'): \Illuminate\Http\Testing\File {
        return UploadedFile::fake()->createWithContent($name,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }
    private function payload(array $overrides=[]): array {
        $category=Category::firstOrCreate(['slug'=>'web'],['name'=>'Web']);
        return array_replace(['title'=>'Test project','slug'=>'','category_id'=>$category->id,'short_description'=>'A useful project.','description'=>'<p>Project overview</p>','technologies'=>'PHP, Laravel','status'=>'draft','sort_order'=>0],$overrides);
    }
    private function project(string $status='draft'): Project { return app(\App\Services\PortfolioProjectService::class)->save($this->payload(['status'=>$status])); }
    public function test_admin_login_and_logout(): void {
        $user=$this->admin();
        $this->post('/admin/login',['email'=>$user->email,'password'=>'password'])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/admin/login')->assertRedirect('/admin/dashboard');
        $this->post('/admin/logout')->assertRedirect('/admin/login');$this->assertGuest();
    }
    public function test_invalid_login_and_rate_limiting(): void {
        for($i=0;$i<6;$i++) $response=$this->post('/admin/login',['email'=>'bad@example.com','password'=>'wrong']);
        $response->assertSessionHasErrors('email');$this->assertGuest();
        $this->assertStringContainsString('Too many attempts',session('errors')->first('email'));
    }
    public function test_guests_and_non_admins_cannot_access_cms(): void {
        foreach (['dashboard','projects','categories','services','settings','enquiries','change-password'] as $page) $this->get('/admin/'.$page)->assertRedirect('/admin/login');
        $user=User::factory()->create();$this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
        $this->post('/admin/projects',$this->payload())->assertForbidden();
    }
    public function test_create_update_publish_unpublish_and_delete_project(): void {
        $this->actingAs($this->admin());
        $this->post('/admin/projects',$this->payload())->assertRedirect('/admin/projects');
        $project=Project::firstOrFail();$this->assertSame('test-project',$project->slug);$this->assertSame(['PHP','Laravel'],$project->technologies);
        $this->put('/admin/projects/'.$project->id,$this->payload(['title'=>'Updated project']))->assertRedirect();
        $this->assertDatabaseHas('projects',['id'=>$project->id,'title'=>'Updated project']);
        $this->patch('/admin/projects/'.$project->id.'/status',['status'=>'published'])->assertRedirect();
        $this->get('/portfolio/'.$project->fresh()->slug)->assertOk()->assertSee('Updated project');
        $this->patch('/admin/projects/'.$project->id.'/status',['status'=>'draft'])->assertRedirect();
        $this->get('/portfolio/'.$project->fresh()->slug)->assertNotFound();
        $this->get('/admin/projects/'.$project->id.'/preview')->assertOk()->assertHeader('X-Robots-Tag','noindex, nofollow');
        $this->delete('/admin/projects/'.$project->id)->assertRedirect();$this->assertDatabaseCount('projects',0);
    }
    public function test_public_website_filters_and_draft_visibility(): void {
        $this->seed(PortfolioSeeder::class);
        $this->get('/')->assertOk()->assertSee('Smart Inventory Management System')->assertDontSee('Resource Management System');
        $this->get('/portfolio?category=wordpress')->assertOk()->assertSee('WordPress Business Website')->assertDontSee('Smart Inventory Management System');
        $draft=Project::where('status','draft')->firstOrFail();$this->get('/portfolio/'.$draft->slug)->assertNotFound();
        $this->get('/admin/projects/'.$draft->id.'/preview')->assertRedirect('/admin/login');
    }
    public function test_category_crud_and_associated_project_protection(): void {
        $this->actingAs($this->admin());
        $this->post('/admin/categories',['name'=>'New category','is_active'=>1,'sort_order'=>0])->assertRedirect('/admin/categories');
        $category=Category::firstOrFail();
        $this->get('/admin/categories/'.$category->id.'/edit')->assertOk();
        $this->put('/admin/categories/'.$category->id,['name'=>'Renamed','slug'=>'renamed','is_active'=>0,'sort_order'=>1])->assertRedirect();
        $this->assertDatabaseHas('categories',['name'=>'Renamed','is_active'=>0]);
        $project=$this->project();
        $this->delete('/admin/categories/'.$project->category_id)->assertSessionHas('error');
        $this->assertDatabaseHas('categories',['id'=>$project->category_id]);
        $this->delete('/admin/categories/'.$category->id)->assertRedirect();$this->assertDatabaseMissing('categories',['id'=>$category->id]);
    }
    public function test_service_crud_and_public_visibility(): void {
        $this->actingAs($this->admin());$payload=['title'=>'Service test','icon'=>'bi-code-slash','short_description'=>'Helpful service','is_active'=>1,'sort_order'=>0];
        $this->post('/admin/services',$payload)->assertRedirect();$service=Service::firstOrFail();
        $this->get('/admin/services/'.$service->id.'/edit')->assertOk();
        $this->get('/')->assertSee('Service test');
        $this->put('/admin/services/'.$service->id,array_replace($payload,['is_active'=>0]))->assertRedirect();
        $this->get('/')->assertDontSee('Service test');
        $this->delete('/admin/services/'.$service->id)->assertRedirect();$this->assertDatabaseCount('services',0);
    }
    public function test_secure_image_upload_replacement_and_gallery_removal(): void {
        Storage::fake('public');$this->actingAs($this->admin());
        $this->post('/admin/projects',$this->payload(['thumbnail'=>$this->image(),'gallery'=>[$this->image('gallery.png')]]))->assertRedirect();
        $project=Project::firstOrFail();$old=$project->thumbnail;Storage::disk('public')->assertExists($old);
        $image=$project->images()->firstOrFail();Storage::disk('public')->assertExists($image->image_path);
        $this->delete('/admin/project-images/'.$image->id)->assertRedirect();Storage::disk('public')->assertMissing($image->image_path);
        $this->put('/admin/projects/'.$project->id,$this->payload(['thumbnail'=>$this->image('new.png')]))->assertRedirect();
        Storage::disk('public')->assertMissing($old);$new=$project->fresh()->thumbnail;
        $this->delete('/admin/projects/'.$project->id);Storage::disk('public')->assertMissing($new);
    }
    public function test_invalid_images_and_unsafe_urls_are_rejected(): void {
        $this->actingAs($this->admin());
        $this->post('/admin/projects',$this->payload(['thumbnail'=>UploadedFile::fake()->create('script.php',1,'application/x-php'),'project_url'=>'javascript:alert(1)']))->assertSessionHasErrors(['thumbnail','project_url']);
        $this->post('/admin/projects',$this->payload(['thumbnail'=>$this->image('large.png')->size(2049)]))->assertSessionHasErrors('thumbnail');
        $this->assertDatabaseCount('projects',0);
    }
    public function test_failed_upload_cleans_new_files_and_returns_safe_error(): void {
        $this->actingAs($this->admin());
        $images=\Mockery::mock(\App\Services\PortfolioImageService::class);
        $images->shouldReceive('store')->once()->ordered()->andReturn('portfolio/new.png');
        $images->shouldReceive('store')->once()->ordered()->andThrow(new \RuntimeException('Private filesystem details'));
        $images->shouldReceive('delete')->once()->with('portfolio/new.png');
        $this->app->instance(\App\Services\PortfolioImageService::class,$images);
        $this->post('/admin/projects',$this->payload(['thumbnail'=>$this->image(),'gallery'=>[$this->image('gallery.png')]]))->assertRedirect()->assertSessionHas('error','The project could not be saved. Please try again.');
        $this->assertDatabaseCount('projects',0);
    }
    public function test_contact_rate_limit(): void {
        for($i=0;$i<5;$i++) $this->postJson('/contact',[])->assertUnprocessable();
        $this->postJson('/contact',[])->assertTooManyRequests();
    }
    public function test_rich_text_is_sanitized_and_unique_slugs_are_generated(): void {
        $this->actingAs($this->admin());
        $this->post('/admin/projects',$this->payload(['description'=>'<p onclick="alert(1)">Hello <strong style="color:red">world</strong><img src=x onerror=alert(1)></p>']));
        $withoutSlug=$this->payload();unset($withoutSlug['slug']);
        $this->post('/admin/projects',$withoutSlug);
        $this->assertSame('<p>Hello <strong>world</strong></p>',Project::firstOrFail()->description);
        $this->assertDatabaseHas('projects',['slug'=>'test-project-2']);
    }
    public function test_contact_validation_submission_and_enquiry_management(): void {
        $this->postJson('/contact',[])->assertUnprocessable()->assertJsonValidationErrors(['name','email','subject','message']);
        $this->postJson('/contact',['name'=>'Visitor','email'=>'visitor@example.com','subject'=>'Project enquiry','message'=>'I would like to discuss a new website.'])->assertCreated();
        $message=ContactMessage::firstOrFail();$this->assertFalse($message->is_read);
        $this->actingAs($this->admin())->get('/admin/enquiries/'.$message->id)->assertOk();$this->assertTrue($message->fresh()->is_read);
        $this->patch('/admin/enquiries/'.$message->id.'/status',['is_read'=>0])->assertRedirect();$this->assertFalse($message->fresh()->is_read);
        $this->delete('/admin/enquiries/'.$message->id)->assertRedirect('/admin/enquiries');$this->assertDatabaseCount('contact_messages',0);
    }
    public function test_settings_are_saved_and_cache_is_invalidated(): void {
        Setting::values();$this->actingAs($this->admin());
        $this->put('/admin/settings',['site_name'=>'Updated Studio','hero_heading'=>'A new headline','contact_email'=>'hello@example.com'])->assertRedirect();
        $this->get('/')->assertOk()->assertSee('Updated Studio')->assertSee('A new headline');
        $this->put('/admin/settings',['site_name'=>'Safe studio','github_url'=>'javascript:alert(1)'])->assertSessionHasErrors('github_url');
    }
    public function test_all_admin_screens_render(): void {
        $this->seed(PortfolioSeeder::class);$this->actingAs($this->admin());
        foreach (['dashboard','projects','projects/create','categories','categories/create','services','services/create','settings','enquiries','change-password'] as $page) $this->get('/admin/'.$page)->assertOk();
        $this->get('/admin/projects/'.Project::firstOrFail()->id.'/edit')->assertOk();
    }
    public function test_password_change_requires_current_password(): void {
        $user=$this->admin();$this->actingAs($user);
        $this->put('/admin/change-password',['current_password'=>'wrong','password'=>'NewSecurePassword123','password_confirmation'=>'NewSecurePassword123'])->assertSessionHasErrors('current_password');
        $this->put('/admin/change-password',['current_password'=>'password','password'=>'NewSecurePassword123','password_confirmation'=>'NewSecurePassword123'])->assertRedirect();
        $this->assertTrue(Hash::check('NewSecurePassword123',$user->fresh()->password));
    }
}
