<?php
declare(strict_types=1);
namespace GDO\LinkUUp\Method;

use GDO\Core\{Application, GDT, GDT_JSON, GDT_Object, MethodAjax};
use GDO\DB\Database;
use GDO\LinkUUp\Commerce\{Access, PublicMenu};
use GDO\LinkUUp\LUP_Room;
use GDO\User\GDO_User;

/** Read-only public card. The local pilot is disabled by default. */
final class GastroMenu extends MethodAjax
{
    public function gdoParameters(): array
    {
        return [GDT_Object::make('room')->table(LUP_Room::table())->notNull()];
    }

    public function hasPermission(GDO_User $user, string &$error, array &$args): bool
    {
        $allowed = GastroLocal::pilotEnabled()
            && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            && GastroLocal::localAppRequest()
            && in_array($_SERVER['HTTP_ORIGIN'] ?? '', ['', Access::origin()], true);
        if (!$allowed) {
            $error = 'err_not_allowed';
        }
        return $allowed;
    }

    public function execute(): GDT
    {
        header('Cache-Control: no-store');
        try {
            $error = '';
            $args = [];
            if (!$this->hasPermission(GDO_User::current(), $error, $args)) {
                throw new \RuntimeException('Pilot unavailable', 403);
            }
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
                throw new \RuntimeException('Read only', 405);
            }
            $id = (string)$this->gdoParameterValue('room')->getID();
            return GDT_JSON::make()->value(PublicMenu::read(Database::instance()->getLink(), $id));
        } catch (\Throwable $e) {
            Application::setResponseCode(in_array($e->getCode(), [403, 405], true) ? $e->getCode() : 503);
            return GDT_JSON::make()->value(['error' => 'Karte momentan nicht verfügbar']);
        }
    }
}
