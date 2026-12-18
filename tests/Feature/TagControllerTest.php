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
        $user = User::factory()->create();
        $tag = Tag::factory()->create(['name' => '更新タグ']);

        // Act
        $response = $this->actingAs($user)->put('/admin/tags/' . $tag->id, ['name' => '更新後タグ']);
        // Assert
        $response->assertRedirect('/admin');
        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '更新後タグ',
        ]);
    }

    /** @test */
    public function 認証ユーザーは他で使用されているタグ名へ変更できない(): void
    {
        // Arrange
        $user = User::factory()->create();
        Tag::factory()->create(['name' => '既存タグ']);
        $targetTag = Tag::factory()->create(['name' => '更新前タグ']);

        // Act
        // Act
        $response = $this->actingAs($user)
            ->from('/admin')
            ->put('/admin/tags/' . $targetTag->id, ['name' => '既存タグ']);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors(['name']);
        $this->assertDatabaseHas('tags', [
            'id' => $targetTag->id,
            'name' => '更新前タグ',
        ]);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors(['name']);
        $this->assertDatabaseHas('tags', [
            'id' => $targetTag->id,
            'name' => '更新前タグ',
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
