<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Governorate;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentRepliesDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function thread(): array
    {
        $seller = User::factory()->create();
        $category = Category::create(['name_ar' => 'قسم', 'name_en' => 'Cat', 'slug' => 'cat']);
        $governorate = Governorate::create(['name_ar' => 'دمشق', 'name_en' => 'Damascus', 'slug' => 'damascus']);
        $listing = Listing::create([
            'user_id' => $seller->id, 'category_id' => $category->id, 'governorate_id' => $governorate->id,
            'title' => 'إعلان', 'slug' => 'ad', 'description' => 'وصف الإعلان', 'price' => 1, 'status' => 'active',
        ]);
        $comment = Comment::create(['listing_id' => $listing->id, 'user_id' => User::factory()->create()->id, 'comment' => 'سؤال']);
        Comment::create(['listing_id' => $listing->id, 'user_id' => $seller->id, 'parent_id' => $comment->id, 'comment' => 'رد']);

        return [$listing, $comment];
    }

    public function test_deleting_a_comment_removes_its_replies(): void
    {
        [, $comment] = $this->thread();

        $this->actingAs($comment->user)->delete('/comments/'.$comment->id)->assertRedirect();

        $this->assertSame(0, Comment::count());
    }

    public function test_listing_with_replies_can_be_deleted_permanently(): void
    {
        [$listing] = $this->thread();

        $listing->forceDelete();

        $this->assertSame(0, Comment::count());
    }
}
