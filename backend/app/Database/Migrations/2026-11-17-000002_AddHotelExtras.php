<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddHotelExtras extends Migration {
    public function up() {
        $this->db->query("CREATE TABLE addons (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,provider_id BIGINT UNSIGNED NOT NULL,name VARCHAR(150) NOT NULL,price DECIMAL(12,2) NOT NULL,description TEXT,active TINYINT NOT NULL DEFAULT 1,FOREIGN KEY(provider_id) REFERENCES providers(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE extra_charges (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,booking_id BIGINT UNSIGNED NOT NULL,author_id BIGINT UNSIGNED NOT NULL,amount DECIMAL(12,2) NOT NULL,reason TEXT NOT NULL,status VARCHAR(30) NOT NULL DEFAULT 'proposed',accepted_at DATETIME NULL,paid_at DATETIME NULL,created_at DATETIME NOT NULL,FOREIGN KEY(booking_id) REFERENCES bookings(id),FOREIGN KEY(author_id) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    public function down() {$this->forge->dropTable('extra_charges',true);$this->forge->dropTable('addons',true);}
}
