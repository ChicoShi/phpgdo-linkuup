<?php
declare(strict_types=1);
namespace GDO\Core {
    class GDT {}
    class GDT_JSON extends GDT {
        public array $data;
        public static function make(): self {return new self();}
        public function value(array $data): self {$this->data = $data; return $this;}
    }
    class MethodAjax {}
    class Application {
        public static int $code = 200;
        public static function setResponseCode(int $code): void {self::$code = $code;}
    }
}
namespace GDO\User {
    class GDO_User {
        public static function current(): self {return new self();}
    }
}
namespace {
    use GDO\Core\Application;
    use GDO\LinkUUp\Commerce\PublicMenu;
    use GDO\LinkUUp\Method\GastroMenu;
    if (PHP_SAPI !== 'cli') exit(1);
    require __DIR__.'/../Commerce/PublicMenu.php';
    require __DIR__.'/../Commerce/Access.php';
    require __DIR__.'/../Method/GastroLocal.php';
    require __DIR__.'/../Method/GastroMenu.php';
    function check(bool $ok): void {
        if (!$ok) throw new RuntimeException('Guest menu check failed');
    }
    $item = ['id'=>'a', 'name'=>'Wasser', 'priceCents'=>200, 'available'=>true];
    $state = ['orderingEnabled'=>true, 'venue'=>['owner'=>'2'], 'menu'=>[$item + ['internal'=>'private']],
              'orders'=>['private'], 'wallet'=>['private'], 'csrf'=>'private'];
    foreach ([false,true] as $eligible) {
        foreach ([null, false, 1, true] as $published) {
            $state['menuPublished'] = $published;
            $card = PublicMenu::project('1', 'Bar', $state, $eligible);
            $show = $eligible && $published === true;
            check($card['menuPublished'] === $show && $card['orderingEnabled'] === $show);
            check($card['menu'] === ($show ? [$item] : []));
            check($card['readOnly'] && !$card['canManage'] && !$card['canOrder'] && !$card['orders']);
            check(!str_contains(json_encode($card), 'private'));
        }
    }
    $state['orderingEnabled'] = false;
    $paused = PublicMenu::project('1', 'Bar', $state, true);
    check($paused['menu'] === [$item] && !$paused['orderingEnabled']);
    check(PublicMenu::project('1', 'Bar', null, true)['menu'] === []);

    $api = new GastroMenu();
    $_SERVER = ['REMOTE_ADDR'=>'127.0.0.1','HTTP_HOST'=>'app.localhost','REQUEST_METHOD'=>'GET'];
    $api->execute();
    check(Application::$code === 403);
    define('GDO_LINKUUP_GASTRO_LOCAL_PILOT', true);
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $api->execute();
    check(Application::$code === 405);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
    $api->execute();
    check(Application::$code === 403);
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    $_SERVER['HTTP_ORIGIN'] = 'https://other.invalid';
    Application::$code = 200;
    $api->execute();
    check(Application::$code === 403);
    echo "Guest menu projection and local GET policy passed\n";
}
