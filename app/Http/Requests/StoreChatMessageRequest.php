<?php

namespace App\Http\Requests;

use App\Services\ChatService;
use Illuminate\Foundation\Http\FormRequest;

class StoreChatMessageRequest extends FormRequest
{
    // Who may chat is decided by the route's role middleware and the controller, before this runs.
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:'.ChatService::MAX_LENGTH],
        ];
    }

    public function attributes(): array
    {
        return ['body' => 'message'];
    }
}
