<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactApiFeatureTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function jso_n形式でお問い合わせ一覧が返る(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);

        Contact::factory()->count(3)->create([
            'category_id' => $category->id,
        ]);

        // Act
        $response = $this->getJson('/api/v1/contacts');

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'category',
                        'first_name',
                        'last_name',
                        'gender',
                        'email',
                        'tel',
                        'address',
                        'building',
                        'detail',
                        'tags',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ])
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function キーワード・性別・カテゴリ・日付で検索できる(): void
    {
        // Arrange
        $categoryA = Category::create(['content' => '配送について']);
        $categoryB = Category::create(['content' => '交換について']);

        $target = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'category_id' => $categoryA->id,
            'created_at' => '2026-01-15 10:00:00',
            'updated_at' => '2026-01-15 10:00:00',
        ]);

        Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'hanako@example.com',
            'category_id' => $categoryA->id,
            'created_at' => '2026-01-15 10:00:00',
            'updated_at' => '2026-01-15 10:00:00',
        ]);

        Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '次郎',
            'gender' => 1,
            'email' => 'sato@example.com',
            'category_id' => $categoryB->id,
            'created_at' => '2026-01-15 10:00:00',
            'updated_at' => '2026-01-15 10:00:00',
        ]);

        Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '三郎',
            'gender' => 1,
            'email' => 'saburo@example.com',
            'category_id' => $categoryA->id,
            'created_at' => '2026-01-16 10:00:00',
            'updated_at' => '2026-01-16 10:00:00',
        ]);

        $query = http_build_query([
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $categoryA->id,
            'date' => '2026-01-15',
        ]);

        // Act
        $response = $this->getJson('/api/v1/contacts?'.$query);

        // Assert
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.first_name', '山田')
            ->assertJsonPath('meta.total', 1);
    }

    /** @test */
    public function ページネーション（page・per_page）が機能する(): void
    {
        // Arrange
        $category = Category::create(['content' => 'テストカテゴリ']);

        Contact::factory()->count(25)->create([
            'category_id' => $category->id,
        ]);

        // Act
        $response = $this->getJson('/api/v1/contacts?page=2&per_page=10');

        // Assert
        $response->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 3);
    }

    /** @test */
    public function 不正なクエリパラメータで422が返る(): void
    {
        // Arrange
        $query = http_build_query([
            'gender' => 99,
            'category_id' => 999999,
            'date' => 'invalid-date',
            'page' => 0,
            'per_page' => 101,
        ]);

        // Act
        $response = $this->getJson('/api/v1/contacts?'.$query);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'gender',
                'category_id',
                'date',
                'page',
                'per_page',
            ]);
    }

    /** @test */
    public function 存在する_i_dを指定するとカテゴリ・タグを含む詳細_jso_nが返る(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $tag1 = Tag::create(['name' => '緊急']);
        $tag2 = Tag::create(['name' => '再送希望']);

        $contact = Contact::create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'detail' => '商品の配送日についてお問い合わせします。',
        ]);
        $contact->tags()->attach([$tag1->id, $tag2->id]);

        // Act
        $response = $this->getJson("/api/v1/contacts/{$contact->id}");

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'category' => ['id', 'content'],
                    'first_name',
                    'last_name',
                    'gender',
                    'email',
                    'tel',
                    'address',
                    'building',
                    'detail',
                    'tags' => [
                        '*' => ['id', 'name'],
                    ],
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonPath('data.id', $contact->id)
            ->assertJsonPath('data.first_name', '山田')
            ->assertJsonPath('data.last_name', '太郎')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.category.content', '配送について')
            ->assertJsonCount(2, 'data.tags');
    }

    /** @test */
    public function 詳細取得で存在しない_i_dを指定すると404エラー_jso_nが返る(): void
    {
        // Arrange
        $nonExistentId = (Contact::max('id') ?? 0) + 999;

        // Act
        $response = $this->getJson("/api/v1/contacts/{$nonExistentId}");

        // Assert
        $response->assertStatus(404)
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);
    }

    /** @test */
    public function 有効な入力でレコードが作成される(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $tag1 = Tag::create(['name' => '緊急']);
        $tag2 = Tag::create(['name' => '再送希望']);

        $payload = [
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'taro@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'category_id' => $category->id,
            'detail' => '商品の配送日についてお問い合わせします。',
            'tag_ids' => [$tag1->id, $tag2->id],
        ];

        // Act
        $response = $this->postJson('/api/v1/contacts', $payload);

        // Assert
        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'category' => ['id', 'content'],
                    'first_name',
                    'last_name',
                    'gender',
                    'email',
                    'tel',
                    'address',
                    'building',
                    'detail',
                    'tags' => [
                        '*' => ['id', 'name'],
                    ],
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonPath('data.first_name', '山田')
            ->assertJsonPath('data.last_name', '太郎')
            ->assertJsonPath('data.email', 'taro@example.com')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonCount(2, 'data.tags');

        $this->assertDatabaseHas('contacts', [
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'taro@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'category_id' => $category->id,
            'detail' => '商品の配送日についてお問い合わせします。',
        ]);

        $contactId = $response->json('data.id');
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contactId,
            'tag_id' => $tag1->id,
        ]);
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contactId,
            'tag_id' => $tag2->id,
        ]);
    }

    /** @test */
    public function バリデーションエラー時にレコードは作成されない(): void
    {
        // Arrange
        $payload = [
            'first_name' => '',
            'last_name' => '',
            'gender' => 99,
            'email' => 'invalid-email',
            'tel' => '090-1234-5678',
            'address' => '',
            'category_id' => 999999,
            'detail' => str_repeat('あ', 121),
            'tag_ids' => [999999],
        ];

        // Act
        $response = $this->postJson('/api/v1/contacts', $payload);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'first_name',
                'last_name',
                'gender',
                'email',
                'tel',
                'address',
                'category_id',
                'detail',
                'tag_ids.0',
            ]);

        $this->assertDatabaseCount('contacts', 0);
    }

    /** @test */
    public function 有効な入力でレコードが更新されタグが同期され200が返る(): void
    {
        // Arrange
        $categoryOld = Category::create(['content' => '配送について']);
        $categoryNew = Category::create(['content' => '交換について']);

        $tagOld = Tag::create(['name' => '旧タグ']);
        $tagNew1 = Tag::create(['name' => '緊急']);
        $tagNew2 = Tag::create(['name' => '再送希望']);

        $contact = Contact::create([
            'category_id' => $categoryOld->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'old@example.com',
            'tel' => '09011112222',
            'address' => '東京都渋谷区1-1-1',
            'building' => '旧ビル101',
            'detail' => '更新前の内容です。',
        ]);
        $contact->tags()->attach($tagOld->id);

        $payload = [
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'hanako@example.com',
            'tel' => '08099998888',
            'address' => '東京都新宿区2-2-2',
            'building' => '新ビル202',
            'category_id' => $categoryNew->id,
            'detail' => '更新後のお問い合わせ内容です。',
            'tag_ids' => [$tagNew1->id, $tagNew2->id],
        ];

        // Act
        $response = $this->putJson("/api/v1/contacts/{$contact->id}", $payload);

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'category' => ['id', 'content'],
                    'first_name',
                    'last_name',
                    'gender',
                    'email',
                    'tel',
                    'address',
                    'building',
                    'detail',
                    'tags' => [
                        '*' => ['id', 'name'],
                    ],
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonPath('data.id', $contact->id)
            ->assertJsonPath('data.first_name', '佐藤')
            ->assertJsonPath('data.last_name', '花子')
            ->assertJsonPath('data.gender', 2)
            ->assertJsonPath('data.email', 'hanako@example.com')
            ->assertJsonPath('data.category.id', $categoryNew->id)
            ->assertJsonCount(2, 'data.tags');

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'hanako@example.com',
            'tel' => '08099998888',
            'address' => '東京都新宿区2-2-2',
            'building' => '新ビル202',
            'category_id' => $categoryNew->id,
            'detail' => '更新後のお問い合わせ内容です。',
        ]);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tagOld->id,
        ]);
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tagNew1->id,
        ]);
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tagNew2->id,
        ]);
    }

    /** @test */
    public function 更新で存在しない_i_dを指定すると404エラー_jso_nが返る(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $nonExistentId = (Contact::max('id') ?? 0) + 999;

        $payload = [
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'hanako@example.com',
            'tel' => '08099998888',
            'address' => '東京都新宿区2-2-2',
            'category_id' => $category->id,
            'detail' => '更新テスト',
        ];

        // Act
        $response = $this->putJson("/api/v1/contacts/{$nonExistentId}", $payload);

        // Assert
        $response->assertStatus(404)
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);
    }

    /** @test */
    public function バリデーションエラー時に422が返りレコードは更新されない(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);

        $contact = Contact::create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'original@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-1-1',
            'building' => null,
            'detail' => '元の内容',
        ]);

        $payload = [
            'first_name' => '',
            'last_name' => '',
            'gender' => 99,
            'email' => 'invalid-email',
            'tel' => '090-1234-5678',
            'address' => '',
            'category_id' => 999999,
            'detail' => str_repeat('あ', 121),
            'tag_ids' => [999999],
        ];

        // Act
        $response = $this->putJson("/api/v1/contacts/{$contact->id}", $payload);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'first_name',
                'last_name',
                'gender',
                'email',
                'tel',
                'address',
                'category_id',
                'detail',
                'tag_ids.0',
            ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'first_name' => '山田',
            'email' => 'original@example.com',
            'detail' => '元の内容',
        ]);
    }

    /** @test */
    public function 存在する_i_dを指定するとレコードが削除され204が返る(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $tag = Tag::create(['name' => '緊急']);

        $contact = Contact::create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'detail' => '削除対象のお問い合わせです。',
        ]);
        $contact->tags()->attach($tag->id);

        // Act
        $response = $this->deleteJson("/api/v1/contacts/{$contact->id}");

        // Assert
        $response->assertStatus(204)
            ->assertNoContent();

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag->id,
        ]);
    }

    /** @test */
    public function 削除で存在しない_i_dを指定すると404エラー_jso_nが返る(): void
    {
        // Arrange
        $nonExistentId = (Contact::max('id') ?? 0) + 999;

        // Act
        $response = $this->deleteJson("/api/v1/contacts/{$nonExistentId}");

        // Assert
        $response->assertStatus(404)
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);
    }
}
