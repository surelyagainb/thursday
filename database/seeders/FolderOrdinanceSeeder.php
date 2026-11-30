<?php

namespace Database\Seeders;

use App\Models\Ordinance;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Imports local ordinance PDFs as pending-effectivity records until their metadata is verified. */
class FolderOrdinanceSeeder extends Seeder
{
    public function run(): void
    {
        $directory = base_path('Ordinances');
        $metadataPendingSuffixes = [' (Metadata Pending)', ' (Metadata Missing)'];
        $knownTitles = [
            'DIGITAL-INFORMATION-ORDINANCE.pdf' => 'Digital Information Ordinance',
        ];

        if (! File::isDirectory($directory)) {
            throw new RuntimeException("Ordinance PDF folder is missing: {$directory}");
        }

        $files = collect(File::files($directory))
            ->filter(fn ($file) => strtolower($file->getExtension()) === 'pdf')
            ->sortBy(fn ($file) => strtolower($file->getFilename()))
            ->values();

        if ($files->isEmpty()) {
            throw new RuntimeException("No PDF files found in the ordinance folder: {$directory}");
        }

        foreach ($files as $file) {
            $filename = $file->getFilename();
            $stem = pathinfo($filename, PATHINFO_FILENAME);
            $numberSuffix = preg_replace('/^ordinance[\s_.-]*no\.?[\s_.-]*/i', '', $stem);
            $numberSuffix = trim($numberSuffix, " \t\n\r\0\x0B._-");

            if ($numberSuffix === '') {
                throw new RuntimeException("Unable to derive an ordinance number from filename: {$filename}");
            }

            $sourcePath = $file->getRealPath();
            if ($sourcePath === false) {
                throw new RuntimeException("Unable to resolve ordinance PDF path: {$filename}");
            }

            $filePath = 'ordinance-files/'.$filename;
            if (! Storage::disk('local')->put($filePath, File::get($sourcePath))) {
                throw new RuntimeException("Unable to copy ordinance PDF into local storage: {$filePath}");
            }

            $candidateNumber = 'Ordinance No. '.$numberSuffix;
            $number = strlen($candidateNumber) <= 40 ? $candidateNumber : null;
            $ordinance = Ordinance::query()
                ->where('file_path', $filePath)
                ->first();

            if (! $ordinance && $number !== null) {
                $ordinance = Ordinance::firstOrNew(['number' => $number]);
            }

            $ordinance ??= new Ordinance();
            $ordinance->number = $number;

            if (! $ordinance->exists) {
                $ordinance->fill([
                    'title' => $knownTitles[$filename] ?? ($number ?? $stem),
                    'category' => 'other',
                    'status' => 'Pending effectivity',
                    'version' => 'v1',
                    'enacted_on' => null,
                    'keywords' => [],
                    'summary' => 'Imported from the project Ordinances folder. Verify the official title, category, and keywords before activating this record for recommendations.',
                    'sections' => [],
                ]);
            } else {
                foreach ($metadataPendingSuffixes as $suffix) {
                    if (str_ends_with($ordinance->title, $suffix)) {
                        $ordinance->title = isset($knownTitles[$filename])
                            ? $knownTitles[$filename]
                            : substr($ordinance->title, 0, -strlen($suffix));
                        break;
                    }
                }
            }

            $ordinance->file_path = $filePath;
            $ordinance->file_name = $filename;
            $ordinance->save();
        }
    }
}
