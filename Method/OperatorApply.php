<?php
declare(strict_types=1);
namespace GDO\LinkUUp\Method;
use GDO\Core\{Application,GDT,GDT_String,GDT_Text,GDT_Select};
use GDO\Form\{MethodForm,GDT_Form,GDT_AntiCSRF,GDT_Submit};
use GDO\LinkUUp\Commerce\OperatorApplications;
use GDO\LinkUUp\LUP_Room;
use GDO\User\GDO_User;
use GDO\UI\{GDT_Paragraph,GDT_Redirect};
final class OperatorApply extends MethodForm
{
    public function getMethodTitle(): string {return 'Betrieb anmelden';}

    public function isGuestAllowed(): bool { return false; }

    public function checkPermission(GDO_User $user, bool $silent = false): ?GDT
    {
        // The framework checks permissions before LinkUUp's layout hook runs.
        // A public page visit goes straight to the normal member login.
        if (!$silent && !$user->isMember() && Application::$MODE_DETECTED === GDT::RENDER_WEBSITE &&
            !Application::instance()->isAPI() && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET')
        {
            $back = rawurlencode(href('LinkUUp', 'OperatorApply'));
            return GDT_Redirect::make()->href(href('Login', 'Form', '&_backto=' . $back))->time(0);
        }
        return parent::checkPermission($user, $silent);
    }

    protected function createForm(GDT_Form $form): void
    {
        $uid=GDO_User::current()->getID();$choices=[];
        if(ctype_digit((string)$uid))foreach(LUP_Room::table()->allWhere('room_owner='.$uid.' AND room_deleted IS NULL') as $room)$choices[$room->getID()]=$room->gdoVar('room_name');
        $form->addField(GDT_Paragraph::make()->textRaw('Wir prüfen deine Angaben und besprechen das Betreiberangebot mit dir. Erst danach wird dein Zugang freigeschaltet.'));
        $form->addField(GDT_Select::make('room')->choices($choices)->emptyLabelRaw('Neue Location anmelden')->labelRaw('Vorhandene eigene Location'));
        foreach(['business'=>['Name der Einrichtung',160],'kind'=>['Art der Einrichtung',100],'address'=>['Vollständige Geschäftsanschrift',300],'contact'=>['Verantwortliche Kontaktperson',160],'email'=>['Geschäftliche E-Mail',254],'phone'=>['Telefon (optional)',80]] as $key=>[$label,$max])$form->addField(GDT_String::make($key)->labelRaw($label)->max($max)->notNull($key!=='phone'));
        $form->addField(GDT_Text::make('details')->labelRaw('Ihre Rolle im Betrieb und gewünschte Nutzung')->max(2000)->notNull());
        $form->addField(GDT_AntiCSRF::make());$form->actions()->addField(GDT_Submit::make()->labelRaw('Antrag zur Prüfung senden'));
    }
    public function formValidated(GDT_Form $form): GDT
    {
        $in=[];foreach(['business','kind','address','contact','email','phone','details'] as $key)$in[$key]=(string)$form->getFormVar($key);
        $rid=$form->getFormVar('room');
        try{OperatorApplications::submit((string)GDO_User::current()->getID(),(!$rid||$rid==='0')?null:$rid,$in);return \GDO\UI\GDT_Container::make()->addFields(GDT_Paragraph::make()->textRaw('Ihr Antrag wurde gespeichert. Das Team prüft die Angaben; Freischaltung und Vertragsklärung erfolgen manuell.'), \GDO\UI\GDT_Link::make()->textRaw('Zum Antragsstatus')->href(href('LinkUUp','OperatorApply')));}
        catch(\RuntimeException $e){$form->errorRaw(in_array($e->getCode(),[400,403,404,409],true)?$e->getMessage():'Die Antragsprüfung ist momentan nicht verfügbar. Bitte später erneut versuchen.');return $this->renderPage();}
    }
    public function renderPage(): GDT
    {return $this->templatePHP('page/operator_applications.php',['form'=>$this->getForm(),'rows'=>OperatorApplications::applications((string)GDO_User::current()->getID()),'review'=>false]);}
}
