<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CustomReelController;
use App\Models\PartCard;
use App\Models\User;
use App\Support\Menu;
use App\Support\PrebuiltReel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomReelVaultTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');

        Schema::dropIfExists('part_cards');
        Schema::dropIfExists('parts');
        Schema::dropIfExists('stories');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('user');
            $table->json('menus')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'key']);
        });

        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('source_url')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('status')->default('draft');
            $table->string('type')->default('story');
            $table->string('category')->nullable();
            $table->string('language')->default('hindi');
            $table->string('tts_mode')->nullable();
            $table->string('tts_voice')->nullable();
            $table->json('platforms')->nullable();
            $table->timestamps();
        });

        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('title')->nullable();
            $table->longText('body')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });

        Schema::create('part_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('image_path')->nullable();
            $table->string('answer_image_path')->nullable();
            $table->longText('text')->nullable();
            $table->longText('answer_text')->nullable();
            $table->text('ig_caption')->nullable();
            $table->string('ig_status')->nullable();
            $table->string('ig_media_id')->nullable();
            $table->timestamp('ig_posted_at')->nullable();
            $table->text('ig_error')->nullable();
            $table->string('yt_status')->nullable();
            $table->string('yt_video_id')->nullable();
            $table->timestamp('yt_posted_at')->nullable();
            $table->text('yt_error')->nullable();
            $table->text('yt_caption')->nullable();
            $table->string('fb_status')->nullable();
            $table->string('fb_post_id')->nullable();
            $table->timestamp('fb_posted_at')->nullable();
            $table->text('fb_error')->nullable();
            $table->timestamps();
        });
    }

    private function makeUser(string $role): User
    {
        return User::create([
            'name'     => ucfirst($role),
            'email'    => $role . '@example.com',
            'password' => bcrypt('secret'),
            'role'     => $role,
        ]);
    }

    public function test_menu_shows_vault_only_to_admin_and_blocks_regular_users(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user');

        $this->assertArrayHasKey('custom_reels', Menu::forUser($admin));
        $this->assertArrayNotHasKey('custom_reels', Menu::forUser($user));

        $this->actingAs($user)->get(route('admin.custom_reels.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.custom_reels.store'), [])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.custom_reels.index'))
            ->assertOk()
            ->assertSee('Admin Video Vault');
    }

    public function test_admin_can_upload_download_update_and_delete_vault_reel(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('admin');

        $video = UploadedFile::fake()->create('demo.mp4', 50, 'video/mp4');
        $cover = UploadedFile::fake()->image('cover.jpg', 720, 1280);

        $this->actingAs($admin)->post(route('admin.custom_reels.store'), [
            'title'    => '12/12 Shiv Katha',
            'video'    => $video,
            'cover'    => $cover,
            'caption'  => "Har Har Mahadev\nLine two",
            'hashtags' => '#Mahadev #Bhakti',
        ])->assertRedirect(route('admin.custom_reels.index'));

        $card = PartCard::firstOrFail();
        $this->assertSame('12/12 Shiv Katha', $card->text);
        $this->assertSame("Har Har Mahadev\nLine two\n\n#Mahadev #Bhakti", $card->ig_caption);

        $mp4 = PrebuiltReel::path($card);
        $this->assertNotNull($mp4);
        Storage::disk('public')->assertExists($mp4);
        Storage::disk('public')->assertExists($card->image_path);

        // Index renders separated caption & hashtags with copy buttons
        $this->actingAs($admin)->get(route('admin.custom_reels.index'))
            ->assertOk()
            ->assertSee('12/12 Shiv Katha')
            ->assertSee('#Mahadev #Bhakti')
            ->assertSee('Copy Caption')
            ->assertSee('Copy Hashtags');

        // Download endpoints work
        $this->actingAs($admin)->get(route('admin.custom_reels.download_video', $card))->assertOk();
        $this->actingAs($admin)->get(route('admin.custom_reels.download_cover', $card))->assertOk();

        // Update caption + hashtags
        $this->actingAs($admin)->put(route('admin.custom_reels.update', $card), [
            'title'    => 'Updated Shiv Katha',
            'caption'  => 'New caption',
            'hashtags' => '#Shiv',
        ])->assertRedirect();

        $card->refresh();
        $this->assertSame('Updated Shiv Katha', $card->text);
        $this->assertSame("New caption\n\n#Shiv", $card->ig_caption);

        // Delete cleans up both files and card
        $oldCover = $card->image_path;
        $this->actingAs($admin)->delete(route('admin.custom_reels.destroy', $card))->assertRedirect();
        $this->assertSame(0, PartCard::count());
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertMissing($mp4);
    }
}
