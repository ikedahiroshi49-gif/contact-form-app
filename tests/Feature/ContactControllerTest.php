<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Database\Seeders\CategorySeeder;
use Database\Seeders\TagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function お問い合わせフォーム入力ページが表示されカテゴリとタグが渡される(): void
    {
        // Arrange
        $this->seed(CategorySeeder::class);
        $this->seed(TagSeeder::class);

        $firstCategoryName = Category::query()->value('name');
        $firstTagName = Tag::query()->value('name');

        // Act
        $response = $this->get('/');

        // Assert
        $response->assertStatus(200);
        $response->assertViewHas('categories');
        $response->assertViewHas('tags');

        if ($firstCategoryName !== null) {
            $response->assertSee($firstCategoryName);
        }

        if ($firstTagName !== null) {
            $response->assertSee($firstTagName);
        }
    }

    /** @test */
    public function サンクスページが正常に表示される(): void
    {
        // Arrange

        // Act
        $response = $this->get('/thanks');

        // Assert
        $response->assertStatus(200);
    }

    /** @test */
    public function お問い合わせフォーム確認ページが表示される(): void
    {
        // Arrange
        $this->seed(CategorySeeder::class);
        $this->seed(TagSeeder::class);
        $category = Category::query()->first();
        $tag = Tag::query()->first();

        $payload = [
            'category_id' => $category?->id,
            'first_name' => 'テスト',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => 'test県',
            'building' => 'testアパート',
            'detail' => 'テスト',
            'tag_ids' => array_values(array_filter([$tag?->id])),
        ];

        // Act
        $response = $this->post(route('contact.confirm'), $payload);

        // Assert
        $response->assertStatus(200);
        $response->assertSee([
            'テスト',
            '太郎',
            '男性',
            'test@example.com',
            '09012345678',
            'test県',
            'testアパート',
            'テスト',
        ]);

        if ($category?->name !== null) {
            $response->assertSee($category->name);
        }

        if ($tag?->name !== null) {
            $response->assertSee($tag->name);
        }
    }

    /** @test */
    public function お問い合わせフォーム確認時にバリデーションになる(): void
    {
        // Arrange
        $invalidPayload = [
            'category_id' => null,
            'first_name' => '',
            'last_name' => '',
            'gender' => '',
            'email' => 'invalid-email',
            'tel' => '',
            'address' => '',
            'detail' => '',
        ];

        // Act
        $response = $this->post(route('contact.confirm'), $invalidPayload);

        // Assert
        $response->assertStatus(302);
        $response->assertRedirect();
        $response->assertSessionHasErrors([
            'category_id',
            'first_name',
            'last_name',
            'gender',
            'email',
            'tel',
            'address',
            'detail',
        ]);
    }

    /** @test */
    public function お問い合わせフォームが送信できる(): void
    {
        // Arrange
        $this->seed(CategorySeeder::class);
        $this->seed(TagSeeder::class);
        $category = Category::query()->first();
        $tags = Tag::query()->take(2)->get();

        $payload = [
            'category_id' => $category?->id,
            'first_name' => 'テスト',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => 'test県',
            'building' => 'testアパート',
            'detail' => 'テスト',
            'tag_ids' => $tags->pluck('id')->all(),
        ];

        // Act
        $response = $this->post(route('contact.store'), $payload);

        // Assert
        $response->assertRedirect('/thanks');
        $this->assertDatabaseHas('contacts', [
            'category_id' => $category?->id,
            'first_name' => 'テスト',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => 'test県',
            'building' => 'testアパート',
            'detail' => 'テスト',
        ]);

        $contact = Contact::query()
            ->where('email', 'test@example.com')
            ->firstOrFail();

        foreach ($tags as $tag) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tag->id,
            ]);
        }
    }

    /** @test */
    public function お問い合わせ送信時にバリデーションエラーとなる(): void
    {
        // Arrange
        $invalidPayload = [
            'category_id' => null,
            'first_name' => '',
            'last_name' => '',
            'gender' => '',
            'email' => 'invalid-email',
            'tel' => '123',
            'address' => '',
            'building' => '',
            'detail' => '',
            'tag_ids' => ['not-an-integer'],
        ];

        // Act
        $response = $this->post(route('contact.store'), $invalidPayload);

        // Assert
        $response->assertStatus(302);
        $response->assertRedirect();
        $response->assertSessionHasErrors([
            'category_id',
            'first_name',
            'last_name',
            'gender',
            'email',
            'tel',
            'address',
            'detail',
            'tag_ids.0',
        ]);
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }
}
