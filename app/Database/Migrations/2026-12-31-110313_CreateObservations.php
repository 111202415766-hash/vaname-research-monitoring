<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateObservations extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'reactor_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'actual_observation_date' => ['type' => 'DATE'],
            'planned_observation_date' => ['type' => 'DATE', 'null' => true],
            'weight_method' => ['type' => 'ENUM', 'constraint' => ['INDIVIDUAL', 'DIRECT_AVERAGE', 'NOT_AVAILABLE'], 'default' => 'NOT_AVAILABLE'],
            'average_weight' => ['type' => 'DECIMAL', 'constraint' => '12,4', 'null' => true],
            'weight_sample_count' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'length_method' => ['type' => 'ENUM', 'constraint' => ['INDIVIDUAL', 'DIRECT_AVERAGE', 'NOT_AVAILABLE'], 'default' => 'NOT_AVAILABLE'],
            'average_length' => ['type' => 'DECIMAL', 'constraint' => '12,4', 'null' => true],
            'length_sample_count' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'population_status' => ['type' => 'ENUM', 'constraint' => ['MEASURED_POSITIVE', 'MEASURED_ZERO', 'NOT_MEASURED', 'UNAVAILABLE'], 'default' => 'NOT_MEASURED'],
            'population_value' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['reactor_id', 'actual_observation_date']);
        $this->forge->addKey('is_active');
        $this->forge->createTable('observations', true);

        $this->db->query('ALTER TABLE observations ADD CONSTRAINT fk_observations_reactor FOREIGN KEY (reactor_id) REFERENCES reactors(id) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE observations ADD CONSTRAINT fk_observations_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE observations ADD CONSTRAINT fk_observations_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->forge->dropTable('observations', true);
    }
}
