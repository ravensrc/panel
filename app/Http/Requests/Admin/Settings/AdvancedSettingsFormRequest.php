<?php

namespace ravensrc\Http\Requests\Admin\Settings;

use ravensrc\Http\Requests\Admin\AdminFormRequest;

class AdvancedSettingsFormRequest extends AdminFormRequest
{
    /**
     * Return all the rules to apply to this request's data.
     */
    public function rules(): array
    {
        return [
            'recaptcha:enabled' => 'required|in:true,false',
            'recaptcha:secret_key' => 'required_if:recaptcha:enabled,true|nullable|string|max:191',
            'recaptcha:website_key' => 'required_if:recaptcha:enabled,true|nullable|string|max:191',
            'ravensrc:guzzle:timeout' => 'required|integer|between:1,60',
            'ravensrc:guzzle:connect_timeout' => 'required|integer|between:1,60',
            'ravensrc:client_features:allocations:enabled' => 'required|in:true,false',
            'ravensrc:client_features:allocations:range_start' => [
                'nullable',
                'required_if:ravensrc:client_features:allocations:enabled,true',
                'integer',
                'between:1024,65535',
            ],
            'ravensrc:client_features:allocations:range_end' => [
                'nullable',
                'required_if:ravensrc:client_features:allocations:enabled,true',
                'integer',
                'between:1024,65535',
                'gt:ravensrc:client_features:allocations:range_start',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'recaptcha:enabled' => 'reCAPTCHA Enabled',
            'recaptcha:secret_key' => 'reCAPTCHA Secret Key',
            'recaptcha:website_key' => 'reCAPTCHA Website Key',
            'ravensrc:guzzle:timeout' => 'HTTP Request Timeout',
            'ravensrc:guzzle:connect_timeout' => 'HTTP Connection Timeout',
            'ravensrc:client_features:allocations:enabled' => 'Auto Create Allocations Enabled',
            'ravensrc:client_features:allocations:range_start' => 'Starting Port',
            'ravensrc:client_features:allocations:range_end' => 'Ending Port',
        ];
    }
}
