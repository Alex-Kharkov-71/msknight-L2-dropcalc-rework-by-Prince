<?php 
error_reporting(E_ERROR | E_PARSE);

/*
Michelle Knight's Drop Calc - Version 3
Author - Michelle Knight
Copyright 2006
Contact - dropcalc@msknight.com

GNU General Licence
Use and distribute freely, but leave headers intact and make no charge.
Change HTML code as necessary to fit your own site.
Code distributed without warantee or liability as to merchantability as
no charge is made for its use.  Use is at users risk.
*/

/*
----------------------------------------------------------
Flexible Map function by Michelle Knight 2006 (c) Copyright

Specify the co-ordinate range of the playing area in the map_left, etc.

Then specify the width and height of that play area as it is represented on your map.

Give it an offset from the top left hand corner of the map picture, to the top left
hand corner of the play area on the map. (in pixels on your map)

For each pointer, specify the pointer graphic file name, and the number of pixels from
the top and left side, to the center (for traditional mouse pointers, this will be 0,0)
plus the width and height of the pointer graphic.

Call the function with the game co-ordinates and the function should display the map, with 
the pointers on it.

NOTE - Uses the DIFNUMS funciton found in the common code area config.php - copy that 
function in to this code to make it totally freestanding.

----------------------------------------------------------
*/

// $zones (необязательно) - зоны спавна из L2JMobius, рисуются как SVG-полигон
// поверх карты вместо одной точки в центре. Формат одного элемента:
// array('points' => array(array($x1,$y1), array($x2,$y2), ...), 'color' => '#rrggbb')
// Те же game-координаты и тот же scale/offset, что и у точечных маркеров -
// полигон и маркеры всегда совпадают по месту на карте.
function map($points, $images_dir, $map_nudge, $map_num, $zones = [])
{

	$map_right = 229388;
	$map_left = -165886;
	$map_top = -262143;
	$map_bottom = 261000;
	$map_name="aden";
	$graphic_width = 750;
	if ($map_num == 2)
	{
		$map_right = -166144;
		$map_left = -329450;
		$map_top = -246560 + intval((259838 + 246560) / 2); // only the lower half of the Gracia map has content (images/gracia_s.jpg)
		$map_bottom = 259838;
		$map_name="gracia_s";
		$graphic_width = 312;
	}
	$graphic_height = ($map_num == 2) ? 500 : 1000;

	$offset_x = 0;
	$offset_y = 0;

	$map_file = $images_dir. $map_name. ".jpg";
	$map_file .= "?v=" . @filemtime($map_file);

	//--------------------------------------------------------

	$pointers = array(array($images_dir. "underg.gif",3,3,7,7));
	array_push($pointers, array($images_dir. "overg.gif",3,3,7,7));
	array_push($pointers, array($images_dir. "wfree.gif",3,3,7,7));
	array_push($pointers, array($images_dir. "target.gif",7,7,15,15));
	array_push($pointers, array($images_dir. "target2.gif",7,7,15,15));
	array_push($pointers, array($images_dir. "target3.gif",7,7,15,15));
	array_push($pointers, array($images_dir. "underg-s.gif",1,1,3,3));
	array_push($pointers, array($images_dir. "overg-s.gif",1,1,3,3));
	array_push($pointers, array($images_dir. "wfree-s.gif",1,1,3,3));
	array_push($pointers, array($images_dir. "r1.gif",3,3,7,7));
	array_push($pointers, array($images_dir. "r2.gif",3,3,7,7));
	array_push($pointers, array($images_dir. "r4.gif",3,3,7,7));
	array_push($pointers, array($images_dir. "r3.gif",3,3,7,7));

	//--------------------------------------------------------

	if ($map_right > $map_left)
	{
		$x_scale = difnums($map_left, $map_right);
		$base_x = $map_left;
	}
	else
	{
		$x_scale = difnums($map_right, $map_left);
		$base_x = $map_right;
	}

	if ($map_bottom > $map_top)
	{
		$y_scale = difnums($map_top, $map_bottom);
		$base_y = $map_top;
	}
	else
	{
		$y_scale = difnums($map_top, $map_bottom);
		$base_y = $map_bottom;
	}

	$x_scale = $x_scale / $graphic_width;
	$y_scale = $y_scale / $graphic_height;

	static $dc_zoom_js = false;
	static $dc_map_n = 0;
	$dc_map_n++;
	if (!$dc_zoom_js)
	{
		$dc_zoom_js = true;
		echo "<script>function dcZoom(id,z){var e=document.getElementById(id);if(!e)return;e.style.zoom=z;var b=e.parentNode.querySelectorAll('.dczb');for(var i=0;i<b.length;i++){b[i].disabled=(b[i].getAttribute('data-z')==z);}try{localStorage.setItem('dcmapzoom',z);}catch(x){}}</script>";
	}
	$dc_id = "dcmap" . $dc_map_n;
	echo "<div><p class=\"dropmain\" style=\"margin:2px\"><input type=\"button\" class=\"bigbut2 dczb\" data-z=\"1\" value=\"1x\" disabled onclick=\"dcZoom('$dc_id',1)\"> <input type=\"button\" class=\"bigbut2 dczb\" data-z=\"2\" value=\"2x\" onclick=\"dcZoom('$dc_id',2)\"></p><div id=\"$dc_id\" style=\"zoom:1\"><script>try{var dz=localStorage.getItem('dcmapzoom');if(dz=='2')dcZoom('$dc_id',2);}catch(x){}</script>";
	echo "\n<div style=\"position: relative;\"><table><tr><td><img src=\"$map_file\" alt=\"\" width=\"$graphic_width\" height=\"$graphic_height\" border=\"0\"><div>";

	if (!empty($zones))
	{
		echo "<svg style=\"position: absolute; top: 0; left: 0; pointer-events: none;\" width=\"$graphic_width\" height=\"$graphic_height\">";
		foreach ($zones as $zone)
		{
			$color = $zone['color'] ?? '#ffcc00';
			$svgPoints = [];
			foreach ($zone['points'] as $node)
			{
				$zx_co = $node[0];
				$zy_co = $node[1];
				if (($zx_co > $map_right) || ($zx_co < $map_left) || ($zy_co > $map_bottom) || ($zy_co < $map_top))
				{	continue;	}	// узел вне границ карты - пропускаем, не ломаем остальной полигон
				$zx_px = (intval(difnums($zx_co, $base_x) / $x_scale)) + $offset_x;
				$zy_px = (intval(difnums($zy_co, $base_y) / $y_scale)) + $offset_y;
				$svgPoints[] = "$zx_px,$zy_px";
			}
			if (count($svgPoints) >= 3)
			{
				echo "<polygon points=\"" . implode(' ', $svgPoints) . "\" fill=\"$color\" fill-opacity=\"0.35\" stroke=\"$color\" stroke-width=\"1.5\" />";
			}
		}
		echo "</svg>";
	}

	$points = is_array($points) ? $points : array();
	$num = count($points);
	$i = 0;
	while ($i < $num) 
	{
		$point = $points[$i];
		$x_co = $point[0];
		$y_co = $point[1];
		$pointer = $point[2];
		$char_name = $point[3];
		$level = $point[4];
		$maxHp = $point[5];
		$curHp = $point[6];
		$maxCp = $point[7];
		$curCp = $point[8];
		$maxMp = $point[9];
		$curMp = $point[10];
		$karma = $point[11];
		$pvpkills = $point[12];
		$pkkills = $point[13];
		$title = $point[14];
		$c_race_n = $point[15];
		$user_access_lvl1 = $point[16];
		$sec_inc_gmlevel1 = $point[17];

		$point_dat = $pointers[$pointer];

		if (($x_co <= $map_right) && ($x_co >=$map_left) && ($y_co <= $map_bottom) && ($y_co >= $map_top))
		{
			$x_co = (intval( difnums($x_co,$base_x) / $x_scale) + $offset_x) - $point_dat[1];
			$y_co = (intval( difnums($y_co,$base_y) / $y_scale) + $offset_y) - $point_dat[2];
			if ($map_nudge)
			{
				if ($map_nudges)
				{
					$nudge_factor = 2;
					$nudge_ok = 0;
					$nudge_pos = -1;
					$nudge_x = $x_co;
					$nudge_y = $y_co;
					while (!$nudge_ok)
					{
						$nudge_ok = 1;
						if (($nudge_pos == 0) || ($nudge_pos == 4) || ($nudge_pos == 6))
						{	$nudge_x = $x_co - $nudge_factor;	}
						if (($nudge_pos == 1) || ($nudge_pos == 5) || ($nudge_pos == 7))
						{	$nudge_x = $x_co + $nudge_factor;	}
						if (($nudge_pos == 2) || ($nudge_pos == 4) || ($nudge_pos == 5))
						{	$nudge_y = $y_co - $nudge_factor;	}
						if (($nudge_pos == 3) || ($nudge_pos == 6) || ($nudge_pos == 7))
						{	$nudge_y = $y_co + $nudge_factor;	}
						$array_count = count($map_nudges);
						$i2 = 0;
						while ($i2 < $array_count)
						{
							if (($nudge_x == $map_nudges[$i2][0]) && ($nudge_y == $map_nudges[$i2][1]))
							{	$nudge_ok = 0;	}
							$a1 = $map_nudges[$i2][0];
							$a2 = $map_nudges[$i2][1];
							$i2++;
						}
						$nudge_pos++;
						if ($nudge_pos == 8)
						{
							$nudge_pos = 0;
							$nudge_factor++;
						}
					}
			
					$x_co = $nudge_x;
					$y_co = $nudge_y;
					array_push($map_nudges, array($x_co, $y_co));
				}
				else
				{	$map_nudges = array(array($x_co, $y_co));	}
			}	

			if (($char_name) && ($user_access_lvl1 >= $sec_inc_gmlevel1)){
				echo "<img id=\"cssbody=[hntbdyonline] cssheader=[hnthdronline] header=[<center>$title<br>$level - $char_name<br>$c_race_n</center>] body=[Cp: $curCp / $maxCp<br>Hp: $curHp / $maxHp<br>Mp: $curMp / $maxMp<br>Karma: $karma<br>PvP/Pk: $pvpkills / $pkkills]\" src=\"$point_dat[0]\" align=\"left\" style=\"position: absolute; top: $y_co; left: $x_co; width: $point_dat[3]; height: $point_dat[4]\" border=\"0\">\n";
			}
			else {
				echo "<img src=\"$point_dat[0]\" align=\"left\" style=\"position: absolute; top: $y_co; left: $x_co; width: $point_dat[3]; height: $point_dat[4]\" border=\"0\">\n";
			}
		}
		$i++;
	}
	echo "</div></td></tr></table></div></div></div>\n";
	return 1;
}

?>