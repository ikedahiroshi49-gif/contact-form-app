<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminControllerTest extends TestCase
{
    use RefreshDatabase;

    private function authenticatedUser(): User
    {
        return User::factory()->create();
    }

    private function createContact(array $attributes = []): Contact
    {
        if (Category::query()->doesntExist()) {
            $this->seed(CategorySeeder::class);
        }

        $categoryId = $attributes['category_id'] ?? Category::query()->value('id');

        return Contact::factory()->create(array_merge([
            'category_id' => $categoryId,
        ], $attributes));
    }

    /** @test */
    public function 認証されたユーザーのみ管理画面にアクセスできる(): void
    {
        // Arrange
        $user = $this->authenticatedUser();

        // Act
        $response = $this->actingAs($user)->get('/admin');

        // Assert
        $response->assertStatus(200);
    }

    /** @test */
    public function 未認証ユーザーはログイン画面にリダイレクトされる(): void
    {
        // Act
        $response = $this->get('/admin');

        // Assert
        $response->assertRedirect('/login');
    }

    /** @test */
    public function 管理画面でキーワードと性別とカテゴリと日付で絞り込みできる(): void
    {
        // Arrange
        $user = $this->authenticatedUser();
        $this->seed(CategorySeeder::class);

        $categories = Category::query()->get();
        $targetCategory = $categories->first();
        $otherCategory = $categories->skip(1)->first() ?? $targetCategory;

        $matched = $this->createContact([
            'category_id' => $targetCategory->id,
            'last_name' => '山田',
            'first_name' => '花子',
            'gender' => 2,
            'email' => 'hanako@example.com',
            'created_at' => Carbon::parse('2026-12-01 10:00:00'),
        ]);

        $unmatched = $this->createContact([
            'category_id' => $otherCategory->id,
            'last_name' => '佐藤',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'taro@example.com',
            'created_at' => Carbon::parse('2026-12-02 10:00:00'),
        ]);

        $query = http_build_query([
            'keyword' => '山田',
            'gender' => 2,
            'category_id' => $targetCategory->id,
            'date' => '2026-12-01',
        ]);

        // Act
        $response = $this->actingAs($user)->get('/admin?'.$query);

        // Assert
        $response->assertStatus(200);
        $response->assertSee($matched->email);
        $response->assertDontSee($unmatched->email);
    }

    /** @test */
    public function 管理画面で7件ごとにページネーションされる(): void
    {
        // Arrange
        $user = $this->authenticatedUser();
        $this->seed(CategorySeeder::class);
        $categoryId = Category::query()->value('id');

        Contact::factory()->count(14)->create([
            'category_id' => $categoryId,
        ]);

        // Act
        $response = $this->actingAs($user)->get('/admin');

        // Assert
        $response->assertStatus(200);
        $response->assertViewHas('contacts', function ($contacts) {
            return $contacts->count() === 7 && $contacts->total() === 14;
        });
    }

    /** @test */
    public function お問い合わせ詳細が表示される(): void
    {
        // Arrange
        $user = $this->authenticatedUser();
        $contact = $this->createContact();

        // Act
        $response = $this->actingAs($user)->get(route('admin.show', $contact));

        // Assert
        $response->assertStatus(200);
        $response->assertViewHas('contact');
    }

    /** @test */
    public function お問い合わせ削除できる(): void
    {
        // Arrange
        $user = $this->authenticatedUser();
        $contact = $this->createContact();

        // Act
        $response = $this->actingAs($user)->delete(route('admin.destroy', $contact));

        // Assert
        $response->assertRedirect('/admin');
        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
    }
}
