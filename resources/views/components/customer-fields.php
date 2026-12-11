<?php
$values=$data['values']??[]; $fieldErrors=$data['fieldErrors']??[]; $prefix=$data['formPrefix']??'customer';
$value=static fn(string $key):string=>is_string($values[$key]??null)?$values[$key]:'';
$fields=[
    'name'=>['Имя','text','name',120,true],
    'phone'=>['Телефон с кодом страны','tel','tel',40,true],
    'email'=>['Электронная почта — необязательно','email','email',254,false],
    'comment'=>['Комментарий — необязательно','textarea','off',2000,false],
];
foreach ($fields as $key=>[$label,$type,$autocomplete,$max,$required]):
    $id=$prefix.'-'.$key; $error=$fieldErrors[$key]??null;
?>
<div class="field">
    <label for="<?= $escape($id) ?>"><?= $escape($label) ?></label>
    <?php if ($type==='textarea'): ?>
    <textarea class="field__control" id="<?= $escape($id) ?>" name="<?= $key ?>" rows="4" maxlength="<?= $max ?>" <?= $error?'aria-invalid="true" aria-describedby="'.$escape($id).'-error"':'' ?>><?= $escape($value($key)) ?></textarea>
    <?php else: ?>
    <input class="field__control" id="<?= $escape($id) ?>" name="<?= $key ?>" type="<?= $type ?>" autocomplete="<?= $autocomplete ?>" maxlength="<?= $max ?>" <?= $key==='name'?'minlength="2"':'' ?> value="<?= $escape($value($key)) ?>" <?= $required?'required':'' ?> <?= $error?'aria-invalid="true" aria-describedby="'.$escape($id).'-error"':'' ?>>
    <?php endif; ?>
    <?php if ($error): ?><p class="field__error" id="<?= $escape($id) ?>-error"><?= $escape($error) ?></p><?php endif; ?>
</div>
<?php endforeach; ?>
<div hidden><label>Оставьте поле пустым<input name="website" tabindex="-1" autocomplete="off"></label></div>
<div class="field">
    <label class="check"><input type="checkbox" id="<?= $escape($prefix) ?>-consent" name="consent" value="1" <?= $value('consent')==='1'?'checked':'' ?> required <?= isset($fieldErrors['consent'])?'aria-invalid="true" aria-describedby="'.$escape($prefix).'-consent-error"':'' ?>><span>Согласен на обработку указанных контактных данных для ответа на заявку.</span></label>
    <?php if (isset($fieldErrors['consent'])): ?><p class="field__error" id="<?= $escape($prefix) ?>-consent-error"><?= $escape($fieldErrors['consent']) ?></p><?php endif; ?>
</div>
