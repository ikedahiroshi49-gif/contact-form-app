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

    private function makeContact(array $attributes = []): Contact
    {
        $categoryId = $attributes['category_id']
            ?? Category::firstOrCreate(['content' => '配送について'])->id;

        $createdAt = $attributes['created_at'] ?? null;
        $updatedAt = $attributes['updated_at'] ?? $createdAt;
        unset($attributes['created_at'], $attributes['updated_at']);

        $contact = new Contact(array_merge([
            'category_id' => $categoryId,
            'last_name' => '山田',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09011112222',
            'address' => '東京都渋谷区1-1-1',
            'building' => '渋谷ビル101',
            'detail' => 'お問い合わせ内容',
        ], $attributes));

        if ($createdAt !== null) {
            $contact->created_at = $createdAt;
        }
        if ($updatedAt !== null) {
            $contact->updated_at = $updatedAt;
        }

        $contact->save();

        return $contact;
    }

    /**
     * BOM付きUTF-8 CSVを検証し、行ごとの配列（ヘッダー＋データ行）を返す
     *
     * @return array<int, array<int, string|null>>
     */
    private function parseBomCsvRows(string $rawContent): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $rawContent);

        $csvWithoutBom = substr($rawContent, 3);
        $lines = array_values(array_filter(
            explode("\n", str_replace("\r\n", "\n", trim($csvWithoutBom))),
            fn ($line) => $line !== ''
        ));

        return array_map(
            fn ($line) => str_getcsv($line, ',', '"', '\\'),
            $lines
        );
    }

    /** @test */
    public function 未ログインユーザーは_cs_vエクスポートできずログイン画面へリダイレクトされる(): void
    {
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

        $older = $this->makeContact([
            'category_id' => $category->id,
            'last_name' => '山田',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'older@example.com',
            'detail' => '古いお問い合わせ',
            'created_at' => '2026-01-10 09:00:00',
            'updated_at' => '2026-01-10 09:00:00',
        ]);

        $newer = $this->makeContact([
            'category_id' => $category->id,
            'last_name' => '佐藤',
            'first_name' => '花子',
            'gender' => 2,
            'email' => 'newer@example.com',
            'address' => '東京都新宿区2-2-2',
            'building' => null,
            'detail' => '新しいお問い合わせ',
            'created_at' => '2026-01-15 12:30:00',
            'updated_at' => '2026-01-15 12:30:00',
        ]);

        // Act
        $response = $this->actingAs($admin)->get('/contacts/export');

        // Assert
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $rows = $this->parseBomCsvRows($response->streamedContent());
        $this->assertCount(3, $rows);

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
        ], $rows[0]);

        $this->assertSame((string) $newer->id, $rows[1][0]);
        $this->assertSame('佐藤 花子', $rows[1][1]);
        $this->assertSame('女性', $rows[1][2]);
        $this->assertSame('newer@example.com', $rows[1][3]);
        $this->assertSame('配送について', $rows[1][7]);
        $this->assertSame('新しいお問い合わせ', $rows[1][8]);

        $this->assertSame((string) $older->id, $rows[2][0]);
        $this->assertSame('山田 太郎', $rows[2][1]);
        $this->assertSame('男性', $rows[2][2]);
    }
}
