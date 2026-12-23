<?php
define("YII_ENABLE_ERROR_HANDLER",false);
// Load only framework classes. No HumHub bootstrap or database.
$protected = __DIR__.'/.sandbox/www/protected';
$loader = require "$protected/vendor/autoload.php";
$loader->addPsr4('humhub\\', "$protected/humhub");
$loader->addPsr4('plandalf\\checkout\\', __DIR__.'/plandalf');
require "$protected/vendor/yiisoft/yii2/Yii.php";
$config = require 'plandalf/config.php';
foreach ($config['events'] as [$class, $name, $callback]) {
    check(class_exists($class) && is_callable($callback));
}
check(class_exists(plandalf\checkout\Placement::class));
check(class_exists(plandalf\checkout\controllers\ConfigController::class));
$state = new class extends yii\base\Component {
    public function hasState($state) { return false; }
};
$app = new yii\web\Application([
    'id'=>'offline', 'basePath'=>__DIR__.'/.sandbox', 'runtimePath'=>__DIR__.'/.sandbox/runtime',
    'components'=>[
        'i18n'=>['translations'=>['*'=>['class'=>'yii\i18n\PhpMessageSource']]],
        'request'=>['scriptFile'=>__FILE__, 'scriptUrl'=>'/index.php','cookieValidationKey'=>bin2hex(random_bytes(16))],
        'installationState'=>$state,
        'view'=>['class'=>humhub\components\View::class],
    ],
    'modules'=>['plandalf'=>['class'=>$config['class']]],
]);
$app->controller = new yii\web\Controller('config',$app->getModule('plandalf'));
$app->getModule('plandalf')->set('settings',new class($settings) {
    public function __construct(public array $data) {}
    public function get($key, $default) { return json_encode($this->data); }
});
$options = $settings;
$error = '';
ob_start();
require 'plandalf/views/config/index.php';
$form = ob_get_clean();
check(str_contains($form, 'name="_csrf"') && substr_count($form,'Element type') === 3);
foreach (['Centred box','Panel from the side','Sheet from the bottom','Floating bar','Full screen','Site default','Strip at the top of the page','Add your site'] as $label) {
    check(str_contains($form,$label));
}
$app->response->headers->set('Content-Security-Policy', "default-src 'self'");
plandalf\checkout\Events::sitewide();
check(empty($app->view->jsFiles));
for ($i = 0; $i < 2; $i++) {
    ob_start();
    plandalf\checkout\Events::feed((object)['sender'=>(object)['streamAction'=>'//dashboard/dashboard/stream']]);
    check(str_contains(ob_get_clean(),'data-plandalf-present'));
}
$scripts = array_merge(...array_values($app->view->jsFiles));
check(count($scripts) === 1 && str_contains(reset($scripts),'async') && str_contains(reset($scripts),$host));
check(str_contains($app->response->headers->get('Content-Security-Policy'),'js.stripe.com'));
echo "Framework classes, CSRF input, labels, feed and async registration passed\n";
$app->set('user', new class extends yii\base\Component {
    public function isAdmin(): bool { return false; }
});
$controller = (new ReflectionClass(plandalf\checkout\controllers\ConfigController::class))->newInstanceWithoutConstructor();
try {
    $controller->actionIndex();
    check(false);
} catch (yii\web\ForbiddenHttpException) {
    echo "Non-admin blocked\n";
}
$app->setModule("dashboard",new class("dashboard") extends yii\base\Module {public bool $hideActivitySidebarWidget=false;});
$sidebar = new humhub\modules\dashboard\widgets\Sidebar();
plandalf\checkout\Events::sidebar((object)['sender'=>$sidebar]);
check($sidebar->widgets[0][1]['page'] === 'dashboard');
$app->view->jsFiles = [];
$app->getModule('plandalf')->settings->data['always'] = '1';
plandalf\checkout\Events::sitewide();
check(count($app->view->jsFiles) === 1);
echo "Sidebar placement and sitewide loader passed\n";
