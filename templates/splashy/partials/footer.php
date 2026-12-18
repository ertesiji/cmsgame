<?php
$social = json_decode($config['splashy_social_links'] ?? '', true);
$footerGroups = [
    'Popular genres' => ['gamepad', [
        'category/puzzle-games'=>'Puzzle Games','category/racing-games'=>'Racing Games','category/arcade-games'=>'Arcade Games',
        'category/adventure-games'=>'Adventure Games','category/shooting-games'=>'Shooting Games','categories'=>'All categories',
    ]],
    'Game themes' => ['shapes', [
        'tag/car'=>'Car Games','tag/stickman'=>'Stickman Games','tag/dress-up'=>'Dress-Up Games',
        'tag/fishing'=>'Fishing Games','tag/kids'=>'Kids Games','tags'=>'All tags',
    ]],
    'Collections' => ['layer-group', [
        'new-games'=>'New Games','tag/2-player'=>'2 Player','tag/multiplayer'=>'Multiplayer','best-games'=>'Most Played',
        'most-liked'=>'Most Liked','random'=>'Random Game',
    ]],
    'Help & info' => ['circle-info', [
        'favorite-games'=>'My Games','about'=>'About','contact'=>'Contact & reporting',
        'privacy'=>'Privacy','terms'=>'Terms of use','cookie-policy'=>'Cookie policy',
    ]],
];
?>
<footer class="splashy-footer">
    <div class="splashy-footer__inner">
        <div class="splashy-footer__brand">
            <a href="<?=cg_e(cg_url())?>" aria-label="<?=cg_e($cgBrand)?> home">
                <img src="<?=cg_e($cgAsset.'/image/splashy.png')?>" alt="" width="42" height="42" loading="lazy">
                <span class="splashy-wordmark" aria-hidden="true"><?php foreach (str_split('Splashy') as $letter): ?><span><?=$letter?></span><?php endforeach; ?></span>
            </a>
            <p class="splashy-footer__lead">Free online games</p>
            <p>Play in your browser on desktop, phone or tablet.</p>
            <div class="splashy-footer__language"><?= $cgLanguageMenu ?? '' ?></div>
            <div class="splashy-social" aria-label="Social profiles">
                <?php foreach (splashy_social_platforms() as $key => [$label,$domains]):
                    $url = splashy_social_url($social[$key] ?? '', $domains);
                    $icon = $key === 'x' ? '<span aria-hidden="true">X</span>' : '<i class="fa-brands fa-'.$key.'" aria-hidden="true"></i>';
                    if ($url): ?>
                        <a class="splashy-social__<?=$key?>" href="<?=cg_e($url)?>" aria-label="<?=cg_e($label)?>" target="_blank" rel="noopener noreferrer"><?=$icon?></a>
                    <?php else: ?>
                        <span class="splashy-social__<?=$key?> splashy-social__disabled" role="img" aria-label="<?=cg_e($label.' profile unavailable')?>" title="<?=cg_e($label)?>"><?=$icon?></span>
                    <?php endif;
                endforeach; ?>
            </div>
        </div>
        <?php foreach ($footerGroups as $heading => [$icon, $links]): ?>
            <nav aria-label="<?=cg_e($heading)?>">
                <h2><i class="fa-solid fa-<?=cg_e($icon)?>" aria-hidden="true"></i><?=cg_e($heading)?></h2>
                <?php foreach ($links as $route => $label): ?>
                    <a href="<?=cg_e(cg_url($route))?>"><?=cg_e($label)?></a>
                <?php endforeach; ?>
            </nav>
        <?php endforeach; ?>
        <small>&copy; <?=date('Y')?> <?=cg_e($cgBrand)?>. Games are provided by GameMonetize and belong to their creators.</small>
    </div>
</footer>
