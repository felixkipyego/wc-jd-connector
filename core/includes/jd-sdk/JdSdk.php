<?php
/**
 * JD SDK entry file
 * Please do not modify this file unless you know how to modify it and how to restore it
 */

/**
 * start with defining constants
 * Define these constants before include("JdSdk.php"), do not modify this file directly, in order to facilitate upgrade coverage
 */
/**
 * SDK working directory
 * Store logs, JD caches data
 */
if (!defined("JD_SDK_WORK_DIR"))
{
	define("JD_SDK_WORK_DIR", "/tmp/");
}
/**
 * Is it in development mode
 * When developing programs on your own computer, don't set it to false, so as not to cause your code modification to not take effect due to caching
 * After deploying to the production environment for official operation, if the performance pressure is high, you can set this constant to false, which can improve the running speed (the corresponding price is that you need to clear the cache next time you upgrade the program)
 */
if (!defined("JD_SDK_DEV_MODE"))
{
	define("JD_SDK_DEV_MODE", true);
}
/**
 * End of definition constant
 */

/**
 * Find the lotus.php entry file and initialize lotus.php
 * lotus.php is a third-party php framework, its home page is at: lotus.php.googlecode.com
 */
$lotusHome = dirname(__FILE__) . DIRECTORY_SEPARATOR . "lotusphp_runtime" . DIRECTORY_SEPARATOR;
include($lotusHome . "Lotus.php");
$lotus = new Lotus;
$lotus->option["autoload_dir"] = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'jd';
$lotus->devMode = JD_SDK_DEV_MODE;
$lotus->defaultStoreDir = JD_SDK_WORK_DIR;
$lotus->init();