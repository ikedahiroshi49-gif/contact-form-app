<?php

namespace Tests\Unit;

use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    private function validateIndex(array $data): ValidatorContract
    {
        $request = new IndexContactRequest;

        return Validator::make($data, $request->rules(), $request->messages());
    }

    private function validateStore(array $data): ValidatorContract
    {
        $request = new StoreContactRequest;

        return Validator::make($data, $request->rules(), $request->messages());
    }

    private function validStoreData(?int $categoryId = null, array $overrides = []): array
    {
        $categoryId ??= Category::firstOrCreate(['content' => '配送について'])->id;

        return array_merge([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'taro@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'category_id' => $categoryId,
            'detail' => '商品の配送日についてお問い合わせします。',
        ], $overrides);
    }

    /** @test */
    public function 有効な検索フィルタとper_pageを受け付ける(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $data = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-01-15',
            'page' => 1,
            'per_page' => 20,
        ];

        // Act
        $validator = $this->validateIndex($data);

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function 不正な検索フィルタとper_pageを拒否する(): void
    {
        // Arrange
        $data = [
            'keyword' => str_repeat('あ', 256),
            'gender' => 0,
            'category_id' => 999999,
            'date' => 'invalid-date',
            'page' => 0,
            'per_page' => 101,
        ];

        // Act
        $validator = $this->validateIndex($data);

        // Assert
        $this->assertTrue($validator->fails());
        foreach (['keyword', 'gender', 'category_id', 'date', 'page', 'per_page'] as $field) {
            $this->assertTrue($validator->errors()->has($field));
        }
    }

    /** @test */
    public function genderが1_2_3以外の値を拒否する(): void
    {
        // Act & Assert
        foreach ([0, 4, 99, 'abc'] as $invalidGender) {
            $validator = $this->validateIndex(['gender' => $invalidGender]);

            $this->assertTrue($validator->fails(), "gender={$invalidGender} が拒否されていません");
            $this->assertTrue($validator->errors()->has('gender'));
        }
    }

    /** @test */
    public function per_pageの境界値と範囲外を検証する(): void
    {
        // Act & Assert
        foreach ([1, 100] as $validPerPage) {
            $validator = $this->validateIndex(['per_page' => $validPerPage]);
            $this->assertFalse($validator->fails(), "per_page={$validPerPage} が拒否されました");
        }

        foreach ([0, -1, 101] as $invalidPerPage) {
            $validator = $this->validateIndex(['per_page' => $invalidPerPage]);
            $this->assertTrue($validator->fails(), "per_page={$invalidPerPage} が通過しました");
            $this->assertTrue($validator->errors()->has('per_page'));
        }
    }

    /** @test */
    public function 全ての必須項目とタグ入力を受け付ける(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $tag1 = Tag::create(['name' => '緊急']);
        $tag2 = Tag::create(['name' => '再送希望']);

        $data = $this->validStoreData($category->id, [
            'tag_ids' => [$tag1->id, $tag2->id],
        ]);

        // Act
        $validator = $this->validateStore($data);

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function 必須項目が空または不正な値を拒否する(): void
    {
        // Arrange
        $data = [
            'first_name' => '',
            'last_name' => '',
            'gender' => 99,
            'email' => 'invalid-email',
            'tel' => '090-1234-5678',
            'address' => '',
            'category_id' => 999999,
            'detail' => '',
            'tag_ids' => [999999],
        ];

        // Act
        $validator = $this->validateStore($data);

        // Assert
        $this->assertTrue($validator->fails());
        foreach (['first_name', 'last_name', 'gender', 'email', 'tel', 'address', 'category_id', 'detail', 'tag_ids.0'] as $field) {
            $this->assertTrue($validator->errors()->has($field));
        }
    }

    /** @test */
    public function detailが120文字を超えると拒否し120文字以内は受け付ける(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);

        // Act
        $validValidator = $this->validateStore($this->validStoreData($category->id, [
            'detail' => str_repeat('あ', 120),
        ]));
        $invalidValidator = $this->validateStore($this->validStoreData($category->id, [
            'detail' => str_repeat('あ', 121),
        ]));

        // Assert
        $this->assertFalse($validValidator->fails());
        $this->assertTrue($invalidValidator->fails());
        $this->assertTrue($invalidValidator->errors()->has('detail'));
    }

    /** @test */
    public function tag_idsが配列でない場合や存在しないidを含む場合を拒否する(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);

        // Act
        $notArrayValidator = $this->validateStore($this->validStoreData($category->id, [
            'tag_ids' => 'not-an-array',
        ]));
        $invalidIdValidator = $this->validateStore($this->validStoreData($category->id, [
            'tag_ids' => [999999],
        ]));

        // Assert
        $this->assertTrue($notArrayValidator->fails());
        $this->assertTrue($notArrayValidator->errors()->has('tag_ids'));
        $this->assertTrue($invalidIdValidator->fails());
        $this->assertTrue($invalidIdValidator->errors()->has('tag_ids.0'));
    }
}
