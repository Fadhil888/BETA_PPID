<h2 style="font-size: 18px; font-weight: 700; color: #006316; border-bottom: 2px solid #006316; padding-bottom: 8px; margin-bottom: 15px;">
  Berita Terkini
</h2>
<ul class="small_catg popular_catg wow fadeInDown" style="list-style: none; padding-left: 0;">
  <?php 
    require_once __DIR__ . '/config/db.php';
    $newsList = get_kemenag_news(6);
    if (empty($newsList)):
  ?>
    <li style="padding: 15px 0; color: #64748b; font-size: 13px;">Belum ada berita yang dipublikasikan.</li>
  <?php else: ?>
    <?php foreach($newsList as $v): ?>
    <li style="margin-bottom: 15px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
      <div class="media wow fadeInDown"> 
        <a href="<?php echo htmlspecialchars($v['link']); ?>" target="_blank" class="media-left" style="padding-right: 12px;">
          <img src="<?php echo htmlspecialchars($v['img']); ?>" alt="..." style="width: 80px; height: 60px; object-fit: <?php echo htmlspecialchars($v['img_fit'] ?? 'cover'); ?>; object-position: <?php echo htmlspecialchars($v['img_position'] ?? 'center 50%'); ?>; border-radius: 4px;"/>
        </a>
        <div class="media-body">
          <h4 class="media-heading" style="font-size: 14px; font-weight: 700; line-height: 1.4; margin-bottom: 4px;">
            <a href="<?php echo htmlspecialchars($v['link']); ?>" target="_blank" style="color: #1e293b; text-decoration: none;">
              <?php echo htmlspecialchars($v['title']); ?>
            </a>
          </h4>
          <span class="meta_date" style="font-size: 11px; color: #64748b;">
            <i class="fa fa-calendar"></i> <?php echo htmlspecialchars($v['published_at'] ?? ''); ?>
          </span>
          <p style="font-size: 12px; color: #475569; margin: 4px 0 0 0; line-height: 1.5;">
            <?php 
              $words = explode(' ', $v['preview'] ?? '');
              echo htmlspecialchars(implode(' ', array_slice($words, 0, 14))) . "... ";
            ?>
            <a href="<?php echo htmlspecialchars($v['link']); ?>" target="_blank" style="color: #006316; font-weight: 600;">Selengkapnya &raquo;</a>
          </p>
        </div>
      </div>
    </li>
    <?php endforeach; ?>
  <?php endif; ?>
</ul>
