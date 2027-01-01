<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNotesToObservations extends Migration
{
    public function up()
    {
        $this->forge->addColumn('observations', [
            'notes' => ['type' => 'TEXT', 'null' => true, 'after' => 'population_value'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('observations', 'notes');
    }
}
