<?php

use App\Filament\Widgets\TestOverview;
use App\Models\Question;
use Filament\Widgets\FilamentInfoWidget;
use Livewire\Livewire;

it('summarises every test as visitors see it', function () {
    Question::factory()->forTest('penalaran-verbal')->count(24)->create();
    Question::factory()->forTest('penalaran-verbal')->inactive()->count(2)->create();
    $this->actingAs(panelUserWith(['View:TestOverview']));

    $component = Livewire::test(TestOverview::class);

    $component->assertSeeTextInOrder([
        'Deret angka', 'Dibuat kode', 'Terbuka', '–', '10, 20, 30 soal',
        'Penalaran verbal', 'Bank soal', 'Terbuka', '24 aktif dari 26', '10, 20 soal',
        'Penalaran gambar', 'Dibuat kode', 'Terbuka', '–', '10, 20, 30 soal',
        'Hitung cepat', 'Dibuat kode', 'Terbuka', '–', '10, 20, 30 soal',
        'Tes koran (Kraepelin/Pauli)', 'Dibuat kode', 'Terbuka', '–', '10, 20 lajur',
        'Tes buta warna', 'Dibuat kode', 'Terbuka', '–', '10, 20 pelat',
    ]);
});

it('flags a bank test that has too few active questions for the shortest length', function () {
    Question::factory()->forTest('penalaran-verbal')->count(9)->create();
    Question::factory()->forTest('penalaran-verbal')->inactive()->count(5)->create();
    $this->actingAs(panelUserWith(['View:TestOverview']));

    $component = Livewire::test(TestOverview::class);

    $component->assertSeeTextInOrder(['Penalaran verbal', 'Bank soal', 'Soal kurang', '9 aktif dari 14', 'Penalaran gambar']);
});

it('marks a test that is not open on the site', function () {
    config()->set(testConfigKey('deret-angka').'.status', 'segera');
    $this->actingAs(panelUserWith(['View:TestOverview']));

    $component = Livewire::test(TestOverview::class);

    $component->assertSeeTextInOrder(['Deret angka', 'Dibuat kode', 'Belum dibuka', 'Penalaran verbal']);
});

it('shows the summary on the dashboard instead of the Filament info widget', function () {
    $this->actingAs(panelUserWith(['View:TestOverview']));

    $response = $this->get('/admin');

    $response->assertOk()
        ->assertSeeLivewire(TestOverview::class)
        ->assertDontSeeLivewire(FilamentInfoWidget::class);
});

it('hides the summary without the View:TestOverview permission', function () {
    $this->actingAs(panelUserWith());

    $response = $this->get('/admin');

    $response->assertOk()->assertDontSeeLivewire(TestOverview::class);
});
