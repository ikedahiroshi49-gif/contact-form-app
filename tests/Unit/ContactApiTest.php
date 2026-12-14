<?php

namespace Tests\Unit;

use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 有効な検索フィルタとper_pageを受け付ける(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);

        $request = new IndexContactRequest;
        $data = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-01-15',
            'page' => 1,
            'per_page' => 20,
        ];

        // Act
        $validator = Validator::make($data, $request->rules(), $request->messages());

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function 不正な検索フィルタとper_pageを拒否する(): void
    {
        // Arrange
        $request = new IndexContactRequest;
        $data = [
            'keyword' => str_repeat('あ', 256),
            'gender' => 0,
            'category_id' => 999999,
            'date' => 'invalid-date',
            'page' => 0,
            'per_page' => 101,
        ];

        // Act
        $validator = Validator::make($data, $request->rules(), $request->messages());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('keyword'));
        $this->assertTrue($validator->errors()->has('gender'));
        $this->assertTrue($validator->errors()->has('category_id'));
        $this->assertTrue($validator->errors()->has('date'));
        $this->assertTrue($validator->errors()->has('page'));
        $this->assertTrue($validator->errors()->has('per_page'));
    }

    /** @test */
    public function genderが1_2_3以外の値を拒否する(): void
    {
        // Arrange
        $request = new IndexContactRequest;
        $invalidGenders = [0, 4, 99, 'abc'];

        // Act & Assert
        foreach ($invalidGenders as $invalidGender) {
            $validator = Validator::make(
                ['gender' => $invalidGender],
                $request->rules(),
                $request->messages()
            );

            $this->assertTrue($validator->fails(), "gender={$invalidGender} が拒否されていません");
            $this->assertTrue($validator->errors()->has('gender'));
        }
    }

    /** @test */
    public function per_pageの境界値と範囲外を検証する(): void
    {
        // Arrange
        $request = new IndexContactRequest;
        $validPerPages = [1, 100];
        $invalidPerPages = [0, -1, 101];

        // Act & Assert
        // 境界値（1 と 100）は有効
        foreach ($validPerPages as $validPerPage) {
            $validValidator = Validator::make(
                ['per_page' => $validPerPage],
                $request->rules(),
                $request->messages()
            );
            $this->assertFalse($validValidator->fails(), "per_page={$validPerPage} が拒否されました");
        }

        // 範囲外（0 や 101）は拒否
        foreach ($invalidPerPages as $invalidPerPage) {
            $invalidValidator = Validator::make(
                ['per_page' => $invalidPerPage],
                $request->rules(),
                $request->messages()
            );
            $this->assertTrue($invalidValidator->fails(), "per_page={$invalidPerPage} が通過しました");
            $this->assertTrue($invalidValidator->errors()->has('per_page'));
        }
    }

    /** @test */
    public function 全ての必須項目とタグ入力を受け付ける(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $tag1 = Tag::create(['name' => '緊急']);
        $tag2 = Tag::create(['name' => '再送希望']);

        $request = new StoreContactRequest;
        $data = [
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
        $validator = Validator::make($data, $request->rules(), $request->messages());

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function 必須項目が空または不正な値を拒否する(): void
    {
        // Arrange
        $request = new StoreContactRequest;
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
        $validator = Validator::make($data, $request->rules(), $request->messages());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('first_name'));
        $this->assertTrue($validator->errors()->has('last_name'));
        $this->assertTrue($validator->errors()->has('gender'));
        $this->assertTrue($validator->errors()->has('email'));
        $this->assertTrue($validator->errors()->has('tel'));
        $this->assertTrue($validator->errors()->has('address'));
        $this->assertTrue($validator->errors()->has('category_id'));
        $this->assertTrue($validator->errors()->has('detail'));
        $this->assertTrue($validator->errors()->has('tag_ids.0'));
    }

    /** @test */
    public function detailが120文字を超えると拒否し120文字以内は受け付ける(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $request = new StoreContactRequest;

        $baseData = [
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'taro@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'category_id' => $category->id,
        ];

        // Act
        // 120文字：OK
        $validValidator = Validator::make(
            $baseData + ['detail' => str_repeat('あ', 120)],
            $request->rules(),
            $request->messages()
        );

        // 121文字：NG
        $invalidValidator = Validator::make(
            $baseData + ['detail' => str_repeat('あ', 121)],
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertFalse($validValidator->fails());
        $this->assertTrue($invalidValidator->fails());
        $this->assertTrue($invalidValidator->errors()->has('detail'));
    }

    /** @test */
    public function tag_idsが配列でない場合や存在しない_i_dを含む場合を拒否する(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $request = new StoreContactRequest;

        $baseData = [
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'taro@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'category_id' => $category->id,
            'detail' => 'お問い合わせ内容です。',
        ];

        // Act
        // tag_ids が配列ではない
        $notArrayValidator = Validator::make(
            $baseData + ['tag_ids' => 'not-an-array'],
            $request->rules(),
            $request->messages()
        );

        // tag_ids の要素が存在しない ID
        $invalidIdValidator = Validator::make(
            $baseData + ['tag_ids' => [999999]],
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($notArrayValidator->fails());
        $this->assertTrue($notArrayValidator->errors()->has('tag_ids'));
        $this->assertTrue($invalidIdValidator->fails());
        $this->assertTrue($invalidIdValidator->errors()->has('tag_ids.0'));
    }
}
