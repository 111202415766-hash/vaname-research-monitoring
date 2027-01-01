<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSamples extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'observation_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sample_code' => ['type' => 'VARCHAR', 'constraint' => 100],
            'individual_weight' => ['type' => 'DECIMAL', 'constraint' => '12,4', 'null' => true],
            'individual_length' => ['type' => 'DECIMAL', 'constraint' => '12,4', 'null' => true],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['observation_id', 'sample_code']);
        $this->forge->addKey(['observation_id', 'is_active']);
        $this->forge->createTable('samples', true);

        $this->db->query('ALTER TABLE samples ADD CONSTRAINT fk_samples_observation FOREIGN KEY (observation_id) REFERENCES observations(id) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE samples ADD CONSTRAINT fk_samples_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE samples ADD CONSTRAINT fk_samples_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->forge->dropTable('samples', true);
    }
}
