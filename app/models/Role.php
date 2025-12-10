<?php
require_once 'Model.php';

class Role extends Model
{
    protected $table = 'roles';

    public function getAllRoles()
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY id DESC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}
