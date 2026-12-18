<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_ticket_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('product_make')->nullable();
            $table->string('product_model')->nullable();
            $table->string('product_capacity', 60)->nullable();
            $table->string('serial_number')->nullable()->index();
            $table->timestamps();

            $table->index(['service_ticket_id', 'id']);
        });

        DB::table('service_tickets')
            ->select('id', 'product_make', 'product_model', 'product_capacity', 'serial_number', 'created_at', 'updated_at')
            ->orderBy('id')
            ->chunkById(500, function ($tickets): void {
                foreach ($tickets as $ticket) {
                    $product = [
                        'product_make' => $ticket->product_make,
                        'product_model' => $ticket->product_model,
                        'product_capacity' => $ticket->product_capacity,
                        'serial_number' => $ticket->serial_number,
                    ];

                    if (! array_filter($product, static fn ($value) => $value !== null && $value !== '')) {
                        continue;
                    }

                    DB::table('service_ticket_products')->insert($product + [
                        'service_ticket_id' => $ticket->id,
                        'created_at' => $ticket->created_at,
                        'updated_at' => $ticket->updated_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_ticket_products');
    }
};
