<?php
$fieldErrors=$data['fieldErrors']??[];
$prefix=$data['formPrefix']??'customer';
$labels=['name'=>'Имя','phone'=>'Телефон','email'=>'Электронная почта','comment'=>'Комментарий','consent'=>'Согласие','object_type'=>'Тип объекта','object_details'=>'Параметры объекта'];
?>
<?php if (isset($data['error'])): ?>
<div class="commerce__error stack" id="form-errors" role="alert" tabindex="-1" autofocus>
    <p><?= $escape($data['error']) ?></p>
    <?php if ($fieldErrors): ?><ul><?php foreach ($fieldErrors as $field=>$message): ?>
        <?php if (isset($labels[$field])): ?><li><a href="#<?= $escape($prefix.'-'.$field) ?>"><?= $escape($labels[$field].': '.$message) ?></a></li><?php endif; ?>
    <?php endforeach; ?></ul><?php endif; ?>
</div>
<?php endif; ?>
