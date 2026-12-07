<?php
/**
 * Copyright (C) 2007,2008  Arie Nugraha (dicarve@yahoo.com)
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301  USA
 *
 */

/* Bibliography label printing */

// key to authenticate
defined('INDEX_AUTH') OR die('Direct access not allowed!');

// IP based access limitation
require LIB . 'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-bibliography');
// start the session
require SB . 'admin/default/session.inc.php';
require SIMBIO . 'simbio_GUI/table/simbio_table.inc.php';
require SIMBIO . 'simbio_GUI/form_maker/simbio_form_table_AJAX.inc.php';
require SIMBIO . 'simbio_GUI/paging/simbio_paging.inc.php';
require SIMBIO . 'simbio_DB/datagrid/simbio_dbgrid.inc.php';

function httpQuery($query = [])
{
    return http_build_query(array_unique(array_merge($_GET, $query)));
}

// privileges checking
$can_read = utility::havePrivilege('bibliography', 'r');

if (!$can_read) {
    die('<div class="errorBox">' . __('You are not authorized to view this section') . '</div>');
}

$max_print = 50;
$print_count_item = 0;
$print_count_biblio = 0;

/* RECORD OPERATION */
if (isset($_POST['itemID']) AND !empty($_POST['itemID']) AND isset($_POST['itemAction'])) {
    if (!$can_read) {
        die();
    }
    if (!is_array($_POST['itemID'])) {
        // make an array
        $_POST['itemID'] = array($_POST['itemID']);
    }
    /* LABEL SESSION ADDING PROCESS */
    $print_count = 0;
    if (isset($_SESSION['labels']['biblio'])) {
        $print_count_biblio = count($_SESSION['labels']['biblio']);
    }
    if (isset($_SESSION['labels']['item'])) {
        $print_count_item = count($_SESSION['labels']['item']);
    }
    // loop array
    foreach ($_POST['itemID'] as $itemID) {
        if ($print_count == $max_print) {
            $limit_reach = true;
            break;
        }
        if (stripos($itemID, 'b', 0) !== false) {
            // Biblio ID
            $biblioID = str_ireplace('b', '', $itemID);
            if (isset($_SESSION['labels']['biblio'][$biblioID])) {
                continue;
            }
            $_SESSION['labels']['biblio'][$biblioID] = $biblioID;
            $print_count_biblio++;
        } else {
            // Item ID
            $itemID = (integer)$itemID;
            if (isset($_SESSION['labels']['item'][$itemID])) {
                continue;
            }
            $_SESSION['labels']['item'][$itemID] = $itemID;
            $print_count_item++;
            $print_count++;
        }
    }
    $print_count = $print_count_item + $print_count_biblio;
    echo '<script type="text/javascript">top.$(\'#queueCount\').html(\''.$print_count.'\');</script>';
    if (isset($limit_reach)) {
        $msg = str_replace('{max_print}', $max_print, __('Selected items NOT ADDED to print queue. Only {max_print} can be printed at once'));
        utility::jsToastr('Labels Printing', $msg, 'warning');
    } else {
        // update print queue count object
        utility::jsToastr('Labels Printing', __('Selected items added to print queue'), 'success');
    }
    exit();
}

// clean print queue
if (isset($_GET['action']) AND $_GET['action'] == 'clear') {
    utility::jsToastr('Labels Printing', __('Print queue cleared!'), 'success');
    echo '<script type="text/javascript">top.$(\'#queueCount\').html(\'0\');</script>';
    unset($_SESSION['labels']);
    exit();
}

// on print action
if (isset($_GET['action']) AND $_GET['action'] == 'print') {
    // check if label session array is available
    if (!isset($_SESSION['labels']['item']) && !isset($_SESSION['labels']['biblio'])) {
        utility::jsToastr('Labels Printing', __('There is no data to print!'), 'error');
        die();
    }

    // concat item ID
    $item_ids = '';
    if (isset($_SESSION['labels']['item'])) {
        foreach ($_SESSION['labels']['item'] as $id) {
            $item_ids .= $id.',';
        }
    }
    // concat biblio ID
    $biblio_ids = '';
    if (isset($_SESSION['labels']['biblio'])) {
        foreach ($_SESSION['labels']['biblio'] as $id) {
            $biblio_ids .= $id.',';
        }
    }
    // strip the last comma
    $item_ids = substr_replace($item_ids, '', -1);
    $biblio_ids = substr_replace($biblio_ids, '', -1);

    // SQL criteria
    if ($item_ids) {
        $criteria = "i.item_id IN($item_ids)";
    }
    if ($biblio_ids) {
        $criteria = "b.biblio_id IN($biblio_ids)";
    }
    if ($item_ids && $biblio_ids) {
        $criteria = "i.item_id IN($item_ids) OR b.biblio_id IN($biblio_ids)";
    }

    // send query to database
    $biblio_q = $dbs->query('SELECT IF(i.call_number<>\'\', i.call_number, b.call_number), mst.coll_type_name, mst.coll_type_id FROM biblio AS b LEFT JOIN item AS i ON b.biblio_id=i.biblio_id LEFT JOIN mst_coll_type AS mst ON i.coll_type_id= mst.coll_type_id  WHERE '.$criteria);
    // echo 'SELECT IF(i.call_number!=\'\', i.call_number, b.call_number) FROM biblio AS b LEFT JOIN item AS i ON b.biblio_id=i.biblio_id WHERE '.$criteria;
    $label_data_array = array();
    $label_data_item = array();
    while ($biblio_d = $biblio_q->fetch_row()) {
      if ($biblio_d[0]) { 
        $label_data_array[] = array($biblio_d[0], $biblio_d[1], $biblio_d[2]); 
      }
    }


    // include printed settings configuration file
    include SB.'admin'.DS.'admin_template'.DS.'printed_settings.inc.php';
    // check for custom template settings
    $custom_settings = SB.'admin'.DS.$sysconf['admin_template']['dir'].DS.$sysconf['template']['theme'].DS.'printed_settings.inc.php';
    if (file_exists($custom_settings)) {
      include $custom_settings;
    }

    // label print settings
    /* measurement in cm */
    $sysconf['print']['label']['page_margin'] = 0.2;
    $sysconf['print']['label']['items_per_row'] = 3;
    $sysconf['print']['label']['items_margin'] = 0.05;
    $sysconf['print']['label']['box_width'] = 5;
    $sysconf['print']['label']['box_height'] = 3;
    $sysconf['print']['label']['include_header_text'] = 1; // change to 0 if dont want to use header in each label
    $sysconf['print']['label']['header_text'] = ''; // keep empty if you want to use Library Name as a header text
    $sysconf['print']['label']['fonts'] = "Arial, Verdana, Helvetica, 'Trebuchet MS'";
    $sysconf['print']['label']['font_size'] = 8;
    $sysconf['print']['label']['border_size'] = 1; // in pixels

	  // load print settings from database to override value from printed_settings file
    loadPrintSettings($dbs, 'label');

    // chunk label array
    $chunked_label_arrays = array_chunk($label_data_array, $sysconf['print']['label']['items_per_row']);
    //var_dump($chunked_label_arrays);
    // create html ouput of images
    $html_str = '<!DOCTYPE html>'."\n";
    $html_str .= '<html xmlns="http://www.w3.org/1999/xhtml"><head><title>Document Label Print Result</title>'."\n";
    $html_str .= '<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />';
    $html_str .= '<meta http-equiv="Pragma" content="no-cache" /><meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, post-check=0, pre-check=0" /><meta http-equiv="Expires" content="Sat, 26 Jul 1997 05:00:00 GMT" />';
    $html_str .= '<style type="text/css">'."\n";
    $html_str .= 'body { padding: 0; margin: 1cm; font-family: '.$sysconf['print']['label']['fonts'].'; font-size: '.$sysconf['print']['label']['font_size'].'pt; background: #fff; }'."\n";
    $html_str .= '.labelStyle { width: '.$sysconf['print']['label']['box_width'].'cm; height: '.$sysconf['print']['label']['box_height'].'cm; text-align: center; margin: '.$sysconf['print']['label']['items_margin'].'cm; padding: 0; border: '.$sysconf['print']['label']['border_size'].'px solid #000000; }'."\n";
    $html_str .= '.labelHeaderStyle { background-color: #000080; color: #ffffff; font-weight: bold; padding: 5px; margin-bottom: 5px; }'."\n";
    $html_str .= '</style>'."\n";
    $html_str .= '</head>'."\n";
    $html_str .= '<body>'."\n";
    $html_str .= '<a href="#" onclick="window.print()">' . __('Print Again') . '</a>'."\n";
    $html_str .= '<table style="margin: 0; padding: 0;" cellspacing="0" cellpadding="0">'."\n";
    // loop the chunked arrays to row
 
    foreach ($chunked_label_arrays as $label_data) {
        $html_str .= '<tr>'."\n";
        foreach ($label_data as $label) {
            //var_dump($label);
            $html_str .= '<td valign="top">';
            $html_str .= '<div class="labelStyle" valign="top">';
            if ($sysconf['print']['label']['include_header_text']) { $html_str .= '<div class="labelHeaderStyle">'.($sysconf['print']['label']['header_text']?$sysconf['print']['label']['header_text']:$sysconf['library_name']." ".$sysconf['library_subname']).'</div>'; }
            // explode label data by space except callnumber
            $sliced_label = preg_split('/((?<=\w)\s+(?=\D))|((?<=\D)\s+(?=\d))/m',$label[0]);
            //var_dump($sliced_label);
            // $labell = preg_replace('!\s+!', ' ', $label[0]);
            // $labell = trim($label[0]);
            // $sliced_label = explode(" ", $labell);
            //foreach ($sliced_label as $slice_label_item) {

                // $html_str .= '<div style="font-size: 11pt; font-weight: bold; margin-bottom: 0.5px;">'.$sliced_label[0] ?? ' '.'<br /></div>';
                // $html_str .= '<div style="font-size: 11pt; font-weight: bold; margin-bottom: 0.5px;">'.$sliced_label[1] ?? ' '.'<br /></div>';
                // $html_str .= '<div style="font-size: 11pt; font-weight: bold; margin-bottom: 0.5px;">'.$sliced_label[2] ?? ' '.'<br /></div>';

              if(!empty($sliced_label[0])){
               $html_str .= '<div style="font-size: 11pt; font-weight: bold; margin-top: 9px; margin-bottom: 0.5px;">'.$sliced_label[0].'<br /></div>';
              }
              if(!empty($sliced_label[1])){
               $html_str .= '<div style="font-size: 11pt; font-weight: bold; margin-bottom: 0.5px;">'.$sliced_label[1].'<br /></div>';
              }else{
                $html_str .= '<div style="font-size: 11pt; font-weight: bold; margin-bottom: 0.5px;">-<br /></div>';
              }
              if(!empty($sliced_label[2])){
                $html_str .= '<div style="font-size: 11pt; font-weight: bold; margin-bottom: 9px;">'.$sliced_label[2].'<br /></div>';
              }

                
            //}
            if ($label[1] == "Buku Acara") {
                $bg_color = '#008000';
                $border_color = '#00008B';

            } elseif ($label[1] == "Buku Teks") {
                $bg_color = '#008000';
                $border_color = '#8FBC8F';
            } elseif($label[1] == "Bunga Rampai (Book Chapter)") {
                $bg_color = '#FFD700';
                $border_color = '#FF0000';
            } elseif($label[1] == "Diktat Kuliah"){
                $bg_color = '#008000';
                $border_color = '#98FB98';
            } elseif($label[1] == "Fiksi"){
                $bg_color = '#87CEEB';
                $border_color = '#AFEEEE';
            }elseif($label[1] == "Jurnal"){
                $bg_color = '#800000';
                $border_color = '#CD853F';
            }elseif($label[1] == "Majalah"){
                $bg_color = '#800000';
                $border_color = '#D2691E';
            }elseif($label[1] == "Modul Ajar"){
                $bg_color = '#008000';
                $border_color = '#00FF00';
            }elseif($label[1] == "Monograf"){
                $bg_color = '#008000';
                $border_color = '#00FA9A';
            }elseif($label[1] == "Prosiding"){
                $bg_color = '#FFD700';
                $border_color = '#FF8C00';
            }elseif($label[1] == "Referensi Bibliografi"){
                $bg_color = '#FFD700';
                $border_color = '#FF7F50';
            }elseif($label[1] == "Referensi Biografi"){
                $bg_color = '#FFD700';
                $border_color = '#E9967A';
            }elseif($label[1] == "Referensi Direktori"){
                $bg_color = '#FFD700';
                $border_color = '#F08080';
            }elseif($label[1] == "Referensi Ensiklopedia"){
                $bg_color = '#FFD700';
                $border_color = '#CD5C5C';
            }elseif($label[1] == "Referensi Geografi"){
                $bg_color = '#FFD700';
                $border_color = '#A52A2A';
            }elseif($label[1] == "Referensi Handbook"){
                $bg_color = '#FFD700';
                $border_color = '#DC143C';
            }elseif($label[1] == "Referensi Indeks"){
                $bg_color = '#FFD700';
                $border_color = '#B22222';
            }elseif($label[1] == "Referensi Kamus"){
                $bg_color = '#FFD700';
                $border_color = '#FF6347';
            }elseif($label[1] == "Referensi Pedoman"){
                $bg_color = '#FFD700';
                $border_color = '#FF4500';
            }elseif($label[1] == "Referensi Umum"){
                $bg_color = '#FFD700';
                $border_color = '#FF0000';
            }elseif($label[1] == "Skripsi"){
                $bg_color = '#FFD700';
                $border_color = '#8B0000';
            }elseif($label[1] == "Kultural"){
                $bg_color = '#1E90FF';
                $border_color = '#6495ED';
            }elseif($label[1] == "Renungan Harian"){
                $bg_color = '#008000';
                $border_color = '#800080';
            }elseif($label[1] == "Renungan Tematik"){
                $bg_color = '#008000';
                $border_color = '#9370DB';
            }elseif($label[1] == "Renungan Usia Khusus"){
                $bg_color = '#008000';
                $border_color = '#8A2BE2';
            }elseif($label[1] == "Kesaksian"){
                $bg_color = '#008000';
                $border_color = '#FFFFE0';
            }elseif($label[1] == "Buku Kerja Teologi Praktis"){
                $bg_color = '#FFD700';
                $border_color = '#FF4500';
            }elseif($label[1] == "Buku Panduan Pemuridan"){
                $bg_color = '#FFD700';
                $border_color = '#FF4500';
            }

            if(!empty($label[1])){
                $html_str .= '<div class="labelColType" style="background-color: '.$bg_color.'; color: #ffffff; font-size: 8pt;  border-top: 5px solid '.$border_color.'; font-weight: normal; padding: 3px; margin-bottom: 5px;">'.$label[1].'</div><br />';
            }

            

            $html_str .= '</div>';
            $html_str .= '</td>';
        }
        $html_str .= '</tr>'."\n";
    }
    $html_str .= '</table>'."\n";
    $html_str .= '<script type="text/javascript">self.print();</script>'."\n";
    $html_str .= '</body></html>'."\n";
    // unset the session
    unset($_SESSION['labels']);
    // write to file
    $print_file_name = 'label_print_result_'.strtolower(str_replace(' ', '_', $_SESSION['uname'])).'.html';
    $file_write = @file_put_contents(UPLOAD.$print_file_name, $html_str);
    if ($file_write) {
        echo '<script type="text/javascript">parent.$(\'#queueCount\').html(\'0\');</script>';
        // open result in new window
        echo '<script type="text/javascript">top.$.colorbox({href: "'.SWB.FLS.'/'.$print_file_name.'?v='.date('YmdHis').'", iframe: true, width: 800, height: 500, title: "' . __('Labels Printing') . '"})</script>';
    } else { utility::jsToastr('Labels Printing', str_replace('{directory}', SB.FLS, __('ERROR! Label failed to generate, possibly because {directory} directory is not writable')), 'error'); }
    exit();
}

/* search form */
?>
<div class="menuBox">
<div class="menuBoxInner printIcon">
	<div class="per_title">
    <h2><?php echo __('Labels Printing'); ?></h2>
  </div>
	<div class="sub_section">
    <div class="btn-group">
        <a target="blindSubmit" href="<?= $_SERVER['PHP_SELF'] . '?' . httpQuery(['action' => 'clear']) ?>" class="btn btn-default notAJAX "><?php echo __('Clear Print Queue'); ?></a>
        <a target="blindSubmit" href="<?= $_SERVER['PHP_SELF'] . '?' . httpQuery(['action' => 'print']) ?>" class="btn btn-default notAJAX "><?php echo __('Print Labels for Selected Data'); ?></a>
        <a href="<?php echo MWB; ?>bibliography/pop_print_settings.php?type=label" width="780" height="500" class="btn btn-default notAJAX openPopUp" title="<?php echo __('Change print label settings'); ?>"><?php echo __('Change print label settings'); ?></a>
	</div>
    <form name="search" action="<?= $_SERVER['PHP_SELF'] . '?' . httpQuery() ?>" id="search" method="get" class="form-inline"><?php echo __('Search'); ?>
    <input type="hidden" name="id" value="<?= $_GET['id']??'' ?>"/>
    <input type="hidden" name="mod" value="<?= $_GET['mod']??'' ?>"/>
    <input type="text" name="keywords" class="form-control col-md-3" />
    <input type="submit" id="doSearch" value="<?php echo __('Search'); ?>" class="s-btn btn btn-default" />
    </form>
    </div>
    <div class="infoBox">
        <?php
        echo __('Maximum').' <strong class="text-danger">'.$max_print.'</strong> '.__('records can be printed at once. Currently there is').' ';
        if (isset($_SESSION['labels'])) {
            echo '<strong id="queueCount" class="text-danger">'.@( count($_SESSION['labels']['item']??[]) + count($_SESSION['labels']['biblio']??[]) ).'</strong>';
        } else { echo '<strong id="queueCount" class="text-danger">0</strong>'; }
        echo ' '.__('in queue waiting to be printed.');
        ?>
    </div>
</div>
</div>
<?php
/* search form end */

// create datagrid
$datagrid = new simbio_datagrid();
/* BIBLIOGRAPHY LIST */
require SIMBIO.'simbio_UTILS/simbio_tokenizecql.inc.php';
require LIB.'biblio_list_model.inc.php';
// index choice
if ($sysconf['index']['type'] == 'index' || ($sysconf['index']['type'] == 'sphinx' && file_exists(LIB.'sphinx/sphinxapi.php'))) {
    if ($sysconf['index']['type'] == 'sphinx') {
        require LIB.'sphinx/sphinxapi.php';
        require LIB.'biblio_list_sphinx.inc.php';
    } else {
        require LIB.'biblio_list_index.inc.php';
    }
    // table spec
    $table_spec = 'search_biblio AS `index` LEFT JOIN `item` ON `index`.biblio_id=`item`.biblio_id';
    if ($can_read) {
        $datagrid->setSQLColumn('IF(item.item_id IS NOT NULL, item.item_id, CONCAT(\'b\', index.biblio_id))', 'index.title AS `'.__('Title').'`',
            'IF(item.call_number<>\'\', item.call_number, index.call_number) AS `'.__('Call Number').'`');
    }
} else {
    require LIB.'biblio_list.inc.php';
    // table spec
    $table_spec = 'biblio LEFT JOIN item ON biblio.biblio_id=item.biblio_id';
    if ($can_read) {
        $datagrid->setSQLColumn('IF(item.item_id IS NOT NULL, item.item_id, CONCAT(\'b\', biblio.biblio_id))', 'biblio.title AS `'.__('Title').'`',
            'IF(item.call_number<>\'\', item.call_number, biblio.call_number) AS `'.__('Call Number').'`');
    }
}
$datagrid->setSQLorder('item.last_update DESC');
// is there any search
if (isset($_GET['keywords']) AND $_GET['keywords']) {
    $keywords = utility::filterData('keywords', 'get', true, true, true);
    $searchable_fields = array('title', 'author', 'class', 'callnumber', 'itemcode');
    $search_str = '';
    // if no qualifier in fields
    if (!preg_match('@[a-z]+\s*=\s*@i', $keywords)) {
        foreach ($searchable_fields as $search_field) {
            $search_str .= $search_field.'='.$keywords.' OR ';
        }
    } else {
        $search_str = $keywords;
    }
    $biblio_list = new biblio_list($dbs, 20);
    $criteria = $biblio_list->setSQLcriteria($search_str);
}
if (isset($criteria)) {
    $datagrid->setSQLcriteria('('.$criteria['sql_criteria'].')');
}
// set table and table header attributes
$datagrid->table_attr = 'id="dataList" class="s-table table"';
$datagrid->table_header_attr = 'class="dataListHeader" style="font-weight: bold;"';
// edit and checkbox property
$datagrid->edit_property = false;
$datagrid->chbox_property = array('itemID', __('Add'));
$datagrid->chbox_action_button = __('Add To Print Queue');
$datagrid->chbox_confirm_msg = __('Add to print queue?');
// set delete proccess URL
$datagrid->chbox_form_URL = $_SERVER['PHP_SELF'] . '?' . httpQuery();
$datagrid->column_width = array(0 => '75%', 1 => '20%');
// put the result into variables
$datagrid_result = $datagrid->createDataGrid($dbs, $table_spec, 20, $can_read);
if (isset($_GET['keywords']) AND $_GET['keywords']) {
    $msg = str_replace('{result->num_rows}', $datagrid->num_rows, __('Found <strong>{result->num_rows}</strong> from your keywords'));
    echo '<div class="infoBox">'.$msg.' : "'.htmlspecialchars($_GET['keywords']).'"<div>'.__('Query took').' <b>'.$datagrid->query_time.'</b> '.__('second(s) to complete').'</div></div>';
}
echo $datagrid_result;
/* main content end */
