<?php

namespace ravensrc\Http\Requests\Admin\Egg;

use ravensrc\Http\Requests\Admin\AdminFormRequest;

class EggImportFormRequest extends AdminFormRequest
{
    public function rules(): array
    {
        $rules = [
            'import_file' => 'bail|required|file|max:1000|mimetypes:application/json,text/plain',
        ];

        if ($this->method() !== 'PUT') {
            $rules['import_to_nest'] = 'bail|nullable|integer|exists:nests,id';
        }

        return $rules;
    }
}
