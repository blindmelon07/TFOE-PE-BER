<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesHost;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AnnouncementRequest extends FormRequest
{
    use ResolvesHost;

    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        /** @var Announcement|null $announcement */
        $announcement = $this->route('announcement');

        if ($announcement !== null) {
            return $user->can('manage', $announcement);
        }

        $host = $this->host();

        return $user->can('host', [Announcement::class, $host['level'], $host['chapter_id'], $host['district_id']]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:10000'],
            'is_pinned' => ['boolean'],
            'publish_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:now', ...($this->filled('publish_at') ? ['after:publish_at'] : [])],
            'send_email' => ['boolean'],
            ...$this->hostRules($this->route('announcement') === null),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'body' => 'message',
            'publish_at' => 'publish date',
            'expires_at' => 'expiry date',
            'chapter_id' => 'club',
            'district_id' => 'district',
        ];
    }

    /**
     * Announcement fields ready to save: unchecked boxes become false and a blank publish date means now.
     *
     * @return array<string, mixed>
     */
    public function announcementData(): array
    {
        return [
            'title' => $this->validated('title'),
            'body' => $this->validated('body'),
            'is_pinned' => $this->boolean('is_pinned'),
            'publish_at' => $this->validated('publish_at') ?? now(),
            'expires_at' => $this->validated('expires_at'),
            'send_email' => $this->boolean('send_email'),
        ];
    }
}
