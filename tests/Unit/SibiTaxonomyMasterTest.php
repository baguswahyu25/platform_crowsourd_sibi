<?php

namespace Tests\Unit;

use App\Enums\DatasetNeedStatus;
use App\Models\Dataset;
use App\Models\DatasetNeed;
use App\Services\SibiTaxonomyService;
use Database\Seeders\SibiMasterTaxonomySeeder;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

class SibiTaxonomyMasterTest extends TestCase
{
    private Container $previousContainer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $container = new Container();
        $container->instance('config', new Repository([
            'sibi_dataset' => require __DIR__ . '/../../config/sibi_dataset.php',
        ]));
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);
        parent::tearDown();
    }

    public function test_master_preserves_all_fixed_label_names_and_order(): void
    {
        $expected = [
            'alphabet|Huruf|' => 'A|B|C|D|E|F|G|H|I|J|K|L|M|N|O|P|Q|R|S|T|U|V|W|X|Y|Z',
            'alphabet|Angka|' => '1|2|3|4|5|6|7|8|9|10',
            'word|Kata Ganti Diri|' => 'Aku|Saya|Kamu|Dia|Kami|Mereka',
            'word|Kata Kerja|' => 'Makan|Minum|Mandi|Duduk|Bangun (Versi 1)|Bangun (Versi 2)|Tidur|Jalan|Langkah|Lari|Lompat|Baca|Bicara|Tulis|Main|Senyum|Sedih|Marah|Dengar|Lihat|Pegang|Lepas|Angkat|Lempar|Dorong|Tarik|Tendang|Tangkap|Kejar|Tari|Nyanyi|Lukis',
            'word|Kata Benda|Anggota Tubuh' => 'Rambut|Mata|Hidung|Telinga|Mulut|Gigi|Lidah|Leher|Bahu|Dada|Perut|Punggung|Lengan|Siku|Tangan|Jari|Kaki',
            'word|Kata Benda|Pakaian' => 'Celana|Rok|Baju|Topi|Sepatu|Sandal',
            'word|Kata Benda|Alat Tulis' => 'Pensil|Buku|Tas',
            'word|Kata Benda|Alat Makan' => 'Sendok|Garpu|Piring|Cangkir|Gelas',
            'word|Kata Sifat|' => 'Pintar|Bodoh|Rajin|Malas|Ramah|Berani|Besar|Kecil|Tinggi|Panjang|Pendek|Bersih|Kotor|Rapi|Cantik|Tampan|Panas|Dingin|Wangi|Busuk|Manis|Asam|Pahit|Asin|Ramai|Sepi|Kenyang|Lapar|Terang|Gelap|Jauh|Dekat',
            'idiom_expression||' => 'Selamat pagi|Selamat siang|Selamat malam|Selamat datang|Selamat tinggal|Selamat ulang tahun|Terima kasih',
        ];
        $tree = SibiTaxonomyService::frontendTree();
        self::assertSame(['alphabet', 'word', 'idiom_expression', 'sentence', 'short_story'], array_keys($tree));
        self::assertSame('Kata Kerja (Kata Dasar)', $tree['word']['subcategories']['Kata Kerja']['name']);
        self::assertSame(6, array_sum(array_map(fn (array $category) => count($category['subcategories']), $tree)));
        $actual = [];
        foreach (SibiTaxonomyService::allCanonicalItems() as $item) {
            $actual[implode('|', [$item['category_id'], $item['subcategory'], $item['group']])][] = $item['title'];
        }

        self::assertSame(array_map(fn ($labels) => explode('|', $labels), $expected), $actual);
        self::assertCount(144, array_merge(...array_values($actual)));
    }

    public function test_dynamic_labels_and_aliases_do_not_require_a_subcategory(): void
    {
        foreach (['Sentence' => 'Kalimat', 'Kalimat' => 'Kalimat', 'Short Story' => 'Cerpen', 'Cerita Pendek' => 'Cerpen', 'Cerpen' => 'Cerpen'] as $stored => $display) {
            $dataset = new Dataset(['category' => $stored, 'subcategory' => SibiTaxonomyService::resolveCategoryId($stored)]);
            self::assertSame($display, $dataset->category_display);
            self::assertNull($dataset->subcategory_display);
            self::assertTrue(SibiTaxonomyService::isValidCombination($stored, null, null, 'Label baru'));
            self::assertFalse(SibiTaxonomyService::isValidCombination($stored, 'Huruf', null, 'Label baru'));
            self::assertFalse(SibiTaxonomyService::isCanonicalNeed($stored, $dataset->taxonomy_category_id, null, 'Label baru'));
        }
    }

    public function test_dry_run_reports_alias_conflicts_and_deactivation_candidates_without_mutating_needs(): void
    {
        $rows = collect([
            (new DatasetNeed(['category' => 'Sentence', 'subcategory' => 'sentence', 'title' => 'Kalimat lama', 'status' => 'active']))->forceFill(['id' => 1]),
            (new DatasetNeed(['category' => 'Cerpen', 'category_id' => 'short_story', 'title' => 'Naskah lama', 'status' => 'fulfilled']))->forceFill(['id' => 2]),
            (new DatasetNeed(['category' => 'Kata', 'category_id' => 'word', 'subcategory' => 'Kata Kerja (Kata Dasar)', 'title' => 'MAKAN', 'status' => 'active']))->forceFill(['id' => 3]),
            (new DatasetNeed(['category' => 'Abjad', 'category_id' => 'alphabet', 'subcategory' => 'letters', 'title' => 'Huruf A', 'status' => 'active']))->forceFill(['id' => 4]),
            (new DatasetNeed(['category' => 'Alfabet', 'category_id' => 'alphabet', 'subcategory' => 'Huruf', 'title' => 'B', 'status' => 'inactive']))->forceFill(['id' => 5]),
        ]);
        $before = $rows->map->getAttributes()->all();
        $plan = (new SibiMasterTaxonomySeeder())->plan($rows);

        self::assertCount(142, $plan['add']);
        self::assertSame([1, 2], array_column($plan['dynamic'], 'id'));
        self::assertSame([1], array_column($plan['historical_aliases'], 'id'));
        self::assertSame([3], $plan['conflicts'][0]['need_ids']);
        self::assertSame([4], array_column($plan['deactivation_candidates'], 'id'));
        self::assertSame([5], array_column($plan['canonical'], 'id'));
        self::assertSame(DatasetNeedStatus::FULFILLED, $rows[1]->status);
        self::assertSame($before, $rows->map->getAttributes()->all());
    }
}
