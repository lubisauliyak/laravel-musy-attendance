<?php

namespace App\Services;

use App\Models\Participant;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class QrCardService
{
    public const int DEFAULT_BATCH_SIZE = 100;

    private const int MAX_BASENAME_LENGTH = 150;

    /**
     * Generate raw PNG binary for a participant's plain QR code.
     */
    public function generatePng(Participant $participant): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => false,
            'scale' => 8,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($participant->member_code);
    }

    /**
     * Build sanitized filename in the format grup_dapukan_nama.png.
     */
    public function buildFilename(Participant $participant): string
    {
        $groupName = $this->sanitizeSegment($participant->group?->name ?? 'grup');
        $positionName = $this->sanitizeSegment($participant->position?->name ?? 'dapukan');
        $participantName = $this->sanitizeSegment($participant->name);

        $base = trim("{$groupName}_{$positionName}_{$participantName}", '_');
        $base = mb_substr($base, 0, self::MAX_BASENAME_LENGTH);
        $base = rtrim($base, '_');

        if ($base === '') {
            $base = 'peserta';
        }

        return "{$base}.png";
    }

    /**
     * Resolve filename collisions in a batch by appending _2, _3, etc.
     *
     * @param  Collection<int, Participant>  $participants
     * @return array{
     *     files: list<array{participant: Participant, filename: string}>,
     *     conflicts: list<array{member_code: string, original_name: string, resolved_name: string}>
     * }
     */
    public function resolveBatchFilenames(Collection $participants): array
    {
        $usedCounts = [];
        $files = [];
        $conflicts = [];

        foreach ($participants as $participant) {
            $original = $this->buildFilename($participant);
            $key = mb_strtolower($original);

            if (! isset($usedCounts[$key])) {
                $usedCounts[$key] = 1;
                $resolved = $original;
            } else {
                $usedCounts[$key]++;
                $base = pathinfo($original, PATHINFO_FILENAME);
                $resolved = "{$base}_{$usedCounts[$key]}.png";

                $conflicts[] = [
                    'member_code' => $participant->member_code,
                    'original_name' => $original,
                    'resolved_name' => $resolved,
                ];
            }

            $files[] = [
                'participant' => $participant,
                'filename' => $resolved,
            ];
        }

        return [
            'files' => $files,
            'conflicts' => $conflicts,
        ];
    }

    /**
     * Split participants into batches safe for shared hosting.
     *
     * @param  Collection<int, Participant>  $participants
     * @return Collection<int, Collection<int, Participant>>
     */
    public function chunkParticipants(Collection $participants, int $batchSize = self::DEFAULT_BATCH_SIZE): Collection
    {
        return $participants->chunk(max(1, $batchSize))->values();
    }

    /**
     * Create a temporary ZIP archive containing plain QR PNGs for a batch.
     *
     * @param  Collection<int, Participant>  $participants
     * @return array{
     *     path: string,
     *     filename: string,
     *     conflicts: list<array{member_code: string, original_name: string, resolved_name: string}>
     * }
     */
    public function createZipBatch(Collection $participants): array
    {
        $participants->loadMissing(['group', 'position']);

        $resolved = $this->resolveBatchFilenames($participants);
        $tempDir = storage_path('app/private/tmp');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $zipFilename = 'qr-peserta-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.zip';
        $zipPath = $tempDir.DIRECTORY_SEPARATOR.$zipFilename;

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Gagal membuat arsip ZIP: {$zipPath}");
        }

        try {
            foreach ($resolved['files'] as $entry) {
                $png = $this->generatePng($entry['participant']);
                $zip->addFromString($entry['filename'], $png);
            }
        } finally {
            $zip->close();
        }

        return [
            'path' => $zipPath,
            'filename' => $zipFilename,
            'conflicts' => $resolved['conflicts'],
        ];
    }

    private function sanitizeSegment(string $value): string
    {
        $cleaned = preg_replace('/[\\\\\/:\*\?"<>\|]+/u', '', $value) ?? '';
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', '', $cleaned) ?? '';
        $cleaned = preg_replace('/\s+/u', '_', trim($cleaned)) ?? '';
        $cleaned = preg_replace('/_+/u', '_', $cleaned) ?? '';

        return trim($cleaned, '_');
    }
}
