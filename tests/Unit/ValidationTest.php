<?php

namespace Tests\Unit;

use App\Http\Requests\AdminRequest;
use App\Http\Requests\ContactRequest;
use App\Http\Requests\TagRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 有効なキーワード_性別_カテゴリ_日付フィルタが通過する(): void
    {
        $category = Category::create([
            'content' => 'テストカテゴリ',
        ]);

        $request = new AdminRequest();
        $data = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-01-15',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function 不正な性別値はバリデーションエラーになる(): void
    {
        $request = new AdminRequest();
        $data = [
            'gender' => 999,
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('gender', $validator->errors()->toArray());
    }

    /** @test */
    public function 全ての必須項目とタグ入力を受け付ける(): void
    {
        $category = Category::create([
            'content' => 'テスト',
        ]);
        $tag = Tag::create([
            'name' => 'テスト',
        ]);

        $request = new ContactRequest();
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

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function 不正な電話番号形式は拒否される(): void
    {
        $request = new ContactRequest();

        foreach (['090-1234-5678', '090123456', '090123456789', '０９０１２３４５６７８'] as $invalidTel) {
            $validator = Validator::make(['tel' => $invalidTel], $request->rules());

            $this->assertTrue($validator->fails(), "電話番号 [{$invalidTel}] が拒否されませんでした。");
            $this->assertArrayHasKey('tel', $validator->errors()->toArray());
        }
    }
    /** @test */
    public function 有効なタグ名を受け付ける(): void
    {
        $request = new TagRequest(); // 実際のタグ用フォームリクエストクラス名に合わせて調整
        $data = [
            'name' => str_repeat('あ', 50), // 50文字ちょうど（上限）
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function タグ名が未入力の場合は拒否される(): void
    {
        $request = new TagRequest();
        $data = [
            'name' => '',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /** @test */
    public function タグ名が51文字以上の場合は拒否される(): void
    {
        $request = new TagRequest();
        $data = [
            'name' => str_repeat('あ', 51), // 51文字（上限超過）
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    /** @test */
    public function 重複するタグ名は拒否される(): void
    {
        Tag::create([
            'name' => '既存タグ',
        ]);

        $request = new TagRequest();
        $data = [
            'name' => '既存タグ',
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }
    /** @test */
    public function タグ更新時に自身の名前維持は可能で他タグとの重複は拒否される(): void
    {
        $targetTag = Tag::create(['name' => '質問']);
        Tag::create(['name' => '要望']);

        $uniqueRule = Rule::unique('tags', 'name')->ignore($targetTag->id);
        $rules = [
            'name' => ['required', 'string', 'max:50', $uniqueRule],
        ];

        $keepOwnValidator = Validator::make(['name' => '質問'], $rules);
        $this->assertFalse($keepOwnValidator->fails());

        $duplicateOtherValidator = Validator::make(['name' => '要望'], $rules);
        $this->assertTrue($duplicateOtherValidator->fails());
        $this->assertArrayHasKey('name', $duplicateOtherValidator->errors()->toArray());
    }
}