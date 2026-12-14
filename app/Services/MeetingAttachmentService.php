<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Meeting;
use App\Models\MeetingAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MeetingAttachmentService
{
    public const int MAX_FILE_SIZE_BYTES = 3 * 1024 * 1024; // 3 MB

    public const int MAX_FILES_PER_MEETING = 10;

    /**
     * @var list<string>
     */
    public const array ALLOWED_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'webp',
        'pdf',
        'doc', 'docx', 'xls', 'xlsx',
    ];

    public function upload(Meeting $meeting, UploadedFile $file, User $actor): MeetingAttachment
    {
        if ($meeting->attachments()->count() >= self::MAX_FILES_PER_MEETING) {
            throw ValidationException::withMessages([
                'file' => 'Maksimal '.self::MAX_FILES_PER_MEETING.' lampiran per pertemuan.',
            ]);
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_FILE_SIZE_BYTES) {
            throw ValidationException::withMessages([
                'file' => 'Ukuran file maksimal 3 MB.',
            ]);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'file' => 'Tipe file tidak diizinkan.',
            ]);
        }

        $disk = 'private';
        $directory = "meeting-attachments/{$meeting->uid}";
        $filename = Str::ulid().'.'.$extension;
        $path = "{$directory}/{$filename}";

        $contents = $this->maybeCompressImage($file, $extension);
        if ($contents !== null) {
            Storage::disk($disk)->put($path, $contents);
            $finalSize = strlen($contents);
        } else {
            Storage::disk($disk)->putFileAs($directory, $file, $filename);
            $finalSize = $size;
        }

        $attachment = MeetingAttachment::create([
            'meeting_id' => $meeting->getKey(),
            'uploaded_by' => $actor->getKey(),
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $finalSize,
        ]);

        AuditLog::create([
            'meeting_id' => $meeting->getKey(),
            'user_id' => $actor->getKey(),
            'action' => AuditAction::AttachmentUploaded,
            'meta' => [
                'attachment_uid' => $attachment->uid,
                'original_name' => $attachment->original_name,
                'size_bytes' => $attachment->size_bytes,
            ],
        ]);

        return $attachment;
    }

    public function delete(MeetingAttachment $attachment, User $actor): void
    {
        Storage::disk($attachment->disk)->delete($attachment->path);

        AuditLog::create([
            'meeting_id' => $attachment->meeting_id,
            'user_id' => $actor->getKey(),
            'action' => AuditAction::AttachmentDeleted,
            'meta' => [
                'attachment_uid' => $attachment->uid,
                'original_name' => $attachment->original_name,
            ],
        ]);

        $attachment->delete();
    }

    private function maybeCompressImage(UploadedFile $file, string $extension): ?string
    {
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $raw = file_get_contents($file->getRealPath());
        if ($raw === false) {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            return null;
        }

        ob_start();
        match ($extension) {
            'png' => imagepng($image, null, 6),
            'webp' => function_exists('imagewebp') ? imagewebp($image, null, 80) : imagejpeg($image, null, 80),
            default => imagejpeg($image, null, 80),
        };
        $compressed = ob_get_clean();
        imagedestroy($image);

        if (! is_string($compressed) || $compressed === '') {
            return null;
        }

        return strlen($compressed) < strlen($raw) ? $compressed : $raw;
    }
}
