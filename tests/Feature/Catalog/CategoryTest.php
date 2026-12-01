<?php

namespace Tests\Feature\Catalog;

use App\Modules\Access\Models\User;
use App\Modules\Catalog\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_sub_category_is_created_under_a_main_category(): void
    {
        $main = Category::factory()->create(['name' => 'العناية بالبشرة']);

        $this->actingAs(User::factory()->create())
            ->post(route('catalog.categories.store'), ['name' => 'سيروم', 'parent_id' => $main->id])
            ->assertRedirect(route('catalog.categories.index'));

        $this->assertSame('العناية بالبشرة / سيروم', Category::query()->where('name', 'سيروم')->sole()->path());
    }

    public function test_a_third_level_is_rejected(): void
    {
        $main = Category::factory()->create();
        $sub = Category::factory()->childOf($main)->create();

        $this->actingAs(User::factory()->create())
            ->post(route('catalog.categories.store'), ['name' => 'مستوى ثالث', 'parent_id' => $sub->id])
            ->assertSessionHasErrors(['parent_id' => 'القيمة المختارة في التصنيف الرئيسي غير صالحة.']);

        $this->assertSame(2, Category::query()->count());
    }

    public function test_a_category_with_children_cannot_become_a_sub_category(): void
    {
        $main = Category::factory()->create();
        Category::factory()->childOf($main)->create();
        $otherMain = Category::factory()->create();

        $this->actingAs(User::factory()->create())
            ->from(route('catalog.categories.edit', $main))
            ->put(route('catalog.categories.update', $main), ['name' => $main->name, 'parent_id' => $otherMain->id])
            ->assertSessionHas('error', 'التصنيفات مستويان فقط: يجب أن يكون التصنيف الرئيسي بلا أب، والتصنيف الذي له فروع لا يصبح فرعيًا.');

        $this->assertNull($main->fresh()->parent_id);
    }

    public function test_names_are_unique_within_the_same_parent_only(): void
    {
        $skin = Category::factory()->create();
        $hair = Category::factory()->create();
        Category::factory()->childOf($skin)->create(['name' => 'زيوت']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('catalog.categories.create'))
            ->post(route('catalog.categories.store'), ['name' => 'زيوت', 'parent_id' => $skin->id])
            ->assertSessionHas('error', 'يوجد تصنيف بنفس الاسم تحت نفس التصنيف الرئيسي.');

        $this->actingAs($user)
            ->post(route('catalog.categories.store'), ['name' => 'زيوت', 'parent_id' => $hair->id])
            ->assertRedirect(route('catalog.categories.index'));

        $this->assertSame(2, Category::query()->where('name', 'زيوت')->count());
    }
}
