<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Contact;
use App\Models\Tag;

class ContactSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tagIds = Tag::pluck('id');
        // 20件のダミーデータを作成
        Contact::factory()->count(20)->create()->each(function ($contact) use ($tagIds) {
            $count = min(random_int(1, 3), $tagIds->count());
            $randomTagIds = $tagIds->random($count);
            $contact->tags()->attach($randomTagIds);
        });

    }
}
