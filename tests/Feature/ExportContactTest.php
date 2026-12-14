<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportContactTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 未ログインユーザーは_cs_vエクスポートできずログイン画面へリダイレクトされる(): void
    {
        // Arrange

        // Act
        $response = $this->get('/contacts/export');

        // Assert
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /** @test */
    public function ログイン済み管理者はフィルタ無指定時に全件を新着順で_bo_m付き_cs_vとして_d_lできる(): void
    {
        // Arrange
        $admin = User::factory()->create();
        $category = Category::create(['content' => '配送について']);

        $older = new Contact([
            'category_id' => $category->id,
            'last_name' => '山田',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'older@example.com',
            'tel' => '09011112222',
            'address' => '東京都渋谷区1-1-1',
            'building' => '渋谷ビル101',
            'detail' => '古いお問い合わせ',
        ]);
        $older->created_at = '2026-01-10 09:00:00';
        $older->updated_at = '2026-01-10 09:00:00';
        $older->save();

        $newer = new Contact([
            'category_id' => $category->id,
            'last_name' => '佐藤',
            'first_name' => '花子',
            'gender' => 2,
            'email' => 'newer@example.com',
            'tel' => '09033334444',
            'address' => '東京都新宿区2-2-2',
            'building' => null,
            'detail' => '新しいお問い合わせ',
        ]);
        $newer->created_at = '2026-01-15 12:30:00';
        $newer->updated_at = '2026-01-15 12:30:00';
        $newer->save();

        // Act
        $response = $this->actingAs($admin)->get('/contacts/export');

        // Assert
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $rawContent = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $rawContent);

        $csvWithoutBom = substr($rawContent, 3);
        $lines = array_values(array_filter(
            explode("\n", str_replace("\r\n", "\n", trim($csvWithoutBom))),
            fn ($line) => $line !== ''
        ));

        $this->assertCount(3, $lines);

        $header = str_getcsv($lines[0], ',', '"', '\\');
        $this->assertSame([
            'ID',
            '氏名',
            '性別',
            'メール',
            '電話',
            '住所',
            '建物',
            'カテゴリ',
            '内容',
            '作成日時',
        ], $header);

        $row1 = str_getcsv($lines[1], ',', '"', '\\');
        $this->assertSame((string) $newer->id, $row1[0]);
        $this->assertSame('佐藤 花子', $row1[1]);
        $this->assertSame('女性', $row1[2]);
        $this->assertSame('newer@example.com', $row1[3]);
        $this->assertSame('配送について', $row1[7]);
        $this->assertSame('新しいお問い合わせ', $row1[8]);

        $row2 = str_getcsv($lines[2], ',', '"', '\\');
        $this->assertSame((string) $older->id, $row2[0]);
        $this->assertSame('山田 太郎', $row2[1]);
        $this->assertSame('男性', $row2[2]);
    }
}
