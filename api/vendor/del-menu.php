<?php
if (!isset($db, $vendor)) {
    header("Location: ./?page=menu");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    $db->save('menu', ['aktif' => 0], ['menu_id' => $id, 'penjual_id' => $vendor['penjual_id']]);
    js_redirect('./?page=menu&pesan=hapus');
}
js_redirect('./?page=menu');
