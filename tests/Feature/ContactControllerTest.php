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

    private function validContactPayload(?int $categoryId = null, array $tagIds = []): array
    {
        return [
            'category_id' => $categoryId,
            'first_name' => 'テスト',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => 'test県',
            'building' => 'testアパート',
            'detail' => 'テスト',
            'tag_ids' => $tagIds,
        ];
    }

    /** @test */
    public function お問い合わせフォーム入力ページが表示されカテゴリとタグが渡される(): void
    {
        // Arrange
        $this->seed(CategorySeeder::class);
        $this->seed(TagSeeder::class);

        $firstCategoryContent = Category::query()->value('content');
        $firstTagName = Tag::query()->value('name');

        // Act
        $response = $this->get('/');

        // Assert
        $response->assertStatus(200);
        $response->assertViewHas('categories');
        $response->assertViewHas('tags');

        if ($firstCategoryContent !== null) {
            $response->assertSee($firstCategoryContent);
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

        $payload = $this->validContactPayload(
            $category?->id,
            array_values(array_filter([$tag?->id]))
        );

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

        if ($category?->content !== null) {
            $response->assertSee($category->content);
        }

        if ($tag?->name !== null) {
            $response->assertSee($tag->name);
        }
    }

    /** @test */
    public function お問い合わせフォームが送信できる(): void
    {
        // Arrange
        $this->seed(CategorySeeder::class);
        $this->seed(TagSeeder::class);
        $category = Category::query()->first();
        $tags = Tag::query()->take(2)->get();
        $payload = $this->validContactPayload($category?->id, $tags->pluck('id')->all());

        // Act
        $response = $this->post(route('contact.store'), $payload);

        // Assert
        $response->assertRedirect('/thanks');
        $this->assertDatabaseHas('contacts', collect($payload)->except('tag_ids')->all());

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

    /**
     * @test
     *
     * @dataProvider confirmValidationProvider
     */
    public function お問い合わせフォーム確認時に各項目ごとのエラーメッセージが表示される(
        array $overrides,
        string $field,
        string $expectedMessage
    ): void {
        // Arrange
        $this->seed(CategorySeeder::class);
        $category = Category::query()->first();
        $payload = array_merge($this->validContactPayload($category?->id), $overrides);

        // Act
        $response = $this->from('/')
            ->post(route('contact.confirm'), $payload);

        // Assert
        $response->assertStatus(302);
        $response->assertRedirect('/');
        $response->assertSessionHasErrors([$field => $expectedMessage]);
        $this->get('/')->assertSee($expectedMessage);
    }

    public static function confirmValidationProvider(): array
    {
        return [
            'a. 姓が未入力' => [['last_name' => ''], 'last_name', '姓を入力してください'],
            'b. 名が未入力' => [['first_name' => ''], 'first_name', '名を入力してください'],
            'c. 性別が未選択' => [['gender' => ''], 'gender', '性別を選択してください'],
            'd. メールアドレスが未入力' => [['email' => ''], 'email', 'メールアドレスを入力してください'],
            'e. メール形式ではない' => [['email' => 'invalid-email'], 'email', 'メールアドレスはメール形式で入力してください'],
            'f. 電話番号が未入力' => [['tel' => ''], 'tel', '電話番号を入力してください'],
            'g. 住所が未入力' => [['address' => ''], 'address', '住所を入力してください'],
            'h. お問い合わせの種類が未選択' => [['category_id' => null], 'category_id', 'お問い合わせの種類を選択してください'],
            'i. お問い合わせ内容が未入力' => [['detail' => ''], 'detail', 'お問い合わせ内容を入力してください'],
            'j. お問い合わせ内容が120文字を超えた' => [['detail' => str_repeat('あ', 121)], 'detail', 'お問い合わせ内容は120文字以内で入力してください'],
        ];
    }
}
