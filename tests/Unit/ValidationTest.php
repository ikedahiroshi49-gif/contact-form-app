<?php

namespace Tests\Unit;

use App\Http\Requests\AdminRequest;
use App\Http\Requests\ContactRequest;
use App\Http\Requests\TagRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  class-string<AdminRequest|ContactRequest|TagRequest>  $requestClass
     */
    private function validateRequest(string $requestClass, array $data): ValidatorContract
    {
        $request = new $requestClass;

        return Validator::make($data, $request->rules());
    }

    /** @test */
    public function 有効なキーワード_性別_カテゴリ_日付フィルタが通過する(): void
    {
        // Arrange
        $category = Category::create(['content' => 'テストカテゴリ']);
        $data = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-01-15',
        ];

        // Act
        $validator = $this->validateRequest(AdminRequest::class, $data);

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function 不正な性別値はバリデーションエラーになる(): void
    {
        // Act
        $validator = $this->validateRequest(AdminRequest::class, ['gender' => 999]);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('gender', $validator->errors()->toArray());
    }

    /** @test */
    public function 全ての必須項目とタグ入力を受け付ける(): void
    {
        // Arrange
        $category = Category::create(['content' => 'テスト']);
        $tag = Tag::create(['name' => 'テスト']);

        $data = [
            'last_name' => 'テスト',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => 'コーポテスト101',
            'category_id' => $category->id,
            'tag_ids' => [$tag->id],
            'detail' => '配送日時についてお問い合わせします。',
        ];

        // Act
        $validator = $this->validateRequest(ContactRequest::class, $data);

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function 不正な電話番号形式は拒否される(): void
    {
        // Arrange
        $invalidTels = ['090-1234-5678', '090123456', '090123456789', '０９０１２３４５６７８'];

        // Act & Assert
        foreach ($invalidTels as $invalidTel) {
            $validator = $this->validateRequest(ContactRequest::class, ['tel' => $invalidTel]);

            $this->assertTrue($validator->fails(), "電話番号 [{$invalidTel}] が拒否されませんでした。");
            $this->assertArrayHasKey('tel', $validator->errors()->toArray());
        }
    }

    /** @test */
    public function 有効なタグ名を受け付ける(): void
    {
        // Act
        $validator = $this->validateRequest(TagRequest::class, [
            'name' => str_repeat('あ', 50), // 50文字ちょうど（上限）
        ]);

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function タグ名が未入力の場合は拒否される(): void
    {
        // Act
        $validator = $this->validateRequest(TagRequest::class, ['name' => '']);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /** @test */
    public function タグ名が51文字以上の場合は拒否される(): void
    {
        // Act
        $validator = $this->validateRequest(TagRequest::class, [
            'name' => str_repeat('あ', 51), // 51文字（上限超過）
        ]);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /** @test */
    public function 重複するタグ名は拒否される(): void
    {
        // Arrange
        Tag::create(['name' => '既存タグ']);

        // Act
        $validator = $this->validateRequest(TagRequest::class, ['name' => '既存タグ']);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /** @test */
    public function タグ更新時に自身の名前維持は可能で他タグとの重複は拒否される(): void
    {
        // Arrange
        $targetTag = Tag::create(['name' => '質問']);
        Tag::create(['name' => '要望']);

        $rules = [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('tags', 'name')->ignore($targetTag->id),
            ],
        ];

        // Act
        $keepOwnValidator = Validator::make(['name' => '質問'], $rules);
        $duplicateOtherValidator = Validator::make(['name' => '要望'], $rules);

        // Assert
        $this->assertFalse($keepOwnValidator->fails());
        $this->assertTrue($duplicateOtherValidator->fails());
        $this->assertArrayHasKey('name', $duplicateOtherValidator->errors()->toArray());
    }
}
