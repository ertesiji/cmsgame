<?php
$game = $cgGame;
$data = gameData($game);
$cover = cg_image($game);
$title = (string)$game['name'];
$gameId = (int)$game['game_id'];
$genreId = (int)$game['category'];
$playUrl = (string)($data['file_url'] ?? $data['file'] ?? $game['file']);
if (!preg_match('~^https?://~i', $playUrl)) $playUrl = cg_url('data-games/'.ltrim($playUrl, '/'));
$genre = cg_rows('SELECT id,name FROM gm_categories WHERE id=?', 'i', [$genreId])[0] ?? null;
$genreUrl = $genre ? cg_url('category/'.cg_category_slug($genre)) : '';
$related = cg_games('g.category=? AND g.game_id<>?', 'ii', [$genreId,$gameId], 15);
$excluded = [$gameId, ...array_map('intval', array_column($related, 'game_id'))];
$slots = implode(',', array_fill(0, count($excluded), '?'));
$moreGames = cg_games('g.game_id NOT IN ('.$slots.')', str_repeat('i', count($excluded)), $excluded, 30);
$likes = (int)$game['like_count'];
$dislikes = (int)$game['dislike_count'];
$votes = $likes + $dislikes;
$plays = (int)$game['plays'];
$description = gm_render_game_description((string)$game['description']);
$plain = trim(html_entity_decode(strip_tags(preg_replace('~</(?:p|li|h[1-6])>|<br\s*/?>~i', ' ', $description)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$plain = preg_replace('/\s+/u', ' ', $plain);
$hasExcerpt = mb_strlen($plain) > 250;
$walkthrough = gm_deferred_walkthrough($game);
$controls = trim(strip_tags(html_entity_decode(html_entity_decode((string)($game['instructions'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$controls = preg_replace('/^Controls(?:\s*:\s*|\s+)/i', '', $controls);
$controls = preg_replace('/\s+middot\s+/i', ' · ', $controls);
$tagIds = json_decode((string)($game['tags_ids'] ?? ''), true);
$tagIds = is_array($tagIds) ? array_slice(array_values(array_unique(array_filter(array_map('intval', $tagIds), fn($id) => $id > 0))), 0, 32) : [];
$tags = [];
if ($tagIds) {
    $tagSlots = implode(',', array_fill(0, count($tagIds), '?'));
    $tags = cg_rows("SELECT name,url FROM gm_tags WHERE id IN ($tagSlots) AND url<>'' ORDER BY name", str_repeat('i',count($tagIds)),$tagIds);
}
?>
<div class="splashy-game-stage<?=$related ? '' : ' splashy-game-stage--single'?>">
    <div class="splashy-game-stage__center">
        <section class="clover-player-card splashy-game-player" aria-label="Game player">
            <div id="clover-player" class="clover-player" data-game-id="<?=$gameId?>" data-game-title="<?=cg_e($title)?>" data-play-url="<?=cg_e($playUrl)?>" style="--game-cover:url(&quot;<?=cg_e($cover)?>&quot;)">
                <div class="clover-player-bg" aria-hidden="true">
                    <div class="gm-stage-preview" data-gm-preview="<?=cg_e($game['wt_video'] ?? '')?>"></div>
                </div>
                <div class="clover-launch">
                    <img src="<?=cg_e($cover)?>" width="352" height="198" alt="<?=cg_e($title)?>" fetchpriority="high" decoding="async">
                    <button class="clover-play" type="button" data-play><i class="fa-solid fa-play" aria-hidden="true"></i> Play</button>
                </div>
            </div>
            <div class="splashy-player-bar">
                <div class="splashy-player-name">
                    <img src="<?=cg_e($cover)?>" alt="" width="42" height="42" decoding="async">
                    <div>
                        <strong><?=cg_e($title)?></strong>
                        <?php if ($genre): ?><a href="<?=cg_e($genreUrl)?>"><?=cg_e($genre['name'])?></a><?php endif; ?>
                    </div>
                </div>
                <div class="splashy-player-actions" role="group" aria-label="Game actions">
                    <?php if ($walkthrough !== ''): ?>
                        <button type="button" class="splashy-video-button" id="splashy-video-button" aria-expanded="false" aria-controls="splashy-walkthrough"><i class="fa-solid fa-video" aria-hidden="true"></i><span>Video</span></button>
                    <?php endif; ?>
                    <button type="button" data-vote="like" aria-label="Like"><i class="fa-regular fa-thumbs-up" aria-hidden="true"></i><span><?=$likes?></span></button>
                    <button type="button" data-vote="dislike" aria-label="Dislike"><i class="fa-regular fa-thumbs-down" aria-hidden="true"></i><span><?=$dislikes?></span></button>
                    <button type="button" data-favorite="<?=$gameId?>" aria-label="Save to favorites" aria-pressed="false"><i class="fa-regular fa-heart" aria-hidden="true"></i><span>Save</span></button>
                    <button type="button" data-report><i class="fa-regular fa-flag" aria-hidden="true"></i><span>Report</span></button>
                    <button type="button" data-fullscreen aria-label="Fullscreen"><i class="fa-solid fa-expand" aria-hidden="true"></i><span>Full</span></button>
                </div>
            </div>
        </section>
    </div>
    <?php if ($related): ?>
        <aside class="splashy-game-rail splashy-game-rail--left" aria-label="Related games on the left">
            <?php foreach (array_slice($related, 0, 5) as $i=>$item) echo cg_tile($item,$i,false); ?>
        </aside>
        <aside class="splashy-game-rail splashy-game-rail--right" aria-label="Related games">
            <?php foreach (array_slice($related, 5) as $i=>$item) echo cg_tile($item,$i,false); ?>
        </aside>
    <?php endif; ?>
</div>
<?=gm_deferred_game_media_assets()?>
<?php if ($walkthrough !== ''): ?>
    <section id="splashy-walkthrough" class="splashy-walkthrough" aria-labelledby="splashy-walkthrough-title" hidden>
        <div class="splashy-walkthrough__head">
            <h2 id="splashy-walkthrough-title" tabindex="-1">Video walkthrough</h2>
            <button type="button" id="splashy-video-close" aria-label="Close video"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <?=str_replace('data-gm-walkthrough=', 'data-splashy-walkthrough=', $walkthrough)?>
    </section>
<?php endif; ?>
<?php if ($moreGames): ?>
    <section class="splashy-game-more" aria-labelledby="splashy-game-more-title">
        <h2 id="splashy-game-more-title">More games to play</h2>
        <div class="splashy-game-more__grid">
            <?php foreach ($moreGames as $item) echo cg_tile($item,99,false); ?>
        </div>
    </section>
<?php endif; ?>
<article class="splashy-game-guide" aria-labelledby="splashy-game-title">
    <div class="splashy-game-guide__intro">
        <img src="<?=cg_e($cover)?>" alt="" width="150" height="150" loading="lazy" decoding="async">
        <div>
            <nav class="splashy-game-crumb" aria-label="Breadcrumb">
                <a href="<?=cg_e(cg_url())?>">Games</a>
                <?php if ($genre): ?><i class="fa-solid fa-angle-right" aria-hidden="true"></i><a href="<?=cg_e($genreUrl)?>"><?=cg_e($genre['name'])?></a><?php endif; ?>
            </nav>
            <h1 id="splashy-game-title"><?=cg_e($title)?></h1>
            <?php if ($hasExcerpt): ?>
                <div class="splashy-game-story">
                    <p class="splashy-game-story__excerpt"><?=cg_e(mb_strimwidth($plain,0,250,'…','UTF-8'))?></p>
                    <details>
                        <summary><span class="splashy-game-story__more">Show more</span><span class="splashy-game-story__less">Show less</span></summary>
                        <div class="splashy-game-story__full"><?=$description?></div>
                    </details>
                </div>
            <?php elseif ($description !== ''): ?>
                <div class="splashy-game-story"><?=$description?></div>
            <?php endif; ?>
        </div>
    </div>
    <dl class="splashy-game-facts">
        <div><i class="fa-solid fa-star" aria-hidden="true"></i><div><dt>Rating</dt><dd><?=$votes ? round(100*$likes/$votes).'% liked' : 'Not rated yet'?></dd></div></div>
        <div><i class="fa-solid fa-gamepad" aria-hidden="true"></i><div><dt>Play count</dt><dd><?=number_format($plays)?> <?=$plays === 1 ? 'play' : 'plays'?></dd></div></div>
        <div><i class="fa-solid fa-display" aria-hidden="true"></i><div><dt>Works on</dt><dd><?= !empty($game['mobile']) ? 'Desktop and mobile' : 'Desktop' ?></dd></div></div>
        <?php if ($genre): ?><div><i class="fa-solid fa-tag" aria-hidden="true"></i><div><dt>Category</dt><dd><a href="<?=cg_e($genreUrl)?>"><?=cg_e($genre['name'])?></a></dd></div></div><?php endif; ?>
    </dl>
    <?php if ($controls !== ''): ?>
        <section class="splashy-game-controls"><h2>How to play</h2><p><?=nl2br(cg_e($controls))?></p></section>
    <?php endif; ?>
    <?php if ($tags): ?>
        <nav class="splashy-game-tags" aria-label="Game tags">
            <?php foreach ($tags as $tag): ?><a href="<?=cg_e(cg_url('tag/'.rawurlencode($tag['url'])))?>"><?=cg_e($tag['name'])?></a><?php endforeach; ?>
        </nav>
    <?php endif; ?>
</article>
