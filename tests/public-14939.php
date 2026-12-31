<?php
declare(strict_types=1);
// php tests/public-14939.php [Pfad zu GDO7.php] – ohne Datenbank, Sitzungen oder Formularversand.
namespace GDO\User {
    final class GDO_User {
        public function __construct(private bool $member, public bool $rooms = false) {}
        public function isMember(): bool { return $this->member; }
    }
}
namespace GDO\LinkUUp {
    final class LUP_Room {
        public static function getEditableRooms(\GDO\User\GDO_User $user): array {
            return $user->rooms ? [new self()] : [];
        }
    }
}
namespace {
    use GDO\Core\{Application,GDT_Checkbox,GDT_Template};
    use GDO\Form\GDT_Form;
    use GDO\Language\Trans;
    use GDO\LinkUUp\Method\OperatorApply;
    use GDO\LinkUUp\Module_LinkUUp;
    use GDO\Login\Method\Form;
    use GDO\Net\GDT_Url;
    use GDO\UI\{GDT_Page,GDT_Redirect};
    use GDO\User\GDO_User;

    if (PHP_SAPI !== 'cli') exit;
    const GDO_LANGUAGE = 'de', GDO_WEB_ROOT = '/', GDO_SEO_URLS = true,
        GDO_GDT_DEBUG = false, GDO_LOG_PROFILE = false, GDO_ERROR_DIE = true;
    $root = dirname(__DIR__);
    require $argv[1] ?? dirname(__DIR__, 3) . '/GDO7.php';
    require "$root/Module_LinkUUp.php";
    require "$root/Method/OperatorApply.php";
    Application::init();
    $module = (new ReflectionClass(Module_LinkUUp::class))->newInstanceWithoutConstructor();
    Trans::$CACHE['de'] = require "$root/lang/linkuup_de.php";
    GDT_Template::$THEMES = ['bs5' => GDO_PATH . 'GDO/Bootstrap5Theme/thm/bs5/'];

    function check(bool $ok, string $test): void {
        if (!$ok) throw new RuntimeException($test);
        echo "OK $test\n";
    }

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $apply = OperatorApply::make();
    $target = href('LinkUUp', 'OperatorApply');
    $redirect = $apply->checkPermission(new GDO_User(false));
    check(!$apply->isGuestAllowed() && $redirect instanceof GDT_Redirect &&
        $redirect->redirectTime === 0 && $redirect->href === href('Login', 'Form', '&_backto=' . rawurlencode($target)),
        'Antrag ohne Anmeldung führt direkt zum Mitgliederlogin');
    parse_str(parse_url($redirect->href, PHP_URL_QUERY), $params);
    $me = Form::make()->inputs($params);
    $form = GDT_Form::make('form')->titleRaw('Anmeldung');
    $form->addFields(GDT_Checkbox::make('bind_ip')->initial('1'), GDT_Url::make('_backto')->allowInternal()->hidden());
    $module->hookLoginForm($form);
    check($form->getField('bind_ip')->getVar() === '1' &&
        $form->getField('bind_ip')->attr('aria-describedby') === 'lup-bind-ip-help',
        'IP-Hinweis verknüpft und Voreinstellung erhalten');
    $back = $form->getField('_backto');
    check(str_contains($back->renderForm(), 'value="' . html($target) . '"') &&
        $form->renderText() === t('lup_operator_login'), 'Formular übernimmt das feste Antragsziel');

    foreach ([
        [false, null, 'Welcome'],
        [true, null, 'Statistics'],
        [false, $back->getVar(), 'OperatorApply'],
        [true, $back->getVar(), 'OperatorApply'],
        [false, href('LinkUUp', 'Main'), 'Welcome'],
    ] as [$rooms, $returnTo, $expected]) {
        $me = Form::make()->inputs(['_backto' => $returnTo]);
        $page = GDT_Page::instance()->reset();
        $module->hookUserAuthenticated(new GDO_User(true, $rooms));
        $links = array_values($page->topResponse()->getFields());
        check(count($links) === 1 && $links[0]->href === href('LinkUUp', $expected),
            ($rooms ? 'Mit Ort' : 'Ohne Ort') . ' · ' . ($returnTo ?? 'regulär') . ' → ' . $expected);
    }
}
