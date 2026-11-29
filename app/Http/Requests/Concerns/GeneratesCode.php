<?php

namespace App\Http\Requests\Concerns;

use App\Concerns\HasGeneratedCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Fills in the `code` field before validation. A blank or auto-filled code (`code_generated=1`) is
 * generated from the name so it is always unique; a code typed by hand is kept, in upper case.
 *
 * @mixin FormRequest
 */
trait GeneratesCode
{
    /**
     * @param  class-string<Model>  $model  A model using HasGeneratedCode.
     */
    protected function mergeGeneratedCode(string $model, ?Model $current): void
    {
        $code = Str::upper(trim((string) $this->input('code')));
        $generate = ($code === '' || $this->boolean('code_generated')) && filled($this->input('name'));

        /** @var class-string<HasGeneratedCode> $model */
        $this->merge([
            'code' => $generate ? $model::uniqueCodeFor((string) $this->input('name'), $current?->getKey()) : $code,
        ]);
    }
}
