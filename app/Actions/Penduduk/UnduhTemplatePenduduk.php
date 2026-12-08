<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Models\Penduduk;
use App\Models\User;
use App\Services\Penduduk\PendudukSpreadsheet;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Rap2hpoutre\FastExcel\FastExcel;
use Rap2hpoutre\FastExcel\SheetCollection;

final readonly class UnduhTemplatePenduduk
{
    public function __construct(private PendudukSpreadsheet $spreadsheet) {}

    public function handle(User $actor): string
    {
        Gate::forUser($actor)->authorize('create', Penduduk::class);

        $disk = Storage::disk('local');
        $directory = 'penduduk/downloads';
        $disk->makeDirectory($directory);
        $relativePath = $directory.'/template-penduduk-'.Str::random(24).'.xlsx';

        $sheets = new SheetCollection([
            'Penduduk' => collect([$this->spreadsheet->exampleRow()]),
            'Petunjuk' => collect($this->spreadsheet->instructions()),
        ]);

        (new FastExcel($sheets))
            ->stringValues()
            ->escapeFormulas()
            ->export($disk->path($relativePath));

        return $disk->path($relativePath);
    }
}
