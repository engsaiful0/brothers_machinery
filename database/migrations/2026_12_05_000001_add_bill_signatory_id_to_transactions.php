<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Employee printed as the company signatory ("Best Regards") on the bill / quotation.
            // Null = fall back to the user who created the sale.
            $table->unsignedInteger('bill_signatory_id')->nullable();
        });
    }

    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('bill_signatory_id');
        });
    }
};
