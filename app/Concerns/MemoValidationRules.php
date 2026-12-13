<?php

namespace App\Concerns;

use App\Support\FileTitle;
use App\Support\PublishTime;
use App\Support\UploadMessages;

/** The rules for saving a memo draft, shared by the store and update requests: the file, its title and when it goes out. */
trait MemoValidationRules
{
    protected function memoRules(bool $fileRequired = true): array
    {
        $file = config('memos.file');

        return [
            'file' => ['bail', $fileRequired ? 'required' : 'nullable', 'file', 'mimes:'.implode(',', $file['mimes']), 'max:'.$file['max_kb']],
            'title' => ['nullable', 'string', 'max:'.FileTitle::MAX_LENGTH],
            'publish_at' => PublishTime::rules(),
            'publish_now' => ['nullable', 'boolean'],
        ];
    }

    protected function memoMessages(): array
    {
        $fileMb = intdiv(config('memos.file.max_kb'), 1024);

        return [
            'file.required' => 'Attach the memo file.',
            'file.file' => 'The memo file must be a valid file.',
            'file.mimes' => 'The file must be a PDF, Word document or picture (pdf, doc, docx, jpg, png).',
            'file.max' => "The file must not be larger than {$fileMb} MB.",
            'file.uploaded' => UploadMessages::failed($fileMb),
            'title.max' => 'The title can be up to '.FileTitle::MAX_LENGTH.' characters.',
            'publish_at.date_format' => 'Choose a date and a time.',
        ];
    }
}
