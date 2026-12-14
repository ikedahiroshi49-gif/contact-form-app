<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 認証ユーザーはタグ編集画面を表示できる(): void
    {
        // Arrange
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        // Act
        $response = $this->actingAs($user)->get(route('admin.tags.edit', $tag));

        // Assert
        $response->assertStatus(200);
    }

    /** @test */
    public function 認証ユーザーはタグを作成できる(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $response = $this->actingAs($user)->post(route('admin.tags.store'), [
            'name' => 'テストタグ',
        ]);

        // Assert
        $response->assertRedirect('/admin');
        $this->assertDatabaseHas('tags', [
            'name' => 'テストタグ',
        ]);
    }

    /** @test */
    public function 認証ユーザーはタグを更新できる(): void
    {
        // Arrange
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        // Act
        $response = $this->actingAs($user)->put(route('admin.tags.update', $tag), [
            'name' => 'テストタグ',
        ]);

        // Assert
        $response->assertRedirect('/admin');
        $this->assertDatabaseHas('tags', [
            'name' => 'テストタグ',
        ]);
    }

    /** @test */
    public function 認証ユーザーはタグを削除できる(): void
    {
        // Arrange
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        // Act
        $response = $this->actingAs($user)->delete(route('admin.tags.destroy', $tag));

        // Assert
        $response->assertRedirect('/admin');
        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }
}
