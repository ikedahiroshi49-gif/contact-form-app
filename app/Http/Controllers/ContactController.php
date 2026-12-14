<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Http\Requests\ExportContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    /**
     * お問い合わせフォーム入力ページを表示
     */
    public function index()
    {
        $categories = Category::all();
        $tags = Tag::all();

        return view('contact.index', compact('categories', 'tags'));
    }

    /**
     * お問い合わせ確認画面の表示
     */
    public function confirm(ContactRequest $request)
    {
        $validated = $request->validated();

        $category = Category::findOrFail($validated['category_id']);
        $tags = ! empty($validated['tag_ids'])
            ? Tag::whereIn('id', $validated['tag_ids'])->get()
            : collect();

        return view('contact.confirm', compact('validated', 'category', 'tags'));
    }

    /**
     * お問い合わせ作成
     */
    public function store(ContactRequest $request)
    {
        $validated = $request->validated();

        $contact = Contact::create($validated);

        if (! empty($validated['tag_ids'])) {
            $contact->tags()->attach($validated['tag_ids']);
        }

        return redirect()->route('contact.thanks');
    }

    /**
     * 登録完了ページ表示
     */
    public function thanks()
    {
        return view('contact.thanks');
    }

    /**
     * CSVエクスポート出力
     */
    public function export(ExportContactRequest $request): StreamedResponse
    {
        $validated = $request->validated();

        $query = Contact::query()
            ->with('category')
            ->latest();

        if (! empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('first_name', 'like', "%{$keyword}%")
                    ->orWhere('last_name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        if (! empty($validated['gender'])) {
            $query->where('gender', (int) $validated['gender']);
        }

        if (! empty($validated['category_id'])) {
            $query->where('category_id', (int) $validated['category_id']);
        }

        if (! empty($validated['date'])) {
            $query->whereDate('created_at', $validated['date']);
        }

        $contacts = $query->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="contacts_'.now()->format('Ymd_His').'.csv"',
        ];

        $genderLabels = [
            1 => '男性',
            2 => '女性',
            3 => 'その他',
        ];

        $callback = function () use ($contacts, $genderLabels) {
            $handle = fopen('php://output', 'w');

            // BOM付きUTF-8
            fwrite($handle, "\xEF\xBB\xBF");

            // 1行目ヘッダー（10列）
            fputcsv($handle, [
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
            ], ',', '"', '\\');

            foreach ($contacts as $contact) {
                $fullName = trim(($contact->last_name ?? '').' '.($contact->first_name ?? ''));
                $genderText = $genderLabels[$contact->gender] ?? '';
                $categoryText = $contact->category->content ?? '';
                $createdAtText = $contact->created_at ? $contact->created_at->format('Y-m-d H:i:s') : '';

                fputcsv($handle, [
                    $contact->id,
                    $fullName,
                    $genderText,
                    $contact->email,
                    $contact->tel,
                    $contact->address,
                    $contact->building ?? '',
                    $categoryText,
                    $contact->detail,
                    $createdAtText,
                ], ',', '"', '\\');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
