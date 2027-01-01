<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFeedTransactions extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'reactor_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'feeding_date' => ['type' => 'DATE'],
            'feeding_time' => ['type' => 'TIME', 'null' => true],
            'feed_quantity' => ['type' => 'DECIMAL', 'constraint' => '12,4'],
            'feed_unit' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'note' => ['type' => 'TEXT', 'null' => true],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['reactor_id', 'feeding_date', 'is_active']);
        $this->forge->createTable('feed_transactions', true);

        $this->db->query('ALTER TABLE feed_transactions ADD CONSTRAINT fk_feed_reactor FOREIGN KEY (reactor_id) REFERENCES reactors(id) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE feed_transactions ADD CONSTRAINT fk_feed_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE feed_transactions ADD CONSTRAINT fk_feed_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->forge->dropTable('feed_transactions', true);
    }
}
