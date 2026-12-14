<?php

namespace Tests\Unit;

use App\Http\Requests\ExportContactRequest;
use App\Models\Category;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ExportContactRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data): ValidatorContract
    {
        $request = new ExportContactRequest;

        return Validator::make($data, $request->rules());
    }

    private function nonExistentCategoryId(): int
    {
        return (Category::max('id') ?? 0) + 999;
    }

    /** @test */
    public function 正しいフィルタ条件を受け付ける(): void
    {
        // Arrange
        $category = Category::create(['content' => '配送について']);
        $data = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-01-15',
        ];

        // Act
        $validator = $this->validate($data);

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function フィルタ条件が空や未指定でも受け付ける(): void
    {
        // Act
        $validator = $this->validate([]);

        // Assert
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function 不正な性別値を拒否する(): void
    {
        // Act & Assert
        foreach ([-1, 4, 99, 'abc'] as $invalidGender) {
            $validator = $this->validate(['gender' => $invalidGender]);

            $this->assertTrue($validator->fails(), "gender [{$invalidGender}] が拒否されませんでした。");
            $this->assertArrayHasKey('gender', $validator->errors()->toArray());
        }
    }

    /** @test */
    public function 存在しないカテゴリidを拒否する(): void
    {
        // Act
        $validator = $this->validate(['category_id' => $this->nonExistentCategoryId()]);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('category_id', $validator->errors()->toArray());
    }

    /** @test */
    public function 不正な日付や長すぎるキーワードを拒否する(): void
    {
        // Act
        $invalidDateValidator = $this->validate(['date' => 'not-a-date']);
        $longKeywordValidator = $this->validate(['keyword' => str_repeat('あ', 256)]);

        // Assert
        $this->assertTrue($invalidDateValidator->fails());
        $this->assertArrayHasKey('date', $invalidDateValidator->errors()->toArray());
        $this->assertTrue($longKeywordValidator->fails());
        $this->assertArrayHasKey('keyword', $longKeywordValidator->errors()->toArray());
    }
}
