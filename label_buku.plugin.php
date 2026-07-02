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

//Plugins::getInstance()->registerAutoload(__DIR__);

$path =  __DIR__ . '/pages/label_print.php';
 // Make default group menu
Plugins::group('Kelengkapan Bahan Pustaka', function() use($path) {
            // Scan all file inside module directory as menu
Plugins::menu('bibliography', 'Label Buku', $path);
});