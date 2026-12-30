<?php
/** @var \GDO\UI\GDT_Message $field */
if ($field->getName() !== 'cmsg_message')
{
    require GDO_PATH . 'GDO/UI/tpl/message_form.php';
    return;
}
?>
<div class="gdt-container lup-contact-message<?=$field->classError()?>">
    <div class="form-label"><label<?=$field->htmlForID()?>><?=$field->renderLabel()?></label></div>
    <textarea class="form-control"<?=$field->htmlID()?><?=$field->htmlName()?><?=$field->htmlRows()?>
        <?=$field->htmlFocus()?><?=$field->htmlRequired()?><?=$field->htmlDisabled()?>><?=html($field->getVarInput())?></textarea>
    <?=$field->htmlError()?>
</div>
