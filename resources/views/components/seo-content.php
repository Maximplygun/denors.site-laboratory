<?php if(!empty($seo['body_text'])): ?>
<section class="seo-content stack<?= array_key_exists('homeContent',$data)?' container':'' ?>" aria-label="Дополнительная информация">
<?php $data['contentBlocks']=\Denors\Content\ContentBlocks::parse($seo['body_text']);require __DIR__.'/content-blocks.php'; ?>
</section>
<?php endif; ?>
