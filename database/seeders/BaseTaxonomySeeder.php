<?php

namespace Database\Seeders;

use App\Models\AgeGroup;
use App\Models\Audience;
use Illuminate\Database\Seeder;

/**
 * Target groups named in the project brief and generic age ranges.
 * Neighbourhoods and categories are NOT seeded: the association manages them.
 */
class BaseTaxonomySeeder extends Seeder
{
    public function run(): void
    {
        $audiences = [
            'children' => ['الأطفال', 'Children'], 'youth' => ['الشباب', 'Youth'], 'girls' => ['الفتيات', 'Girls'], 'men' => ['الرجال', 'Men'],
            'women' => ['النساء', 'Women'], 'seniors' => ['كبار السن', 'Seniors'], 'families' => ['الأسر', 'Families'],
        ];
        $i = 0;
        foreach ($audiences as $slug => [$ar, $en]) {
            Audience::query()->firstOrCreate(['slug' => $slug], ['name' => ['ar' => $ar, 'en' => $en], 'sort' => $i++]);
        }
        $ages = [
            'under-6' => ['أقل من 6 سنوات', 'Under 6'], '6-12' => ['من 6 إلى 12 سنة', '6–12 years'], '13-17' => ['من 13 إلى 17 سنة', '13–17 years'],
            '18-24' => ['من 18 إلى 24 سنة', '18–24 years'], '25-39' => ['من 25 إلى 39 سنة', '25–39 years'], '40-59' => ['من 40 إلى 59 سنة', '40–59 years'], '60-plus' => ['60 سنة فأكثر', '60+ years'],
        ];
        $i = 0;
        foreach ($ages as $slug => [$ar, $en]) {
            AgeGroup::query()->firstOrCreate(['slug' => $slug], ['name' => ['ar' => $ar, 'en' => $en], 'sort' => $i++]);
        }
    }
}
