<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSamplingWarningThresholdToResearch extends Migration
{
    public function up()
    {
        $this->forge->addColumn('research', [
            'sampling_warning_threshold_percent' => [
                'type' => 'DECIMAL',
                'constraint' => '5,2',
                'null' => true,
                'after' => 'start_date',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('research', 'sampling_warning_threshold_percent');
    }
}
