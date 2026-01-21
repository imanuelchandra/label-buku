<?php
/**
 * Plugin Name: Label Buku
 * Plugin URI: -
 * Description: Plugin label buku warna sesuai tipe koleksi
 * Version: 1.0.0
 * Author: Arie Nugraha, Plugin label buku berwarna Imanuel Chandra Lefta, ST
 * Author URI: -
 */
use SLiMS\Plugins;

$plugin = Plugins::getInstance();

Plugins::getInstance()->registerAutoload(__DIR__);
Plugins::menu('bibliography', 'Label Buku', __DIR__ . '/pages/label_print.php');