<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddAccountPhoto extends Migration {
    public function up() {$this->db->query('ALTER TABLE users ADD photo TEXT NULL');}
    public function down() {$this->db->query('ALTER TABLE users DROP COLUMN photo');}
}
