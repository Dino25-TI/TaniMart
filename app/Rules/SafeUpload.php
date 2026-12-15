<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class SafeUpload implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$value instanceof UploadedFile || !$value->isValid()) {
            $fail('File tidak valid. Silakan unggah ulang.');
            return;
        }

        $types = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'webp' => 'image/webp', 'pdf' => 'application/pdf', 'txt' => 'text/plain',
        ];
        $extension = strtolower($value->getClientOriginalExtension());
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($value->getRealPath());
        if (!isset($types[$extension]) || $types[$extension] !== $mime) {
            $fail('Isi file harus sesuai dengan format namanya. Gunakan file asli, bukan mengganti ekstensi.');
            return;
        }

        if (str_starts_with($mime, 'image/')) {
            // Bound decoded image size even when the compressed file is small.
            $size = @getimagesize($value->getRealPath());
            if (!$size || $size[0] > 8192 || $size[1] > 8192 || $size[0] * $size[1] > 24000000) {
                $fail('Gambar maksimal 8192 piksel per sisi dan 24 megapiksel. Perkecil gambar lalu unggah ulang.');
            }
        }
    }
}
