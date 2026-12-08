<?php

namespace App\Filament\Resources\Questions\Schemas;

use App\Filament\Resources\Questions\QuestionResource;
use App\Models\Question;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class QuestionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Soal')
                    ->schema([
                        Select::make('test')
                            ->label('Tes')
                            ->options(QuestionResource::testOptions())
                            ->required(),
                        Textarea::make('body')
                            ->label('Isi soal')
                            ->helperText('Akhiri bagian yang dikosongkan dengan "…", misalnya Sinonim kata CERMAT adalah … atau DOKTER : RUMAH SAKIT = GURU : …')
                            ->rows(2)
                            ->required(),
                    ]),
                Section::make('Pilihan jawaban')
                    ->schema([
                        Grid::make(count(Question::OPTION_KEYS))
                            ->schema(array_map(
                                fn (string $key): TextInput => TextInput::make("options.{$key}")
                                    ->label($key)
                                    ->maxLength(255)
                                    ->required(),
                                Question::OPTION_KEYS,
                            )),
                        Radio::make('answer')
                            ->label('Kunci jawaban')
                            ->options(array_combine(Question::OPTION_KEYS, Question::OPTION_KEYS))
                            ->inline()
                            ->required(),
                    ]),
                Section::make('Pembahasan')
                    ->schema([
                        Textarea::make('explanation')
                            ->label('Pembahasan')
                            ->helperText('Ditampilkan ke pengunjung setelah mereka mengirim jawaban.')
                            ->rows(3)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Tampilkan di tes')
                            ->default(true),
                    ]),
            ])
            ->columns(1);
    }
}
