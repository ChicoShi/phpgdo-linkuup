<?php
/** @var \GDO\Form\GDT_Form $form */
// Use the configured fields with their labels, validation errors and optional captcha.
$login = $form->getField('login');
$email = $form->getField('email');
$login?->label('username');
$email?->label('email');
if (isset($login->pattern))
{
    // HTML pattern uses Unicode sets and requires a literal hyphen to be escaped.
    $login->pattern(str_replace('[-_', '[\-_', $login->pattern));
}
if ($login && $email)
{
    $form->text('lup_recovery_choice');
}
$form->actions()->getField('submit')?->label('lup_recovery_submit');
?>
<div class="lup-recovery"><?=$form->render()?></div>
