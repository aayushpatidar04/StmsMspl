<?php

namespace App\Http\Requests;

use App\Support\Settings;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for both the public service request form and internal ticket registration.
 */
class TicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => is_string($v) ? trim(preg_replace('/\s+/', ' ', $v)) : $v;
        $products = $this->input('products');
        if (! is_array($products)) {
            $products = [];
        }
        if (! $products && collect(['product_make', 'product_model', 'product_capacity', 'serial_number'])
            ->contains(fn ($key) => filled($this->input($key)))) {
            $products[] = [
                'product_make' => $this->input('product_make'),
                'product_model' => $this->input('product_model'),
                'product_capacity' => $this->input('product_capacity'),
                'serial_number' => $this->input('serial_number'),
            ];
        }
        $products = array_map(
            fn ($product) => is_array($product) ? array_map($clean, $product) : $product,
            $products,
        );
        $contactNumber = $this->input('contact_number');

        $this->merge([
            'contact_number' => is_string($contactNumber) && $contactNumber !== '' ? preg_replace('/[^\d+]/', '', $contactNumber) : $contactNumber,
            'customer_name' => $clean($this->input('customer_name')),
            'serial_number' => $clean($this->input('serial_number')),
            'products' => $products,
        ]);
    }

    public static function fieldRules(bool $internal): array
    {
        $kb = (int) Settings::get('max_upload_mb', 10) * 1024;

        return [
            'customer_name' => 'required|string|max:200',
            'contact_person' => 'required|string|max:150',
            'contact_number' => ['required', 'regex:/^\+?\d{10,13}$/'],
            'contact_email' => 'required|email:rfc|max:150',
            'site_address' => 'required|string|max:1000',
            'city' => 'nullable|string|max:100',
            'pin_code' => ['required', 'regex:/^\d{6}$/'],
            'branch_id' => 'required|exists:branches,id',
            'product_make' => 'nullable|string|max:100',
            'product_model' => 'nullable|string|max:100',
            'product_capacity' => 'nullable|string|max:60',
            'serial_number' => 'nullable|string|max:100',
            'problem_description' => 'required|string|max:5000',
            'source_id' => 'nullable|exists:lookups,id',
            'salesperson_id' => 'nullable|exists:salespersons,id',
            'requester_name' => 'nullable|string|max:150',
            'requester_email' => 'nullable|email:rfc|max:150',
            'principal_ref' => 'nullable|string|max:100',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => "file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,txt,eml,msg|max:{$kb}",
        ] + self::productRules() + ($internal ? [
            'category_id' => 'nullable|exists:lookups,id',
            'priority_id' => 'nullable|exists:lookups,id',
            'coverage_id' => 'nullable|exists:lookups,id',
            'received_at' => 'nullable|date|before_or_equal:now',
            'extra_recipients' => 'nullable|string|max:1000',
            'extra_fields' => 'nullable|array',
            'extra_fields.*' => 'nullable|string|max:500',
            'pm_due_date' => 'nullable|date',
        ] : [
            'website' => 'prohibited', // honeypot
        ]);
    }

    public static function productRules(): array
    {
        return [
            'products' => 'nullable|array',
            'products.*' => 'array:product_make,product_model,product_capacity,serial_number',
            'products.*.product_make' => 'nullable|string|max:100',
            'products.*.product_model' => 'nullable|string|max:100',
            'products.*.product_capacity' => 'nullable|string|max:60',
            'products.*.serial_number' => 'nullable|string|max:100',
        ];
    }

    public function rules(): array
    {
        return self::fieldRules($this->user() !== null);
    }

    public function messages(): array
    {
        return [
            'contact_number.regex' => 'Enter a valid mobile number (10 digits, optionally with country code).',
            'pin_code.regex' => 'PIN code must be 6 digits.',
            'website.prohibited' => 'Submission rejected.',
        ];
    }
}
