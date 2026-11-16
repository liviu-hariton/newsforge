<?php

declare(strict_types=1);

namespace App\Modules\Media\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class MediaUploadRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,avif,gif', 'max:40960', 'dimensions:min_width=200,min_height=200,max_width=12000,max_height=12000'],
            'is_private' => ['boolean'],
        ];
    }
}
