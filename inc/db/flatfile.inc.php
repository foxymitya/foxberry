<?php
/**
 * Blogzilla — инициализация flat-file хранилища ($sql).
 *
 * @package Blogzilla
 * @license GPL-2.0-or-later
 */

require_once databases_directory . '/flatfile.class.php';

$databaseSchema = require databases_directory . '/database.inc.php';

$sql = new FlatFileDB(data_directory . '/db');
$sql->connect();

if (!$sql->db_exists('base')) {
    $sql->createdb('base');
}
$sql->selectdb('base');
$sql->ensureSchema($databaseSchema);
