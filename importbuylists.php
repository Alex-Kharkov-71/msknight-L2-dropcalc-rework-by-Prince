<?php 
error_reporting(E_ERROR | E_PARSE);

/*
importbuylists.php
Новый файл - в оригинальном DropCalc импорта магазинов не было (данные читались
напрямую из merchant_buylists/merchant_shopids на сервере). Сделан по образцу
остальных import*.php файлов. См. README миграции про price=NULL.
*/

include('config.php');
include('config-read.php');
include('skin.php');
include('common.php');

$username = input_check($_REQUEST['username'],1);
$token = input_check($_REQUEST['token'],0);
$langval = input_check($_REQUEST['langval'],2);
$ipaddr = $_SERVER["REMOTE_ADDR"];

$langfile = $language_array[$langval][1];
include($langfile);

echo "<html class=\"popup\">
<head>
<title>Michelle's Generic Drop Calc</title>
<LINK rel=\"stylesheet\" type=\"text/css\" href=\"$skin_dir/style.css\">
</head>
<body topmargin=\"0\" leftmargin=\"0\" marginwidth=\"0\" marginheight=\"0\" class=\"popup\">
<center>";

$evaluser = evalUser($username, $token, $ipaddr, $db_location, $db_user, $db_psswd, $db_l2jdb, $dblog_location, $dblog_user, $dblog_psswd, $dblog_l2jdb, $db_tokenexp, $guest_allow, $all_users_maps, $all_users_recipe, $sec_inc_admin, $sec_inc_gmlevel, $guest_user_maps);
if ($evaluser == 2)
{	$username = "guest";	}
if ($evaluser == 0)
{	$username = "";	}

if ($evaluser)
{
	if ($user_access_lvl < $sec_inc_gmlevel)
	{
		echo "<p class=\"popup\">" . xip_t('no_access') . "</p>";
		echo "</center></body></html>";
		return 0;
	}
	else
	{
		require_once(__DIR__ . '/xmlparse_common.php');
		set_time_limit(0);
		$con = mysql_connect($db_location,$db_user,$db_psswd);
		mysql_query("SET NAMES 'utf8'", $con);
		mysql_query("SET character_set_results='utf8'", $con);
		if (!$con)
			{
			echo "<p class=\"popup\">" . xip_t('no_connect') . "</p>";
			die('Could not connect: ' . mysql_error());
			}
		if (!mysql_select_db("$db_l2jdb",$con))
			{
			die('Could not change to L2J database: ' . mysql_error());
			}

		mysql_query("CREATE TABLE IF NOT EXISTS `knightbuylist` (
			`shop_id` INT, `item_id` INT, `price` BIGINT DEFAULT NULL,
			KEY `shop_id` (`shop_id`), KEY `item_id` (`item_id`))", $con);
		mysql_query("truncate table knightbuylist", $con);
		mysql_query("CREATE TABLE IF NOT EXISTS `knightmultisell` (
			`list_id` INT, `npc_id` INT, `item_id` INT, `qty` BIGINT, `price` BIGINT DEFAULT NULL, `ingredients` VARCHAR(400),
			KEY `item_id` (`item_id`), KEY `npc_id` (`npc_id`))", $con);
		mysql_query("truncate table knightmultisell", $con);
		xip_stat_reset($con, 'buylists');

		$dir = $server_dir . 'data' . $svr_dir_delimit . 'buylists' . $svr_dir_delimit;
		$dir_ci = xip_findDirCI($server_dir . 'data', 'buylists');
		if ($dir_ci !== '') { $dir = $dir_ci; }
		$files = xip_listXmlFiles($dir);
		$count = 0;
		$bl_buf = array();

		// Shops without <npcs> in their file are opened from NPC dialogs ("Buy <id>").
		// html file name = NPC id (13128.htm, 30001-1.htm), so we can learn which NPC sells which buylist.
		$html_map = array();
		$ms_map = array();
		$html_dir = $server_dir . 'data' . $svr_dir_delimit . 'html';
		$html_ci = xip_findDirCI($server_dir . 'data', 'html');
		if ($html_ci !== '') { $html_dir = $html_ci; }
		if (is_dir($html_dir))
		{
			$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($html_dir, FilesystemIterator::SKIP_DOTS));
			foreach ($it as $hf)
			{
				if (!$hf->isFile()) continue;
				if (!preg_match('/^(\d+)(?:-\d+)?\.html?$/i', $hf->getFilename(), $mn)) continue;
				$npcFromHtml = (int) $mn[1];
				$txt = @file_get_contents($hf->getPathname());
				if ($txt === false) continue;
				if (preg_match_all('/Multisell\s+(\d+)/i', $txt, $mm))
				{
					foreach ($mm[1] as $mid)
					{	$ms_map[(int) $mid][$npcFromHtml] = $npcFromHtml;	}
				}
				if (preg_match_all('/Buy\s+(\d+)/i', $txt, $mb))
				{
					foreach ($mb[1] as $bid)
					{	$html_map[(int) $bid][$npcFromHtml] = $npcFromHtml;	}
				}
			}
		}
		$from_html = 0;

		foreach ($files as $path)
		{
			$xml = xip_loadXml($path);
			if (!$xml) continue;
			$npcIds = [];
			foreach ($xml->npcs->npc ?? [] as $npc)
			{	$npcIds[] = (int) $npc;	}
			if (empty($npcIds))
			{
				$bid = (int) basename($path, '.xml');
				if (!empty($html_map[$bid]))
				{	$npcIds = array_values($html_map[$bid]);	$from_html++;	}
				else
				{	$npcIds[] = $bid;	}
			}
			foreach ($xml->item as $item)
			{
				$itemId = (int) $item['id'];
				$price = isset($item['price']) ? (int) $item['price'] : null;
				foreach ($npcIds as $shopId)
				{
					$bl_buf[] = "($shopId, $itemId, " . ($price===null?'NULL':$price) . ")";
					$count++;
					if (count($bl_buf) >= 500)
					{	xip_q("insert into knightbuylist (shop_id,item_id,price) values " . implode(',', $bl_buf), $con);	$bl_buf = array();	}
				}
			}
		}
		if (count($bl_buf))
		{	xip_q("insert into knightbuylist (shop_id,item_id,price) values " . implode(',', $bl_buf), $con);	$bl_buf = array();	}
		// Multisell lists (exchange shops: "Items required"): data/multisell. NPC from <npcs> or from the dialogs ("Multisell <id>").
		$ms_dir = xip_findDirCI($server_dir . 'data', 'multisell');
		$ms_files = ($ms_dir !== '') ? xip_listXmlFiles($ms_dir) : array();
		$ms_count = 0;
		$ms_buf = array();
		foreach ($ms_files as $path)
		{
			$xml = xip_loadXml($path);
			if (!$xml) continue;
			$lid = (int) basename($path, '.xml');
			$npcIds = [];
			foreach ($xml->npcs->npc ?? [] as $npc)
			{	$npcIds[] = (int) $npc;	}
			if (empty($npcIds))
			{	$npcIds = !empty($ms_map[$lid]) ? array_values($ms_map[$lid]) : array(0);	}
			foreach ($xml->item as $item)
			{
				$price = null; $ing = array();
				foreach ($item->ingredient ?? [] as $in)
				{
					if ((int) $in['id'] == 57)
					{	$price = (int) $in['count'];	}
					$ing[] = (int) $in['id'] . 'x' . (int) $in['count'];
				}
				$ing_txt = mysql_real_escape_string(implode(',', $ing), $con);
				foreach ($item->production ?? [] as $pr)
				{
					foreach ($npcIds as $shopId)
					{
						$ms_buf[] = "($lid, $shopId, " . (int) $pr['id'] . ", " . (int) ($pr['count'] ?? 1) . ", " . ($price === null ? 'NULL' : $price) . ", '$ing_txt')";
						$ms_count++;
						if (count($ms_buf) >= 500)
						{	xip_q("insert into knightmultisell (list_id,npc_id,item_id,qty,price,ingredients) values " . implode(',', $ms_buf), $con);	$ms_buf = array();	}
					}
				}
			}
		}
		if (count($ms_buf))
		{	xip_q("insert into knightmultisell (list_id,npc_id,item_id,qty,price,ingredients) values " . implode(',', $ms_buf), $con);	$ms_buf = array();	}
		echo "<p>" . xip_t('Multisell rows imported: %1$d (files: %2$d)', $ms_count, count($ms_files)) . "</p>";
		echo "<p>" . xip_t('Buylists folder: %1$s', $dir) . "</p>";
		echo "<p>" . xip_t('shops_html', $from_html) . "</p><p>" . xip_t('shops', $count, count($files)) . "</p>";
		xip_stat_flush($con, 'buylists');
		xip_stat_report($con, 'buylists');
	}
}

echo "</center></body></html>";

?>
