<?php 
error_reporting(E_ERROR | E_PARSE);

/*
importcountry.php
Downloads the free DB-IP "IP to Country Lite" database (CC BY 4.0, https://db-ip.com)
and fills the ip / cc tables of the login database (Show Country Information setting).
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
	if ($user_access_lvl < $sec_inc_admin)
	{
		echo "<p class=\"popup\">" . xip_t('no_access') . "</p>";
		echo "</center></body></html>";
		return 0;
	}
	else
	{
		set_time_limit(0);
		$countries = array();
		$ci_of = array();
		$ci_n = 0;
		foreach (explode('|', "AD:Andorra|AE:United Arab Emirates|AF:Afghanistan|AG:Antigua and Barbuda|AI:Anguilla|AL:Albania|AM:Armenia|AO:Angola|AQ:Antarctica|AR:Argentina|AS:American Samoa|AT:Austria|AU:Australia|AW:Aruba|AX:Aland Islands|AZ:Azerbaijan|BA:Bosnia and Herzegovina|BB:Barbados|BD:Bangladesh|BE:Belgium|BF:Burkina Faso|BG:Bulgaria|BH:Bahrain|BI:Burundi|BJ:Benin|BL:Saint Barthelemy|BM:Bermuda|BN:Brunei|BO:Bolivia|BQ:Bonaire Sint Eustatius and Saba|BR:Brazil|BS:Bahamas|BT:Bhutan|BV:Bouvet Island|BW:Botswana|BY:Belarus|BZ:Belize|CA:Canada|CC:Cocos Islands|CD:DR Congo|CF:Central African Republic|CG:Congo|CH:Switzerland|CI:Cote d'Ivoire|CK:Cook Islands|CL:Chile|CM:Cameroon|CN:China|CO:Colombia|CR:Costa Rica|CU:Cuba|CV:Cabo Verde|CW:Curacao|CX:Christmas Island|CY:Cyprus|CZ:Czechia|DE:Germany|DJ:Djibouti|DK:Denmark|DM:Dominica|DO:Dominican Republic|DZ:Algeria|EC:Ecuador|EE:Estonia|EG:Egypt|EH:Western Sahara|ER:Eritrea|ES:Spain|ET:Ethiopia|FI:Finland|FJ:Fiji|FK:Falkland Islands|FM:Micronesia|FO:Faroe Islands|FR:France|GA:Gabon|GB:United Kingdom|GD:Grenada|GE:Georgia|GF:French Guiana|GG:Guernsey|GH:Ghana|GI:Gibraltar|GL:Greenland|GM:Gambia|GN:Guinea|GP:Guadeloupe|GQ:Equatorial Guinea|GR:Greece|GS:South Georgia and the South Sandwich Islands|GT:Guatemala|GU:Guam|GW:Guinea-Bissau|GY:Guyana|HK:Hong Kong|HM:Heard Island and McDonald Islands|HN:Honduras|HR:Croatia|HT:Haiti|HU:Hungary|ID:Indonesia|IE:Ireland|IL:Israel|IM:Isle of Man|IN:India|IO:British Indian Ocean Territory|IQ:Iraq|IR:Iran|IS:Iceland|IT:Italy|JE:Jersey|JM:Jamaica|JO:Jordan|JP:Japan|KE:Kenya|KG:Kyrgyzstan|KH:Cambodia|KI:Kiribati|KM:Comoros|KN:Saint Kitts and Nevis|KP:North Korea|KR:South Korea|KW:Kuwait|KY:Cayman Islands|KZ:Kazakhstan|LA:Laos|LB:Lebanon|LC:Saint Lucia|LI:Liechtenstein|LK:Sri Lanka|LR:Liberia|LS:Lesotho|LT:Lithuania|LU:Luxembourg|LV:Latvia|LY:Libya|MA:Morocco|MC:Monaco|MD:Moldova|ME:Montenegro|MF:Saint Martin|MG:Madagascar|MH:Marshall Islands|MK:North Macedonia|ML:Mali|MM:Myanmar|MN:Mongolia|MO:Macao|MP:Northern Mariana Islands|MQ:Martinique|MR:Mauritania|MS:Montserrat|MT:Malta|MU:Mauritius|MV:Maldives|MW:Malawi|MX:Mexico|MY:Malaysia|MZ:Mozambique|NA:Namibia|NC:New Caledonia|NE:Niger|NF:Norfolk Island|NG:Nigeria|NI:Nicaragua|NL:Netherlands|NO:Norway|NP:Nepal|NR:Nauru|NU:Niue|NZ:New Zealand|OM:Oman|PA:Panama|PE:Peru|PF:French Polynesia|PG:Papua New Guinea|PH:Philippines|PK:Pakistan|PL:Poland|PM:Saint Pierre and Miquelon|PN:Pitcairn|PR:Puerto Rico|PS:Palestine|PT:Portugal|PW:Palau|PY:Paraguay|QA:Qatar|RE:Reunion|RO:Romania|RS:Serbia|RU:Russia|RW:Rwanda|SA:Saudi Arabia|SB:Solomon Islands|SC:Seychelles|SD:Sudan|SE:Sweden|SG:Singapore|SH:Saint Helena|SI:Slovenia|SJ:Svalbard and Jan Mayen|SK:Slovakia|SL:Sierra Leone|SM:San Marino|SN:Senegal|SO:Somalia|SR:Suriname|SS:South Sudan|ST:Sao Tome and Principe|SV:El Salvador|SX:Sint Maarten|SY:Syria|SZ:Eswatini|TC:Turks and Caicos Islands|TD:Chad|TF:French Southern Territories|TG:Togo|TH:Thailand|TJ:Tajikistan|TK:Tokelau|TL:Timor-Leste|TM:Turkmenistan|TN:Tunisia|TO:Tonga|TR:Turkey|TT:Trinidad and Tobago|TV:Tuvalu|TW:Taiwan|TZ:Tanzania|UA:Ukraine|UG:Uganda|UM:United States Minor Outlying Islands|US:United States|UY:Uruguay|UZ:Uzbekistan|VA:Vatican City|VC:Saint Vincent and the Grenadines|VE:Venezuela|VG:British Virgin Islands|VI:U.S. Virgin Islands|VN:Vietnam|VU:Vanuatu|WF:Wallis and Futuna|WS:Samoa|XK:Kosovo|YE:Yemen|YT:Mayotte|ZA:South Africa|ZM:Zambia|ZW:Zimbabwe") as $cpair)
		{	$cp = explode(':', $cpair, 2);	$countries[$cp[0]] = $cp[1];	$ci_n++;	$ci_of[$cp[0]] = $ci_n;	}

		$con2 = mysql_connect($dblog_location,$dblog_user,$dblog_psswd);
		if (!$con2 || !mysql_select_db("$dblog_l2jdb",$con2))
		{	die('Could not connect to the login database: ' . mysql_error());	}
		mysql_query("SET NAMES 'utf8'", $con2);
		mysql_query("CREATE TABLE IF NOT EXISTS `ip` (`start` BIGINT UNSIGNED NOT NULL, `end` BIGINT UNSIGNED NOT NULL, `ci` INT NOT NULL, KEY `rng` (`start`,`end`))", $con2);
		mysql_query("CREATE TABLE IF NOT EXISTS `cc` (`ci` INT NOT NULL PRIMARY KEY, `cn` VARCHAR(80) NOT NULL, `code` CHAR(2) NOT NULL DEFAULT '')", $con2);

		echo "<p>" . xip_t('Country database import') . "</p>";

		// A local copy (dbip-country-lite.csv.gz in the dropcalc folder) is used first, otherwise this or last month's file is downloaded.
		$gz = __DIR__ . '/dbip-country-lite.csv.gz';
		$tmp = null;
		if (!is_file($gz))
		{
			$tmp = rtrim(sys_get_temp_dir(), '/\\') . '/dbip-country-lite-' . getmypid() . '.csv.gz';
			$got = false;
			foreach (array(date('Y-m'), date('Y-m', strtotime('first day of last month'))) as $ym)
			{
				$fp = @fopen($tmp, 'wb');
				if (!$fp)
				{	break;	}
				$ch = curl_init("https://download.db-ip.com/free/dbip-country-lite-$ym.csv.gz");
				curl_setopt_array($ch, array(CURLOPT_FILE => $fp, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 300, CURLOPT_CONNECTTIMEOUT => 20, CURLOPT_FAILONERROR => true));
				$ok = @curl_exec($ch);
				@curl_close($ch);
				fclose($fp);
				if ($ok && filesize($tmp) > 100000)
				{	$got = true;	$gz = $tmp;	break;	}
			}
			if (!$got)
			{
				@unlink($tmp);
				echo "<p class=\"popup\">" . xip_t('Download failed. Download dbip-country-lite.csv.gz from db-ip.com (IP to Country Lite, CSV), put it into the dropcalc folder and run this again.') . "</p></center></body></html>";
				return 0;
			}
		}

		mysql_query("truncate table ip", $con2);
		mysql_query("truncate table cc", $con2);
		$vals = array();
		foreach ($countries as $ccode => $cname)
		{	$vals[] = "(" . $ci_of[$ccode] . ", '" . mysql_real_escape_string($cname, $con2) . "', '$ccode')";	}
		mysql_query("insert into cc (ci, cn, code) values " . implode(',', $vals), $con2);

		$h = gzopen($gz, 'rb');
		$batch = array();
		$n = 0;
		$skipped = 0;
		while ($h && !gzeof($h))
		{
			$line = gzgets($h, 4096);
			if ($line === false || trim($line) === '')
			{	continue;	}
			$f = str_getcsv(trim($line));
			if (count($f) < 3 || strpos($f[0], ':') !== false || !isset($ci_of[$f[2]]))
			{	$skipped++;	continue;	}
			$a = ip2long($f[0]);
			$b = ip2long($f[1]);
			if ($a === false || $b === false)
			{	$skipped++;	continue;	}
			$batch[] = "(" . sprintf('%u', $a) . "," . sprintf('%u', $b) . "," . $ci_of[$f[2]] . ")";
			$n++;
			if (count($batch) >= 2000)
			{	mysql_query("insert into ip (start, end, ci) values " . implode(',', $batch), $con2);	$batch = array();	}
		}
		if (count($batch))
		{	mysql_query("insert into ip (start, end, ci) values " . implode(',', $batch), $con2);	}
		if ($h)
		{	gzclose($h);	}
		if ($tmp)
		{	@unlink($tmp);	}

		echo "<p>" . xip_t('IPv4 ranges imported: %1$d (skipped: %2$d), countries: %3$d.', $n, $skipped, count($countries)) . "</p>";
		echo "<p style=\"font-size:11px\">IP Geolocation by <a href=\"https://db-ip.com\" target=\"_blank\">DB-IP</a> (CC BY 4.0)</p>";
	}
}

echo "</center></body></html>";

?>
