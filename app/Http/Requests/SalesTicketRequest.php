<?php

namespace App\Http\Requests;

/**
 * Validation for the public (no-login) sales-team service request form.
 * Identical to TicketRequest but with all internal fields enabled.
 */
class SalesTicketRequest extends TicketRequest
{
    public function rules(): array
    {
        return self::fieldRules(true);
    }
}