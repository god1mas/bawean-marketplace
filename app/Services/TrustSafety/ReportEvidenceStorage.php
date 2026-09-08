<?php

namespace App\Services\TrustSafety;

use App\Models\Report;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ReportEvidenceStorage
{
    public const DISK = 'local';

    /** @return array{disk: string, path: string, original_filename: string, mime_type: string, size: int} */
    public function store(UploadedFile $file, Report $report): array
    {
        $mime = $file->getMimeType();
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
            default => throw new RuntimeException('Format bukti laporan tidak dapat diproses.'),
        };
        $directory = 'report-evidence/'.$report->getKey();
        $filename = Str::uuid().'.'.$extension;
        $path = $directory.'/'.$filename;

        try {
            $stored = $file->storeAs($directory, $filename, self::DISK);
        } catch (\Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);
            throw $exception;
        }

        if ($stored !== $path) {
            Storage::disk(self::DISK)->delete($path);
            throw new RuntimeException('Bukti laporan gagal disimpan.');
        }

        return [
            'disk' => self::DISK,
            'path' => $path,
            'original_filename' => $this->safeDisplayName($file->getClientOriginalName()),
            'mime_type' => $mime,
            'size' => (int) $file->getSize(),
        ];
    }

    /** @param array<int, string> $paths */
    public function delete(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }

    private function safeDisplayName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $name))) ?? '';

        return mb_substr($name !== '' ? $name : 'bukti-laporan', 0, 180);
    }
}
