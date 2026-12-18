<?php

namespace Tests\Unit;

use App\Models\ServiceTicket;
use App\Models\ServiceTicketProduct;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class ServiceTicketProductsTest extends TestCase
{
    public function test_product_summaries_include_every_product(): void
    {
        $ticket = new ServiceTicket;
        $ticket->setRelation('products', new Collection([
            new ServiceTicketProduct(['product_make' => 'MSPL', 'product_model' => 'A1', 'product_capacity' => '10 kVA', 'serial_number' => 'SN-1']),
            new ServiceTicketProduct(['product_make' => 'MSPL', 'product_model' => 'B2', 'product_capacity' => '20 kVA', 'serial_number' => 'SN-2']),
        ]));

        $this->assertSame('MSPL A1 10 kVA; MSPL B2 20 kVA', $ticket->productSummary());
        $this->assertSame('SN-1, SN-2', $ticket->serialSummary());
    }

    public function test_legacy_product_fields_remain_available_without_product_rows(): void
    {
        $ticket = new ServiceTicket([
            'product_make' => 'MSPL',
            'product_model' => 'A1',
            'product_capacity' => '10 kVA',
            'serial_number' => 'SN-1',
        ]);
        $ticket->setRelation('products', new Collection);

        $this->assertSame('MSPL A1 10 kVA', $ticket->productSummary());
        $this->assertSame('SN-1', $ticket->serialSummary());
    }
}
