<?php
/**
 * -----------------------------------------------------------------------------
 * @package     smartVISU
 * @author      Martin Gleiß, Wolfram v. Hülsen
 * @copyright   2012 - 2026
 * @license     GPL [http://www.gnu.de]
 * -----------------------------------------------------------------------------
 */


// get config-variables 
require_once '../../lib/includes.php';
require_once const_path_system.'class_cache.php';

$request = array_merge($_GET, $_POST);
$force = isset($request["force"]) && $request["force"] == 1;
$cache = new class_cache('updchk.json');
$cache_duration_minutes = 1440;
$cacheValid = $cache->hit($cache_duration_minutes);
$cookieSet = !empty($_COOKIE['updchk']);

if ((!$cookieSet && !$cacheValid) || $force) {
    // we don't need error handling here. Just retry next time if server contact fails
    set_error_handler(
        function($errno, $errstr, $errfile, $errline){
            if (\defined('config_debug') && config_debug == 1)
                return false;    // hand over to standard error reporting
            else
                return true;
            }
        ,E_ALL);
        
    // we stop loading info from smartvisu.de (main version only) since its content is not reliably updated any more 
    // $url_sv = "https://smartvisu.de/download/check.php?local=".(isset($request["local"]) ? $request["local"] : config_version_major.".".config_version_minor);
    // $data_sv = json_decode(file_get_contents($url_sv, false));

    // get contents of remote version-info.php on github master branch (main version plus revision)
    $versionMajor = '';
    $versionMinor = '';
    $versionRevision = '';
    $ret["local"] = config_version_full; 

    $url = "https://updchk.smartvisu.workers.dev?id=".urlencode(config_update_info);
    $remoteVersion = file($url);

    if($remoteVersion === false){ // fall back if worker does not work ;)
        $url = "https://raw.githubusercontent.com/martin-gleiss/smartvisu/master/";
        $remoteVersion = file($url.'version-info.php');
    }

    if($remoteVersion !== false){
        // Filter version info from the array
        $versionMajor = substr ($remoteVersion [2], 33, -4);
        $versionMinor = substr ($remoteVersion [3], 33, -4);
        $versionRevision = substr ($remoteVersion [4], 36, -4);

        $ret["update"] = (($versionMajor > config_version_major) or ($versionMinor > config_version_minor) or ($versionRevision > config_version_revision) ? true : false);
        $extension = "";
        //if ((isset($data_sv) && !$data_sv->update) && $ret["update"]) 
            $extension = ' ('.trans('update', 'github').')';
        $ret["remote"] = $versionMajor.".".$versionMinor.".".$versionRevision.$extension;
        
        if (config_version_revision >= "a") {
            $ret["update"] = true;
            $ret["icon"] = 'message_attention.svg';
            $ret["text"] = trans('update','develop');
        }
        else {
            if ( $ret["update"] ) {
                $ret["icon"] = 'message_attention.svg';
                $ret["text"] = trans('update','newer');
            }
            else {
                $ret["icon"] = 'message_ok.svg';
                $ret["text"] = trans('update','ok');
            }
        }
        $cache->write(json_encode($ret));
    }
    else {
        $ret["update"] = false;
        $ret["icon"] = 'text_na.svg';
        $ret["text"] = trans('update','fail');
    }

    if ($ret["update"]){
        $basepath = substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), 0, -\strlen(substr($_SERVER['SCRIPT_FILENAME'], \strlen(const_path))));
        $exptime = time()+3600*24*7; // 1 week until next version check
        setcookie('updchk', 'version checked', ['expires' => $exptime, 'path' => $basepath, 'samesite' => 'Lax']); 
    }
}
else  // no update check
{
    if ($cacheValid) {
        $ret = json_decode($cache->read(), true);
        $ret["update"] = $ret["update"] && !$cookieSet;
    }
    else {
        $ret["update"] = false;
        $ret["icon"] = 'message_ok.svg';
        $ret["text"] = trans('update','skip');
    }
}    
echo json_encode($ret);
?>
