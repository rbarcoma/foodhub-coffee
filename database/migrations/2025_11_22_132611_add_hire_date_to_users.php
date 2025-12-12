<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddHireDateToUsers extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('users', 'hire_date')) {
        Schema::table('users', function (Blueprint $table) {
            $table->date('hire_date')->nullable()->after('avatar');
        });
    }
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('hire_date');
        });
    }
}
