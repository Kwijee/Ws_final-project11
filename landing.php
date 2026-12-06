<?php
require_once __DIR__ . '/includes/bootstrap.php';
$landingPage = true;
$pageTitle = 'Book a court';
$featuredEvent = $pdo->query("SELECT name,tournament_date FROM tournaments WHERE tournament_date>=CURDATE() ORDER BY tournament_date,start_time LIMIT 1")->fetch();
require __DIR__ . '/includes/header.php';
?>
<section class="landing-hero" aria-labelledby="landing-title">
 <div class="landing-visual" aria-hidden="true">
  <div class="landing-paddle"><i></i></div>
  <div class="landing-ball"></div>
 </div>
 <div class="landing-content">
  <h1 id="landing-title">Paddle<em>Play</em></h1>
  <h2>Book. Play. Repeat.</h2>
  <p>Your local hub to book courts, join programs, compete in events, and connect with your pickleball community.</p>
  <div class="landing-actions"><button class="btn btn-lime landing-cta" type="button" data-open-booking>Book a Court <span aria-hidden="true">→</span></button><a class="landing-secondary" href="programs.php">Explore Programs <span aria-hidden="true">↗</span></a></div>
 </div>
 <div class="landing-swoosh" aria-hidden="true"></div>
</section>
<section class="landing-highlights" id="about">
 <div class="landing-section-heading">
  <span class="eyebrow">YOUR NEXT GAME STARTS HERE</span>
  <h2>Make court time <em>easy.</em></h2>
  <p>Find an open court, choose a time, and get ready to play.</p>
 </div>
 <div class="landing-feature-grid" id="courts">
  <article><span>01</span><h3>Book a Court</h3><p>Find an available court and reserve a time that works for you.</p><a href="book.php">Find a court <b>↗</b></a></article>
  <article><span>02</span><h3>Join Programs</h3><p>Learn the game, develop your skills, and meet other players.</p><a href="programs.php">Explore programs <b>↗</b></a></article>
  <article><span>03</span><h3>Play in Events</h3><p>Join community sessions and friendly tournaments.</p><a href="tournaments.php">See events <b>↗</b></a></article>
 </div>
 <?php if ($featuredEvent): ?><a class="upcoming-event-strip" href="tournaments.php"><img src="assets/img/court-01.jpg" alt="" loading="lazy"><span><small>UPCOMING EVENT</small><strong><?= e($featuredEvent['name']) ?></strong><small><?= e(date('M j, Y', strtotime($featuredEvent['tournament_date']))) ?> · PaddlePlay Courts</small></span><b>View event ↗</b></a><?php endif; ?>
</section>
<?php
require __DIR__ . '/includes/booking_modal.php';
require __DIR__ . '/includes/footer.php';
