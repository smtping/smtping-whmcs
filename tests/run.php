<?php
// The module on the real Illuminate database (the library WHMCS ships) and a real MySQL, against the fake API. Only WHMCS's own
// functions are replaced. One process per API key: the module keeps its settings and answers in static variables.
error_reporting(E_ALL & ~E_DEPRECATED);
define('WHMCS', true);
require __DIR__ . '/helpers.php';
require __DIR__ . '/vendor/autoload.php';
class_alias(Illuminate\Database\Capsule\Manager::class, 'WHMCS\Database\Capsule');
use WHMCS\Database\Capsule;

[$key, $bands] = [$argv[1], $argv[2]];
$db = new Capsule();
$db->addConnection(['driver' => 'mysql', 'host' => '127.0.0.1', 'database' => 'smtping_test', 'username' => getenv('DB_USER'), 'password' => getenv('DB_PASSWORD'), 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci']);
$db->setAsGlobal();

$hooks = [];
$log = [];
function add_hook($name, $priority, $callback) { $GLOBALS['hooks'][$name] = $callback; }
function logActivity($m) { $GLOBALS['log'][] = $m; }
function check_token($t) {}
function generate_token($t) { return ''; }

$plugin = plugin_copy(dirname(__DIR__), getenv('API')) . '/modules/addons/smtping';
require "$plugin/hooks.php";
require "$plugin/smtping.php";

foreach (['mod_smtping_cache', 'tbladdonmodules', 'tblclients'] as $t) {
    Capsule::schema()->dropIfExists($t);
}
Capsule::schema()->create('tbladdonmodules', function ($t) { $t->increments('id'); $t->string('module'); $t->string('setting'); $t->text('value')->nullable(); });
Capsule::schema()->create('tblclients', function ($t) { $t->increments('id'); $t->string('firstname'); $t->string('lastname'); $t->string('email'); $t->string('status'); $t->date('datecreated'); });
foreach (['api_key' => $key, 'check_checkout' => 'on', 'check_register' => 'on', 'log_blocked' => 'on', 'block_bands' => $bands] as $s => $v) {
    Capsule::table('tbladdonmodules')->insert(['module' => 'smtping', 'setting' => $s, 'value' => $v]);
}
foreach (['risky@corp.example', 'gone@catchall.example', 'gone@corp.example'] as $e) {
    Capsule::table('tblclients')->insert(['firstname' => 'Jane', 'lastname' => 'Doe', 'email' => $e, 'status' => 'Active', 'datecreated' => date('Y-m-d')]);
}
check('the module activates', 'success', smtping_activate()['status']);
$refused = ['Please use a valid, permanent email address.'];
$checkout = function ($email) { return $GLOBALS['hooks']['ShoppingCartValidateCheckout'](['custtype' => 'new', 'email' => $email]); };
$page = function (array $post) {
    $_SERVER['REQUEST_METHOD'] = $post ? 'POST' : 'GET';
    $_POST = $post;
    ob_start();
    smtping_output(['modulelink' => 'addonmodules.php?module=smtping']);
    return ob_get_clean();
};

if ($key === 'new' && $bands === 'Avoid only') {
    check('checkout accepts a risky address', [], $checkout('risky@corp.example'));
    check('... and stores it', ['status' => 'risky', 'band' => 'judgement'], Smtping\Whmcs\Store::get('risky@corp.example'));
    check('registration accepts it too', [], $hooks['ClientDetailsValidation'](['email' => 'risky@corp.example']));
    check('a resolved valid is accepted', [], $checkout('ok@catchall.example'));
    check('a verdict this version does not know is accepted', [], $checkout('later@corp.example'));
    check('an invalid one is refused', $refused, $checkout('gone@catchall.example'));
    check('... and logged', ['SMTPing: blocked gone@catchall.example (invalid)'], $log);
} elseif ($key === 'new') {
    check('risky is refused only when the owner blocks judgement', $refused, $checkout('risky@corp.example'));
} else {
    check('a retired valid_catchall without a band is accepted', [], $checkout('info@catchall.example'));
}

check('a job starts', true, strpos($page(['smtping_action' => 'start', 'scope' => 'active']), 'Verification started for') !== false);
$html = $page(['smtping_action' => 'fetch', 'job_id' => 'job-1']);
$counts = $key === 'new' ? 'safe: 1, judgement: 3, avoid: 1.' : 'safe: 2, judgement: 1, avoid: 1.';
check('the results are saved', true, strpos($html, 'Results saved. ' . $counts) !== false);
check('the resolved catch-alls are shown, in the message and the table, only when the API gives them', $key === 'new' ? 2 : 0, substr_count($html, 'Catch-all resolved'));
check('with their counts', $key === 'new', strpos($html, 'Catch-all resolved: 1 valid, 1 invalid') !== false);
check('the credits are shown', true, strpos($html, '<strong>42</strong>') !== false);
$list = substr($html, strpos($html, 'Clients with a blocked address'));
check('the risky client is listed only when judgement is blocked', $key === 'new' && $bands !== 'Avoid only', strpos($list, 'risky@corp.example') !== false);
check('the invalid client is listed', true, strpos($list, $key === 'new' ? 'gone@catchall.example' : 'gone@corp.example') !== false);
check('the module deactivates', 'success', smtping_deactivate()['status']);
echo "All good: $key, $bands\n";
