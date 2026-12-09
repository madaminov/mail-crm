<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UpdateSiteRequest extends StoreSiteRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('site'));
    }

    protected function uniqueDomain(): Unique
    {
        return Rule::unique('sites', 'domain')->ignore($this->route('site'));
    }
}
