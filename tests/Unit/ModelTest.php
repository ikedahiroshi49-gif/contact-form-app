<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelTest extends TestCase
{
    use RefreshDatabase;

    private function makeContact(array $attributes = []): Contact
    {
        $categoryId = $attributes['category_id']
            ?? Category::firstOrCreate(['content' => '商品のお届けについて'])->id;

        return Contact::create(array_merge([
            'category_id' => $categoryId,
            'last_name' => '山田',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-1-1',
            'building' => null,
            'detail' => 'お問い合わせ内容のテストです。',
        ], $attributes));
    }

    /** @test */
    public function ひとつのカテゴリから紐づく複数のお問い合わせをhas_manyで取得できる(): void
    {
        // Arrange
        $category = Category::create(['content' => '商品のお届けについて']);
        $contact1 = $this->makeContact([
            'category_id' => $category->id,
            'email' => 'yamada1@example.com',
        ]);
        $contact2 = $this->makeContact([
            'category_id' => $category->id,
            'last_name' => '佐藤',
            'first_name' => '花子',
            'gender' => 2,
            'email' => 'sato2@example.com',
            'building' => '新宿ビル202',
        ]);

        // Act
        $contacts = $category->contacts;

        // Assert
        $this->assertCount(2, $contacts);
        $this->assertTrue($contacts->contains('id', $contact1->id));
        $this->assertTrue($contacts->contains('id', $contact2->id));
    }

    /** @test */
    public function ひとつのお問い合わせが特定のカテゴリに属し複数のタグと同期できる(): void
    {
        // Arrange
        $category = Category::create(['content' => '商品のお届けについて']);
        $tag1 = Tag::create(['name' => '質問']);
        $tag2 = Tag::create(['name' => '要望']);
        $tag3 = Tag::create(['name' => '不具合報告']);
        $contact = $this->makeContact(['category_id' => $category->id]);

        // Act
        $contact->tags()->sync([$tag1->id, $tag2->id]);
        $contact->refresh();

        // Assert
        $this->assertTrue($contact->category->is($category));
        $this->assertCount(2, $contact->tags);
        $this->assertTrue($contact->tags->contains('id', $tag1->id));
        $this->assertTrue($contact->tags->contains('id', $tag2->id));
        $this->assertFalse($contact->tags->contains('id', $tag3->id));
    }

    /** @test */
    public function 中間テーブルを介してひとつのタグが複数のお問い合わせに紐づいている(): void
    {
        // Arrange
        $targetTag = Tag::create(['name' => '質問']);
        $otherTag = Tag::create(['name' => '要望']);

        $contact1 = $this->makeContact(['email' => 'yamada1@example.com']);
        $contact2 = $this->makeContact(['email' => 'sato2@example.com']);
        $unrelatedContact = $this->makeContact(['email' => 'suzuki3@example.com']);

        $contact1->tags()->attach($targetTag->id);
        $contact2->tags()->attach($targetTag->id);
        $unrelatedContact->tags()->attach($otherTag->id);

        // Act
        $contacts = $targetTag->contacts;

        // Assert
        $this->assertCount(2, $contacts);
        $this->assertTrue($contacts->contains('id', $contact1->id));
        $this->assertTrue($contacts->contains('id', $contact2->id));
        $this->assertFalse($contacts->contains('id', $unrelatedContact->id));
    }
}
