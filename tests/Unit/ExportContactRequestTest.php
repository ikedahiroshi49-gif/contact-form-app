<?php

namespace Tests\Unit;

use App\Http\Requests\ExportContactRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ExportContactRequestTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 正しいフィルタ条件を受け付ける(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $request = new ExportContactRequest;
        $data = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-01-15',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function フィルタ条件が空や未指定でも受け付ける(): void
    {
        // Arrange
        $request = new ExportContactRequest;
        $data = [];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function 不正な性別値を拒否する(): void
    {
        // Arrange
        $request = new ExportContactRequest;
        $invalidGenders = [-1, 4, 99, 'abc'];

        // Act & Assert
        foreach ($invalidGenders as $invalidGender) {
            $validator = Validator::make(['gender' => $invalidGender], $request->rules());

            $this->assertTrue($validator->fails(), "gender [{$invalidGender}] が拒否されませんでした。");
            $this->assertArrayHasKey('gender', $validator->errors()->toArray());
        }
    }

    /** @test */
    public function 存在しないカテゴリ_i_dを拒否する(): void
    {
        // Arrange
        $request = new ExportContactRequest;
        $nonExistentCategoryId = (Category::max('id') ?? 0) + 999;

        // Act
        $validator = Validator::make(['category_id' => $nonExistentCategoryId], $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('category_id', $validator->errors()->toArray());
    }

    /** @test */
    public function 不正な日付や長すぎるキーワードを拒否する(): void
    {
        // Arrange
        $request = new ExportContactRequest;

        // Act
        $invalidDateValidator = Validator::make(['date' => 'not-a-date'], $request->rules());
        $longKeywordValidator = Validator::make(['keyword' => str_repeat('あ', 256)], $request->rules());

        // Assert
        $this->assertTrue($invalidDateValidator->fails());
        $this->assertArrayHasKey('date', $invalidDateValidator->errors()->toArray());
        $this->assertTrue($longKeywordValidator->fails());
        $this->assertArrayHasKey('keyword', $longKeywordValidator->errors()->toArray());
    }
}
