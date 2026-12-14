<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsUser(): self
    {
        return $this->actingAs(User::factory()->create());
    }

    /** @test */
    public function 認証ユーザーはタグ編集画面を表示できる(): void
    {
        // Arrange
        $tag = Tag::factory()->create();

        // Act
        $response = $this->actingAsUser()->get(route('admin.tags.edit', $tag));

        // Assert
        $response->assertStatus(200);
    }

    /** @test */
    public function 認証ユーザーはタグを作成できる(): void
    {
        // Arrange
        $payload = ['name' => 'テストタグ'];

        // Act
        $response = $this->actingAsUser()->post(route('admin.tags.store'), $payload);

        // Assert
        $response->assertRedirect('/admin');
        $this->assertDatabaseHas('tags', $payload);
    }

    /** @test */
    public function 認証ユーザーはタグを更新できる(): void
    {
        // Arrange
        $tag = Tag::factory()->create(['name' => '更新前タグ']);
        $payload = ['name' => '更新後タグ'];

        // Act
        $response = $this->actingAsUser()->put(route('admin.tags.update', $tag), $payload);

        // Assert
        $response->assertRedirect('/admin');
        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '更新後タグ',
        ]);
    }

    /** @test */
    public function 認証ユーザーはタグを削除できる(): void
    {
        // Arrange
        $tag = Tag::factory()->create();

        // Act
        $response = $this->actingAsUser()->delete(route('admin.tags.destroy', $tag));

        // Assert
        $response->assertRedirect('/admin');
        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }
}
