#!/usr/bin/env php
<?php
/*
 * Installs the corrected fr_CA translations (fixes_fr_CA.json) into a Dolibarr database,
 * as translation overwrites (Setup > Translation), then enables MAIN_ENABLE_OVERWRITE_TRANSLATION.
 *
 * Usage: php update_fr_ca.php /path/to/dolibarr/htdocs
 */

if (php_sapi_name() !== 'cli') {
	echo "This script must be run from the command line.\n";
	exit(1);
}
if (empty($argv[1]) || !is_file(rtrim($argv[1], '/\\').'/master.inc.php')) {
	echo "Usage: php ".basename(__FILE__)." /path/to/dolibarr/htdocs\n";
	exit(1);
}

$fixes = json_decode((string) file_get_contents(__DIR__.'/fixes_fr_CA.json'), true);
if (!is_array($fixes) || !count($fixes)) {
	echo "Cannot read fixes_fr_CA.json\n";
	exit(1);
}

if (!defined('NOSESSION')) {
	define('NOSESSION', '1');
}
if (!defined('NOREQUIREMENU')) {
	define('NOREQUIREMENU', '1');
}
if (!defined('NOREQUIREHTML')) {
	define('NOREQUIREHTML', '1');
}
$htdocs = realpath($argv[1]);
chdir($htdocs);
require_once $htdocs.'/master.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

$table = (method_exists($db, 'prefix') ? $db->prefix() : MAIN_DB_PREFIX).'overwrite_trans';
$entity = (int) $conf->entity;
$lang = 'fr_CA';

$db->begin();
$n = 0;
foreach ($fixes as $key => $value) {
	$where = " WHERE entity = ".$entity." AND lang = '".$db->escape($lang)."' AND transkey = '".$db->escape($key)."'";
	$sql = "INSERT INTO ".$table." (entity, lang, transkey, transvalue) VALUES (".$entity.", '".$db->escape($lang)."', '".$db->escape($key)."', '".$db->escape($value)."')";
	if (!$db->query("DELETE FROM ".$table.$where) || !$db->query($sql)) {
		$db->rollback();
		echo "Error on key ".$key.": ".$db->lasterror()."\n";
		exit(1);
	}
	$n++;
}
$enabled = false;
if (!getDolGlobalString('MAIN_ENABLE_OVERWRITE_TRANSLATION')) {
	dolibarr_set_const($db, 'MAIN_ENABLE_OVERWRITE_TRANSLATION', 1, 'chaine', 0, '', $entity);
	$enabled = true;
}
$previouslang = getDolGlobalString('MAIN_LANG_DEFAULT');
if ($previouslang !== $lang) {
	dolibarr_set_const($db, 'MAIN_LANG_DEFAULT', $lang, 'chaine', 0, '', $entity);
}
$db->commit();

echo $n." fr_CA translations installed into ".$table." (entity ".$entity.").\n";
echo "MAIN_ENABLE_OVERWRITE_TRANSLATION ".($enabled ? "was off, now enabled" : "already enabled").".\n";
echo "MAIN_LANG_DEFAULT ".($previouslang !== $lang ? "changed from '".$previouslang."' to '".$lang."'" : "already '".$lang."'").".\n";
